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
use Cgoit\TippspielBundle\Ranking\MatchdayRankingService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Clock\ClockInterface;
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Tipperinnerung und Ranglisten-Mail (5c) über das Notification Center. Das Versandprotokoll macht jeden Lauf wiederholbar: je Tipper, Mailart, Spieltag und Zeitpunkt eine Mail.
 */
class MailService
{
    public function __construct(
        private readonly Connection $db,
        private readonly NotificationCenter $notifications,
        private readonly ClockInterface $clock,
        private readonly SeasonRankingService $rankings,
        private readonly MatchdayRankingService $matchdays,
    ) {
    }

    /**
     * @return int Anzahl versendeter Mails
     */
    public function run(MailSettings $settings): int
    {
        $sent = 0;

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_season WHERE active = 1') as $season) {
            $sent += $this->reminders($season, $settings) + $this->ranking($season, $settings);
        }

        return $sent;
    }

    /**
     * Aktiv: vom Admin freigeschaltet (Konto nicht deaktiviert, nicht wartend) und mit E-Mail-Adresse; $flag ist das Abo der Mailart im Profil.
     *
     * @return list<array<string, mixed>>
     */
    public function activeTippers(string $flag): array
    {
        return $this->db->fetchAllAssociative(
            "SELECT id, username, firstname, email FROM tl_member
             WHERE (disable = '' OR disable = '0' OR disable IS NULL) AND (tippspielPending = '' OR tippspielPending = '0' OR tippspielPending IS NULL)
               AND email != '' AND $flag != '0' AND $flag != '' AND $flag IS NOT NULL",
        );
    }

    /**
     * @param array<string, mixed> $season
     */
    private function reminders(array $season, MailSettings $settings): int
    {
        if ($settings->reminderNotification <= 0) {
            return 0;
        }

        $now = $this->clock->now()->getTimestamp();
        $window = new PredictionWindow((int) $season['closingLeadMinutes']);

        // Maßgeblich ist der früheste noch offene Anstoß; ein Spieltag mit verlegten Spielen rückt damit nach.
        $next = $this->db->fetchAssociative('SELECT matchday, kickoff FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff > ? ORDER BY kickoff LIMIT 1', [$season['id'], $now]);

        if (false === $next) {
            return 0;
        }

        $slot = null;

        foreach ($settings->reminderHours as $hours) {
            if ($now >= (int) $next['kickoff'] - $hours * 3600 && (null === $slot || $hours < $slot)) {
                $slot = $hours;
            }
        }

        if (null === $slot) {
            return 0;
        }

        $sent = 0;

        foreach ($this->activeTippers('tippspielMailReminder') as $member) {
            $open = (int) $this->db->fetchOne(
                'SELECT COUNT(*) FROM tl_tippspiel_fixture f WHERE f.pid = ? AND f.matchday = ? AND f.kickoff > ? AND NOT EXISTS (SELECT 1 FROM tl_tippspiel_prediction p WHERE p.fixture = f.id AND p.member = ?)',
                [$season['id'], $next['matchday'], $now + (int) $season['closingLeadMinutes'] * 60, $member['id']],
            );

            if (0 === $open || !$this->claim('reminder', $season, (int) $next['matchday'], $slot, (int) $member['id'])) {
                continue;
            }

            $sent += $this->deliver(
                $settings->reminderNotification,
                'reminder',
                $season,
                (int) $next['matchday'],
                $slot,
                $member,
                $settings,
                'tipping',
                [
                    'closing' => date('d.m.Y H:i', $window->closesAt((int) $next['kickoff'])),
                    'open_count' => (string) $open,
                ] + $this->tipsTokens($season, (int) $next['matchday'], (int) $member['id']),
            );
        }

        return $sent;
    }

    /**
     * Tippbestätigung (5c): alle Tipps des Mitglieds für den Spieltag mit dem Zeitpunkt der Bestätigung; keine Wiederholungssperre, jede Abgabe wird bestätigt.
     *
     * @param array<string, mixed> $season
     */
    public function confirmTips(array $season, int $matchday, int $memberId, MailSettings $settings): bool
    {
        $member = $this->db->fetchAssociative('SELECT id, username, firstname, email FROM tl_member WHERE id = ?', [$memberId]);

        if ($settings->confirmationNotification <= 0 || false === $member || '' === trim((string) $member['email'])) {
            return false;
        }

        return 1 === $this->deliver(
            $settings->confirmationNotification,
            'confirmation',
            $season,
            $matchday,
            0,
            $member,
            $settings,
            'tipping',
            ['submitted_at' => $this->clock->now()->format('d.m.Y \\u\\m H:i:s')] + $this->tipsTokens($season, $matchday, $memberId),
        );
    }

    /**
     * Die Spiele des Spieltags mit dem Tipp des Mitglieds (oder „noch kein Tipp“) als Text und HTML.
     *
     * @param array<string, mixed> $season
     *
     * @return array{tips: string, tips_html: string}
     */
    private function tipsTokens(array $season, int $matchday, int $memberId): array
    {
        $text = $html = '';

        foreach ($this->db->fetchAllAssociative(
            'SELECT f.kickoff, h.name AS home, a.name AS away, p.goalsHome, p.goalsAway
             FROM tl_tippspiel_fixture f
             JOIN tl_tippspiel_club h ON h.id = f.homeClub
             JOIN tl_tippspiel_club a ON a.id = f.awayClub
             LEFT JOIN tl_tippspiel_prediction p ON p.fixture = f.id AND p.member = ?
             WHERE f.pid = ? AND f.matchday = ? ORDER BY f.kickoff, f.id',
            [$memberId, (int) $season['id'], $matchday],
        ) as $row) {
            $when = date('d.m.y H:i', (int) $row['kickoff']).' Uhr';
            $tip = null === $row['goalsHome'] ? 'noch kein Tipp' : $row['goalsHome'].':'.$row['goalsAway'];

            $text .= \sprintf("%s: %s - %s   %s\n", $when, $row['home'], $row['away'], $tip);
            $html .= \sprintf('<tr><td style="padding:2px 12px 2px 0;white-space:nowrap">%s</td><td style="padding:2px 12px 2px 0">%s - %s</td><td style="padding:2px 0;white-space:nowrap">%s</td></tr>', $when, htmlspecialchars((string) $row['home']), htmlspecialchars((string) $row['away']), $tip);
        }

        return ['tips' => $text, 'tips_html' => '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px">'.$html.'</table>'];
    }

    /**
     * Nur der zuletzt vollständig beendete Spieltag; ältere würden beim ersten Lauf eine Flut auslösen.
     *
     * @param array<string, mixed> $season
     */
    private function ranking(array $season, MailSettings $settings): int
    {
        if ($settings->rankingNotification <= 0) {
            return 0;
        }

        $matchday = $this->db->fetchOne(
            "SELECT matchday FROM tl_tippspiel_fixture WHERE pid = ? GROUP BY matchday HAVING SUM(CASE WHEN status = 'finished' AND finalHome IS NOT NULL THEN 0 ELSE 1 END) = 0 ORDER BY matchday DESC LIMIT 1",
            [$season['id']],
        );

        if (false === $matchday) {
            return 0;
        }

        $now = $this->clock->now();

        if (!$settings->rankingImmediate) {
            $lastKickoff = (int) $this->db->fetchOne('SELECT MAX(kickoff) FROM tl_tippspiel_fixture WHERE pid = ? AND matchday = ?', [$season['id'], $matchday]);
            [$hour, $minute] = array_map(intval(...), explode(':', $settings->rankingTime));
            $due = new \DateTimeImmutable('@'.$lastKickoff)->setTimezone($now->getTimezone())->modify('tomorrow')->setTime($hour, $minute);

            if ($now < $due) {
                return 0;
            }
        }

        return $this->sendRanking($season, (int) $matchday, $settings);
    }

    /**
     * Ranglisten-Mail für einen Spieltag, unabhängig von Fälligkeit und Vollständigkeit (manueller Anstoß); schon versendete Mails gehen nicht doppelt raus.
     *
     * @param array<string, mixed> $season
     */
    public function sendRanking(array $season, int $matchday, MailSettings $settings): int
    {
        if ($settings->rankingNotification <= 0) {
            return 0;
        }

        $result = $this->rankings->build($season, 0, $matchday);
        $day = $this->matchdays->build($season, $matchday, 0);
        $own = $ownDay = [];

        foreach ($result['rows'] as $row) {
            $own[$row['member']] = $row;
        }

        foreach ($day['rows'] as $row) {
            $ownDay[$row['member']] = $row;
        }

        [$seasonText, $seasonHtml] = $this->table(array_map(static fn (array $r): array => [$r['place'], $r['name'], $r['points'], $r['member'], $r['previousPlace']], $result['rows']), $settings->rankingPlaces, true);
        [$dayText, $dayHtml] = $this->table(array_map(static fn (array $r): array => [$r['place'], $r['name'], $r['points'], $r['member']], array_filter($day['rows'], static fn (array $r): bool => null !== $r['place'])), $settings->rankingPlaces);

        $sent = 0;

        foreach ($this->activeTippers('tippspielMailRanking') as $member) {
            $row = $own[(int) $member['id']] ?? null;

            if (null === $row || !$this->claim('ranking', $season, $matchday, 0, (int) $member['id'])) {
                continue;
            }

            $before = $row['previousPlace'];

            $sent += $this->deliver(
                $settings->rankingNotification,
                'ranking',
                $season,
                $matchday,
                0,
                $member,
                $settings,
                'ranking',
                [
                    'own_place' => (string) $row['place'],
                    'own_points' => (string) $row['last'],
                    'season_points' => (string) $row['points'],
                    'matchday_place' => (string) ($ownDay[(int) $member['id']]['place'] ?? '–'),
                    'season_trend' => null === $before || $before === $row['place'] ? 'unverändert' : ($before > $row['place'] ? 'aufgestiegen von Platz ' : 'abgestiegen von Platz ').$before,
                    'ranking_top' => $seasonText,
                    'ranking_top_html' => $seasonHtml((int) $member['id']),
                    'matchday_top' => $dayText,
                    'matchday_top_html' => $dayHtml((int) $member['id']),
                ],
            );
        }

        return $sent;
    }

    /**
     * @param iterable<array{0: int, 1: string, 2: int, 3: int, 4?: int|null}> $rows Platz, Name, Punkte, Mitglied und bei $trend der Vorplatz
     *
     * @return array{0: string, 1: \Closure(int): string} Text und Funktion, die die HTML-Tabelle der ersten $limit Plätze mit der Zeile des Mitglieds hervorgehoben liefert
     */
    private function table(iterable $rows, int $limit, bool $trend = false): array
    {
        $text = '';
        $list = [];

        foreach ($rows as $row) {
            if (0 === $limit--) {
                break;
            }

            $text .= \sprintf("%d. %s (%d Punkte)\n", $row[0], $row[1], $row[2]);
            $list[] = $row;
        }

        $html = static function (int $memberId) use ($list, $trend): string {
            $head = 'padding:6px 10px;font-size:12px;font-weight:normal;color:#777;border-bottom:2px solid #c8102e';
            $out = \sprintf('<tr><th align="left" width="52" style="%1$s">Platz</th><th align="left" style="%1$s">Tipper</th>%2$s<th align="right" width="64" style="%1$s">Punkte</th></tr>', $head, $trend ? \sprintf('<th align="center" width="56" style="%s"></th>', $head) : '');

            foreach ($list as $row) {
                $cell = 'padding:7px 10px;border-bottom:1px solid #e8e8e8';
                $change = '–';

                if ($trend && isset($row[4]) && $row[4] !== $row[0]) {
                    $change = $row[4] > $row[0] ? \sprintf('<span style="color:#1a7f37">▲ %d</span>', $row[4] - $row[0]) : \sprintf('<span style="color:#c8102e">▼ %d</span>', $row[0] - $row[4]);
                }

                $out .= \sprintf(
                    '<tr%s><td style="%s">%d.</td><td style="%s">%s</td>%s<td align="right" style="%s;font-weight:bold">%d</td></tr>',
                    $row[3] === $memberId ? ' style="background:#fdecef;font-weight:bold"' : '',
                    $cell,
                    $row[0],
                    $cell,
                    htmlspecialchars($row[1]),
                    $trend ? \sprintf('<td align="center" style="%s;font-size:12px;color:#999;white-space:nowrap">%s</td>', $cell, $change) : '',
                    $cell,
                    $row[2],
                );
            }

            return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px">'.$out.'</table>';
        };

        return [$text, $html];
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
     * Scheitert der Versand (oder gibt es keine veröffentlichte Nachricht), wird die Reservierung zurückgenommen, damit der nächste Lauf es erneut versucht.
     *
     * @param array<string, mixed>  $season
     * @param array<string, mixed>  $member
     * @param array<string, string> $tokens
     */
    private function deliver(int $notification, string $kind, array $season, int $matchday, int $slot, array $member, MailSettings $settings, string $link, array $tokens): int
    {
        $tokens += [
            'recipient_email' => (string) $member['email'],
            'member_name' => '' !== (string) $member['firstname'] ? (string) $member['firstname'] : (string) $member['username'],
            'member_username' => (string) $member['username'],
            'site_name' => $settings->siteName,
            'season' => (string) ($season['title'] ?? ''),
            'matchday' => (string) $matchday,
            'link_main' => $settings->links[$link] ?? '',
        ];

        try {
            $receipts = $this->notifications->sendNotification($notification, $tokens, 'de');
            $delivered = $receipts->count() > 0 && $receipts->wereAllDelivered();
        } catch (\Throwable) {
            $delivered = false;
        }

        if (!$delivered) {
            $this->db->delete('tl_tippspiel_mail_dispatch', ['kind' => $kind, 'season' => (int) $season['id'], 'matchday' => $matchday, 'slot' => $slot, 'member' => (int) $member['id']]);
        }

        return $delivered ? 1 : 0;
    }
}
