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

use Cgoit\TippspielBundle\Scoring\Scoreline;

/**
 * Berechnet die Ligatabelle aus Ergebnissen (5.6): Punkte, Tordifferenz, erzielte Tore.
 * Frameworkfrei; ein gemeinsamer Platz entsteht nur bei Gleichstand in allen drei Kriterien.
 */
final class LeagueTable
{
    /**
     * @param list<int>                        $clubIds     alle Vereine der Saison
     * @param list<array{int, int, Scoreline}> $results     Heimverein, Gastverein, Ergebnis
     * @param array<int, int>                  $adjustments Verein => Punktkorrektur (negativ bei Abzug)
     *
     * @return list<TableRow>
     */
    public function build(array $clubIds, array $results, array $adjustments, int $winPoints = 3, int $drawPoints = 1): array
    {
        $stats = [];

        foreach ($clubIds as $id) {
            $stats[$id] = ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0, 'points' => 0];
        }

        foreach ($results as [$home, $away, $score]) {
            $this->add($stats, $home, $score->home, $score->away, $winPoints, $drawPoints);
            $this->add($stats, $away, $score->away, $score->home, $winPoints, $drawPoints);
        }

        $rows = [];

        foreach ($stats as $id => $s) {
            $rows[] = new TableRow($id, $s['played'], $s['won'], $s['drawn'], $s['lost'], $s['for'], $s['against'], $s['points'] + ($adjustments[$id] ?? 0), $adjustments[$id] ?? 0);
        }

        $key = static fn (TableRow $r): array => [-$r->points, -$r->goalDifference(), -$r->goalsFor];
        usort($rows, static fn (TableRow $a, TableRow $b): int => $key($a) <=> $key($b) ?: $a->clubId <=> $b->clubId);

        $placed = [];

        foreach ($rows as $index => $row) {
            $previous = $placed[$index - 1] ?? null;
            $placed[] = $row->withPlace(null !== $previous && $key($previous) === $key($row) ? $previous->place : $index + 1);
        }

        return $placed;
    }

    /**
     * @param array<int, array<string, int>> $stats
     */
    private function add(array &$stats, int $club, int $goalsFor, int $goalsAgainst, int $winPoints, int $drawPoints): void
    {
        $stats[$club] ??= ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0, 'points' => 0];
        ++$stats[$club]['played'];
        $stats[$club]['for'] += $goalsFor;
        $stats[$club]['against'] += $goalsAgainst;

        if ($goalsFor > $goalsAgainst) {
            ++$stats[$club]['won'];
            $stats[$club]['points'] += $winPoints;
        } elseif ($goalsFor === $goalsAgainst) {
            ++$stats[$club]['drawn'];
            $stats[$club]['points'] += $drawPoints;
        } else {
            ++$stats[$club]['lost'];
        }
    }
}
