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

/**
 * Platzhalter der Mitglieder-Mails (siehe AbstractMemberNotificationType).
 */
final class MemberTokens
{
    /**
     * @param array<string, mixed> $member username, firstname, lastname, email
     *
     * @return array<string, string>
     */
    public static function create(array $member, string $recipient, string $siteName): array
    {
        $fullName = trim($member['firstname'].' '.$member['lastname']);

        return [
            'recipient_email' => $recipient,
            'site_name' => $siteName,
            'member_username' => (string) $member['username'],
            'member_name' => '' !== (string) $member['firstname'] ? (string) $member['firstname'] : (string) $member['username'],
            'member_fullname' => '' !== $fullName ? $fullName : (string) $member['username'],
            'member_email' => (string) $member['email'],
        ];
    }
}
