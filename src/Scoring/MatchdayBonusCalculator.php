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

final class MatchdayBonusCalculator
{
    /**
     * Gezählt werden Treffer (Genauigkeit mindestens wie im Regelwerk), nicht abgegebene Tipps.
     *
     * @param list<PredictionAccuracy> $accuracies Bewertung aller abgegebenen Tipps des Spieltags
     */
    public function bonus(array $accuracies, MatchdayBonusRules $rules): int
    {
        if ($rules->requiredHits < 1) {
            return 0;
        }

        $hits = \count(array_filter(
            $accuracies,
            static fn (PredictionAccuracy $accuracy): bool => $accuracy->isAtLeast($rules->minimumAccuracy),
        ));

        return $hits >= $rules->requiredHits ? $rules->bonusPoints : 0;
    }
}
