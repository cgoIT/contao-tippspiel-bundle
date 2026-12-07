<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Bonus;

/**
 * Zeitpunkt aus festem Datum oder Spieltag (5a): das Datum geht vor; ein Spieltag steht für den Tippschluss seines ersten Spiels (Staffeln) beziehungsweise das Ende seines letzten Spiels (Ende der Frage, siehe resolveEnd).
 */
final class BonusSchedule
{
    private const MATCH_MINUTES = 120;

    /**
     * @param array<int, int> $firstKickoff Spieltag => Zeitstempel des ersten Anstoßes
     * @param array<int, int> $lastKickoff  Spieltag => Zeitstempel des letzten Anstoßes
     */
    public function __construct(
        private readonly array $firstKickoff,
        private readonly int $leadMinutes,
        private readonly array $lastKickoff = [],
    ) {
    }

    /**
     * Ende einer Frage: ein Spieltag steht für das Ende seines letzten Spiels (letzter Anstoß plus Spieldauer).
     */
    public function resolveEnd(int|null $date, int|null $matchday): int|null
    {
        if (null !== $date && $date > 0) {
            return $date;
        }

        // shortcut: feste Spieldauer statt Abpfiff, bei Verlängerung oder Unterbrechung das Datum von Hand setzen
        return null !== $matchday && isset($this->lastKickoff[$matchday]) ? $this->lastKickoff[$matchday] + self::MATCH_MINUTES * 60 : null;
    }

    public function resolve(int|null $date, int|null $matchday): int|null
    {
        if (null !== $date && $date > 0) {
            return $date;
        }

        if (null !== $matchday && isset($this->firstKickoff[$matchday])) {
            return $this->firstKickoff[$matchday] - $this->leadMinutes * 60;
        }

        return null;
    }
}
