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
 * Addiert die Kennzahlen mehrerer Spieltage je Mitglied zur Saisonwertung.
 */
final class RankingAggregator
{
    /**
     * @param iterable<list<RankingStats>> $matchdays      Kennzahlen je Spieltag
     * @param array<int, int>              $questionPoints Mitglied => Punkte aus Bonusfragen
     *
     * @return list<RankingStats>
     */
    public function sum(iterable $matchdays, array $questionPoints = []): array
    {
        $total = [];

        foreach ($matchdays as $stats) {
            foreach ($stats as $entry) {
                $id = $entry->memberId;
                $sum = $total[$id] ?? new RankingStats($id);

                $total[$id] = new RankingStats(
                    $id,
                    $sum->points + $entry->points,
                    $sum->tips + $entry->tips,
                    $sum->matchdayBonus + $entry->matchdayBonus,
                    0,
                    $sum->exact + $entry->exact,
                    $sum->difference + $entry->difference,
                    $sum->tendency + $entry->tendency,
                );
            }
        }

        foreach ($questionPoints as $id => $points) {
            $sum = $total[$id] ?? new RankingStats($id);
            $total[$id] = new RankingStats($id, $sum->points + $points, $sum->tips, $sum->matchdayBonus, $points, $sum->exact, $sum->difference, $sum->tendency);
        }

        return array_values($total);
    }
}
