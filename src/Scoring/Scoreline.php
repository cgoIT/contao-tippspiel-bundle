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
 * Ein Spielstand oder ein Tipp: Tore Heim zu Tore Gast.
 */
final readonly class Scoreline
{
    public function __construct(
        public int $home,
        public int $away,
    ) {
        if ($home < 0 || $away < 0) {
            throw new \InvalidArgumentException('Tore dürfen nicht negativ sein.');
        }
    }

    public function goalDifference(): int
    {
        return $this->home - $this->away;
    }

    public function isDraw(): bool
    {
        return $this->home === $this->away;
    }

    /**
     * Ausgang des Spiels: 1 Heimsieg, 0 Remis, -1 Auswärtssieg.
     */
    public function outcome(): int
    {
        return $this->goalDifference() <=> 0;
    }

    public function equals(self $other): bool
    {
        return $this->home === $other->home && $this->away === $other->away;
    }
}
