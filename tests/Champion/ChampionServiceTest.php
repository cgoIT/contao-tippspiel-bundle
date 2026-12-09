<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Champion;

use Cgoit\TippspielBundle\Champion\ChampionService;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class ChampionServiceTest extends TestCase
{
    public function testLatestClosedSeasonIsGoldAndEarlierOnesSilver(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, yearStart INTEGER, active INTEGER, champions BLOB)');

        foreach ([
            [2023, 0, serialize(['7'])],
            [2024, 0, serialize(['7', '9'])],
            [2025, 0, null],
            [2026, 1, serialize(['9'])],
        ] as [$year, $active, $champions]) {
            $db->insert('tl_tippspiel_season', ['yearStart' => $year, 'active' => $active, 'champions' => $champions]);
        }

        // 2025 hat keinen Meister und 2026 läuft noch: golden ist 2024
        $this->assertSame([7 => ['gold', 'silver'], 9 => ['gold']], new ChampionService($db)->stars());
    }

    public function testBrokenValueYieldsNoChampions(): void
    {
        $this->assertSame([], ChampionService::members('kaputt'));
        $this->assertSame([], ChampionService::members(null));
    }
}
