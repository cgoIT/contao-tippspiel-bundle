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

use Cgoit\TippspielBundle\Ranking\MatchdayScorer;
use Cgoit\TippspielBundle\Ranking\RankingBuilder;
use Cgoit\TippspielBundle\Ranking\RankingStats;
use Cgoit\TippspielBundle\Scoring\MatchdayBonusRules;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Cgoit\TippspielBundle\Scoring\ScoringRules;
use PHPUnit\Framework\TestCase;

final class RankingBuilderTest extends TestCase
{
    /**
     * @param list<RankingStats> $stats
     *
     * @return list<array{int, int}> Mitglied und Platz in Ranglistenreihenfolge
     */
    private function order(array $stats): array
    {
        return array_map(static fn ($row): array => [$row->stats->memberId, $row->place], new RankingBuilder()->build($stats));
    }

    public function testMorePointsWin(): void
    {
        $this->assertSame([[2, 1], [1, 2]], $this->order([new RankingStats(1, 10), new RankingStats(2, 11)]));
    }

    public function testFewerTipsWinOnEqualPoints(): void
    {
        $this->assertSame([[2, 1], [1, 2]], $this->order([new RankingStats(1, 10, 5), new RankingStats(2, 10, 4)]));
    }

    public function testTieBreakOrder(): void
    {
        $base = new RankingStats(1, 10, 5, 0, 0, 1, 1, 1);

        $this->assertSame([2, 1], array_column($this->order([$base, new RankingStats(2, 10, 5, 10)]), 0));
        $this->assertSame([2, 1], array_column($this->order([$base, new RankingStats(2, 10, 5, 0, 5)]), 0));
        $this->assertSame([2, 1], array_column($this->order([$base, new RankingStats(2, 10, 5, 0, 0, 2)]), 0));
        $this->assertSame([2, 1], array_column($this->order([$base, new RankingStats(2, 10, 5, 0, 0, 1, 2)]), 0));
        $this->assertSame([2, 1], array_column($this->order([$base, new RankingStats(2, 10, 5, 0, 0, 1, 1, 2)]), 0));
    }

    public function testPlaceIsSharedOnlyOnCompleteTie(): void
    {
        $result = $this->order([new RankingStats(1, 10, 3, 0, 0, 1, 0, 2), new RankingStats(2, 10, 3, 0, 0, 1, 0, 2), new RankingStats(3, 9, 3)]);

        $this->assertSame([[1, 1], [2, 1], [3, 3]], $result);
    }

    public function testScorerBuildsMatchdayStatsAndBonus(): void
    {
        $rules = new ScoringRules(ScoringMode::GoalDeviation, 10, 1, 1, 2);
        $results = [1 => new Scoreline(2, 0), 2 => new Scoreline(1, 1)];

        $predictions = [
            7 => [1 => new Scoreline(2, 0), 2 => new Scoreline(2, 2), 3 => new Scoreline(0, 0)],
            8 => [1 => new Scoreline(0, 1)],
        ];

        $scored = new MatchdayScorer()->score($results, $predictions, $rules, new MatchdayBonusRules(10, 2), [9]);

        $byMember = [];

        foreach ($scored['stats'] as $stats) {
            $byMember[$stats->memberId] = $stats;
        }

        // 12 (exakt) + 8 (Remis, Abweichung 2) + 10 Bonus bei zwei Treffern; Spiel 3 ohne Ergebnis zählt nicht
        $this->assertSame([30, 2, 10, 1, 0, 1], [$byMember[7]->points, $byMember[7]->tips, $byMember[7]->matchdayBonus, $byMember[7]->exact, $byMember[7]->difference, $byMember[7]->tendency]);
        $this->assertSame(0, $byMember[8]->points);
        $this->assertSame(0, $byMember[9]->tips);
        $this->assertSame([1 => 12, 2 => 8], $scored['points'][7]);
    }
}
