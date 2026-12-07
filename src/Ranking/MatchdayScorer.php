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

use Cgoit\TippspielBundle\Scoring\MatchdayBonusCalculator;
use Cgoit\TippspielBundle\Scoring\MatchdayBonusRules;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoreCalculator;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Cgoit\TippspielBundle\Scoring\ScoringRules;

/**
 * Bewertet die Tipps eines Spieltags: Punkte, Trefferarten und Spieltagsbonus je Mitglied.
 */
final class MatchdayScorer
{
    public function __construct(
        private readonly ScoreCalculator $calculator = new ScoreCalculator(),
        private readonly MatchdayBonusCalculator $bonus = new MatchdayBonusCalculator(),
    ) {
    }

    /**
     * @param array<int, Scoreline>             $results     Spiel-ID => Endstand (nur gewertete Spiele)
     * @param array<int, array<int, Scoreline>> $predictions Mitglied => Spiel-ID => Tipp
     * @param list<int>                         $memberIds   weitere Mitglieder ohne Tipp, die in der Rangliste stehen sollen
     *
     * @return array{stats: list<RankingStats>, points: array<int, array<int, int>>}
     */
    public function score(array $results, array $predictions, ScoringRules $rules, MatchdayBonusRules $bonusRules, array $memberIds = []): array
    {
        $stats = [];
        $points = [];

        foreach ($predictions as $memberId => $tips) {
            $total = $exact = $difference = $tendency = $count = 0;
            $accuracies = [];

            foreach ($tips as $fixtureId => $tip) {
                if (!isset($results[$fixtureId])) {
                    continue;
                }

                $score = $this->calculator->calculate($results[$fixtureId], $tip, $rules);
                $points[$memberId][$fixtureId] = $score->points;
                $total += $score->points;
                ++$count;
                $accuracies[] = $score->accuracy;
                $exact += (int) (PredictionAccuracy::Exact === $score->accuracy);
                $isDifference = PredictionAccuracy::Difference === $score->accuracy && $rules->mode->countsDifferenceTips();
                $difference += (int) $isDifference;
                $tendency += (int) (!$isDifference && \in_array($score->accuracy, [PredictionAccuracy::Difference, PredictionAccuracy::Tendency], true));
            }

            $matchdayBonus = $this->bonus->bonus($accuracies, $bonusRules);
            $stats[$memberId] = new RankingStats($memberId, $total + $matchdayBonus, $count, $matchdayBonus, 0, $exact, $difference, $tendency);
        }

        foreach ($memberIds as $memberId) {
            $stats[$memberId] ??= new RankingStats($memberId);
        }

        return ['stats' => array_values($stats), 'points' => $points];
    }
}
