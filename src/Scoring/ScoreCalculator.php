<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Scoring;

/**
 * Bewertet einen Tipp. Frameworkfrei, ohne Datenbank: Spielstand und Tipp hinein, Punkte heraus.
 */
final class ScoreCalculator
{
    public function calculate(Scoreline $result, Scoreline $prediction, ScoringRules $rules): Score
    {
        $accuracy = $this->accuracy($result, $prediction);

        if (PredictionAccuracy::Wrong === $accuracy) {
            return new Score(0, $accuracy);
        }

        $points = match ($rules->mode) {
            ScoringMode::Classic => $this->classicPoints($accuracy, $result, $rules),
            ScoringMode::ClassicWithoutDifference => PredictionAccuracy::Exact === $accuracy
                ? $rules->classicExactPoints
                : $rules->classicTendencyPoints,
            ScoringMode::GoalDifference => $this->deductionPoints(
                $accuracy,
                // Bei einem Remis ist die Tordifferenz immer 0; dort zählt wie bei der Torabweichung die Höhe des Remis
                $result->isDraw()
                    ? $this->goalDeviation($result, $prediction, $rules)
                    : abs($result->goalDifference() - $prediction->goalDifference()),
                $rules,
            ),
            ScoringMode::GoalDeviation => $this->deductionPoints(
                $accuracy,
                $this->goalDeviation($result, $prediction, $rules),
                $rules,
            ),
        };

        return new Score($points, $accuracy);
    }

    public function accuracy(Scoreline $result, Scoreline $prediction): PredictionAccuracy
    {
        if ($result->equals($prediction)) {
            return PredictionAccuracy::Exact;
        }

        if ($result->outcome() !== $prediction->outcome()) {
            return PredictionAccuracy::Wrong;
        }

        // Bei einem Remis stimmt die Tordifferenz immer; ein Remis mit anderer Höhe ist daher Tendenz bzw. Differenz je nach Regelwerk
        if (!$result->isDraw() && $result->goalDifference() === $prediction->goalDifference()) {
            return PredictionAccuracy::Difference;
        }

        return PredictionAccuracy::Tendency;
    }

    private function classicPoints(PredictionAccuracy $accuracy, Scoreline $result, ScoringRules $rules): int
    {
        if ($result->isDraw() && PredictionAccuracy::Tendency === $accuracy) {
            return DrawHandling::Deviation === $rules->drawHandling
                ? $rules->classicDifferencePoints
                : $rules->classicTendencyPoints;
        }

        return match ($accuracy) {
            PredictionAccuracy::Exact => $rules->classicExactPoints,
            PredictionAccuracy::Difference => $rules->classicDifferencePoints,
            default => $rules->classicTendencyPoints,
        };
    }

    private function goalDeviation(Scoreline $result, Scoreline $prediction, ScoringRules $rules): int
    {
        $deviation = abs($result->home - $prediction->home) + abs($result->away - $prediction->away);

        // Bei einem Remis ist die Abweichung immer gerade, die Hälfte also ganzzahlig
        if ($result->isDraw() && DrawHandling::HalfDeviation === $rules->drawHandling) {
            return intdiv($deviation, 2);
        }

        return $deviation;
    }

    private function deductionPoints(PredictionAccuracy $accuracy, int $deviation, ScoringRules $rules): int
    {
        if (PredictionAccuracy::Exact === $accuracy) {
            return $rules->maxPoints + $rules->exactBonus;
        }

        return max($rules->minPoints, $rules->maxPoints - $deviation * $rules->pointsPerGoalDeviation);
    }
}
