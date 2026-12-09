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

use Cgoit\TippspielBundle\Bonus\BonusPointsService;
use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Member\DeletedMember;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;

/**
 * Saisonrangliste mit Trend zum Vorspieltag, den Punkten des letzten Spieltags und dem vorläufigen Live-Anteil.
 */
class SeasonRankingService
{
    public function __construct(
        private readonly Connection $db,
        private readonly LiveScoreProvider $liveScores,
        private readonly BonusPointsService $bonus,
        private readonly MatchdayScorer $scorer = new MatchdayScorer(),
        private readonly RankingBuilder $builder = new RankingBuilder(),
        private readonly RankingAggregator $aggregator = new RankingAggregator(),
    ) {
    }

    /**
     * @param array<string, mixed> $season
     * @param int|null             $upToMatchday Stichtag: Stand nach diesem Spieltag, ohne Angabe der aktuelle Stand
     *
     * @return array{rows: list<array<string, mixed>>, lastMatchday: int, live: bool}
     */
    public function build(array $season, int $viewerId, int|null $upToMatchday = null): array
    {
        $fixtures = $this->db->fetchAllAssociative(
            'SELECT id, matchday, status, finalHome, finalAway FROM tl_tippspiel_fixture WHERE pid = ?',
            [(int) $season['id']],
        );

        $final = $combined = [];
        $lastMatchday = 0;
        $live = false;

        foreach ($fixtures as $fixture) {
            $id = (int) $fixture['id'];
            $matchday = (int) $fixture['matchday'];

            if (null !== $upToMatchday && $matchday > $upToMatchday) {
                continue;
            }

            if ('finished' === $fixture['status'] && null !== $fixture['finalHome'] && null !== $fixture['finalAway']) {
                $final[$matchday][$id] = $combined[$matchday][$id] = new Scoreline((int) $fixture['finalHome'], (int) $fixture['finalAway']);
                $lastMatchday = max($lastMatchday, $matchday);
            } elseif ('live' === $fixture['status']) {
                $combined[$matchday][$id] = $this->liveScores->score($id);
                $lastMatchday = max($lastMatchday, $matchday);
                $live = true;
            }
        }

        $predictions = $names = [];
        $live = $live && (null === $upToMatchday || $upToMatchday >= $lastMatchday);

        foreach ($this->db->fetchAllAssociative(
            'SELECT p.member, p.fixture, p.goalsHome, p.goalsAway, f.matchday, m.username
             FROM tl_tippspiel_prediction p
             JOIN tl_tippspiel_fixture f ON f.id = p.fixture
             LEFT JOIN tl_member m ON m.id = p.member
             WHERE f.pid = ?',
            [(int) $season['id']],
        ) as $tip) {
            $member = (int) $tip['member'];
            $predictions[(int) $tip['matchday']][$member][(int) $tip['fixture']] = new Scoreline((int) $tip['goalsHome'], (int) $tip['goalsAway']);
            $names[$member] = (string) ($tip['username'] ?? '') ?: DeletedMember::NAME;
        }

        $rules = SeasonRules::scoring($season);
        $bonus = SeasonRules::matchdayBonus($season);

        $finalByMatchday = $combinedByMatchday = [];

        foreach ($combined as $matchday => $results) {
            $combinedByMatchday[$matchday] = $this->scorer->score($results, $predictions[$matchday] ?? [], $rules, $bonus)['stats'];
            $finalByMatchday[$matchday] = $this->scorer->score($final[$matchday] ?? [], $predictions[$matchday] ?? [], $rules, $bonus)['stats'];
        }

        $seasonId = (int) $season['id'];
        $now = $this->rank($this->aggregator->sum($combinedByMatchday, $this->bonus->totals($seasonId, $lastMatchday)));
        $previous = $this->rank($this->aggregator->sum(array_filter($finalByMatchday, static fn (int $matchday): bool => $matchday < $lastMatchday, ARRAY_FILTER_USE_KEY), $this->bonus->totals($seasonId, $lastMatchday - 1)));

        $lastPoints = [];

        foreach ($combinedByMatchday[$lastMatchday] ?? [] as $stats) {
            $lastPoints[$stats->memberId] = $stats->points;
        }

        $finalTotals = [];

        foreach ($this->aggregator->sum($finalByMatchday, $this->bonus->totals($seasonId, $lastMatchday)) as $stats) {
            $finalTotals[$stats->memberId] = $stats->points;
        }

        $rows = [];

        foreach ($now as $row) {
            $member = $row->stats->memberId;
            $before = isset($previous[$member]) ? $previous[$member]->place : null;

            $rows[] = [
                'member' => $member,
                'stats' => $row->stats,
                'name' => $names[$member] ?? DeletedMember::NAME,
                'own' => $member === $viewerId,
                'place' => $row->place,
                'previousPlace' => $before,
                'trend' => null === $before ? 0 : $before <=> $row->place,
                'tips' => $row->stats->tips,
                'exact' => $row->stats->exact,
                'other' => $row->stats->difference + $row->stats->tendency,
                'matchdayBonus' => $row->stats->matchdayBonus,
                'questions' => $row->stats->questionPoints,
                'points' => $row->stats->points,
                'last' => $lastPoints[$member] ?? 0,
                'live' => $row->stats->points - ($finalTotals[$member] ?? 0),
            ];
        }

        return ['rows' => $rows, 'lastMatchday' => $lastMatchday, 'live' => $live];
    }

    /**
     * @param list<RankingStats> $stats
     *
     * @return array<int, RankingRow>
     */
    private function rank(array $stats): array
    {
        $rows = [];

        foreach ($this->builder->build(array_values(array_filter($stats, static fn (RankingStats $s): bool => $s->tips > 0))) as $row) {
            $rows[$row->stats->memberId] = $row;
        }

        return $rows;
    }

    /**
     * Spieltage, zu denen es schon eine Wertung gibt (für die Stichtagsauswahl).
     *
     * @return list<int>
     */
    public function ratedMatchdays(int $seasonId): array
    {
        return array_map(intval(...), $this->db->fetchFirstColumn("SELECT DISTINCT matchday FROM tl_tippspiel_fixture WHERE pid = ? AND status IN ('finished', 'live') ORDER BY matchday", [$seasonId]));
    }
}
