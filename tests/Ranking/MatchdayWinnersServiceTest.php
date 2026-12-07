<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Ranking;

use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

class MatchdayWinnersServiceTest extends TestCase
{
    private Connection $db;

    /**
     * @var array<string, mixed>
     */
    private array $season = ['id' => 1, 'scoringMode' => 'goal_deviation', 'maxPoints' => 10, 'pointsPerDeviation' => 1, 'minPoints' => 1, 'exactBonus' => 2, 'classicExactPoints' => 4, 'classicDifferencePoints' => 3, 'classicTendencyPoints' => 2, 'bonusActive' => 0, 'bonusPoints' => 10, 'bonusRequiredHits' => 9, 'bonusMinimumAccuracy' => 1];

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        foreach ([[7, 'anna'], [8, 'bernd']] as [$id, $name]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => $name]);
        }

        // Spieltag 1 und 2 beendet (2:0), Spieltag 3 noch offen
        foreach ([[1, 1, 'finished'], [2, 2, 'finished'], [3, 3, 'scheduled']] as [$id, $matchday, $status]) {
            $this->db->insert('tl_tippspiel_fixture', ['id' => $id, 'pid' => 1, 'matchday' => $matchday, 'status' => $status, 'finalHome' => 'finished' === $status ? 2 : null, 'finalAway' => 'finished' === $status ? 0 : null]);
        }

        // Spieltag 1: anna exakt, bernd knapp; Spieltag 2: beide exakt (gemeinsamer Sieg); Spieltag 3: offen
        foreach ([[7, 1, 2, 0], [8, 1, 1, 0], [7, 2, 2, 0], [8, 2, 2, 0], [7, 3, 0, 0]] as [$member, $fixture, $home, $away]) {
            $this->db->insert('tl_tippspiel_prediction', ['member' => $member, 'fixture' => $fixture, 'goalsHome' => $home, 'goalsAway' => $away]);
        }
    }

    public function testWinnersPerCompletedMatchdayWithSharedWins(): void
    {
        $data = (new MatchdayWinnersService($this->db))->build($this->season);

        $this->assertSame([1, 2], array_column($data['matchdays'], 'matchday'));
        $this->assertSame(['anna'], array_column($data['matchdays'][0]['winners'], 'name'));
        $this->assertSame(['anna', 'bernd'], array_column($data['matchdays'][1]['winners'], 'name'));
        $this->assertSame([['anna', 2], ['bernd', 1]], array_map(static fn (array $w): array => [$w['name'], $w['count']], $data['wins']));
    }

    public function testHighestMatchdayWinListsAllTiedEntries(): void
    {
        $highest = (new MatchdayWinnersService($this->db))->build($this->season)['highest'];

        $this->assertSame(12, $highest['points']);
        $this->assertSame([[1, 'anna'], [2, 'anna'], [2, 'bernd']], array_map(static fn (array $e): array => [$e['matchday'], $e['name']], $highest['entries']));
    }

    public function testLatestIsTheLastCompletedMatchday(): void
    {
        $latest = (new MatchdayWinnersService($this->db))->latest($this->season);

        $this->assertSame([2, 12], [$latest['matchday'] ?? null, $latest['points'] ?? null]);
        $this->assertNull((new MatchdayWinnersService($this->db))->latest(['id' => 99] + $this->season));
    }
}
