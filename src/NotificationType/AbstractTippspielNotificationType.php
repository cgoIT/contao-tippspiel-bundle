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
use Terminal42\NotificationCenterBundle\Token\Definition\HtmlTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;

/**
 * Gemeinsame Platzhalter der Tippspiel-Mails; die Arten unterscheiden sich nur im Namen und in den Zusatzwerten.
 */
abstract class AbstractTippspielNotificationType implements NotificationTypeInterface
{
    public function __construct(private readonly TokenDefinitionFactoryInterface $factory)
    {
    }

    public function getTokenDefinitions(): array
    {
        $name = $this->getName();
        $definitions = [$this->factory->create(EmailTokenDefinition::class, 'recipient_email', $name.'.recipient_email')];

        foreach (['member_name', 'member_username', 'site_name', 'season', 'matchday', 'link_main', 'link_imprint', 'link_privacy', 'link_profile', ...$this->textTokens()] as $token) {
            $definitions[] = $this->factory->create(TextTokenDefinition::class, $token, $name.'.'.$token);
        }

        foreach ($this->htmlTokens() as $token) {
            $definitions[] = $this->factory->create(HtmlTokenDefinition::class, $token, $name.'.'.$token);
        }

        return $definitions;
    }

    /**
     * @return list<string>
     */
    abstract protected function textTokens(): array;

    /**
     * @return list<string>
     */
    abstract protected function htmlTokens(): array;
}
