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

use Cgoit\TippspielBundle\Scoring\MatchdayBonusCalculator;
use Cgoit\TippspielBundle\Scoring\MatchdayBonusRules;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use PHPUnit\Framework\TestCase;

class MatchdayBonusCalculatorTest extends TestCase
{
    /**
     * @return list<PredictionAccuracy>
     */
    private function accuracies(int $hits, int $misses): array
    {
        return [
            ...array_fill(0, $hits, PredictionAccuracy::Tendency),
            ...array_fill(0, $misses, PredictionAccuracy::Wrong),
        ];
    }

    public function testEightHitsGiveNoBonus(): void
    {
        $this->assertSame(0, (new MatchdayBonusCalculator())->bonus($this->accuracies(8, 1), new MatchdayBonusRules()));
    }

    public function testNineHitsGiveBonus(): void
    {
        $this->assertSame(10, (new MatchdayBonusCalculator())->bonus($this->accuracies(9, 0), new MatchdayBonusRules()));
    }

    public function testNineTipsWithEightHitsGiveNoBonus(): void
    {
        $this->assertSame(0, (new MatchdayBonusCalculator())->bonus($this->accuracies(8, 1), new MatchdayBonusRules()));
    }

    public function testMoreGamesPerMatchdayNeedOnlyTheRequiredHits(): void
    {
        $this->assertSame(10, (new MatchdayBonusCalculator())->bonus($this->accuracies(9, 1), new MatchdayBonusRules()));
    }

    public function testMinimumAccuracyIsRespected(): void
    {
        $rules = new MatchdayBonusRules(minimumAccuracy: PredictionAccuracy::Difference);

        $this->assertSame(0, (new MatchdayBonusCalculator())->bonus($this->accuracies(9, 0), $rules));
    }

    public function testZeroRequiredHitsDisablesTheBonus(): void
    {
        $this->assertSame(0, (new MatchdayBonusCalculator())->bonus($this->accuracies(9, 0), new MatchdayBonusRules(requiredHits: 0)));
    }
}
