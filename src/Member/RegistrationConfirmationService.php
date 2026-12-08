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
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Nach dem Klick auf den Bestätigungslink: Contao hat das Konto aktiviert, hier wird es wieder gesperrt,
 * als „wartet auf Freischaltung" markiert und der Admin benachrichtigt.
 */
class RegistrationConfirmationService
{
    public function __construct(
        private readonly Connection $db,
        private readonly NotificationCenter $notifications,
    ) {
    }

    /**
     * @return 'notified'|'notified_no_mail'|'unknown'
     */
    public function confirm(int $memberId, int $notification = 0, string $adminAddress = '', string $siteName = ''): string
    {
        $member = $this->db->fetchAssociative('SELECT username, firstname, lastname, email FROM tl_member WHERE id = ?', [$memberId]);

        if (false === $member) {
            return 'unknown';
        }

        $this->db->update('tl_member', ['disable' => 1, 'tippspielPending' => 1, 'tstamp' => time()], ['id' => $memberId]);

        if ('' === $adminAddress || $notification <= 0) {
            return 'notified_no_mail';
        }

        try {
            $receipts = $this->notifications->sendNotification($notification, MemberTokens::create($member, $adminAddress, $siteName), 'de');
        } catch (\Throwable) {
            return 'notified_no_mail';
        }

        return $receipts->count() > 0 && $receipts->wereAllDelivered() ? 'notified' : 'notified_no_mail';
    }
}
