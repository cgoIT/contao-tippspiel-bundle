<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Bonus;

use Cgoit\TippspielBundle\Bonus\BonusCopyService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class BonusCopyServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, leagueShortcut TEXT, yearStart INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, sorting INTEGER, title TEXT, type TEXT, answers INTEGER, active INTEGER, endsMatchday INTEGER, endsAt INTEGER, calcMatchday INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_tier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, points INTEGER, untilMatchday INTEGER, untilAt INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player TEXT)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        foreach ([[1, 'bl1', 2024], [2, 'bl1', 2025], [3, 'bl2', 2025], [4, 'bl1', 2026]] as [$id, $league, $year]) {
            $this->db->insert('tl_tippspiel_season', ['id' => $id, 'leagueShortcut' => $league, 'yearStart' => $year]);
        }

        // Vorsaison der Liga: Frage mit Spieltagsende und Staffeln (Spieltag und festes Datum)
        $this->db->insert('tl_tippspiel_bonus_question', ['pid' => 2, 'sorting' => 1, 'title' => 'Meister', 'type' => 'club', 'answers' => 1, 'active' => 1, 'endsMatchday' => 1, 'calcMatchday' => 34]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 1, 'points' => 30, 'untilMatchday' => 1]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 1, 'points' => 10, 'untilAt' => 1_700_000_000]);
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => 1, 'club' => 5, 'player' => '']);
    }

    public function testCopiesQuestionsAndTiersFromPreviousSeasonOfSameLeague(): void
    {
        $copier = new BonusCopyService($this->db, new MockClock('@1'));

        $this->assertSame(1, $copier->copyFromPrevious(4));

        $this->assertSame('Meister', $this->db->fetchOne('SELECT title FROM tl_tippspiel_bonus_question WHERE pid = 4'));
        $this->assertSame([30, 1, null], array_map(static fn ($v) => null === $v ? null : (int) $v, array_values($this->db->fetchAssociative('SELECT points, untilMatchday, untilAt FROM tl_tippspiel_bonus_tier WHERE pid = 2 AND untilMatchday IS NOT NULL'))));
        $this->assertGreaterThan(1_700_000_000 + 360 * 86400, (int) $this->db->fetchOne('SELECT untilAt FROM tl_tippspiel_bonus_tier WHERE pid = 2 AND untilAt IS NOT NULL'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_bonus_solution WHERE pid = 2'));
    }

    public function testNoDuplicateCopyAndNoSourceFound(): void
    {
        $copier = new BonusCopyService($this->db, new MockClock('@1'));

        $this->assertSame(0, $copier->copyFromPrevious(3));

        $copier->copyFromPrevious(4);
        $this->assertSame(-1, $copier->copyFromPrevious(4));
    }
}
