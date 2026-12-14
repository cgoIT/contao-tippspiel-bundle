<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Prediction;

use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Prediction\PredictionWindow;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class PredictionServiceTest extends TestCase
{
    private const int KICKOFF = 1_800_000_000;

    private Connection $db;

    private MockClock $clock;

    /**
     * @var array<string, mixed>
     */
    private array $season = ['id' => 1, 'closingLeadMinutes' => 5];

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->clock = new MockClock('@'.(self::KICKOFF - 3600));

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY AUTOINCREMENT, yearStart INTEGER, active INTEGER, closingLeadMinutes INTEGER)',
            'CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, shortName TEXT, abbreviation TEXT, logo TEXT)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, homeClub INTEGER, awayClub INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)',
            'CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, tstamp INTEGER, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER, submittedAt INTEGER)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'yearStart' => 2026, 'active' => 1, 'closingLeadMinutes' => 5]);
        $this->db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'Heim']);
        $this->db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'Gast']);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 10, 'pid' => 1, 'matchday' => 1, 'kickoff' => self::KICKOFF, 'homeClub' => 1, 'awayClub' => 2, 'status' => 'scheduled']);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 11, 'pid' => 1, 'matchday' => 1, 'kickoff' => self::KICKOFF + 7200, 'homeClub' => 2, 'awayClub' => 1, 'status' => 'scheduled']);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 20, 'pid' => 2, 'matchday' => 1, 'kickoff' => self::KICKOFF, 'homeClub' => 1, 'awayClub' => 2, 'status' => 'scheduled']);
    }

    private function service(): PredictionService
    {
        return new PredictionService($this->db, $this->clock);
    }

    public function testWindowClosesBeforeKickoff(): void
    {
        $window = new PredictionWindow(5);

        $this->assertSame(self::KICKOFF - 300, $window->closesAt(self::KICKOFF));
        $this->assertTrue($window->isOpen(self::KICKOFF, new \DateTimeImmutable('@'.(self::KICKOFF - 301))));
        $this->assertFalse($window->isOpen(self::KICKOFF, new \DateTimeImmutable('@'.(self::KICKOFF - 300))));
        $this->assertFalse($window->isOpen(self::KICKOFF, new \DateTimeImmutable('@'.(self::KICKOFF + 1))));
    }

    public function testSavesNewPrediction(): void
    {
        $result = $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $this->assertSame(1, $result->saved);
        $this->assertSame([], $result->rejected);

        $row = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_prediction');
        $this->assertSame([7, 10, 2, 1, self::KICKOFF - 3600], [(int) $row['member'], (int) $row['fixture'], (int) $row['goalsHome'], (int) $row['goalsAway'], (int) $row['submittedAt']]);
    }

    public function testChangingOpenPredictionUpdatesTimestamp(): void
    {
        $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $this->clock->sleep(60);

        $this->service()->save($this->season, 7, [10 => ['home' => '3', 'away' => '1']]);

        $this->assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_prediction'));

        $row = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_prediction');
        $this->assertSame([3, self::KICKOFF - 3540], [(int) $row['goalsHome'], (int) $row['submittedAt']]);
    }

    public function testUnchangedPredictionKeepsTimestamp(): void
    {
        $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $this->clock->sleep(60);
        $result = $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $this->assertSame(0, $result->saved);
        $this->assertSame(self::KICKOFF - 3600, (int) $this->db->fetchOne('SELECT submittedAt FROM tl_tippspiel_prediction'));
    }

    public function testClosedFixtureIsRejectedOnServer(): void
    {
        $this->clock->sleep(3600 - 299);

        $result = $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1'], 11 => ['home' => '0', 'away' => '0']]);

        $this->assertSame(1, $result->saved);
        $this->assertSame([10 => 'closed'], $result->rejected);
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_prediction WHERE fixture = 10'));
    }

    public function testClosedPredictionCannotBeChangedOrDeleted(): void
    {
        $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $this->clock->sleep(3600);

        $changed = $this->service()->save($this->season, 7, [10 => ['home' => '5', 'away' => '5']]);
        $deleted = $this->service()->save($this->season, 7, [10 => ['home' => '', 'away' => '']]);

        $this->assertSame([10 => 'closed'], $changed->rejected);
        $this->assertSame(0, $deleted->deleted);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT goalsHome FROM tl_tippspiel_prediction'));
    }

    public function testEmptyFieldsWithdrawOpenPrediction(): void
    {
        $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);

        $result = $this->service()->save($this->season, 7, [10 => ['home' => '', 'away' => '']]);

        $this->assertSame(1, $result->deleted);
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_prediction'));
    }

    public function testRejectsInvalidInput(): void
    {
        $result = $this->service()->save(
            $this->season,
            7,
            [
                10 => ['home' => '2', 'away' => ''],
                11 => ['home' => '-1', 'away' => 'x'],
                20 => ['home' => '1', 'away' => '1'],
                99 => ['home' => '1', 'away' => '1'],
            ],
        );

        $this->assertSame(0, $result->saved);
        $this->assertSame([10 => 'incomplete', 11 => 'invalid', 20 => 'invalid', 99 => 'invalid'], $result->rejected);
    }

    public function testMembersDoNotSeeOrOverwriteEachOther(): void
    {
        $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']]);
        $this->service()->save($this->season, 8, [10 => ['home' => '0', 'away' => '0']]);

        $rows = $this->service()->fixtures($this->season, 1, 7);

        $this->assertSame([2, 1], [(int) $rows[0]['tipHome'], (int) $rows[0]['tipAway']]);
        $this->assertNull($rows[1]['tipHome']);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_prediction'));
    }

    public function testCurrentMatchdayIsNextUnstartedOrLast(): void
    {
        $this->assertSame(1, $this->service()->currentMatchday(1));

        $this->clock->sleep(100_000);
        $this->assertSame(1, $this->service()->currentMatchday(1));
        $this->assertSame([1], $this->service()->matchdays(1));
    }

    public function testScheduleMatchdayStaysUntilEndOfTheFollowingDay(): void
    {
        $this->db->insert('tl_tippspiel_fixture', ['id' => 30, 'pid' => 1, 'matchday' => 2, 'kickoff' => $this->at('+7 days 18:00'), 'homeClub' => 1, 'awayClub' => 2, 'status' => 'scheduled']);

        foreach (['-1 day 12:00' => 1, '12:00' => 1, '+1 day 23:59' => 1, '+2 days 00:00' => 2] as $time => $matchday) {
            $this->clock->modify('@'.$this->at($time));
            $this->assertSame($matchday, $this->service()->scheduleMatchday(1), $time);
        }

        // steht heute schon der nächste Spieltag an, hat er Vorrang
        $this->db->update('tl_tippspiel_fixture', ['kickoff' => $this->at('+1 day 18:00')], ['id' => 30]);
        $this->clock->modify('@'.$this->at('+1 day 00:00'));
        $this->assertSame(2, $this->service()->scheduleMatchday(1));
    }

    /**
     * Zeitpunkt relativ zum Tag des ersten Anstoßes, in der eingestellten Zeitzone.
     */
    private function at(string $modifier): int
    {
        return new \DateTimeImmutable(date('Y-m-d', self::KICKOFF))->modify($modifier)->getTimestamp();
    }

    public function testSeasonFallsBackToActive(): void
    {
        $this->assertSame(1, (int) $this->service()->season()['id']);
        $this->assertFalse($this->service()->season(99));
    }

    public function testFinishedFixtureWithFutureKickoffTakesNoPrediction(): void
    {
        $this->db->update('tl_tippspiel_fixture', ['status' => 'finished'], ['id' => 10]);

        $this->assertSame([10 => 'closed'], $this->service()->save($this->season, 7, [10 => ['home' => '2', 'away' => '1']])->rejected);
    }
}
