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
 * Sortiert Kennzahlen nach der Gleichstandsregel (5.7) und vergibt Plätze.
 */
final class RankingBuilder
{
    /**
     * @param list<RankingStats> $stats
     *
     * @return list<RankingRow>
     */
    public function build(array $stats): array
    {
        usort($stats, static fn (RankingStats $a, RankingStats $b): int => $a->sortKey() <=> $b->sortKey() ?: $a->memberId <=> $b->memberId);

        $rows = [];
        $previous = null;
        $place = 0;

        foreach ($stats as $index => $entry) {
            if (null === $previous || $previous->sortKey() !== $entry->sortKey()) {
                $place = $index + 1;
            }

            $rows[] = new RankingRow($entry, $place, $index + 1);
            $previous = $entry;
        }

        return $rows;
    }
}
