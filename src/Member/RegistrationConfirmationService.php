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
 * Nach dem Klick auf den Bestätigungslink: Contao hat das Konto aktiviert, hier wird es wieder gesperrt,
 * als „wartet auf Freischaltung" markiert und der Admin benachrichtigt.
 */
class RegistrationConfirmationService
{
    public function __construct(
        private readonly Connection $db,
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * @return 'notified'|'notified_no_mail'|'unknown'
     */
    public function confirm(int $memberId, string $adminAddress = '', string $siteName = ''): string
    {
        $member = $this->db->fetchAssociative('SELECT username, firstname, lastname, email FROM tl_member WHERE id = ?', [$memberId]);

        if (false === $member) {
            return 'unknown';
        }

        $this->db->update('tl_member', ['disable' => 1, 'tippspielPending' => 1, 'tstamp' => time()], ['id' => $memberId]);

        if ('' === $adminAddress) {
            return 'notified_no_mail';
        }

        try {
            $this->mailer->send(
                (new Email())
                    ->from(new Address($adminAddress, $siteName))
                    ->to($adminAddress)
                    ->subject(\sprintf('Neue Registrierung bei %s', $siteName))
                    ->text(\sprintf(
                        "Neue Registrierung (E-Mail-Adresse bestätigt), wartet auf Freischaltung im Backend unter Mitglieder:\n\nBenutzername: %s\nName: %s %s\nE-Mail: %s\n",
                        $member['username'],
                        $member['firstname'],
                        $member['lastname'],
                        $member['email'],
                    )),
            );
        } catch (\Throwable) {
            return 'notified_no_mail';
        }

        return 'notified';
    }
}
