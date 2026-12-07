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

use Cgoit\TippspielBundle\Bonus\TopScorerService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

class TopScorerServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, yearStart INTEGER)',
            'CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER)',
            'CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, scorer TEXT, ownGoal INTEGER)',
            'CREATE TABLE tl_tippspiel_bonus_question (id INTEGER PRIMARY KEY, pid INTEGER, type TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_solution (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, club INTEGER, player TEXT)',
            'CREATE TABLE tl_tippspiel_bonus_prediction (id INTEGER PRIMARY KEY AUTOINCREMENT, question INTEGER, player TEXT)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'yearStart' => 2025]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 1, 'pid' => 1]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 2, 'pid' => 1]);

        // Kane und Undav punktgleich vorn (je 2), Díaz hat 1 Tor und ein Eigentor
        foreach ([[1, 'H. Kane', 0], [2, 'H. Kane', 0], [1, 'D. Undav', 0], [2, 'D. Undav', 0], [1, 'Luis Díaz', 0], [2, 'Luis Díaz', 1], [2, 'Luis Díaz', 1]] as [$fixture, $scorer, $own]) {
            $this->db->insert('tl_tippspiel_goal', ['pid' => $fixture, 'scorer' => $scorer, 'ownGoal' => $own]);
        }

        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 1, 'pid' => 1, 'type' => 'player']);
        $this->db->insert('tl_tippspiel_bonus_question', ['id' => 2, 'pid' => 1, 'type' => 'club']);

        foreach (['Harry Kane', 'Kane', 'Deniz Undav', 'Luis Díaz', 'Harry Brook'] as $tip) {
            $this->db->insert('tl_tippspiel_bonus_prediction', ['question' => 1, 'player' => $tip]);
        }
    }

    private function service(): TopScorerService
    {
        return new TopScorerService($this->db, new MockClock('@1'));
    }

    public function testTopScorersIncludeTiesAndIgnoreOwnGoals(): void
    {
        $this->assertSame(['D. Undav' => 2, 'H. Kane' => 2], $this->sorted($this->service()->topScorers(1)));
        $this->assertSame([], $this->service()->topScorers(99));
    }

    public function testApplyAddsKingsAndMatchesSpellingsBySurnameAndInitial(): void
    {
        $result = $this->service()->apply(1);

        $this->assertSame(['D. Undav', 'H. Kane'], $this->sorted($result['added']));
        $this->assertSame(['Harry Kane', 'Kane', 'Deniz Undav'], $result['aliases']);
        $this->assertSame(['Luis Díaz', 'Harry Brook'], $result['unmatched']);

        // zweiter Lauf ändert nichts
        $this->assertSame([[], [], ['Luis Díaz', 'Harry Brook']], array_values($this->service()->apply(1)));
        $this->assertNull($this->service()->apply(2));
    }

    public function testSuggestionsListScorersWithoutOwnGoalsAlphabetically(): void
    {
        $this->assertSame(['D. Undav', 'H. Kane', 'Luis Díaz'], $this->service()->suggestions());
    }

    /**
     * @param array<mixed> $values
     *
     * @return array<mixed>
     */
    private function sorted(array $values): array
    {
        array_is_list($values) ? sort($values) : ksort($values);

        return $values;
    }
}
