<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Scoring;

use Cgoit\TippspielBundle\Scoring\DrawHandling;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoreCalculator;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Cgoit\TippspielBundle\Scoring\ScoringRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScoreCalculatorTest extends TestCase
{
    /**
     * @return iterable<string, array{0: int, 1: int, 2: int, 3: int, 4: int, 5: PredictionAccuracy}>
     */
    public static function goalDeviationProvider(): iterable
    {
        yield 'exakt' => [3, 2, 3, 2, 12, PredictionAccuracy::Exact];
        yield 'abweichung 2' => [3, 2, 2, 1, 8, PredictionAccuracy::Difference];
        yield 'abweichung 4' => [3, 2, 1, 0, 6, PredictionAccuracy::Difference];
        yield 'falsche tendenz' => [2, 1, 0, 3, 0, PredictionAccuracy::Wrong];
        yield 'mindestpunkte' => [9, 0, 1, 0, 2, PredictionAccuracy::Tendency];
        yield 'mindestpunkte greifen' => [12, 0, 1, 0, 1, PredictionAccuracy::Tendency];
        yield 'remis andere hoehe' => [3, 3, 1, 1, 6, PredictionAccuracy::Tendency];
        yield 'remis exakt' => [0, 0, 0, 0, 12, PredictionAccuracy::Exact];
        yield 'remis getippt, sieg gespielt' => [1, 0, 1, 1, 0, PredictionAccuracy::Wrong];
    }

    #[DataProvider('goalDeviationProvider')]
    public function testGoalDeviation(int $home, int $away, int $predictedHome, int $predictedAway, int $points, PredictionAccuracy $accuracy): void
    {
        $score = (new ScoreCalculator())->calculate(new Scoreline($home, $away), new Scoreline($predictedHome, $predictedAway), new ScoringRules());

        $this->assertSame($points, $score->points);
        $this->assertSame($accuracy, $score->accuracy);
    }

    public function testDrawWithHalfDeviation(): void
    {
        $rules = new ScoringRules(drawHandling: DrawHandling::HalfDeviation);

        $score = (new ScoreCalculator())->calculate(new Scoreline(3, 3), new Scoreline(1, 1), $rules);

        $this->assertSame(8, $score->points);
    }

    public function testGoalDifferenceMode(): void
    {
        $rules = new ScoringRules(mode: ScoringMode::GoalDifference, maxPoints: 9);
        $calculator = new ScoreCalculator();

        // Beide Tipps haben dieselbe Tordifferenz wie das Ergebnis und erhalten gleich viele Punkte
        $this->assertSame(9, $calculator->calculate(new Scoreline(3, 2), new Scoreline(2, 1), $rules)->points);
        $this->assertSame(9, $calculator->calculate(new Scoreline(3, 2), new Scoreline(1, 0), $rules)->points);
        $this->assertSame(8, $calculator->calculate(new Scoreline(3, 2), new Scoreline(3, 1), $rules)->points);
    }

    public function testGoalDifferenceModeDrawUsesDrawHandling(): void
    {
        $full = new ScoringRules(mode: ScoringMode::GoalDifference);
        $half = new ScoringRules(mode: ScoringMode::GoalDifference, drawHandling: DrawHandling::HalfDeviation);
        $calculator = new ScoreCalculator();

        $this->assertSame(6, $calculator->calculate(new Scoreline(3, 3), new Scoreline(1, 1), $full)->points);
        $this->assertSame(8, $calculator->calculate(new Scoreline(3, 3), new Scoreline(1, 1), $half)->points);
    }

    /**
     * @return iterable<string, array{0: ScoringMode, 1: DrawHandling, 2: int, 3: int, 4: int, 5: int, 6: int}>
     */
    public static function classicProvider(): iterable
    {
        yield 'classic exakt' => [ScoringMode::Classic, DrawHandling::Deviation, 3, 1, 3, 1, 4];
        yield 'classic differenz' => [ScoringMode::Classic, DrawHandling::Deviation, 3, 1, 4, 2, 3];
        yield 'classic tendenz' => [ScoringMode::Classic, DrawHandling::Deviation, 2, 1, 3, 0, 2];
        yield 'classic remis als differenz' => [ScoringMode::Classic, DrawHandling::Deviation, 2, 2, 1, 1, 3];
        yield 'classic remis als tendenz' => [ScoringMode::Classic, DrawHandling::HalfDeviation, 2, 2, 1, 1, 2];
        yield 'ohne differenz: differenztipp zaehlt als tendenz' => [ScoringMode::ClassicWithoutDifference, DrawHandling::Deviation, 3, 1, 4, 2, 2];
        yield 'ohne differenz: exakt' => [ScoringMode::ClassicWithoutDifference, DrawHandling::Deviation, 3, 1, 3, 1, 4];
        yield 'classic falsch' => [ScoringMode::Classic, DrawHandling::Deviation, 1, 0, 0, 1, 0];
    }

    #[DataProvider('classicProvider')]
    public function testClassicModes(ScoringMode $mode, DrawHandling $draw, int $home, int $away, int $predictedHome, int $predictedAway, int $points): void
    {
        $rules = new ScoringRules(mode: $mode, drawHandling: $draw);

        $score = (new ScoreCalculator())->calculate(new Scoreline($home, $away), new Scoreline($predictedHome, $predictedAway), $rules);

        $this->assertSame($points, $score->points);
    }

    public function testNegativeGoalsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Scoreline(-1, 0);
    }
}
