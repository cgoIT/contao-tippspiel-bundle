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
use Cgoit\TippspielBundle\Champion\MemberOverviewService;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class MemberOverviewServiceTest extends TestCase
{
    public function testListsActiveMembersWithStarsSinceAndSeasonCount(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, firstname TEXT, lastname TEXT, dateAdded INTEGER, disable TEXT)',
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, yearStart INTEGER, active INTEGER, champions BLOB)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY, member INTEGER, fixture INTEGER)',
            "INSERT INTO tl_member VALUES (1, 'anna', 'Anna', 'Alt', 1000, ''), (2, 'Bert', '', '', 2000, ''), (4, 'Passiv', '', '', 4000, ''), (3, 'Gesperrt', '', '', 3000, '1')",
            "INSERT INTO tl_tippspiel_season VALUES (1, 2024, 0, '".serialize(['2'])."'), (2, 2025, 0, NULL)",
            'INSERT INTO tl_tippspiel_fixture VALUES (10, 1), (11, 1), (20, 2)',
            'INSERT INTO tl_tippspiel_prediction VALUES (1, 1, 10), (2, 1, 11), (3, 1, 20), (4, 2, 10), (5, 3, 10)',
        ] as $sql) {
            $db->executeStatement($sql);
        }

        $rows = new MemberOverviewService($db, new ChampionService($db))->members(1);

        // alphabetisch ohne Beachtung der Schreibweise; gesperrte und in der Saison inaktive Mitglieder fehlen; mehrere Tipps je Saison zählen die Saison nur einmal
        // Mitglieder fehlen, mehrere Tipps je Saison zählen die Saison nur einmal
        $this->assertSame([[1, [], 2], [2, ['gold'], 1]], array_map(static fn (array $r): array => [$r['id'], $r['stars'], $r['seasons']], $rows));
        $this->assertSame(['Anna Alt', 1000], [$rows[0]['realName'], $rows[0]['since']]);
    }
}
