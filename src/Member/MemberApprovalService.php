<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Member;

use Doctrine\DBAL\Connection;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Schaltet ein selbst registriertes Mitglied frei: Konto aktivieren, Gruppe „Tipper" sicherstellen, Mail an das Mitglied.
 */
class MemberApprovalService
{
    public function __construct(
        private readonly Connection $db,
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * @return 'approved'|'approved_no_mail'|'not_pending'
     */
    public function approve(int $memberId, string $senderAddress = '', string $siteName = ''): string
    {
        $member = $this->db->fetchAssociative('SELECT id, username, email, `groups` FROM tl_member WHERE id = ? AND tippspielPending = 1', [$memberId]);

        if (false === $member) {
            return 'not_pending';
        }

        $update = ['disable' => 0, 'tippspielPending' => 0, 'tstamp' => time()];
        $groups = \is_string($member['groups']) && '' !== $member['groups'] ? @unserialize($member['groups'], ['allowed_classes' => false]) : [];

        if (!\is_array($groups) || [] === $groups) {
            $group = $this->db->fetchOne("SELECT id FROM tl_member_group WHERE name = 'Tipper' AND disable = 0");

            if (false !== $group) {
                $update['groups'] = serialize([(string) $group]);
            }
        }

        $this->db->update('tl_member', $update, ['id' => $memberId]);

        if ('' === (string) $member['email'] || '' === $senderAddress) {
            return 'approved_no_mail';
        }

        try {
            $this->mailer->send(
                (new Email())
                    ->from(new Address($senderAddress, $siteName))
                    ->to((string) $member['email'])
                    ->subject(\sprintf('Dein Konto bei %s ist freigeschaltet', $siteName))
                    ->text(\sprintf("Hallo %s,\n\ndein Konto bei %s wurde freigeschaltet. Du kannst dich ab sofort anmelden und tippen.\n", $member['username'], $siteName)),
            );
        } catch (\Throwable) {
            return 'approved_no_mail';
        }

        return 'approved';
    }
}
