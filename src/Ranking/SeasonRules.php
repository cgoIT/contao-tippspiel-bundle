<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Ranking;

use Cgoit\TippspielBundle\Scoring\MatchdayBonusRules;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Cgoit\TippspielBundle\Scoring\ScoringRules;
use Cgoit\TippspielBundle\Trend\TrendRules;

/**
 * Übersetzt einen Saisondatensatz in die Regelwerke von Scoring/.
 */
final class SeasonRules
{
    /**
     * @param array<string, mixed> $season
     */
    public static function scoring(array $season): ScoringRules
    {
        return new ScoringRules(
            ScoringMode::tryFrom((string) $season['scoringMode']) ?? ScoringMode::Classic,
            (int) $season['maxPoints'],
            (int) $season['pointsPerDeviation'],
            (int) $season['minPoints'],
            (int) $season['exactBonus'],
            (int) $season['classicExactPoints'],
            (int) $season['classicDifferencePoints'],
            (int) $season['classicTendencyPoints'],
        );
    }

    /**
     * @param array<string, mixed> $season
     */
    public static function trends(array $season): TrendRules
    {
        return new TrendRules(
            (bool) $season['trendsActive'],
            (int) $season['trendsFromMatchday'],
            (int) $season['trendWins'],
            (int) $season['trendDraws'],
            (int) $season['trendLosses'],
            (int) $season['trendWinless'],
            (int) $season['trendUnbeaten'],
            (int) $season['trendFirstWinAfter'],
            (int) $season['trendFirstLossAfter'],
            (int) $season['trendFirstPointAfter'],
            (int) $season['trendFirstDropAfter'],
        );
    }

    /**
     * @param array<string, mixed> $season
     */
    public static function matchdayBonus(array $season): MatchdayBonusRules
    {
        if (!$season['bonusActive']) {
            return new MatchdayBonusRules(0, 0);
        }

        return new MatchdayBonusRules(
            (int) $season['bonusPoints'],
            (int) $season['bonusRequiredHits'],
            PredictionAccuracy::tryFrom((int) $season['bonusMinimumAccuracy']) ?? PredictionAccuracy::Tendency,
        );
    }
}
