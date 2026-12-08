<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Mail;

use Cgoit\TippspielBundle\Prediction\PredictionWindow;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Tipperinnerung und Ranglisten-Mail (5c). Das Versandprotokoll macht jeden Lauf wiederholbar: je Tipper, Mailart, Spieltag und Zeitpunkt eine Mail.
 */
class MailService
{
    /**
     * Vorlauf der Erinnerungen vor dem ersten offenen Anstoß, in Stunden. shortcut: fest verdrahtet, bei Bedarf in die Saison-Einstellungen.
     */
    public const REMINDER_HOURS = [24, 2];

    /**
     * Die Ranglisten-Mail geht am Tag nach dem letzten Spiel um diese Uhrzeit raus. shortcut: fest verdrahtet.
     */
    public const RANKING_HOUR = 8;

    public function __construct(
        private readonly Connection $db,
        private readonly MailerInterface $mailer,
        private readonly ClockInterface $clock,
        private readonly SeasonRankingService $rankings,
    ) {
    }

    /**
     * @return int Anzahl versendeter Mails
     */
    public function run(string $from, string $siteName): int
    {
        $sent = 0;

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_season WHERE active = 1') as $season) {
            $sent += $this->reminders($season, $from, $siteName) + $this->ranking($season, $from, $siteName);
        }

        return $sent;
    }

    /**
     * Aktiv: Konto nicht deaktiviert und in der Saison oder, solange dort noch keiner getippt hat, in der Vorsaison der Liga getippt.
     *
     * @param array<string, mixed> $season
     *
     * @return list<array<string, mixed>>
     */
    public function activeTippers(array $season, string $flag): array
    {
        $seasonId = (int) $season['id'];
        $tipped = 'SELECT 1 FROM tl_tippspiel_prediction p JOIN tl_tippspiel_fixture f ON f.id = p.fixture WHERE p.member = m.id AND f.pid = ';
        $previous = $this->db->fetchOne('SELECT id FROM tl_tippspiel_season WHERE leagueShortcut = ? AND yearStart < ? ORDER BY yearStart DESC LIMIT 1', [$season['leagueShortcut'], $season['yearStart']]);

        return $this->db->fetchAllAssociative(
            "SELECT m.id, m.username, m.firstname, m.email FROM tl_member m
             WHERE (m.disable = '' OR m.disable = '0' OR m.disable IS NULL) AND m.email != '' AND m.$flag != '0' AND m.$flag != ''
               AND (EXISTS ($tipped ?) OR EXISTS ($tipped ?))",
            [$seasonId, false === $previous ? 0 : (int) $previous],
        );
    }

    /**
     * @param array<string, mixed> $season
     */
    private function reminders(array $season, string $from, string $siteName): int
    {
        $now = $this->clock->now()->getTimestamp();
        $window = new PredictionWindow((int) $season['closingLeadMinutes']);

        // Maßgeblich ist der früheste noch offene Anstoß; ein Spieltag mit verlegten Spielen rückt damit nach.
        $next = $this->db->fetchAssociative('SELECT matchday, kickoff FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff > ? ORDER BY kickoff LIMIT 1', [$season['id'], $now]);

        if (false === $next) {
            return 0;
        }

        $slot = null;

        foreach (self::REMINDER_HOURS as $hours) {
            if ($now >= (int) $next['kickoff'] - $hours * 3600 && (null === $slot || $hours < $slot)) {
                $slot = $hours;
            }
        }

        if (null === $slot) {
            return 0;
        }

        $sent = 0;

        foreach ($this->activeTippers($season, 'tippspielMailReminder') as $member) {
            $open = (int) $this->db->fetchOne(
                'SELECT COUNT(*) FROM tl_tippspiel_fixture f WHERE f.pid = ? AND f.matchday = ? AND f.kickoff > ? AND NOT EXISTS (SELECT 1 FROM tl_tippspiel_prediction p WHERE p.fixture = f.id AND p.member = ?)',
                [$season['id'], $next['matchday'], $now + (int) $season['closingLeadMinutes'] * 60, $member['id']],
            );

            if (0 === $open || !$this->claim('reminder', $season, (int) $next['matchday'], $slot, (int) $member['id'])) {
                continue;
            }

            $sent += $this->deliver(
                $from,
                $siteName,
                $member,
                \sprintf('Tippabgabe %d. Spieltag', $next['matchday']),
                \sprintf(
                    "Hallo %s,\n\nfür den %d. Spieltag fehlen dir noch %d Tipp(s). Tippschluss ist am %s.\n",
                    $this->name($member),
                    $next['matchday'],
                    $open,
                    date('d.m.Y H:i', $window->closesAt((int) $next['kickoff'])),
                ),
                'reminder',
                $season,
                (int) $next['matchday'],
                $slot,
            );
        }

        return $sent;
    }

    /**
     * Nur der zuletzt vollständig beendete Spieltag; ältere würden beim ersten Lauf eine Flut auslösen.
     *
     * @param array<string, mixed> $season
     */
    private function ranking(array $season, string $from, string $siteName): int
    {
        $matchday = $this->db->fetchOne(
            "SELECT matchday FROM tl_tippspiel_fixture WHERE pid = ? GROUP BY matchday HAVING SUM(CASE WHEN status = 'finished' AND finalHome IS NOT NULL THEN 0 ELSE 1 END) = 0 ORDER BY matchday DESC LIMIT 1",
            [$season['id']],
        );

        if (false === $matchday) {
            return 0;
        }

        $lastKickoff = (int) $this->db->fetchOne('SELECT MAX(kickoff) FROM tl_tippspiel_fixture WHERE pid = ? AND matchday = ?', [$season['id'], $matchday]);
        $now = $this->clock->now();
        $due = (new \DateTimeImmutable('@'.$lastKickoff))->setTimezone($now->getTimezone())->modify('tomorrow')->setTime(self::RANKING_HOUR, 0);

        if ($now < $due) {
            return 0;
        }

        $result = $this->rankings->build($season, 0, (int) $matchday);
        $table = '';

        foreach (\array_slice($result['rows'], 0, 5) as $row) {
            $table .= \sprintf("%d. %s (%d Punkte)\n", $row['place'], $row['name'], $row['points']);
        }

        $own = [];

        foreach ($result['rows'] as $row) {
            $own[$row['member']] = $row;
        }

        $sent = 0;

        foreach ($this->activeTippers($season, 'tippspielMailRanking') as $member) {
            $row = $own[(int) $member['id']] ?? null;

            if (null === $row || !$this->claim('ranking', $season, (int) $matchday, 0, (int) $member['id'])) {
                continue;
            }

            $sent += $this->deliver(
                $from,
                $siteName,
                $member,
                \sprintf('Rangliste nach dem %d. Spieltag', $matchday),
                \sprintf(
                    "Hallo %s,\n\nam %d. Spieltag hast du %d Punkte geholt. In der Saisonrangliste stehst du auf Platz %d mit %d Punkten.\n\nDie Spitze:\n%s",
                    $this->name($member),
                    $matchday,
                    $row['last'],
                    $row['place'],
                    $row['points'],
                    $table,
                ),
                'ranking',
                $season,
                (int) $matchday,
                0,
            );
        }

        return $sent;
    }

    /**
     * Reserviert den Versand; false, wenn die Mail schon verschickt wurde.
     *
     * @param array<string, mixed> $season
     */
    private function claim(string $kind, array $season, int $matchday, int $slot, int $member): bool
    {
        try {
            $this->db->insert('tl_tippspiel_mail_dispatch', ['kind' => $kind, 'season' => (int) $season['id'], 'matchday' => $matchday, 'slot' => $slot, 'member' => $member, 'sentAt' => $this->clock->now()->getTimestamp()]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    /**
     * Scheitert der Versand, wird die Reservierung zurückgenommen, damit der nächste Lauf es erneut versucht.
     *
     * @param array<string, mixed> $member
     * @param array<string, mixed> $season
     */
    private function deliver(string $from, string $siteName, array $member, string $subject, string $text, string $kind, array $season, int $matchday, int $slot): int
    {
        try {
            $this->mailer->send((new Email())->from(new Address($from, $siteName))->to((string) $member['email'])->subject($subject)->text($text));
        } catch (\Throwable) {
            $this->db->delete('tl_tippspiel_mail_dispatch', ['kind' => $kind, 'season' => (int) $season['id'], 'matchday' => $matchday, 'slot' => $slot, 'member' => (int) $member['id']]);

            return 0;
        }

        return 1;
    }

    /**
     * @param array<string, mixed> $member
     */
    private function name(array $member): string
    {
        return '' !== (string) $member['firstname'] ? (string) $member['firstname'] : (string) $member['username'];
    }
}
