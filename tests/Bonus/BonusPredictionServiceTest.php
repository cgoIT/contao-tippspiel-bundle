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

use Cgoit\TippspielBundle\Bonus\BonusPointsService;
use Cgoit\TippspielBundle\Bonus\BonusPredictionService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class BonusPredictionServiceTest extends TestCase
{
    private const int T0 = 1_800_000_000;

    private Connection $db;

    private MockClock $clock;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->clock = new MockClock('@'.self::T0);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, closingLeadMinutes INTEGER)',
            'CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, shortName TEXT DEFAULT "", displayName TEXT DEFAULT "")',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, homeClub INTEGER, awayClub INTEGER)',
            'CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, title TEXT, type TEXT, answers INTEGER, active INTEGER, endsMatchday INTEGER, endsAt INTEGER, calcMatchday INTEGER, sorting INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_player (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, firstname TEXT DEFAULT \'\', lastname TEXT DEFAULT \'\')',
            'CREATE TABLE tl_tippspiel_squad (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, club INTEGER, player INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_tier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, points INTEGER, untilMatchday INTEGER, untilAt INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, tstamp INTEGER, member INTEGER, question INTEGER, position INTEGER, club INTEGER, player TEXT, playerId INTEGER DEFAULT 0, submittedAt INTEGER)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'closingLeadMinutes' => 10]);
        $this->db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'Alpha']);
        $this->db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'Beta', 'shortName' => 'Be', 'displayName' => 'B-Stadt']);
        $this->db->insert('tl_tippspiel_club', ['id' => 3, 'name' => 'Gamma']);

        // Spieltag 1 beginnt in 2 h, Spieltag 2 in 2 Tagen
        $this->db->insert('tl_tippspiel_fixture', ['id' => 1, 'pid' => 1, 'matchday' => 1, 'kickoff' => self::T0 + 7200, 'homeClub' => 1, 'awayClub' => 2]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 2, 'pid' => 1, 'matchday' => 2, 'kickoff' => self::T0 + 172_800, 'homeClub' => 2, 'awayClub' => 3]);
        $this->db->insert('tl_member', ['id' => 7, 'username' => 'anna']);
        $this->db->insert('tl_member', ['id' => 8, 'username' => 'bernd']);

        // Absteiger: zwei Antworten, Ende nach dem letzten Spiel von Spieltag 1 (Anstoß + 2 h), wirksam ab Spieltag 1
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 1, 'pid' => 1, 'title' => 'Absteiger', 'type' => 'club', 'answers' => 2, 'active' => 1, 'endsMatchday' => 1, 'calcMatchday' => 1, 'sorting' => 1]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 1, 'points' => 20, 'untilMatchday' => 1]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 1, 'points' => 10, 'untilMatchday' => 2]);
    }

    private function service(): BonusPredictionService
    {
        return new BonusPredictionService($this->db, $this->clock, new BonusPointsService($this->db));
    }

    public function testSavesAndOnlyContentChangesUpdateTimestamp(): void
    {
        $this->assertSame(2, $this->service()->save(1, 7, [1 => [1 => '1', 2 => '2']])['saved']);

        $this->clock->sleep(60);
        $result = $this->service()->save(1, 7, [1 => [1 => '1', 2 => '3']]);

        $this->assertSame(1, $result['saved']);
        $this->assertSame([self::T0, self::T0 + 60], array_map(intval(...), $this->db->fetchFirstColumn('SELECT submittedAt FROM tl_tippspiel_bonus_prediction ORDER BY position')));
        $this->assertSame(20, $this->service()->questions(1, 7)[0]['worth']);
    }

    public function testInvalidDuplicateAndClosedAreRejected(): void
    {
        $this->assertSame([1 => 'invalid'], $this->service()->save(1, 7, [1 => [1 => '99']])['rejected']);
        $this->assertSame([1 => 'duplicate'], $this->service()->save(1, 7, [1 => [1 => '1', 2 => '1']])['rejected']);

        $this->clock->sleep(14_400 - 1);
        $this->assertTrue($this->service()->questions(1, 7)[0]['open'] ?? false);

        $this->clock->sleep(1);
        $this->assertSame([1 => 'closed'], $this->service()->save(1, 7, [1 => [1 => '1']])['rejected']);
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_bonus_prediction'));
    }

    public function testInputIsLockedAfterLastTierDeadlineEvenBeforeQuestionEnds(): void
    {
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 2, 'pid' => 1, 'title' => 'Meister', 'type' => 'club', 'answers' => 1, 'active' => 1, 'endsAt' => self::T0 + 1000, 'calcMatchday' => 1, 'sorting' => 2]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 2, 'points' => 30, 'untilAt' => self::T0 + 100]);
        $this->db->insert('tl_tippspiel_bonus_prediction', ['member' => 7, 'question' => 2, 'position' => 1, 'club' => 1, 'player' => '', 'submittedAt' => self::T0]);

        $question = $this->service()->questions(1, 7)[1];
        $this->assertTrue($question['open']);
        $this->assertSame(self::T0 + 100, $question['until']);
        $this->assertSame(30, $question['own'][1]['worth']);

        $this->clock->sleep(100);
        $question = $this->service()->questions(1, 7)[1];
        $this->assertFalse($question['open']);
        $this->assertSame([2 => 'closed'], $this->service()->save(1, 7, [2 => [1 => '2']])['rejected']);
        $this->assertSame(30, $question['own'][1]['worth']);
    }

    public function testOverviewReportsTipDeadlineSeparatelyFromQuestionEnd(): void
    {
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 2, 'pid' => 1, 'title' => 'Meister', 'type' => 'club', 'answers' => 1, 'active' => 1, 'endsAt' => self::T0 + 1000, 'calcMatchday' => 1, 'sorting' => 2]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 2, 'points' => 30, 'untilAt' => self::T0 + 100]);

        $question = $this->service()->overview(1, 7)['questions'][1];
        $this->assertSame(self::T0 + 100, $question['tipsUntil']);
        $this->assertTrue($question['tipsOpen']);

        $this->clock->sleep(100);
        $question = $this->service()->overview(1, 7)['questions'][1];
        $this->assertFalse($question['tipsOpen']);
        $this->assertFalse($question['visible']);
    }

    public function testEmptyAnswerWithdrawsAndOthersAreHiddenUntilQuestionEnded(): void
    {
        $this->service()->save(1, 7, [1 => [1 => '1', 2 => '']]);
        $this->service()->save(1, 8, [1 => [1 => '2']]);

        $question = $this->service()->overview(1, 7)['questions'][0];
        $this->assertFalse($question['visible']);
        $this->assertSame(['anna'], array_column($question['entries'], 'name'));
        $this->assertSame(['Alpha'], $question['entries'][0]['answers']);
        $this->assertSame(['Alpha'], $question['entries'][0]['shortAnswers'], 'ohne Kurznamen gilt der Name');

        $this->clock->sleep(14_400);
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => 1, 'club' => 1, 'player' => '']);

        $overview = $this->service()->overview(1, 7);

        $this->assertSame(['anna', 'bernd'], array_column($overview['questions'][0]['entries'], 'name'));
        $this->assertSame([['member' => 7, 'name' => 'anna', 'points' => 20], ['member' => 8, 'name' => 'bernd', 'points' => 0]], $overview['ranking']);
    }

    public function testPlayerQuestionWithSquadAcceptsOnlyPlayerIdsAndKeepsUnmatchedLegacyName(): void
    {
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 3, 'pid' => 1, 'title' => 'Torschützenkönig', 'type' => 'player', 'answers' => 2, 'active' => 1, 'endsMatchday' => 2, 'calcMatchday' => 1, 'sorting' => 3]);
        $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => 3, 'points' => 20, 'untilMatchday' => 2]);
        $this->db->insert('tl_tippspiel_player', ['id' => 5, 'name' => 'Harry Kane']);
        $this->db->insert('tl_tippspiel_squad', ['pid' => 1, 'club' => 1, 'player' => 5]);
        $this->db->insert('tl_tippspiel_bonus_prediction', ['member' => 7, 'question' => 3, 'position' => 2, 'club' => 0, 'player' => 'Alter Name', 'playerId' => 0, 'submittedAt' => self::T0]);

        $this->assertSame([1 => ['name' => 'Alpha', 'players' => [5 => 'Harry Kane']]], $this->service()->squad(1));

        // Name statt ID, unbekannte ID und ein neuer freier Name werden abgelehnt
        $this->assertSame([3 => 'invalid'], $this->service()->save(1, 7, [3 => [1 => 'Harry Kane']])['rejected']);
        $this->assertSame([3 => 'invalid'], $this->service()->save(1, 7, [3 => [1 => '99']])['rejected']);
        $this->assertSame([3 => 'invalid'], $this->service()->save(1, 7, [3 => [2 => 'Anderer Name']])['rejected']);

        // gültige ID wird mit Namen gespeichert, die bisherige Namensantwort bleibt unverändert zulässig
        $result = $this->service()->save(1, 7, [3 => [1 => '5', 2 => 'Alter Name']]);
        $this->assertSame([], $result['rejected']);
        $this->assertSame(1, $result['saved']);
        $this->assertSame('Harry Kane', $this->db->fetchOne('SELECT player FROM tl_tippspiel_bonus_prediction WHERE position = 1'));
        $this->assertSame(5, (int) $this->db->fetchOne('SELECT playerId FROM tl_tippspiel_bonus_prediction WHERE position = 1'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT playerId FROM tl_tippspiel_bonus_prediction WHERE position = 2'));
    }

    public function testMarkupAndInsertTagsInFreeTextAnswersAreRejected(): void
    {
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 2, 'pid' => 1, 'title' => 'Torschützenkönig', 'type' => 'player', 'answers' => 1, 'active' => 1, 'endsAt' => self::T0 + 1000, 'calcMatchday' => 1, 'sorting' => 2]);

        foreach (['<img src=x onerror=alert(1)>', '{{insert_content::42}}'] as $value) {
            $this->assertSame([2 => 'invalid'], $this->service()->save(1, 7, [2 => [1 => $value]])['rejected']);
        }

        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_bonus_prediction'));
    }
}
