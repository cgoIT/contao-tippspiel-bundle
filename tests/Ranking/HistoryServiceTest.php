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
use Cgoit\TippspielBundle\Ranking\HistoryService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class HistoryServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, title TEXT, leagueShortcut TEXT, yearStart INTEGER, active INTEGER, closingLeadMinutes INTEGER, scoringMode TEXT, maxPoints INTEGER, pointsPerDeviation INTEGER, minPoints INTEGER, exactBonus INTEGER, classicExactPoints INTEGER, classicDifferencePoints INTEGER, classicTendencyPoints INTEGER, bonusActive INTEGER, bonusPoints INTEGER, bonusRequiredHits INTEGER, bonusMinimumAccuracy INTEGER)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, active INTEGER, calcMatchday INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_bonus_tier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, points INTEGER, untilMatchday INTEGER, untilAt INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, question INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0, submittedAt INTEGER)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        foreach ([[7, 'anna'], [8, 'bernd'], [9, 'clara']] as [$id, $name]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => $name]);
        }

        $rules = ['scoringMode' => 'goal_deviation', 'maxPoints' => 10, 'pointsPerDeviation' => 1, 'minPoints' => 1, 'exactBonus' => 2, 'classicExactPoints' => 4, 'classicDifferencePoints' => 3, 'classicTendencyPoints' => 2, 'bonusActive' => 0, 'bonusPoints' => 10, 'bonusRequiredHits' => 9, 'bonusMinimumAccuracy' => 1, 'closingLeadMinutes' => 0];

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'title' => 'BL 2024/25', 'leagueShortcut' => 'bl1', 'yearStart' => 2024, 'active' => 0] + $rules);
        $this->db->insert('tl_tippspiel_season', ['id' => 2, 'title' => 'BL 2025/26', 'leagueShortcut' => 'bl1', 'yearStart' => 2025, 'active' => 1] + $rules);
        $this->db->insert('tl_tippspiel_season', ['id' => 3, 'title' => 'BL2 2025/26', 'leagueShortcut' => 'bl2', 'yearStart' => 2025, 'active' => 0] + $rules);

        // je Saison ein beendetes Spiel 2:0; Saison 1: anna exakt (12), bernd knapp (9); Saison 2: bernd exakt, anna knapp, clara nur dort; Saison 3 (andere Liga) zählt nicht
        foreach ([[1, 1, [7 => [2, 0], 8 => [1, 0]]], [2, 2, [8 => [2, 0], 7 => [1, 0], 9 => [2, 0]]], [3, 3, [9 => [2, 0]]]] as [$fixture, $season, $tips]) {
            $this->db->insert('tl_tippspiel_fixture', ['id' => $fixture, 'pid' => $season, 'matchday' => 1, 'kickoff' => 1, 'status' => 'finished', 'finalHome' => 2, 'finalAway' => 0]);

            foreach ($tips as $member => [$home, $away]) {
                $this->db->insert('tl_tippspiel_prediction', ['member' => $member, 'fixture' => $fixture, 'goalsHome' => $home, 'goalsAway' => $away]);
            }
        }
    }

    private function service(): HistoryService
    {
        return new HistoryService($this->db, new SeasonRankingService($this->db, new LiveScoreProvider($this->db), new BonusPointsService($this->db)));
    }

    public function testAllTimeSumsSeasonsOfTheLeagueOnly(): void
    {
        $rows = array_column($this->service()->allTime($this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = 2') ?: [], 7), null, 'name');

        // anna 12 + 9 = 21 (2 Saisons), bernd 9 + 12 = 21, clara 12 (nur Saison 2); alle Kriterien gleich: gemeinsamer Platz 1, dann Platz 3
        $this->assertSame([21, 2], [$rows['anna']['points'], $rows['anna']['seasons']]);
        $this->assertSame([12, 1], [$rows['clara']['points'], $rows['clara']['seasons']]);
        $this->assertSame(3, $rows['clara']['place']);
        $this->assertSame([9, 12, 12], [$rows['anna']['current'], $rows['bernd']['current'], $rows['clara']['current']]);
        $this->assertTrue($rows['anna']['own']);
        $this->assertSame([1, 1], [$rows['anna']['place'], $rows['bernd']['place']]);
    }

    public function testWinnersListsPodiumOfFinishedSeasonsNewestFirst(): void
    {
        $winners = $this->service()->winners($this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = 2') ?: [], 7);

        // die aktive Saison 2 und die andere Liga fehlen
        $this->assertSame(['BL 2024/25'], array_column(array_column($winners, 'season'), 'title'));
        $this->assertSame(['anna', 'bernd'], array_column($winners[0]['podium'], 'name'));
    }
}
