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
 * Wie genau ein Tipp war. Die Reihenfolge ist aufsteigend: Exact > Difference > Tendency > Wrong.
 */
enum PredictionAccuracy: int
{
    case Wrong = 0;
    case Tendency = 1;
    case Difference = 2;
    case Exact = 3;

    public function isAtLeast(self $minimum): bool
    {
        return $this->value >= $minimum->value;
    }
}
