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
 * Behandlung eines richtig getippten Remis mit abweichender Höhe (zum Beispiel 1:1 getippt, 3:3 gespielt).
 *
 * Abweichungsmodi: Deviation zieht die volle Torabweichung ab, HalfDeviation die Hälfte.
 * Klassikmodi: Deviation wertet als Differenztipp, HalfDeviation als Tendenztipp.
 */
enum DrawHandling: string
{
    case Deviation = 'deviation';
    case HalfDeviation = 'half_deviation';
}
