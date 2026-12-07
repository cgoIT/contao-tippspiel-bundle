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
 * Kennzahlen eines Mitglieds für eine Rangliste. Alle Felder gehen in die Reihenfolge nach 5.7 ein.
 */
final readonly class RankingStats
{
    public function __construct(
        public int $memberId,
        public int $points = 0,
        public int $tips = 0,
        public int $matchdayBonus = 0,
        public int $questionPoints = 0,
        public int $exact = 0,
        public int $difference = 0,
        public int $tendency = 0,
    ) {
    }

    /**
     * Schlüssel der Reihenfolge: kleiner ist besser (5.7).
     *
     * @return list<int>
     */
    public function sortKey(): array
    {
        return [-$this->points, $this->tips, -$this->matchdayBonus, -$this->questionPoints, -$this->exact, -$this->difference, -$this->tendency];
    }
}
