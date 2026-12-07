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

/**
 * Zeile einer Rangliste. Der Platz ist bei vollständigem Gleichstand gemeinsam, die Position fortlaufend.
 */
final readonly class RankingRow
{
    public function __construct(
        public RankingStats $stats,
        public int $place,
        public int $position,
    ) {
    }
}
