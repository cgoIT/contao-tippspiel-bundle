<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Squad;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;

/**
 * Der Kader-Import ist standardmäßig an und lässt sich in System > Einstellungen > Tippspiel abschalten.
 */
class SquadSettings
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function enabled(): bool
    {
        $this->framework->initialize();

        return !(bool) Config::get('tippspielSquadDisabled');
    }
}
