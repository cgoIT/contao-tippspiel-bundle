<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Cron;

use Cgoit\TippspielBundle\Squad\SquadImporter;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;

/**
 * Täglicher Abruf der Kader für aktive Saisons mit hinterlegter Quelle. Ist der Kader-Import in
 * System > Einstellungen > Tippspiel abgeschaltet, passiert nichts.
 */
#[AsCronJob('30 4 * * *')]
class SyncSquadsCron
{
    public function __construct(private readonly SquadImporter $importer)
    {
    }

    public function __invoke(): void
    {
        $this->importer->importActive();
    }
}
