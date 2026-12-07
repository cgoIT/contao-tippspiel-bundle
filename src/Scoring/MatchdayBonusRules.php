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

final readonly class MatchdayBonusRules
{
    /**
     * @param int $requiredHits 0 schaltet den Bonus ab
     */
    public function __construct(
        public int $bonusPoints = 10,
        public int $requiredHits = 9,
        public PredictionAccuracy $minimumAccuracy = PredictionAccuracy::Tendency,
    ) {
    }
}
