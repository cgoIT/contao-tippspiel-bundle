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

use Cgoit\TippspielBundle\Bonus\BonusPointsService;
use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class SeasonRankingServiceTest extends TestCase
{
    private Connection $db;

    /**
     * @var array<string, mixed>
     */
    private array $season = [
        'id' => 1,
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
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT)',
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, closingLeadMinutes INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, active INTEGER, calcMatchday INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_bonus_tier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, points INTEGER, untilMatchday INTEGER, untilAt INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, question INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0, submittedAt INTEGER)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        // Spieltag 1: beendet 2:0; Spieltag 2: beendet 1:1 und ein laufendes Spiel mit Zwischenstand 1:0
        $this->db->insert('tl_tippspiel_fixture', ['id' => 1, 'pid' => 1, 'matchday' => 1, 'status' => 'finished', 'finalHome' => 2, 'finalAway' => 0]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 2, 'pid' => 1, 'matchday' => 2, 'status' => 'finished', 'finalHome' => 1, 'finalAway' => 1]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 3, 'pid' => 1, 'matchday' => 2, 'status' => 'live']);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 3, 'minute' => 10, 'scoreHome' => 1, 'scoreAway' => 0]);

        foreach ([[7, 'anna'], [8, 'bernd']] as [$id, $name]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => $name]);
        }

        // anna: Spieltag 1 exakt (12), Spieltag 2: Remis falsch (8) + live exakt (12); bernd: Spieltag 1 knapp (9), Spieltag 2 exakt 1:1 (12) + live falsch (0)
        foreach ([[7, 1, 2, 0], [7, 2, 2, 2], [7, 3, 1, 0], [8, 1, 1, 0], [8, 2, 1, 1], [8, 3, 0, 2]] as [$member, $fixture, $home, $away]) {
            $this->db->insert('tl_tippspiel_prediction', ['member' => $member, 'fixture' => $fixture, 'goalsHome' => $home, 'goalsAway' => $away]);
        }
    }

    private function service(): SeasonRankingService
    {
        return new SeasonRankingService($this->db, new LiveScoreProvider($this->db), new BonusPointsService($this->db));
    }

    public function testBonusQuestionCountsFromItsCalcMatchday(): void
    {
        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'closingLeadMinutes' => 0]);
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 1, 'pid' => 1, 'active' => 1, 'calcMatchday' => 2]);
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => 1, 'club' => 5, 'player' => '']);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 1, 'points' => 50, 'untilAt' => 1000]);
        $this->db->insert('tl_tippspiel_bonus_prediction', ['member' => 8, 'question' => 1, 'club' => 5, 'player' => '', 'submittedAt' => 10]);

        $rows = array_column($this->service()->build($this->season, 7)['rows'], null, 'name');

        // bernd 21 + 50 überholt anna (32); vor Spieltag 2 zählte die Frage noch nicht
        $this->assertSame([71, 1, 50], [$rows['bernd']['points'], $rows['bernd']['place'], $rows['bernd']['questions']]);
        $this->assertSame(2, $rows['bernd']['previousPlace']);
        $this->assertSame(12, array_column($this->service()->build($this->season, 7, 1)['rows'], null, 'name')['anna']['points']);
    }

    public function testRankingWithTrendLastMatchdayAndLivePart(): void
    {
        $data = $this->service()->build($this->season, 7);
        $rows = array_column($data['rows'], null, 'name');

        $this->assertSame(2, $data['lastMatchday']);
        $this->assertTrue($data['live']);

        // anna: 12 + 8 + 12 (live) = 32; bernd: 9 + 12 + 0 = 21
        $this->assertSame([32, 12, 1], [$rows['anna']['points'], $rows['anna']['live'], $rows['anna']['place']]);
        $this->assertSame([21, 2], [$rows['bernd']['points'], $rows['bernd']['place']]);

        // nach Spieltag 1 führte anna (12 gegen 9), jetzt wieder
        $this->assertSame(1, $rows['anna']['previousPlace']);
        $this->assertSame(0, $rows['anna']['trend']);

        // Punkte des letzten Spieltags inklusive Live-Anteil
        $this->assertSame(20, $rows['anna']['last']);
        $this->assertTrue($rows['anna']['own']);
    }

    public function testCutoffShowsStandingAfterMatchday(): void
    {
        $data = $this->service()->build($this->season, 7, 1);
        $rows = array_column($data['rows'], null, 'name');

        $this->assertFalse($data['live']);
        $this->assertSame([12, 9, 1], [$rows['anna']['points'], $rows['bernd']['points'], $rows['anna']['place']]);
        $this->assertNull($rows['anna']['previousPlace']);
        $this->assertSame([1, 2], $this->service()->ratedMatchdays(1));
    }
}
