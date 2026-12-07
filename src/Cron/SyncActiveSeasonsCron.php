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

use Cgoit\TippspielBundle\DataSource\SeasonImporter;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;

/**
 * Netzwerkfehler werden vom Importer protokolliert; der nächste Lauf holt alles nach.
 */
#[AsCronJob('*/5 * * * *')]
class SyncActiveSeasonsCron
{
    public function __construct(private readonly SeasonImporter $importer)
    {
    }

    public function __invoke(): void
    {
        $this->importer->importActive();
    }
}
