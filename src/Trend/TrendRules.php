<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Trend;

/**
 * Ein-/Ausschalter, frühester Spieltag und Schwellen der Vereinstrends (5b), Standardwerte laut Pflichtenheft.
 */
final readonly class TrendRules
{
    public function __construct(
        public bool $enabled = true,
        public int $fromMatchday = 1,
        public int $wins = 3,
        public int $draws = 4,
        public int $losses = 3,
        public int $winless = 4,
        public int $unbeaten = 4,
        public int $firstWinAfter = 3,
        public int $firstLossAfter = 3,
        public int $firstPointAfter = 4,
        public int $firstDropAfter = 4,
    ) {
    }
}
