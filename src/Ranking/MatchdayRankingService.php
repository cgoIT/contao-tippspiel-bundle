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

use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Member\DeletedMember;
use Cgoit\TippspielBundle\Prediction\PredictionWindow;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Spieltagsrangliste: Punkte je Spiel, Summe und Platz. Fremde Tipps erscheinen erst nach Tippschluss.
 */
class MatchdayRankingService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
        private readonly LiveScoreProvider $liveScores,
        private readonly MatchdayScorer $scorer = new MatchdayScorer(),
        private readonly RankingBuilder $builder = new RankingBuilder(),
    ) {
    }

    /**
     * Der höchste Spieltag, dessen erstes Spiel heute oder früher angestoßen wird, sonst der erste.
     */
    public function defaultMatchday(int $seasonId): int
    {
        $endOfToday = $this->clock->now()->setTimezone(new \DateTimeZone(date_default_timezone_get()))->setTime(23, 59, 59);
        $matchday = $this->db->fetchOne('SELECT MAX(matchday) FROM tl_tippspiel_fixture WHERE pid = ? AND kickoff <= ?', [$seasonId, $endOfToday->getTimestamp()]);

        return false === $matchday || null === $matchday ? 1 : (int) $matchday;
    }

    /**
     * @param array<string, mixed> $season
     *
     * @return array{fixtures: list<array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    public function build(array $season, int $matchday, int $viewerId, bool $withLive = false, bool $everyone = false): array
    {
        $window = new PredictionWindow((int) $season['closingLeadMinutes']);
        $now = $this->clock->now();

        $fixtures = $this->db->fetchAllAssociative(
            'SELECT f.id, f.kickoff, f.status, f.finalHome, f.finalAway, h.name AS homeName, a.name AS awayName, COALESCE(NULLIF(h.abbreviation, \'\'), h.shortName) AS homeAbbr, h.logo AS homeLogo, COALESCE(NULLIF(a.abbreviation, \'\'), a.shortName) AS awayAbbr, a.logo AS awayLogo
             FROM tl_tippspiel_fixture f
             JOIN tl_tippspiel_club h ON h.id = f.homeClub
             JOIN tl_tippspiel_club a ON a.id = f.awayClub
             WHERE f.pid = ? AND f.matchday = ?
             ORDER BY f.kickoff, f.id',
            [(int) $season['id'], $matchday],
        );

        $results = [];

        foreach ($fixtures as &$fixture) {
            $fixture['open'] = $window->isOpen((int) $fixture['kickoff'], $now);
            $fixture['isLive'] = $withLive && 'live' === $fixture['status'];
            $fixture['scoreHome'] = $fixture['scoreAway'] = null;

            if ('finished' === $fixture['status'] && null !== $fixture['finalHome'] && null !== $fixture['finalAway']) {
                $results[(int) $fixture['id']] = new Scoreline((int) $fixture['finalHome'], (int) $fixture['finalAway']);
            } elseif ($fixture['isLive']) {
                $results[(int) $fixture['id']] = $this->liveScores->score((int) $fixture['id']);
            }

            if (isset($results[(int) $fixture['id']])) {
                $fixture['scoreHome'] = $results[(int) $fixture['id']]->home;
                $fixture['scoreAway'] = $results[(int) $fixture['id']]->away;
            }
        }

        unset($fixture);

        $tips = $this->db->fetchAllAssociative(
            'SELECT p.member, p.fixture, p.goalsHome, p.goalsAway, m.username
             FROM tl_tippspiel_prediction p
             JOIN tl_tippspiel_fixture f ON f.id = p.fixture
             LEFT JOIN tl_member m ON m.id = p.member
             WHERE f.pid = ? AND f.matchday = ?',
            [(int) $season['id'], $matchday],
        );

        $predictions = $names = $raw = [];

        foreach ($tips as $tip) {
            $member = (int) $tip['member'];
            $predictions[$member][(int) $tip['fixture']] = new Scoreline((int) $tip['goalsHome'], (int) $tip['goalsAway']);
            $raw[$member][(int) $tip['fixture']] = $tip;
            $names[$member] = (string) ($tip['username'] ?? '') ?: DeletedMember::NAME;
        }

        $others = [];

        foreach ($everyone ? $this->participants($season) : [] as $participant) {
            $member = (int) $participant['id'];
            $others[] = $member;
            $names[$member] ??= (string) $participant['username'];
        }

        $scored = $this->scorer->score($results, $predictions, SeasonRules::scoring($season), SeasonRules::matchdayBonus($season), $others);
        $ranked = [];

        foreach ($this->builder->build(array_values(array_filter($scored['stats'], static fn (RankingStats $s): bool => $s->tips > 0))) as $row) {
            $ranked[$row->stats->memberId] = $row;
        }

        $rows = [];

        foreach ($scored['stats'] as $stats) {
            $member = $stats->memberId;
            $cells = [];

            foreach ($fixtures as $fixture) {
                $id = (int) $fixture['id'];
                $tip = $raw[$member][$id] ?? null;
                $visible = null !== $tip && ($member === $viewerId || !$fixture['open']);

                $cells[$id] = [
                    'hasTip' => null !== $tip,
                    'visible' => $visible,
                    'home' => $visible ? (int) $tip['goalsHome'] : null,
                    'away' => $visible ? (int) $tip['goalsAway'] : null,
                    'points' => $scored['points'][$member][$id] ?? null,
                    'exact' => $visible && isset($results[$id]) && $results[$id]->home === (int) $tip['goalsHome'] && $results[$id]->away === (int) $tip['goalsAway'],
                ];
            }

            $rows[] = [
                'member' => $member,
                'name' => $names[$member],
                'own' => $member === $viewerId,
                'place' => isset($ranked[$member]) ? $ranked[$member]->place : null,
                'position' => isset($ranked[$member]) ? $ranked[$member]->position : PHP_INT_MAX,
                'points' => $stats->points,
                'bonus' => $stats->matchdayBonus,
                'cells' => $cells,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$a['position'], $a['member']] <=> [$b['position'], $b['member']]);

        return ['fixtures' => $fixtures, 'rows' => $rows];
    }

    /**
     * Laufende Saison: alle freigeschalteten Mitglieder; vergangene: wer in der Saison getippt hat.
     *
     * @param array<string, mixed> $season
     *
     * @return list<array<string, mixed>>
     */
    private function participants(array $season): array
    {
        if (empty($season['active'])) {
            return $this->db->fetchAllAssociative(
                'SELECT DISTINCT m.id, m.username FROM tl_member m
                 JOIN tl_tippspiel_prediction p ON p.member = m.id
                 JOIN tl_tippspiel_fixture f ON f.id = p.fixture
                 WHERE f.pid = ?',
                [(int) $season['id']],
            );
        }

        return $this->db->fetchAllAssociative(
            "SELECT id, username FROM tl_member
             WHERE (disable = '' OR disable = '0' OR disable IS NULL) AND (tippspielPending = '' OR tippspielPending = '0' OR tippspielPending IS NULL)",
        );
    }
}
