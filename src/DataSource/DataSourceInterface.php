<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\DataSource;

interface DataSourceInterface
{
    /**
     * Alle Spiele einer Saison mit Vereinen, Ergebnissen und Toren.
     *
     * @return list<SourceFixture>
     *
     * @throws DataSourceException
     */
    public function fetchFixtures(string $league, int $year): array;
}
