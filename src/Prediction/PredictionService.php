<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Prediction;

use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Lesen und Speichern der Tipps eines Mitglieds. Der Tippschluss wird hier erzwungen, nicht im Formular.
 */
class PredictionService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Die gewählte Saison, ohne Angabe die aktive.
     *
     * @return array<string, mixed>|false
     */
    public function season(int $id = 0): array|false
    {
        return 0 < $id
            ? $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = ?', [$id])
            : $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE active = 1 ORDER BY yearStart DESC, id DESC LIMIT 1');
    }

    /**
     * @return list<int>
     */
    public function matchdays(int $seasonId): array
    {
        return array_map(intval(...), $this->db->fetchFirstColumn('SELECT DISTINCT matchday FROM tl_tippspiel_fixture WHERE pid = ? ORDER BY matchday', [$seasonId]));
    }

    /**
     * Der Spieltag mit dem nächsten Spiel, das noch nicht angestoßen ist; sonst der letzte Spieltag.
     */
    public function currentMatchday(int $seasonId): int
    {
        $matchday = $this->db->fetchOne('SELECT matchday FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff > ? ORDER BY kickoff LIMIT 1', [$seasonId, $this->clock->now()->getTimestamp()]);

        if (false === $matchday) {
            $matchday = $this->db->fetchOne('SELECT MAX(matchday) FROM tl_tippspiel_fixture WHERE pid = ?', [$seasonId]);
        }

        return (int) $matchday;
    }

    /**
     * Spielplan: der zuletzt gespielte Spieltag bleibt bis zum Ende des Folgetags stehen, außer heute steht schon ein Anstoß an.
     */
    public function scheduleMatchday(int $seasonId): int
    {
        // Zeitzone erst hier lesen: Contao setzt sie nach dem Erzeugen der Uhr
        $now = $this->clock->now()->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        $today = $now->setTime(0, 0);

        $next = $this->db->fetchOne('SELECT MIN(kickoff) FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff > ?', [$seasonId, $now->getTimestamp()]);

        if (null === $next || (int) $next >= $today->modify('+1 day')->getTimestamp()) {
            $recent = $this->db->fetchOne('SELECT matchday FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff >= ? AND kickoff <= ? ORDER BY kickoff DESC LIMIT 1', [$seasonId, $today->modify('-1 day')->getTimestamp(), $now->getTimestamp()]);

            if (false !== $recent) {
                return (int) $recent;
            }
        }

        return $this->currentMatchday($seasonId);
    }

    /**
     * @param array<string, mixed> $season
     *
     * @return list<array<string, mixed>>
     */
    public function fixtures(array $season, int $matchday, int $memberId): array
    {
        $window = new PredictionWindow((int) $season['closingLeadMinutes']);
        $now = $this->clock->now();

        $rows = $this->db->fetchAllAssociative(
            'SELECT f.id, f.homeClub, f.awayClub, f.kickoff, f.status, f.finalHome, f.finalAway, h.name AS homeName, a.name AS awayName, COALESCE(NULLIF(h.abbreviation, \'\'), h.shortName) AS homeAbbr, h.logo AS homeLogo, COALESCE(NULLIF(a.abbreviation, \'\'), a.shortName) AS awayAbbr, a.logo AS awayLogo, p.goalsHome AS tipHome, p.goalsAway AS tipAway
             FROM tl_tippspiel_fixture f
             JOIN tl_tippspiel_club h ON h.id = f.homeClub
             JOIN tl_tippspiel_club a ON a.id = f.awayClub
             LEFT JOIN tl_tippspiel_prediction p ON p.fixture = f.id AND p.member = ?
             WHERE f.pid = ? AND f.matchday = ?
             ORDER BY f.kickoff, f.id',
            [$memberId, (int) $season['id'], $matchday],
        );

        foreach ($rows as &$row) {
            $row['open'] = 'scheduled' === $row['status'] && $window->isOpen((int) $row['kickoff'], $now);
            $row['closesAt'] = $window->closesAt((int) $row['kickoff']);
        }

        return $rows;
    }

    /**
     * @param array<string, mixed>                                 $season
     * @param array<int|string, array{home?: mixed, away?: mixed}> $input  Spiel-ID => Tore (Text aus dem Formular)
     */
    public function save(array $season, int $memberId, array $input): SaveResult
    {
        $window = new PredictionWindow((int) $season['closingLeadMinutes']);
        $now = $this->clock->now();
        $saved = $deleted = 0;
        $rejected = [];

        $this->db->transactional(
            function () use ($season, $memberId, $input, $window, $now, &$saved, &$deleted, &$rejected): void {
                foreach ($input as $fixtureId => $goals) {
                    $fixtureId = (int) $fixtureId;
                    $fixture = $this->db->fetchAssociative('SELECT kickoff, status FROM tl_tippspiel_fixture WHERE id = ? AND pid = ?', [$fixtureId, (int) $season['id']]);

                    if (false === $fixture) {
                        $rejected[$fixtureId] = 'invalid';

                        continue;
                    }

                    // Offen bis zum Tippschluss; ein laufendes oder (auch von Hand) beendetes Spiel nimmt nie Tipps an
                    $open = 'scheduled' === $fixture['status'] && $window->isOpen((int) $fixture['kickoff'], $now);

                    $home = trim((string) ($goals['home'] ?? ''));
                    $away = trim((string) ($goals['away'] ?? ''));
                    $existing = $this->db->fetchAssociative('SELECT id, goalsHome, goalsAway FROM tl_tippspiel_prediction WHERE member = ? AND fixture = ?', [$memberId, $fixtureId]);

                    if ('' === $home && '' === $away) {
                        // Leer lassen ändert nichts, außer ein offener Tipp wird bewusst zurückgenommen
                        if (false !== $existing && $open) {
                            $this->db->delete('tl_tippspiel_prediction', ['id' => $existing['id']]);
                            ++$deleted;
                        }

                        continue;
                    }

                    if ('' === $home || '' === $away) {
                        $rejected[$fixtureId] = 'incomplete';

                        continue;
                    }

                    if (!preg_match('/^\d{1,2}$/', $home) || !preg_match('/^\d{1,2}$/', $away)) {
                        $rejected[$fixtureId] = 'invalid';

                        continue;
                    }

                    // Unveränderte Tipps bleiben unberührt, auch nach Tippschluss, damit der Abgabezeitpunkt erhalten bleibt
                    if (false !== $existing && (int) $existing['goalsHome'] === (int) $home && (int) $existing['goalsAway'] === (int) $away) {
                        continue;
                    }

                    if (!$open) {
                        $rejected[$fixtureId] = 'closed';

                        continue;
                    }

                    $values = ['tstamp' => $now->getTimestamp(), 'goalsHome' => (int) $home, 'goalsAway' => (int) $away, 'submittedAt' => $now->getTimestamp()];

                    if (false === $existing) {
                        $this->db->insert('tl_tippspiel_prediction', $values + ['member' => $memberId, 'fixture' => $fixtureId]);
                    } else {
                        $this->db->update('tl_tippspiel_prediction', $values, ['id' => $existing['id']]);
                    }

                    ++$saved;
                }
            },
        );

        return new SaveResult($saved, $deleted, $rejected);
    }
}
