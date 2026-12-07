<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\League;

use Cgoit\TippspielBundle\League\LeagueTable;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use PHPUnit\Framework\TestCase;

class LeagueTableTest extends TestCase
{
    public function testCountsPointsGoalsAndSortsByPointsDifferenceGoals(): void
    {
        $rows = (new LeagueTable())->build(
            [1, 2, 3, 4],
            [
                [1, 2, new Scoreline(2, 0)],
                [3, 4, new Scoreline(1, 1)],
                [4, 1, new Scoreline(0, 0)],
            ],
            [],
        );

        $byClub = array_column(array_map(static fn ($r): array => [$r->clubId, $r], $rows), 1, 0);

        $this->assertSame([1, 4, 3, 2], array_map(static fn ($r): int => $r->clubId, $rows));
        $this->assertSame([2, 1, 1, 0, 2, 0, 4], [$byClub[1]->played, $byClub[1]->won, $byClub[1]->drawn, $byClub[1]->lost, $byClub[1]->goalsFor, $byClub[1]->goalsAgainst, $byClub[1]->points]);

        // Club 4 und 3 haben je 2 bzw. 1 Punkt(e); 4 hat zwei Remis, 3 nur eins
        $this->assertSame([2, 2], [$byClub[4]->points, $byClub[4]->played]);
        $this->assertSame([1, 2, 3, 4], array_map(static fn ($r): int => $r->place, $rows));
    }

    public function testGoalDifferenceThenGoalsDecideBeforeSharedPlace(): void
    {
        $rows = (new LeagueTable())->build(
            [1, 2, 3, 4],
            [
                [1, 3, new Scoreline(3, 1)],
                [2, 4, new Scoreline(2, 0)],
            ],
            [],
        );

        // 1 und 2 haben 3 Punkte und +2; 1 hat mehr Tore. 3 und 4 haben 0 Punkte, -2, 1 bzw. 0 Tore
        $this->assertSame([1, 2, 3, 4], array_map(static fn ($r): int => $r->clubId, $rows));
        $this->assertSame([1, 2, 3, 4], array_map(static fn ($r): int => $r->place, $rows));
    }

    public function testCompleteTieSharesPlace(): void
    {
        $rows = (new LeagueTable())->build([1, 2], [[1, 2, new Scoreline(1, 1)]], []);

        $this->assertSame([1, 1], array_map(static fn ($r): int => $r->place, $rows));
    }

    public function testAdjustmentChangesPointsAndOrder(): void
    {
        $rows = (new LeagueTable())->build([1, 2], [[1, 2, new Scoreline(1, 0)]], [1 => -4]);

        $this->assertSame([2, 1], array_map(static fn ($r): int => $r->clubId, $rows));
        $this->assertSame([-1, -4], [$rows[1]->points, $rows[1]->adjustment]);
    }

    public function testClubsWithoutGamesAreListedAndWinPointsAreConfigurable(): void
    {
        $rows = (new LeagueTable())->build([1, 2, 9], [[1, 2, new Scoreline(2, 1)]], [], 2, 1);

        $this->assertSame([1, 9, 2], array_map(static fn ($r): int => $r->clubId, $rows));
        $this->assertSame(2, $rows[0]->points);
        $this->assertSame(0, $rows[1]->played);
    }
}
