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

use Cgoit\TippspielBundle\Member\MemberTokens;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Rundmail des Admins (5c a): eine Mail je Empfänger; ein fehlerhafter Empfänger bricht den Lauf nicht ab, alles landet im Protokoll des Datensatzes.
 */
class MailingService
{
    public function __construct(
        private readonly Connection $db,
        private readonly NotificationCenter $notifications,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param 'active'|'all' $circle
     *
     * @return array{recipients: list<array<string, mixed>>, skipped: list<string>}
     */
    public function recipients(string $circle): array
    {
        $recipients = $skipped = [];

        foreach ($this->db->fetchAllAssociative('SELECT id, username, firstname, lastname, email, disable, tippspielPending FROM tl_member ORDER BY username') as $member) {
            $reason = match (true) {
                '' === trim((string) $member['email']) => 'keine E-Mail-Adresse',
                '1' === (string) $member['tippspielPending'] && 'active' === $circle => 'wartet auf Freischaltung',
                '' !== (string) $member['disable'] && '0' !== (string) $member['disable'] => 'Konto deaktiviert',
                default => null,
            };

            if (null === $reason) {
                $recipients[] = $member;
            } else {
                $skipped[] = $member['username'].': '.$reason;
            }
        }

        return ['recipients' => $recipients, 'skipped' => $skipped];
    }

    /**
     * Der Text kommt aus dem Editor als HTML (vom Contao-Eingabefilter bereinigt); ältere Rundmails sind reiner Text.
     * Die Platzhalter werden in beiden Fällen mit maskierten Werten ersetzt.
     *
     * @param array<string, string> $replace
     */
    private function body(string $message, array $replace): string
    {
        if (1 === preg_match('/<[a-z][^>]*>/i', $message)) {
            return strtr($message, array_map(htmlspecialchars(...), $replace));
        }

        return nl2br(htmlspecialchars(strtr($message, $replace)));
    }

    /**
     * @return array{sent: int, failed: int}
     */
    public function send(int $mailingId, int $notification, string $siteName, string $sentBy): array
    {
        $mailing = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_mailing WHERE id = ? AND sentAt = 0', [$mailingId]);

        if (false === $mailing || $notification <= 0) {
            return ['sent' => 0, 'failed' => 0];
        }

        // Atomar reservieren, damit Reload, Doppelklick oder Abbruch nie zu einem zweiten Versand führen
        // shortcut: ein abgebrochener Lauf wird nicht fortgesetzt (sentCount zeigt, wie weit er kam); bei Bedarf je Empfänger protokollieren
        $claimed = $this->db->executeStatement('UPDATE tl_tippspiel_mailing SET sentAt = ?, sentBy = ?, report = ? WHERE id = ? AND sentAt = 0', [$this->clock->now()->getTimestamp(), $sentBy, 'Versand nicht abgeschlossen.', $mailingId]);

        if (1 !== (int) $claimed) {
            return ['sent' => 0, 'failed' => 0];
        }

        $list = $this->recipients((string) $mailing['circle']);
        $sent = 0;
        $report = $list['skipped'] ? ["Übersprungen:\n".implode("\n", $list['skipped'])] : [];
        $errors = [];

        foreach ($list['recipients'] as $member) {
            $tokens = MemberTokens::create($member, (string) $member['email'], $siteName);
            $replace = ['##member_name##' => $tokens['member_name'], '##member_username##' => $tokens['member_username']];

            try {
                $receipts = $this->notifications->sendNotification(
                    $notification,
                    $tokens + [
                        'mailing_subject' => strtr((string) $mailing['subject'], $replace),
                        'mailing_body' => $this->body((string) $mailing['message'], $replace),
                    ],
                    'de',
                );

                if (0 === $receipts->count() || !$receipts->wereAllDelivered()) {
                    throw new \RuntimeException('nicht zugestellt');
                }

                ++$sent;
                $this->db->update('tl_tippspiel_mailing', ['sentCount' => $sent], ['id' => $mailingId]);
            } catch (\Throwable $e) {
                $errors[] = $member['username'].': '.$e->getMessage();
            }
        }

        if ($errors) {
            $report[] = "Fehler:\n".implode("\n", $errors);
        }

        $this->db->update(
            'tl_tippspiel_mailing',
            [
                'sentAt' => $this->clock->now()->getTimestamp(),
                'sentBy' => $sentBy,
                'sentCount' => $sent,
                'report' => implode("\n\n", $report),
            ],
            ['id' => $mailingId],
        );

        return ['sent' => $sent, 'failed' => \count($errors)];
    }
}
