<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\NotificationType;

use Terminal42\NotificationCenterBundle\NotificationType\NotificationTypeInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\EmailTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\Factory\TokenDefinitionFactoryInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;

/**
 * Mails rund um ein Mitglied (Registrierung, Freischaltung): Platzhalter für den Empfänger, das Mitglied und die Seite.
 */
abstract class AbstractMemberNotificationType implements NotificationTypeInterface
{
    public function __construct(protected readonly TokenDefinitionFactoryInterface $factory)
    {
    }

    public function getTokenDefinitions(): array
    {
        $name = $this->getName();
        $definitions = [$this->factory->create(EmailTokenDefinition::class, 'recipient_email', $name.'.recipient_email')];

        foreach (['site_name', 'member_username', 'member_name', 'member_fullname', 'member_email'] as $token) {
            $definitions[] = $this->factory->create(TextTokenDefinition::class, $token, $name.'.'.$token);
        }

        return $definitions;
    }
}
