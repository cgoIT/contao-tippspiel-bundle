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
 * Ein Trend als Schlüssel (Übersetzung „tippspiel.trend_<key>") und Anzahl, zum Beispiel win_streak / 4.
 */
final readonly class TrendText
{
    public function __construct(
        public string $key,
        public int $count = 0,
    ) {
    }
}
