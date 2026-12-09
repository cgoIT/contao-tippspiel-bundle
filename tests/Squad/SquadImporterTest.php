<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Squad;

use Cgoit\TippspielBundle\Squad\PlayerLinker;
use Cgoit\TippspielBundle\Squad\PlayerLookup;
use Cgoit\TippspielBundle\Squad\SquadImporter;
use Cgoit\TippspielBundle\Squad\SquadSettings;
use Cgoit\TippspielBundle\Squad\WikipediaClient;
use Cgoit\TippspielBundle\Squad\WikipediaSquadParser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SquadImporterTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            "CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, yearStart INTEGER DEFAULT 2026, active INTEGER, squadSource TEXT DEFAULT '', lastSquadAt INTEGER DEFAULT 0)",
            "CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, shortName TEXT DEFAULT '')",
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, homeClub INTEGER, awayClub INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, scorer TEXT, ownGoal INTEGER, scoringSide TEXT, scorerExternalId INTEGER DEFAULT 0)',
            "CREATE TABLE tl_tippspiel_player (id INTEGER PRIMARY KEY AUTOINCREMENT, tstamp INTEGER, firstname TEXT, lastname TEXT, name TEXT, birthdate TEXT DEFAULT '', identity TEXT, currentClub INTEGER DEFAULT 0)",
            "CREATE TABLE tl_tippspiel_player_source (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, externalId INTEGER, name TEXT DEFAULT '')",
            'CREATE TABLE tl_tippspiel_squad (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, club INTEGER, player INTEGER, number INTEGER, position TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, type TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, question INTEGER, player TEXT, playerId INTEGER DEFAULT 0)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'active' => 1, 'squadSource' => 'Kader 2026/27']);
        $this->db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'FC Alpha', 'shortName' => 'Alpha']);
        $this->db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'SV 07 Beta', 'shortName' => 'Beta']);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 1, 'pid' => 1, 'homeClub' => 1, 'awayClub' => 2]);
    }

    /**
     * 11 Vereine mit je 10 Spielern (110), damit die Plausibilitätsprüfung (mindestens 100 Spieler) erfüllt ist; nur zwei Vereine gibt es im System.
     */
    private function wikitext(): string
    {
        $text = '';

        foreach (['FC Alpha', 'Beta', 'U B', 'U C', 'U D', 'U E', 'U F', 'U G', 'U H', 'U I', 'U J'] as $c => $club) {
            $text .= "=== $club ===\n{| class=\"wikitable\"\n";

            for ($n = 1; $n <= 10; ++$n) {
                $text .= \sprintf("|-\n| %d || || {{PersonZelle|Vor%d|Nach%d_%d}} || Sturm || {{Alter|199%d|1|%d|2026|8|28}} || ||\n", $n, $n, $c, $n, $n % 10, $n);
            }

            $text .= "|}\n";
        }

        return $text;
    }

    private function importer(string $wikitext, bool $enabled = true): SquadImporter
    {
        $settings = $this->createStub(SquadSettings::class);
        $settings
            ->method('enabled')
            ->willReturn($enabled)
        ;

        $http = new MockHttpClient(static fn () => new MockResponse(json_encode(['parse' => ['wikitext' => $wikitext]], JSON_THROW_ON_ERROR)));

        return new SquadImporter($this->db, new WikipediaClient($http), new WikipediaSquadParser(), new PlayerLinker($this->db, new PlayerLookup($this->db)), $settings, new MockClock('@100'), new NullLogger());
    }

    public function testImportsSquadsMatchesClubsAndIsRepeatable(): void
    {
        $result = $this->importer($this->wikitext())->import(1);

        $this->assertSame(20, $result['players']);
        $this->assertSame(2, $result['clubs']);
        $this->assertCount(9, $result['unmatched']);
        $this->assertSame(10, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_squad WHERE club = 2'));
        $this->assertSame(10, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_player WHERE currentClub = 2'));

        // zweiter Lauf legt keine Spieler doppelt an
        $second = $this->importer($this->wikitext())->import(1);
        $this->assertSame(0, $second['created']);
        $this->assertSame(20, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_player'));
    }

    public function testLinksExistingNameAnswersAndGoalScorers(): void
    {
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 1, 'pid' => 1, 'type' => 'player']);
        $this->db->insert('tl_tippspiel_bonus_prediction', ['question' => 1, 'player' => 'vor1 nach0_1']);
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => 1, 'player' => 'Unbekannter']);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'V. Nach0_2', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 777]);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => ' Nach0_3, Vor3', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 778]);

        $result = $this->importer($this->wikitext())->import(1);

        $this->assertSame(1, $result['answers']);
        $this->assertSame(2, $result['goals']);
        $this->assertSame('Vor1 Nach0_1', $this->db->fetchOne('SELECT player FROM tl_tippspiel_bonus_prediction'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT playerId FROM tl_tippspiel_bonus_solution'));
        $this->assertSame('Vor2 Nach0_2', $this->db->fetchOne('SELECT p.name FROM tl_tippspiel_player p JOIN tl_tippspiel_player_source s ON s.pid = p.id WHERE s.externalId = 777'));
        $this->assertSame('Vor3 Nach0_3', $this->db->fetchOne('SELECT p.name FROM tl_tippspiel_player p JOIN tl_tippspiel_player_source s ON s.pid = p.id WHERE s.externalId = 778'));
    }

    public function testSecondSourceIdAndDifferentNameOrderAreLinkedToTheSamePlayer(): void
    {
        // Die Quelle führt dieselbe Person unter zwei Kennungen und unter einem längeren Namen
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'Vor4 Nach0_4', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 24256]);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'Vor4 Nach0_4 Ntusu', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 27266]);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'Nach0_5 Vor5', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 31]);

        // Spieler wechselte: laut Kader bei Beta, das Tor zählt aber für Alpha
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'Vor7 Nach1_7', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 33]);
        $this->db->insert('tl_tippspiel_goal', ['pid' => 1, 'scorer' => 'V.Nach0_6', 'ownGoal' => 0, 'scoringSide' => 'home', 'scorerExternalId' => 32]);

        $result = $this->importer($this->wikitext())->import(1);

        $this->assertSame(5, $result['goals']);
        $this->assertSame('Vor7 Nach1_7', $this->db->fetchOne('SELECT p.name FROM tl_tippspiel_player p JOIN tl_tippspiel_player_source s ON s.pid = p.id WHERE s.externalId = 33'));
        $this->assertSame(2, (int) $this->db->fetchOne("SELECT COUNT(*) FROM tl_tippspiel_player_source s JOIN tl_tippspiel_player p ON p.id = s.pid WHERE p.name = 'Vor4 Nach0_4'"));
        $this->assertSame('Vor5 Nach0_5', $this->db->fetchOne('SELECT p.name FROM tl_tippspiel_player p JOIN tl_tippspiel_player_source s ON s.pid = p.id WHERE s.externalId = 31'));
        $this->assertSame('Vor6 Nach0_6', $this->db->fetchOne('SELECT p.name FROM tl_tippspiel_player p JOIN tl_tippspiel_player_source s ON s.pid = p.id WHERE s.externalId = 32'));

        // zweiter Lauf ändert nichts
        $this->assertSame(0, $this->importer($this->wikitext())->import(1)['goals']);
    }

    public function testDisabledImportDoesNothingAndTooSmallPageKeepsSquad(): void
    {
        $this->assertSame([], $this->importer($this->wikitext(), false)->importActive());
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_player'));

        $this->importer($this->wikitext())->import(1);

        try {
            $this->importer("=== FC Alpha ===\n|-\n| 1 || || {{PersonZelle|A|B}} || Tor || ||\n")->import(1);
            $this->fail('Eine zu kleine Seite muss abgelehnt werden.');
        } catch (\RuntimeException) {
            $this->assertSame(20, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_squad'));
        }
    }
}
