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

use Terminal42\NotificationCenterBundle\Token\Definition\HtmlTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;

/**
 * Rundmail des Admins: Betreff und Text stammen aus dem Datensatz (tl_tippspiel_mailing).
 */
class MailingNotificationType extends AbstractMemberNotificationType
{
    public const NAME = 'tippspiel_mailing';

    public function getName(): string
    {
        return self::NAME;
    }

    public function getTokenDefinitions(): array
    {
        return [
            ...parent::getTokenDefinitions(),
            $this->factory->create(TextTokenDefinition::class, 'mailing_subject', self::NAME.'.mailing_subject'),
            $this->factory->create(HtmlTokenDefinition::class, 'mailing_body', self::NAME.'.mailing_body'),
        ];
    }
}
