<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\League;

/**
 * Zeile der Ligatabelle. Die Punkte enthalten Korrekturen (zum Beispiel Punktabzug).
 */
final readonly class TableRow
{
    public function __construct(
        public int $clubId,
        public int $played = 0,
        public int $won = 0,
        public int $drawn = 0,
        public int $lost = 0,
        public int $goalsFor = 0,
        public int $goalsAgainst = 0,
        public int $points = 0,
        public int $adjustment = 0,
        public int $place = 0,
    ) {
    }

    public function goalDifference(): int
    {
        return $this->goalsFor - $this->goalsAgainst;
    }

    public function withPlace(int $place): self
    {
        return new self($this->clubId, $this->played, $this->won, $this->drawn, $this->lost, $this->goalsFor, $this->goalsAgainst, $this->points, $this->adjustment, $place);
    }
}
