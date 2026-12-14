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

use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Ranking\MatchdayRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class MatchdayRankingServiceTest extends TestCase
{
    private const int KICKOFF = 1_800_000_000;

    private Connection $db;

    /**
     * @var array<string, mixed>
     */
    private array $season = [
        'id' => 1,
        'closingLeadMinutes' => 5,
        'scoringMode' => 'goal_deviation',
        'maxPoints' => 10,
        'pointsPerDeviation' => 1,
        'minPoints' => 1,
        'exactBonus' => 2,
        'classicExactPoints' => 4,
        'classicDifferencePoints' => 3,
        'classicTendencyPoints' => 2,
        'bonusActive' => 0,
        'bonusPoints' => 10,
        'bonusRequiredHits' => 9,
        'bonusMinimumAccuracy' => 1,
    ];

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, shortName TEXT, abbreviation TEXT, logo TEXT)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, homeClub INTEGER, awayClub INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, disable INTEGER DEFAULT 0, tippspielPending INTEGER DEFAULT 0)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'A']);
        $this->db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'B']);

        // Spiel 10 beendet 2:0, Spiel 11 noch nicht angestoßen
        $this->db->insert('tl_tippspiel_fixture', ['id' => 10, 'pid' => 1, 'matchday' => 1, 'kickoff' => self::KICKOFF - 7200, 'homeClub' => 1, 'awayClub' => 2, 'status' => 'finished', 'finalHome' => 2, 'finalAway' => 0]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 11, 'pid' => 1, 'matchday' => 1, 'kickoff' => self::KICKOFF + 7200, 'homeClub' => 2, 'awayClub' => 1, 'status' => 'scheduled']);

        foreach ([[7, 'anna'], [8, 'bernd'], [9, 'carla']] as [$id, $name]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => $name]);
        }

        $tips = [[7, 10, 2, 0], [7, 11, 1, 1], [8, 10, 1, 0], [8, 11, 0, 3], [9, 11, 0, 0]];

        foreach ($tips as [$member, $fixture, $home, $away]) {
            $this->db->insert('tl_tippspiel_prediction', ['member' => $member, 'fixture' => $fixture, 'goalsHome' => $home, 'goalsAway' => $away]);
        }
    }

    private function service(MockClock|null $clock = null): MatchdayRankingService
    {
        return new MatchdayRankingService($this->db, $clock ?? new MockClock('@'.self::KICKOFF), new LiveScoreProvider($this->db));
    }

    public function testRanksByPointsAndHidesOpenForeignTips(): void
    {
        $data = $this->service()->build($this->season, 1, 8);
        $rows = array_column($data['rows'], null, 'member');

        $this->assertSame([7, 8, 9], array_column($data['rows'], 'member'));
        $this->assertSame([12, 9], [$rows[7]['points'], $rows[8]['points']]);
        $this->assertSame([1, 2, null], [$rows[7]['place'], $rows[8]['place'], $rows[9]['place']]);

        // Spiel 10 ist angestoßen: Tipps sichtbar; Spiel 11 ist offen: nur eigene Tipps sichtbar
        $this->assertTrue($rows[7]['cells'][10]['visible']);
        $this->assertFalse($rows[7]['cells'][11]['visible']);
        $this->assertTrue($rows[8]['cells'][11]['visible']);
        $this->assertNull($rows[7]['cells'][11]['home']);
        $this->assertSame(12, $rows[7]['cells'][10]['points']);
    }

    public function testLiveFixtureCountsProvisionallyOnlyWhenRequested(): void
    {
        $this->db->update('tl_tippspiel_fixture', ['status' => 'live', 'kickoff' => self::KICKOFF - 60], ['id' => 11]);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 11, 'minute' => 5, 'scoreHome' => 1, 'scoreAway' => 1]);

        $plain = array_column($this->service()->build($this->season, 1, 8)['rows'], null, 'member');
        $this->assertNull($plain[7]['cells'][11]['points']);

        $data = $this->service()->build($this->season, 1, 8, true);
        $rows = array_column($data['rows'], null, 'member');

        $this->assertTrue($data['fixtures'][1]['isLive']);
        $this->assertSame([1, 1], [$data['fixtures'][1]['scoreHome'], $data['fixtures'][1]['scoreAway']]);
        $this->assertTrue($rows[7]['cells'][11]['exact']);
        $this->assertFalse($rows[8]['cells'][11]['exact']);
        $this->assertSame(12, $rows[7]['cells'][10]['points']);
    }

    public function testShowsTippersWithoutAnyTipOnlyWhenRequested(): void
    {
        $this->db->insert('tl_member', ['id' => 3, 'username' => 'dora']);
        $this->db->insert('tl_member', ['id' => 4, 'username' => 'gesperrt', 'disable' => 1]);
        $this->db->insert('tl_member', ['id' => 5, 'username' => 'wartend', 'tippspielPending' => 1]);

        $season = ['active' => 1] + $this->season;

        $this->assertSame([7, 8, 9], array_column($this->service()->build($season, 1, 8)['rows'], 'member'));

        $rows = array_column($this->service()->build($season, 1, 8, false, true)['rows'], null, 'member');

        $this->assertSame([7, 8, 3, 9], array_keys($rows));
        $this->assertSame(['dora', 0, null], [$rows[3]['name'], $rows[3]['points'], $rows[3]['place']]);
        $this->assertFalse($rows[3]['cells'][10]['hasTip']);

        // vergangene Saison: nur wer in ihr getippt hat
        $past = $this->service()->build(['active' => 0] + $this->season, 1, 8, false, true);
        $this->assertSame([7, 8, 9], array_column($past['rows'], 'member'));
    }

    public function testDefaultMatchday(): void
    {
        $this->assertSame(1, $this->service()->defaultMatchday(1));
        $this->assertSame(1, $this->service()->defaultMatchday(99));

        // der nächste Spieltag erscheint ab 0 Uhr des Tages mit dem ersten Anstoß
        $day = new \DateTimeImmutable(date('Y-m-d', self::KICKOFF));
        $this->db->insert('tl_tippspiel_fixture', ['id' => 20, 'pid' => 1, 'matchday' => 2, 'kickoff' => $day->modify('+7 days 20:30')->getTimestamp(), 'homeClub' => 1, 'awayClub' => 2, 'status' => 'scheduled']);

        foreach (['+6 days 23:59' => 1, '+7 days 00:00' => 2] as $time => $matchday) {
            $this->assertSame($matchday, $this->service(new MockClock($day->modify($time)))->defaultMatchday(1), $time);
        }
    }
}
