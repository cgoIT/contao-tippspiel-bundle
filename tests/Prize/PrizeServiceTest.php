<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Prize;

use Cgoit\TippspielBundle\Bonus\BonusPointsService;
use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Prize\PrizeService;
use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class PrizeServiceTest extends TestCase
{
    private Connection $db;

    /**
     * @var array<string, mixed>
     */
    private array $season = ['id' => 1, 'active' => 1, 'scoringMode' => 'goal_deviation', 'maxPoints' => 10, 'pointsPerDeviation' => 1, 'minPoints' => 1, 'exactBonus' => 2, 'classicExactPoints' => 4, 'classicDifferencePoints' => 3, 'classicTendencyPoints' => 2, 'bonusActive' => 0, 'bonusPoints' => 10, 'bonusRequiredHits' => 9, 'bonusMinimumAccuracy' => 1, 'closingLeadMinutes' => 0, 'prizesActive' => 1, 'stakeAmount' => '20.00', 'prizeMode' => 'percentage', 'prizeMatchdayWin' => '0', 'prizeHighest' => '0', 'prizeHighestMode' => 'shared'];

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, closingLeadMinutes INTEGER)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, tippspielPaysStake INTEGER DEFAULT 1, disable TEXT DEFAULT NULL)',
            'CREATE TABLE tl_tippspiel_prize (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, place INTEGER, amount REAL)',
            'CREATE TABLE tl_tippspiel_stake (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, member INTEGER, paid INTEGER DEFAULT 0, paidAt INTEGER, note TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, active INTEGER, calcMatchday INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_bonus_tier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, points INTEGER, untilMatchday INTEGER, untilAt INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, member INTEGER, question INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0, submittedAt INTEGER)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        foreach ([[7, 'anna', 1], [8, 'bernd', 1], [9, 'clara', 1], [10, 'admin', 0]] as [$id, $name, $pays]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => $name, 'tippspielPaysStake' => $pays, 'disable' => '']);
        }

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'closingLeadMinutes' => 0]);

        $this->ranks(50, 30, 20);

        // zwei beendete Spieltage mit je einem Spiel 2:0; admin tippt immer exakt und gewinnt nichts
        foreach ([[1, 1], [2, 2]] as [$id, $matchday]) {
            $this->db->insert('tl_tippspiel_fixture', ['id' => $id, 'pid' => 1, 'matchday' => $matchday, 'kickoff' => $id, 'status' => 'finished', 'finalHome' => 2, 'finalAway' => 0]);
        }

        // Spieltag 1: anna exakt, bernd und clara knapp (1:0); Spieltag 2: bernd exakt, anna und clara knapp
        foreach ([[7, 1, 2, 0], [8, 1, 1, 0], [9, 1, 1, 0], [10, 1, 2, 0], [7, 2, 1, 0], [8, 2, 2, 0], [9, 2, 1, 0], [10, 2, 2, 0]] as [$member, $fixture, $home, $away]) {
            $this->db->insert('tl_tippspiel_prediction', ['member' => $member, 'fixture' => $fixture, 'goalsHome' => $home, 'goalsAway' => $away]);
        }
    }

    private function ranks(float ...$amounts): void
    {
        $this->db->executeStatement('DELETE FROM tl_tippspiel_prize');

        foreach (array_values($amounts) as $i => $amount) {
            $this->db->insert('tl_tippspiel_prize', ['pid' => 1, 'place' => $i + 1, 'amount' => $amount]);
        }
    }

    private function service(): PrizeService
    {
        $ranking = new SeasonRankingService($this->db, new LiveScoreProvider($this->db), new BonusPointsService($this->db));

        return new PrizeService($this->db, $ranking, new MatchdayWinnersService($this->db));
    }

    public function testPotComesFromPayingTippersOnly(): void
    {
        $data = $this->service()->distribution($this->season, 7);

        $this->assertSame([3, 60.0, []], [$data['payers'], $data['pot'], $data['errors']]);
    }

    public function testTiedPlacesShareTheirRanks(): void
    {
        // anna und bernd gleichauf auf Platz 1 (je 12 + 9): teilen 50 % + 30 % von 60 € = 24 € je; clara Platz 3 mit 20 % = 12 €
        $places = $this->service()->distribution($this->season, 7)['places'];

        $this->assertSame([1, 24.0, ['anna', 'bernd']], [$places[0]['place'], $places[0]['amount'], array_column($places[0]['members'], 'name')]);
        $this->assertSame([3, 12.0, ['clara']], [$places[1]['place'], $places[1]['amount'], array_column($places[1]['members'], 'name')]);
    }

    public function testExtrasComeOutOfThePotFirst(): void
    {
        // Spieltagspreis 5 € je Spieltag (2 Spieltage = 10 €), höchster Spieltag 5 €: für die Plätze bleiben 45 €
        $data = $this->service()->distribution(['prizeMatchdayWin' => '5', 'prizeHighest' => '5'] + $this->season, 7);

        $this->assertEqualsWithDelta(45.0, $data['rankPot'], PHP_FLOAT_EPSILON);
        $this->assertSame([['anna', 1, 5.0], ['bernd', 1, 5.0]], array_map(static fn (array $w): array => [$w['name'], $w['count'], $w['amount']], $data['matchdayWins']));
        $this->assertEqualsWithDelta(5.0, array_sum(array_column($data['highest'], 'amount')), PHP_FLOAT_EPSILON);
    }

    public function testImplausibleConfigurationGivesErrorsNotAmounts(): void
    {
        $this->ranks(50, 30);
        $this->assertSame(['percentage_sum'], $this->service()->distribution($this->season, 7)['errors']);

        $this->ranks(30, 20);
        $this->assertSame(['fixed_sum'], $this->service()->distribution(['prizeMode' => 'fixed'] + $this->season, 7)['errors']);

        $this->ranks(50, 30, 20);
        $this->assertSame(['pot_too_small'], $this->service()->distribution(['prizeHighest' => '100'] + $this->season, 7)['errors']);

        $this->ranks(30, 20, 10);
        $this->assertSame([], $this->service()->distribution(['prizeMode' => 'fixed'] + $this->season, 7)['errors']);
    }

    public function testPaymentsAndNotice(): void
    {
        $this->db->insert('tl_tippspiel_stake', ['pid' => 1, 'member' => 7, 'paid' => 1, 'paidAt' => 1, 'note' => '']);

        $this->db->insert('tl_tippspiel_stake', ['pid' => 1, 'member' => 8, 'paid' => 0, 'paidAt' => 0, 'note' => '']);

        $payments = $this->service()->payments($this->season);

        $this->assertSame([3, 1, 20.0, ['bernd', 'clara']], [$payments['due'], $payments['paid'], $payments['paidSum'], $payments['open']]);
        $this->assertFalse($this->service()->owes($this->season, 7));
        $this->assertTrue($this->service()->owes($this->season, 8));
        $this->assertFalse($this->service()->owes($this->season, 10), 'wer nicht zahlt, bekommt keinen Hinweis');
        $this->assertFalse($this->service()->owes(['prizesActive' => 0] + $this->season, 8));
    }

    public function testFinishedSeasonOnlyCountsItsStakeList(): void
    {
        $this->db->insert('tl_tippspiel_stake', ['pid' => 1, 'member' => 7, 'paid' => 1]);
        $this->db->insert('tl_tippspiel_stake', ['pid' => 1, 'member' => 8, 'paid' => 0]);

        $closed = ['active' => 0] + $this->season;

        $payments = $this->service()->payments($closed);

        $this->assertSame([2, 1], [$payments['due'], $payments['paid']], 'später dazugekommene Mitglieder zählen nicht');
        $this->assertFalse($this->service()->owes($closed, 8));
    }
}
