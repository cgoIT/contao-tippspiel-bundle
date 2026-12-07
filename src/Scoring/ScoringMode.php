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

enum ScoringMode: string
{
    /**
     * Feste Punkte für Ergebnis-, Differenz- und Tendenztipp.
     */
    case Classic = 'classic';

    /**
     * Wie Classic, aber ohne Differenztipp.
     */
    case ClassicWithoutDifference = 'classic_without_difference';

    /**
     * Tendenz mit Abzug nach Abweichung der Tordifferenzen.
     */
    case GoalDifference = 'goal_difference';

    /**
     * Tendenz mit Abzug nach Summe der Torabweichungen (Heim und Gast).
     */
    case GoalDeviation = 'goal_deviation';

    /**
     * Nur im Klassikmodus ist der Differenztipp eine eigene Trefferart; sonst zählt er als Tendenztipp.
     */
    public function countsDifferenceTips(): bool
    {
        return self::Classic === $this;
    }
}
