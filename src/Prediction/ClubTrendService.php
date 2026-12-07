<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Prediction;

use Cgoit\TippspielBundle\Ranking\SeasonRules;
use Cgoit\TippspielBundle\Trend\TrendCalculator;
use Cgoit\TippspielBundle\Trend\TrendText;
use Doctrine\DBAL\Connection;

/**
 * Vereinstrends (5b) für einen Spieltag: ein Durchlauf über alle beendeten Spiele der Saison vor diesem Spieltag, nicht je Verein eine Abfrage.
 */
class ClubTrendService
{
    public function __construct(
        private readonly Connection $db,
        private readonly TrendCalculator $calculator = new TrendCalculator(),
    ) {
    }

    /**
     * @param array<string, mixed> $season
     *
     * @return array<int, list<TrendText>> Verein => Trends; Vereine ohne Trend fehlen
     */
    public function forMatchday(array $season, int $matchday): array
    {
        $rules = SeasonRules::trends($season);

        if (!$rules->enabled || $matchday < $rules->fromMatchday) {
            return [];
        }

        $sequences = $playedLast = [];

        foreach ($this->db->fetchAllAssociative(
            "SELECT matchday, homeClub, awayClub, finalHome, finalAway FROM tl_tippspiel_fixture
             WHERE pid = ? AND matchday < ? AND status = 'finished' AND finalHome IS NOT NULL AND finalAway IS NOT NULL
             ORDER BY matchday, kickoff, id",
            [(int) $season['id'], $matchday],
        ) as $fixture) {
            $home = (int) $fixture['homeClub'];
            $away = (int) $fixture['awayClub'];
            $diff = (int) $fixture['finalHome'] <=> (int) $fixture['finalAway'];

            $sequences[$home][] = 1 === $diff ? 'W' : (0 === $diff ? 'D' : 'L');
            $sequences[$away][] = 1 === $diff ? 'L' : (0 === $diff ? 'D' : 'W');

            if ((int) $fixture['matchday'] === $matchday - 1) {
                $playedLast[$home] = $playedLast[$away] = true;
            }
        }

        $trends = [];

        foreach ($sequences as $club => $results) {
            $texts = $this->calculator->texts($results, isset($playedLast[$club]), $rules);

            if ([] !== $texts) {
                $trends[$club] = $texts;
            }
        }

        return $trends;
    }
}
