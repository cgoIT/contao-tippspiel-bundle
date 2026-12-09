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

use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Tabelle und Spielplan einer Saison aus den gespeicherten Ergebnissen.
 */
class LeagueService
{
    public function __construct(
        private readonly Connection $db,
        private readonly LiveScoreProvider $liveScores,
        private readonly ClockInterface $clock,
        private readonly LeagueTable $table = new LeagueTable(),
    ) {
    }

    /**
     * Spieltage mit mindestens einem beendeten oder laufenden Spiel.
     *
     * @return list<int>
     */
    public function ratedMatchdays(int $seasonId): array
    {
        return array_map(intval(...), $this->db->fetchFirstColumn("SELECT DISTINCT matchday FROM tl_tippspiel_fixture WHERE pid = ? AND status IN ('finished', 'live') ORDER BY matchday", [$seasonId]));
    }

    /**
     * Tabelle nach dem Spieltag $upTo; laufende Spiele zählen vorläufig und markieren ihre Vereine.
     *
     * @param array<string, mixed> $season
     *
     * @return array{rows: list<array<string, mixed>>, live: bool}
     */
    public function table(array $season, int $upTo): array
    {
        $seasonId = (int) $season['id'];
        $clubs = array_map(intval(...), $this->db->fetchFirstColumn('SELECT club FROM tl_tippspiel_season_club WHERE pid = ?', [$seasonId]));

        $names = $this->db->fetchAllKeyValue('SELECT id, name FROM tl_tippspiel_club');
        $logos = $this->db->fetchAllAssociativeIndexed("SELECT id, COALESCE(NULLIF(abbreviation, ''), shortName) AS abbr, COALESCE(NULLIF(displayName, ''), shortName) AS shortName, logo FROM tl_tippspiel_club");

        $results = [];
        $liveClubs = [];
        $form = [];

        foreach ($this->db->fetchAllAssociative('SELECT id, matchday, homeClub, awayClub, status, finalHome, finalAway FROM tl_tippspiel_fixture WHERE pid = ? AND matchday <= ? ORDER BY matchday, kickoff, id', [$seasonId, $upTo]) as $f) {
            if ('finished' === $f['status'] && null !== $f['finalHome'] && null !== $f['finalAway']) {
                $results[] = [(int) $f['homeClub'], (int) $f['awayClub'], new Scoreline((int) $f['finalHome'], (int) $f['finalAway'])];
                $diff = (int) $f['finalHome'] <=> (int) $f['finalAway'];

                $form[(int) $f['homeClub']][] = 1 === $diff ? 'W' : (0 === $diff ? 'D' : 'L');
                $form[(int) $f['awayClub']][] = 1 === $diff ? 'L' : (0 === $diff ? 'D' : 'W');
            } elseif ('live' === $f['status']) {
                $results[] = [(int) $f['homeClub'], (int) $f['awayClub'], $this->liveScores->score((int) $f['id'])];
                $liveClubs[(int) $f['homeClub']] = $liveClubs[(int) $f['awayClub']] = true;
            }
        }

        $adjustments = [];

        foreach ($this->db->fetchAllAssociative('SELECT club, points FROM tl_tippspiel_adjustment WHERE pid = ? AND fromMatchday <= ?', [$seasonId, $upTo]) as $a) {
            $adjustments[(int) $a['club']] = ($adjustments[(int) $a['club']] ?? 0) + (int) $a['points'];
        }

        $rows = [];

        foreach ($this->table->build($clubs, $results, $adjustments, (int) $season['tableWinPoints'], (int) $season['tableDrawPoints']) as $row) {
            $rows[] = [
                'club' => $row->clubId,
                'name' => $names[$row->clubId] ?? '#'.$row->clubId,
                'shortName' => $logos[$row->clubId]['shortName'] ?? '' ?: ($names[$row->clubId] ?? ''),
                'logo' => $logos[$row->clubId]['logo'] ?? '',
                'place' => $row->place,
                'played' => $row->played,
                'won' => $row->won,
                'drawn' => $row->drawn,
                'lost' => $row->lost,
                'goalsFor' => $row->goalsFor,
                'goalsAgainst' => $row->goalsAgainst,
                'difference' => $row->goalDifference(),
                'points' => $row->points,
                'adjustment' => $row->adjustment,
                'form' => \array_slice($form[$row->clubId] ?? [], -5),
                'live' => isset($liveClubs[$row->clubId]),
            ];
        }

        return ['rows' => $rows, 'live' => [] !== $liveClubs];
    }

    /**
     * Spiele eines Spieltags mit Endstand, bei laufenden Spielen mit Zwischenstand.
     *
     * @return list<array<string, mixed>>
     */
    public function schedule(int $seasonId, int $matchday): array
    {
        $fixtures = $this->db->fetchAllAssociative(
            'SELECT f.id, f.kickoff, f.status, f.halftimeHome, f.halftimeAway, f.finalHome, f.finalAway, h.name AS homeName, a.name AS awayName, COALESCE(NULLIF(h.abbreviation, \'\'), h.shortName) AS homeAbbr, h.logo AS homeLogo, COALESCE(NULLIF(a.abbreviation, \'\'), a.shortName) AS awayAbbr, COALESCE(NULLIF(h.displayName, \'\'), h.shortName) AS homeShort, COALESCE(NULLIF(a.displayName, \'\'), a.shortName) AS awayShort, a.logo AS awayLogo
             FROM tl_tippspiel_fixture f
             JOIN tl_tippspiel_club h ON h.id = f.homeClub
             JOIN tl_tippspiel_club a ON a.id = f.awayClub
             WHERE f.pid = ? AND f.matchday = ?
             ORDER BY f.kickoff, f.id',
            [$seasonId, $matchday],
        );

        $now = $this->clock->now()->getTimestamp();

        foreach ($fixtures as &$fixture) {
            $fixture['isLive'] = 'live' === $fixture['status'];
            $fixture['isFinished'] = 'finished' === $fixture['status'] && null !== $fixture['finalHome'];
            $fixture['started'] = (int) $fixture['kickoff'] <= $now;

            if ($fixture['isLive']) {
                $score = $this->liveScores->score((int) $fixture['id']);

                $fixture['finalHome'] = $score->home;
                $fixture['finalAway'] = $score->away;
            }
        }

        return $fixtures;
    }
}
