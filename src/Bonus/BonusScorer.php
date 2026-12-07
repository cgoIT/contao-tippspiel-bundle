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
 * Punkte einer Bonusfrage (5a). Frameworkfrei: Staffeln als Liste aus Stichtag (Zeitstempel) und Punkten,
 * Antworten als Schlüssel (siehe AnswerKey).
 */
final class BonusScorer
{
    /**
     * Punkte je Treffer für einen Tipp: die erste Staffel, deren Stichtag nach dem Abgabezeitpunkt liegt;
     * nach dem letzten Stichtag und ohne Staffeln 0.
     *
     * @param list<array{int, int}> $tiers Stichtag, Punkte
     */
    public function pointsPerHit(array $tiers, int $submittedAt): int
    {
        usort($tiers, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        foreach ($tiers as [$deadline, $points]) {
            if ($deadline > $submittedAt) {
                return $points;
            }
        }

        return 0;
    }

    /**
     * @param list<array{string, int}> $answers   Antwortschlüssel und Abgabezeitpunkt je abgegebener Antwort
     * @param list<string>             $solutions richtige Antworten; leer solange die Lösung offen ist
     * @param list<array{int, int}>    $tiers     Stichtag, Punkte
     */
    public function score(array $answers, array $solutions, array $tiers): int
    {
        $total = 0;
        $counted = [];

        foreach ($answers as [$key, $submittedAt]) {
            if (isset($counted[$key]) || !\in_array($key, $solutions, true)) {
                continue;
            }

            $counted[$key] = true;
            $total += $this->pointsPerHit($tiers, $submittedAt);
        }

        return $total;
    }
}
