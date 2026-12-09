<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Bonus;

use Cgoit\TippspielBundle\Member\DeletedMember;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Tippabgabe und Einsicht für Bonusfragen (5a): Tippschluss ist das Ende der Frage; die Antworten der anderen
 * werden mit dem Ende der Frage sichtbar; der Verrechnungsspieltag steuert nur die Wertung.
 */
class BonusPredictionService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
        private readonly BonusPointsService $points,
        private readonly BonusScorer $scorer = new BonusScorer(),
    ) {
    }

    /**
     * Die Fragen der Saison mit den Antworten des Mitglieds und dem Wert eines Tipps jetzt.
     *
     * @return list<array<string, mixed>>
     */
    public function questions(int $seasonId, int $memberId): array
    {
        $now = $this->clock->now()->getTimestamp();
        $schedule = $this->points->schedule($seasonId);
        $result = [];

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_bonus_question WHERE pid = ? AND active = 1 ORDER BY sorting, id', [$seasonId]) as $q) {
            $id = (int) $q['id'];
            $ends = $schedule->resolveEnd(null === $q['endsAt'] ? null : (int) $q['endsAt'], null === $q['endsMatchday'] ? null : (int) $q['endsMatchday']);
            $tiers = [];

            foreach ($this->db->fetchAllAssociative('SELECT untilAt, untilMatchday, points FROM tl_tippspiel_bonus_tier WHERE pid = ?', [$id]) as $t) {
                if (null !== $until = $schedule->resolve(null === $t['untilAt'] ? null : (int) $t['untilAt'], null === $t['untilMatchday'] ? null : (int) $t['untilMatchday'])) {
                    $tiers[] = [$until, (int) $t['points']];
                }
            }

            $own = [];

            foreach ($this->db->fetchAllAssociative('SELECT position, club, player, playerId, submittedAt FROM tl_tippspiel_bonus_prediction WHERE question = ? AND member = ?', [$id, $memberId]) as $a) {
                $a['worth'] = $this->scorer->pointsPerHit($tiers, (int) $a['submittedAt']);
                $own[(int) $a['position']] = $a;
            }

            // Nach dem letzten Stichtag bringt kein neuer Tipp mehr Punkte: Eingabe gesperrt, auch vor dem Ende der Frage
            $deadlines = array_column($tiers, 0);
            $editable = null !== $ends && $ends > $now && ([] === $deadlines || max($deadlines) > $now);
            $later = array_filter($deadlines, static fn (int $d): bool => $d > $now);

            $result[] = [
                'id' => $id,
                'title' => $q['title'],
                'type' => $q['type'],
                'answers' => max(1, (int) $q['answers']),
                'ends' => $ends,
                'open' => $editable,
                'until' => [] === $later ? null : min($later),
                'worth' => $this->scorer->pointsPerHit($tiers, $now),
                'own' => $own,
            ];
        }

        return $result;
    }

    /**
     * Antwort einer Spielerfrage bei vorhandenem Kader: die Spieler-ID aus der Auswahl; ein Name nur, wenn er der bisherigen
     * (nicht zuordenbaren) Antwort entspricht und unverändert bleibt.
     *
     * @param array<int, string>        $players Spieler-ID => Name
     * @param array<string, mixed>|null $old     bisherige Antwort an dieser Stelle
     *
     * @return array{club: int, player: string, playerId: int}|null null, wenn ungültig
     */
    private function squadAnswer(string $value, array $players, array|null $old): array|null
    {
        if (ctype_digit($value)) {
            return isset($players[(int) $value]) ? ['club' => 0, 'player' => $players[(int) $value], 'playerId' => (int) $value] : null;
        }

        return null !== $old && 0 === (int) $old['playerId'] && (string) $old['player'] === $value ? ['club' => 0, 'player' => $value, 'playerId' => 0] : null;
    }

    /**
     * Vereine der Saison (ID => Name) für die Auswahl.
     *
     * @return array<int, string>
     */
    public function clubs(int $seasonId): array
    {
        return array_map(
            strval(...),
            $this->db->fetchAllKeyValue(
                'SELECT id, name FROM tl_tippspiel_club WHERE id IN (SELECT homeClub FROM tl_tippspiel_fixture WHERE pid = ? UNION SELECT awayClub FROM tl_tippspiel_fixture WHERE pid = ?) ORDER BY name',
                [$seasonId, $seasonId],
            ),
        );
    }

    public function squadSource(int $seasonId): string
    {
        return trim((string) $this->db->fetchOne('SELECT squadSource FROM tl_tippspiel_season WHERE id = ?', [$seasonId]));
    }

    /**
     * Kader der Saison für die zweistufige Spielerauswahl: Verein => Spieler. Leer, wenn für die Saison kein Kader importiert ist
     * (dann gilt die freie Eingabe).
     *
     * @return array<int, array{name: string, players: array<int, string>}> Vereins-ID => Vereinsname und Spieler (ID => Name)
     */
    public function squad(int $seasonId): array
    {
        $squad = [];

        foreach ($this->db->fetchAllAssociative('SELECT s.club, c.name AS clubName, p.id, p.name FROM tl_tippspiel_squad s JOIN tl_tippspiel_player p ON p.id = s.player JOIN tl_tippspiel_club c ON c.id = s.club WHERE s.pid = ? ORDER BY c.name, p.lastname, p.firstname', [$seasonId]) as $row) {
            $squad[(int) $row['club']]['name'] = (string) $row['clubName'];
            $squad[(int) $row['club']]['players'][(int) $row['id']] = (string) $row['name'];
        }

        return $squad;
    }

    /**
     * @param array<int|string, array<int|string, mixed>> $input Frage => Position => Antwort (Vereins-ID, Spieler-ID oder Name)
     *
     * @return array{saved: int, deleted: int, rejected: array<int, string>}
     */
    public function save(int $seasonId, int $memberId, array $input): array
    {
        $now = $this->clock->now()->getTimestamp();
        $clubs = $this->clubs($seasonId);
        $players = [];

        foreach ($this->squad($seasonId) as $club) {
            $players += $club['players'];
        }

        $saved = $deleted = 0;
        $rejected = [];

        foreach ($this->questions($seasonId, $memberId) as $q) {
            $id = $q['id'];

            if (!isset($input[$id]) || !\is_array($input[$id])) {
                continue;
            }

            if (!$q['open']) {
                $rejected[$id] = 'closed';
                continue;
            }

            $answers = [];

            for ($pos = 1; $pos <= $q['answers']; ++$pos) {
                $value = trim((string) ($input[$id][$pos] ?? ''));
                $row = 'club' === $q['type'] ? ['club' => (int) $value, 'player' => '', 'playerId' => 0] : ['club' => 0, 'player' => mb_substr($value, 0, 255), 'playerId' => 0];

                if ('player' === $q['type'] && [] !== $players && '' !== $value) {
                    $row = $this->squadAnswer($value, $players, $q['own'][$pos] ?? null);
                }

                if ('' === $value) {
                    $answers[$pos] = null;
                } elseif (false !== strpbrk($value, '<>{}') || null === $row || ('club' === $q['type'] && !isset($clubs[$row['club']]))) {
                    $rejected[$id] = 'invalid';
                    continue 2;
                } else {
                    $answers[$pos] = $row;
                }
            }

            $keys = array_filter(array_map(static fn ($a): string|null => null === $a ? null : AnswerKey::ofRow($a), $answers));

            if (\count($keys) !== \count(array_unique($keys))) {
                $rejected[$id] = 'duplicate';
                continue;
            }

            foreach ($answers as $pos => $row) {
                $old = $q['own'][$pos] ?? null;

                if (null === $row) {
                    $deleted += null === $old ? 0 : $this->db->delete('tl_tippspiel_bonus_prediction', ['member' => $memberId, 'question' => $id, 'position' => $pos]);
                } elseif (null === $old) {
                    $this->db->insert('tl_tippspiel_bonus_prediction', ['tstamp' => $now, 'member' => $memberId, 'question' => $id, 'position' => $pos, 'club' => $row['club'], 'player' => $row['player'], 'playerId' => $row['playerId'], 'submittedAt' => $now]);
                    ++$saved;
                } elseif (AnswerKey::ofRow($old) !== AnswerKey::ofRow($row)) {
                    $this->db->update('tl_tippspiel_bonus_prediction', ['tstamp' => $now, 'club' => $row['club'], 'player' => $row['player'], 'playerId' => $row['playerId'], 'submittedAt' => $now], ['member' => $memberId, 'question' => $id, 'position' => $pos]);
                    ++$saved;
                }
            }
        }

        return ['saved' => $saved, 'deleted' => $deleted, 'rejected' => $rejected];
    }

    /**
     * Antworten aller Mitglieder je Frage und die Bonus-Rangliste. Die Antworten anderer zeigt erst das Ende der Frage.
     *
     * @return array{questions: list<array<string, mixed>>, ranking: list<array{member: int, name: string, points: int}>}
     */
    public function overview(int $seasonId, int $viewerId): array
    {
        $now = $this->clock->now()->getTimestamp();
        $clubs = $this->clubs($seasonId);
        $short = $this->db->fetchAllKeyValue("SELECT id, COALESCE(NULLIF(displayName, ''), NULLIF(shortName, ''), name) FROM tl_tippspiel_club");
        $schedule = $this->points->schedule($seasonId);
        $first = $this->db->fetchAllKeyValue('SELECT matchday, MIN(kickoff) FROM tl_tippspiel_fixture WHERE pid = ? GROUP BY matchday', [$seasonId]);
        $reached = array_keys(array_filter($first, static fn ($kickoff): bool => (int) $kickoff <= $now));
        $perQuestion = $this->points->perQuestion($seasonId, [] === $reached ? 0 : max(array_map(intval(...), $reached)));
        $names = $this->db->fetchAllKeyValue('SELECT id, username FROM tl_member');
        $questions = [];
        $ranking = [];

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_bonus_question WHERE pid = ? AND active = 1 ORDER BY sorting, id', [$seasonId]) as $q) {
            $id = (int) $q['id'];
            $ends = $schedule->resolveEnd(null === $q['endsAt'] ? null : (int) $q['endsAt'], null === $q['endsMatchday'] ? null : (int) $q['endsMatchday']);
            $visible = null !== $ends && $ends <= $now;
            $deadlines = [];

            foreach ($this->db->fetchAllAssociative('SELECT untilAt, untilMatchday FROM tl_tippspiel_bonus_tier WHERE pid = ?', [$id]) as $t) {
                if (null !== $until = $schedule->resolve(null === $t['untilAt'] ? null : (int) $t['untilAt'], null === $t['untilMatchday'] ? null : (int) $t['untilMatchday'])) {
                    $deadlines[] = $until;
                }
            }

            // Tippschluss ist der letzte Stichtag der Staffeln, nicht das Ende der Frage
            $tipsUntil = [] === $deadlines ? $ends : min(max($deadlines), $ends ?? max($deadlines));
            $entries = [];

            foreach ($this->db->fetchAllAssociative('SELECT member, club, player, submittedAt FROM tl_tippspiel_bonus_prediction WHERE question = ? ORDER BY position', [$id]) as $a) {
                $member = (int) $a['member'];

                if (!$visible && $member !== $viewerId) {
                    continue;
                }

                $entries[$member]['member'] = $member;
                $entries[$member]['name'] = (string) ($names[$member] ?? DeletedMember::NAME);
                $entries[$member]['answers'][] = (int) $a['club'] > 0 ? ($clubs[(int) $a['club']] ?? '#'.$a['club']) : (string) $a['player'];
                $entries[$member]['shortAnswers'][] = (int) $a['club'] > 0 ? (string) ($short[(int) $a['club']] ?? '#'.$a['club']) : (string) $a['player'];
                $entries[$member]['at'] = max($entries[$member]['at'] ?? 0, (int) $a['submittedAt']);
                $entries[$member]['points'] = $visible ? ($perQuestion[$id][$member] ?? 0) : null;
            }

            usort($entries, static fn (array $a, array $b): int => $a['at'] <=> $b['at'] ?: strcasecmp($a['name'], $b['name']));

            $questions[] = ['id' => $id, 'title' => $q['title'], 'ends' => $ends, 'tipsUntil' => $tipsUntil, 'tipsOpen' => null !== $tipsUntil && $tipsUntil > $now && !$visible, 'visible' => $visible, 'entries' => $entries];
        }

        foreach ($perQuestion as $byMember) {
            foreach ($byMember as $member => $points) {
                $ranking[$member] = ($ranking[$member] ?? 0) + $points;
            }
        }

        arsort($ranking);

        $rows = [];

        foreach ($ranking as $member => $points) {
            $rows[] = ['member' => $member, 'name' => (string) ($names[$member] ?? DeletedMember::NAME), 'points' => $points];
        }

        return ['questions' => $questions, 'ranking' => $rows];
    }
}
