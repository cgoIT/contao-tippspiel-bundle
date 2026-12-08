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

class ConfirmationNotificationType extends AbstractTippspielNotificationType
{
    public const NAME = 'tippspiel_confirmation';

    public function getName(): string
    {
        return self::NAME;
    }

    protected function textTokens(): array
    {
        return ['tips', 'submitted_at'];
    }

    protected function htmlTokens(): array
    {
        return ['tips_html'];
    }
}
