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

use Cgoit\TippspielBundle\Member\DeletedMember;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;

/**
 * Spieltagssieger einer Saison (P2.5): wer an einem vollständig beendeten Spieltag Platz 1 belegt (bei völligem Gleichstand
 * mehrere), und der höchste Spieltagssieg der Saison.
 */
class MatchdayWinnersService
{
    public function __construct(
        private readonly Connection $db,
        private readonly MatchdayScorer $scorer = new MatchdayScorer(),
        private readonly RankingBuilder $builder = new RankingBuilder(),
    ) {
    }

    /**
     * Der zuletzt beendete Spieltag mit seinen Siegern, für die Startseite.
     *
     * @param array<string, mixed> $season
     *
     * @return array{matchday: int, points: int, winners: list<array{member: int, name: string}>}|null
     */
    public function latest(array $season): array|null
    {
        // shortcut: berechnet alle Spieltage der Saison, bei Last einen Zwischenspeicher ergänzen
        $matchdays = $this->build($season)['matchdays'];

        return [] === $matchdays ? null : $matchdays[\count($matchdays) - 1];
    }

    /**
     * @param array<string, mixed> $season
     *
     * @return array{matchdays: list<array{matchday: int, points: int, winners: list<array{member: int, name: string}>}>, wins: list<array{member: int, name: string, count: int}>, highest: array{points: int, entries: list<array{matchday: int, member: int, name: string}>}}
     */
    public function build(array $season): array
    {
        $seasonId = (int) $season['id'];
        $results = $open = [];

        foreach ($this->db->fetchAllAssociative('SELECT id, matchday, status, finalHome, finalAway FROM tl_tippspiel_fixture WHERE pid = ?', [$seasonId]) as $fixture) {
            $matchday = (int) $fixture['matchday'];

            if ('finished' === $fixture['status'] && null !== $fixture['finalHome'] && null !== $fixture['finalAway']) {
                $results[$matchday][(int) $fixture['id']] = new Scoreline((int) $fixture['finalHome'], (int) $fixture['finalAway']);
            } else {
                $open[$matchday] = true;
            }
        }

        $predictions = $names = [];

        foreach ($this->db->fetchAllAssociative(
            'SELECT p.member, p.fixture, p.goalsHome, p.goalsAway, f.matchday, m.username
             FROM tl_tippspiel_prediction p JOIN tl_tippspiel_fixture f ON f.id = p.fixture LEFT JOIN tl_member m ON m.id = p.member
             WHERE f.pid = ?',
            [$seasonId],
        ) as $tip) {
            $member = (int) $tip['member'];
            $predictions[(int) $tip['matchday']][$member][(int) $tip['fixture']] = new Scoreline((int) $tip['goalsHome'], (int) $tip['goalsAway']);
            $names[$member] = (string) ($tip['username'] ?? '') ?: DeletedMember::NAME;
        }

        $rules = SeasonRules::scoring($season);
        $bonus = SeasonRules::matchdayBonus($season);
        $matchdays = $count = [];
        $highest = ['points' => 0, 'entries' => []];

        ksort($results);

        foreach ($results as $matchday => $matchdayResults) {
            // in einer laufenden Saison zählt ein Spieltag erst, wenn alle Spiele beendet sind; in abgeschlossenen Saisons bleibt ein Spiel ohne Ergebnis außer Betracht
            if (isset($open[$matchday]) && (int) ($season['active'] ?? 1)) {
                continue;
            }

            $stats = $this->scorer->score($matchdayResults, $predictions[$matchday] ?? [], $rules, $bonus)['stats'];
            $winners = [];
            $points = 0;

            foreach ($this->builder->build(array_values(array_filter($stats, static fn (RankingStats $s): bool => $s->tips > 0))) as $row) {
                if (1 === $row->place) {
                    $winners[] = ['member' => $row->stats->memberId, 'name' => $names[$row->stats->memberId] ?? DeletedMember::NAME];
                    $points = $row->stats->points;
                    $count[$row->stats->memberId] = ($count[$row->stats->memberId] ?? 0) + 1;
                }
            }

            if ([] === $winners) {
                continue;
            }

            $matchdays[] = ['matchday' => $matchday, 'points' => $points, 'winners' => $winners];

            if ($points > $highest['points']) {
                $highest = ['points' => $points, 'entries' => []];
            }

            if ($points === $highest['points']) {
                foreach ($winners as $winner) {
                    $highest['entries'][] = ['matchday' => $matchday] + $winner;
                }
            }
        }

        $wins = [];

        foreach ($count as $member => $n) {
            $wins[] = ['member' => $member, 'name' => $names[$member] ?? DeletedMember::NAME, 'count' => $n];
        }

        usort($wins, static fn (array $a, array $b): int => $b['count'] <=> $a['count'] ?: strcasecmp($a['name'], $b['name']));

        return ['matchdays' => $matchdays, 'wins' => $wins, 'highest' => $highest];
    }
}
