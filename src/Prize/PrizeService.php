<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Prize;

use Cgoit\TippspielBundle\Member\DeletedMember;
use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Cgoit\TippspielBundle\Ranking\RankingBuilder;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;

/**
 * Einsätze, Pott und Gewinnverteilung einer Saison (4.3) nach dem aktuellen Stand.
 */
class PrizeService
{
    public function __construct(
        private readonly Connection $db,
        private readonly SeasonRankingService $ranking,
        private readonly MatchdayWinnersService $winners,
        private readonly RankingBuilder $builder = new RankingBuilder(),
    ) {
    }

    /**
     * Zahlungsstand: Pflichtige (aktive Mitglieder mit Einsatzpflicht, die in der Saison getippt haben), Zahler und offene Namen.
     *
     * @param array<string, mixed> $season
     *
     * @return array{stake: float, due: int, paid: int, paidSum: float, open: list<string>}
     */
    public function payments(array $season): array
    {
        $payers = $this->payers($season);
        $paid = array_map(intval(...), $this->db->fetchFirstColumn('SELECT member FROM tl_tippspiel_stake WHERE pid = ? AND paid = 1', [(int) $season['id']]));
        $open = array_diff($payers, $paid);
        $names = $this->names();
        $stake = (float) $season['stakeAmount'];

        return [
            'stake' => $stake,
            'due' => \count($payers),
            'paid' => \count(array_intersect($payers, $paid)),
            'paidSum' => $stake * \count(array_intersect($payers, $paid)),
            'open' => array_values(array_map(static fn (int $id): string => $names[$id] ?? DeletedMember::NAME, $open)),
        ];
    }

    /**
     * Hat das Mitglied den Einsatz zu zahlen und noch nicht bezahlt? Für den Hinweis nach der Anmeldung.
     *
     * @param array<string, mixed> $season
     */
    public function owes(array $season, int $memberId): bool
    {
        if (!(int) ($season['prizesActive'] ?? 0) || !(int) $season['active']) {
            return false;
        }

        $pays = $this->db->fetchOne('SELECT tippspielPaysStake FROM tl_member WHERE id = ?', [$memberId]);

        return false !== $pays && (int) $pays > 0
            && 0 === (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_stake WHERE pid = ? AND member = ? AND paid = 1', [(int) $season['id'], $memberId]);
    }

    /**
     * Verteilung nach aktuellem Stand. Eine unplausible Konfiguration steht in "errors" und verhindert die Beträge.
     *
     * @param array<string, mixed> $season
     *
     * @return array{pot: float, payers: int, stake: float, mode: string, ranks: list<float>, rankPot: float, matchdayPot: float, highestPot: float, errors: list<string>, places: list<array{place: int, amount: float, members: list<array{member: int, name: string}>}>, matchdayWins: list<array{member: int, name: string, count: int, amount: float}>, highest: list<array{member: int, name: string, matchday: int, amount: float}>}
     */
    public function distribution(array $season, int $viewerId): array
    {
        $seasonId = (int) $season['id'];
        $payers = $this->payers($season);
        $stake = (float) $season['stakeAmount'];
        $pot = $stake * \count($payers);
        $mode = 'fixed' === ($season['prizeMode'] ?? '') ? 'fixed' : 'percentage';
        $ranks = array_map(floatval(...), $this->db->fetchFirstColumn('SELECT amount FROM tl_tippspiel_prize WHERE pid = ? ORDER BY place', [$seasonId]));
        $perWin = (float) ($season['prizeMatchdayWin'] ?? 0);
        $matchdayCount = (int) $this->db->fetchOne('SELECT COUNT(DISTINCT matchday) FROM tl_tippspiel_fixture WHERE pid = ?', [$seasonId]);
        $matchdayPot = $perWin * $matchdayCount;
        $highestPot = (float) ($season['prizeHighest'] ?? 0);
        $rankPot = $pot - $matchdayPot - $highestPot;
        $errors = [];

        if ($rankPot < 0) {
            $errors[] = 'pot_too_small';
        } elseif ('percentage' === $mode && abs(array_sum($ranks) - 100) > 0.001) {
            $errors[] = 'percentage_sum';
        } elseif ('fixed' === $mode && abs(array_sum($ranks) - $rankPot) > 0.005) {
            $errors[] = 'fixed_sum';
        }

        $result = ['pot' => $pot, 'payers' => \count($payers), 'stake' => $stake, 'mode' => $mode, 'ranks' => $ranks, 'rankPot' => $rankPot, 'matchdayPot' => $matchdayPot, 'highestPot' => $highestPot, 'errors' => $errors, 'places' => [], 'matchdayWins' => [], 'highest' => []];

        if ([] !== $errors) {
            return $result;
        }

        $names = $this->names();
        $name = static fn (int $id): string => $names[$id] ?? DeletedMember::NAME;

        // Plätze nur unter den Zahlungspflichtigen; Gleichplatzierte teilen die Summe der von ihnen belegten Gewinnränge
        $stats = array_values(array_map(static fn (array $row) => $row['stats'], array_filter($this->ranking->build($season, $viewerId)['rows'], static fn (array $row): bool => \in_array($row['member'], $payers, true))));
        $byPlace = [];

        foreach ($this->builder->build($stats) as $row) {
            $byPlace[$row->place][] = $row->stats->memberId;
        }

        foreach ($byPlace as $place => $members) {
            if ($place > \count($ranks)) {
                break;
            }

            $sum = array_sum(\array_slice($ranks, $place - 1, \count($members)));
            $amount = ('percentage' === $mode ? $rankPot * $sum / 100 : $sum) / \count($members);
            $result['places'][] = ['place' => $place, 'amount' => round($amount, 2), 'members' => array_map(static fn (int $id): array => ['member' => $id, 'name' => $name($id)], $members)];
        }

        $data = $this->winners->build($season);

        if ($perWin > 0) {
            $wins = [];

            foreach ($data['matchdays'] as $matchday) {
                $eligible = array_values(array_filter($matchday['winners'], static fn (array $w): bool => \in_array($w['member'], $payers, true)));

                foreach ($eligible as $winner) {
                    $wins[$winner['member']]['count'] = ($wins[$winner['member']]['count'] ?? 0) + 1;
                    $wins[$winner['member']]['amount'] = ($wins[$winner['member']]['amount'] ?? 0.0) + $perWin / \count($eligible);
                }
            }

            foreach ($wins as $member => $win) {
                $result['matchdayWins'][] = ['member' => $member, 'name' => $name($member), 'count' => $win['count'], 'amount' => round($win['amount'], 2)];
            }

            usort($result['matchdayWins'], static fn (array $a, array $b): int => $b['amount'] <=> $a['amount'] ?: strcasecmp($a['name'], $b['name']));
        }

        if ($highestPot > 0) {
            $entries = array_values(array_filter($data['highest']['entries'], static fn (array $e): bool => \in_array($e['member'], $payers, true)));

            if ('youngest' === ($season['prizeHighestMode'] ?? '') && [] !== $entries) {
                $latest = max(array_column($entries, 'matchday'));
                $entries = array_values(array_filter($entries, static fn (array $e): bool => $e['matchday'] === $latest));
            }

            foreach ($entries as $entry) {
                $result['highest'][] = ['member' => $entry['member'], 'name' => $entry['name'], 'matchday' => $entry['matchday'], 'amount' => round($highestPot / \count($entries), 2)];
            }
        }

        return $result;
    }

    /**
     * Läuft die Saison, zahlt jeder aktive Tipper mit Einsatzpflicht (und wer schon bezahlt hat). Eine abgeschlossene Saison
     * ist eingefroren: Es zählt nur die gespeicherte Einsatzliste, spätere Mitglieder ändern nichts mehr.
     *
     * @param array<string, mixed> $season
     *
     * @return list<int>
     */
    private function payers(array $season): array
    {
        $sql = (int) $season['active']
            ? "SELECT id FROM tl_member WHERE tippspielPaysStake = 1 AND disable = '' UNION SELECT member FROM tl_tippspiel_stake WHERE pid = ? AND paid = 1"
            : 'SELECT member FROM tl_tippspiel_stake WHERE pid = ?';

        return array_map(intval(...), $this->db->fetchFirstColumn($sql, [(int) $season['id']]));
    }

    /**
     * @return array<int, string>
     */
    private function names(): array
    {
        return array_map(strval(...), $this->db->fetchAllKeyValue('SELECT id, username FROM tl_member'));
    }
}
