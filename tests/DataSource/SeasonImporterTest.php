<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\DataSource;

use Cgoit\TippspielBundle\DataSource\DataSourceException;
use Cgoit\TippspielBundle\DataSource\DataSourceInterface;
use Cgoit\TippspielBundle\DataSource\SeasonImporter;
use Cgoit\TippspielBundle\DataSource\SourceClub;
use Cgoit\TippspielBundle\DataSource\SourceFixture;
use Cgoit\TippspielBundle\DataSource\SourceGoal;
use Cgoit\TippspielBundle\Fixture\FixtureStatusResolver;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;

final class SeasonImporterTest extends TestCase
{
    private Connection $db;

    /**
     * @var list<SourceFixture>
     */
    private array $source = [];

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY AUTOINCREMENT, leagueShortcut TEXT, yearStart INTEGER, active INTEGER, lastSyncAt INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY AUTOINCREMENT, tstamp INTEGER, name TEXT, shortName TEXT, abbreviation TEXT DEFAULT "", logoUrl TEXT, logo TEXT DEFAULT "", externalId INTEGER)',
            'CREATE TABLE tl_tippspiel_season_club (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, club INTEGER)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, matchday INTEGER, kickoff INTEGER, homeClub INTEGER, awayClub INTEGER, status TEXT, halftimeHome INTEGER, halftimeAway INTEGER, finalHome INTEGER, finalAway INTEGER, externalId INTEGER, manual INTEGER DEFAULT 0, sourceResult TEXT DEFAULT \'\')',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER, scorer TEXT, scoringSide TEXT, penalty INTEGER, ownGoal INTEGER, overtime INTEGER, externalId INTEGER, scorerExternalId INTEGER DEFAULT 0)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_season', ['leagueShortcut' => 'bl1', 'yearStart' => 2026, 'active' => 1]);
        $this->db->insert('tl_tippspiel_season', ['leagueShortcut' => '', 'yearStart' => 2026, 'active' => 1]);

        $bayern = new SourceClub(40, 'FC Bayern München', 'Bayern', 'https://example.test/40.svg');
        $leipzig = new SourceClub(1635, 'RB Leipzig', 'Leipzig', '');
        $goal = new SourceGoal(10, 12, 1, 0, 'A. Spieler', 'home', false, false, false);

        $this->source = [
            new SourceFixture(1001, 1, new \DateTimeImmutable('2026-08-22 18:30:00 UTC'), $bayern, $leipzig, true, new Scoreline(1, 0), new Scoreline(1, 0), [$goal]),
            new SourceFixture(1002, 1, new \DateTimeImmutable('2026-08-23 13:30:00 UTC'), $leipzig, $bayern, false, null, null, []),
        ];
    }

    private function importer(): SeasonImporter
    {
        $source = $this->source;

        $dataSource = new readonly class($source) implements DataSourceInterface {
            /**
             * @param list<SourceFixture> $fixtures
             */
            public function __construct(private array $fixtures)
            {
            }

            public function fetchFixtures(string $league, int $year): array
            {
                return $this->fixtures;
            }
        };

        return new SeasonImporter($this->db, $dataSource, new FixtureStatusResolver(), new MockClock('2026-09-01 12:00:00 UTC'), new NullLogger());
    }

    public function testFirstImportCreatesEverything(): void
    {
        $report = $this->importer()->import(1);

        $this->assertSame(2, $report->clubsCreated);
        $this->assertSame(2, $report->seasonClubsAdded);
        $this->assertSame(2, $report->fixturesCreated);
        $this->assertSame(1, $report->goalsWritten);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_season_club WHERE pid = 1'));
        $this->assertSame('finished', $this->db->fetchOne('SELECT status FROM tl_tippspiel_fixture WHERE externalId = 1001'));
        $this->assertSame('scheduled', $this->db->fetchOne('SELECT status FROM tl_tippspiel_fixture WHERE externalId = 1002'));
        $this->assertNull($this->db->fetchOne('SELECT finalHome FROM tl_tippspiel_fixture WHERE externalId = 1002'));
    }

    public function testSecondImportChangesNothing(): void
    {
        $this->importer()->import(1);

        $report = $this->importer()->import(1);

        $this->assertFalse($report->hasChanges());
        $this->assertSame(2, $report->fixturesUnchanged);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_fixture'));
    }

    public function testChangedKickoffAndResultAreUpdated(): void
    {
        $this->importer()->import(1);

        $moved = $this->source[1];
        $this->source[1] = new SourceFixture($moved->id, 2, $moved->kickoff->modify('+1 day'), $moved->home, $moved->away, true, new Scoreline(0, 0), new Scoreline(2, 2), []);
        $report = $this->importer()->import(1);

        $this->assertSame(1, $report->fixturesUpdated);
        $this->assertSame(1, $report->fixturesUnchanged);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT matchday FROM tl_tippspiel_fixture WHERE externalId = 1002'));
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT finalAway FROM tl_tippspiel_fixture WHERE externalId = 1002'));
    }

    public function testManualCorrectionSurvivesImportAndIsRestoredOnRevoke(): void
    {
        $this->importer()->import(1);

        // Admin korrigiert 1:0 zu 3:0; die Datenquelle meldet weiterhin 1:0
        $this->db->update('tl_tippspiel_fixture', ['finalHome' => 3, 'manual' => 1], ['externalId' => 1001]);

        $report = $this->importer()->import(1);

        $this->assertSame(3, (int) $this->db->fetchOne('SELECT finalHome FROM tl_tippspiel_fixture WHERE externalId = 1001'));
        $this->assertSame('1:0 (HZ 1:0), finished', $this->db->fetchOne('SELECT sourceResult FROM tl_tippspiel_fixture WHERE externalId = 1001'));
        $this->assertSame(1, $report->fixturesDeviatingFromManual);

        // gleicher Abgleich noch einmal: weiter nichts überschrieben, Abweichung nicht erneut gemeldet
        $this->assertSame(0, $this->importer()->import(1)->fixturesDeviatingFromManual);

        $this->db->update('tl_tippspiel_fixture', ['manual' => 0, 'sourceResult' => ''], ['externalId' => 1001]);

        $this->importer()->import(1);

        $this->assertSame(1, (int) $this->db->fetchOne('SELECT finalHome FROM tl_tippspiel_fixture WHERE externalId = 1001'));
    }

    public function testDryRunWritesNothing(): void
    {
        $report = $this->importer()->import(1, true);

        $this->assertSame(2, $report->fixturesCreated);
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_fixture'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_club'));
    }

    public function testManualFixturesAndMissingFixturesStayUntouched(): void
    {
        $this->importer()->import(1);

        $this->db->insert('tl_tippspiel_fixture', ['pid' => 1, 'matchday' => 9, 'status' => 'scheduled']);

        $this->source = [$this->source[0]];
        $report = $this->importer()->import(1);

        $this->assertSame(1, $report->fixturesMissingInSource);
        $this->assertSame(3, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_fixture'));
    }

    public function testChangedGoalsAreRewritten(): void
    {
        $this->importer()->import(1);

        $first = $this->source[0];

        $this->source[0] = new SourceFixture(
            $first->id,
            1,
            $first->kickoff,
            $first->home,
            $first->away,
            true,
            $first->halftime,
            $first->final,
            [
                new SourceGoal(10, 12, 1, 0, 'A. Spieler', 'home', false, false, false),
                new SourceGoal(11, null, 1, 1, 'Eigentor', 'away', false, true, false),
            ],
        );

        $report = $this->importer()->import(1);

        $this->assertSame(2, $report->goalsWritten);
        $this->assertSame(2, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_goal'));
        $this->assertNull($this->db->fetchOne('SELECT minute FROM tl_tippspiel_goal WHERE externalId = 11'));
    }

    public function testSeasonWithoutLeagueShortcutIsRejected(): void
    {
        $this->expectException(DataSourceException::class);

        $this->importer()->import(2);
    }

    public function testImportActiveSkipsSeasonsWithoutLeagueShortcut(): void
    {
        $results = $this->importer()->importActive();

        $this->assertSame([1], array_keys($results));
    }
}
