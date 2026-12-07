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

use Doctrine\DBAL\Connection;

/**
 * Ranglisten über mehrere Saisons einer Liga: ewige Rangliste (P3.1) und Siegerliste (P3.5).
 */
class HistoryService
{
    public function __construct(
        private readonly Connection $db,
        private readonly SeasonRankingService $seasons,
        private readonly RankingBuilder $builder = new RankingBuilder(),
    ) {
    }

    /**
     * Summe aller Saisons der Liga einschließlich der laufenden, geordnet nach 5.7; „current“ sind die Punkte der übergebenen Saison.
     *
     * @param array<string, mixed> $season eine Saison der Liga
     *
     * @return list<array<string, mixed>>
     */
    public function allTime(array $season, int $viewerId): array
    {
        $totals = $names = $count = $current = [];

        foreach ($this->leagueSeasons($season) as $leagueSeason) {
            foreach ($this->seasons->build($leagueSeason, $viewerId)['rows'] as $row) {
                $s = $row['stats'];
                $id = $s->memberId;
                $t = $totals[$id] ?? new RankingStats($id);
                $totals[$id] = new RankingStats($id, $t->points + $s->points, $t->tips + $s->tips, $t->matchdayBonus + $s->matchdayBonus, $t->questionPoints + $s->questionPoints, $t->exact + $s->exact, $t->difference + $s->difference, $t->tendency + $s->tendency);
                $names[$id] = $row['name'];

                if ((int) $leagueSeason['id'] === (int) $season['id']) {
                    $current[$id] = $s->points;
                }

                $count[$id] = ($count[$id] ?? 0) + 1;
            }
        }

        $rows = [];

        foreach ($this->builder->build(array_values($totals)) as $row) {
            $s = $row->stats;

            $rows[] = [
                'member' => $s->memberId,
                'name' => $names[$s->memberId],
                'own' => $s->memberId === $viewerId,
                'place' => $row->place,
                'seasons' => $count[$s->memberId],
                'tips' => $s->tips,
                'exact' => $s->exact,
                'other' => $s->difference + $s->tendency,
                'matchdayBonus' => $s->matchdayBonus,
                'questions' => $s->questionPoints,
                'points' => $s->points,
                'current' => $current[$s->memberId] ?? 0,
            ];
        }

        return $rows;
    }

    /**
     * Platz 1 bis 3 jeder abgeschlossenen Saison der Liga, neueste zuerst; Plätze mit gleichem Rang stehen gemeinsam.
     *
     * @param array<string, mixed> $season eine Saison der Liga
     *
     * @return list<array{season: array<string, mixed>, podium: list<array<string, mixed>>}>
     */
    public function winners(array $season, int $viewerId): array
    {
        $result = [];

        foreach (array_reverse($this->leagueSeasons($season)) as $leagueSeason) {
            if ((int) $leagueSeason['active']) {
                continue;
            }

            $podium = array_values(array_filter(
                $this->seasons->build($leagueSeason, $viewerId)['rows'],
                static fn (array $row): bool => $row['place'] <= 3,
            ));

            if ([] !== $podium) {
                $result[] = ['season' => $leagueSeason, 'podium' => $podium];
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $season
     *
     * @return list<array<string, mixed>> Saisons der Liga mit Spielen, älteste zuerst
     */
    private function leagueSeasons(array $season): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT * FROM tl_tippspiel_season WHERE leagueShortcut = ? AND id IN (SELECT DISTINCT pid FROM tl_tippspiel_fixture) ORDER BY yearStart',
            [$season['leagueShortcut']],
        );
    }
}
