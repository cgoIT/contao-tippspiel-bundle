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
 * Regelwerk der Punkteberechnung einer Saison.
 */
final readonly class ScoringRules
{
    public function __construct(
        public ScoringMode $mode = ScoringMode::GoalDeviation,
        public int $maxPoints = 10,
        public int $pointsPerGoalDeviation = 1,
        public int $minPoints = 1,
        public int $exactBonus = 2,
        public int $classicExactPoints = 4,
        public int $classicDifferencePoints = 3,
        public int $classicTendencyPoints = 2,
        public DrawHandling $drawHandling = DrawHandling::Deviation,
    ) {
    }
}
