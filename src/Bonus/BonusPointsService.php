<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Bonus;

use Doctrine\DBAL\Connection;

/**
 * Bonuspunkte je Mitglied und Frage einer Saison. Eine Frage zählt ab ihrem Verrechnungsspieltag (calcMatchday).
 */
class BonusPointsService
{
    public function __construct(
        private readonly Connection $db,
        private readonly BonusScorer $scorer = new BonusScorer(),
    ) {
    }

    /**
     * @return array<int, int> Mitglied => Punkte aller Fragen mit calcMatchday <= $upToMatchday
     */
    public function totals(int $seasonId, int $upToMatchday): array
    {
        $totals = [];

        foreach ($this->perQuestion($seasonId, $upToMatchday) as $members) {
            foreach ($members as $member => $points) {
                $totals[$member] = ($totals[$member] ?? 0) + $points;
            }
        }

        return $totals;
    }

    /**
     * @return array<int, array<int, int>> Frage => Mitglied => Punkte
     */
    public function perQuestion(int $seasonId, int $upToMatchday): array
    {
        $questions = $this->db->fetchFirstColumn('SELECT id FROM tl_tippspiel_bonus_question WHERE pid = ? AND active = 1 AND calcMatchday <= ?', [$seasonId, $upToMatchday]);

        if ([] === $questions) {
            return [];
        }

        $ids = implode(',', array_map(intval(...), $questions)); // nur Integer

        $solutions = $tiers = $answers = [];
        $solutionRows = $this->db->fetchAllAssociative("SELECT pid, club, player, playerId FROM tl_tippspiel_bonus_solution WHERE pid IN ($ids)");
        $answerRows = $this->db->fetchAllAssociative("SELECT member, question, club, player, playerId, submittedAt FROM tl_tippspiel_bonus_prediction WHERE question IN ($ids)");
        $aliases = AnswerKey::aliases([...$solutionRows, ...$answerRows]);

        foreach ($solutionRows as $row) {
            if (null !== $key = AnswerKey::ofRow($row, $aliases)) {
                $solutions[(int) $row['pid']][] = $key;
            }
        }

        $schedule = $this->schedule($seasonId);

        foreach ($this->db->fetchAllAssociative("SELECT pid, untilAt, untilMatchday, points FROM tl_tippspiel_bonus_tier WHERE pid IN ($ids)") as $row) {
            if (null !== $until = $schedule->resolve(null === $row['untilAt'] ? null : (int) $row['untilAt'], null === $row['untilMatchday'] ? null : (int) $row['untilMatchday'])) {
                $tiers[(int) $row['pid']][] = [$until, (int) $row['points']];
            }
        }

        foreach ($answerRows as $row) {
            if (null !== $key = AnswerKey::ofRow($row, $aliases)) {
                $answers[(int) $row['question']][(int) $row['member']][] = [$key, (int) $row['submittedAt']];
            }
        }

        $result = [];

        foreach ($answers as $question => $byMember) {
            foreach ($byMember as $member => $given) {
                $result[$question][$member] = $this->scorer->score($given, $solutions[$question] ?? [], $tiers[$question] ?? []);
            }
        }

        return $result;
    }

    public function schedule(int $seasonId): BonusSchedule
    {
        $first = $last = [];

        foreach ($this->db->fetchAllAssociative('SELECT matchday, MIN(kickoff) AS firstKickoff, MAX(kickoff) AS lastKickoff FROM tl_tippspiel_fixture WHERE pid = ? GROUP BY matchday', [$seasonId]) as $row) {
            $first[(int) $row['matchday']] = (int) $row['firstKickoff'];
            $last[(int) $row['matchday']] = (int) $row['lastKickoff'];
        }

        $lead = (int) $this->db->fetchOne('SELECT closingLeadMinutes FROM tl_tippspiel_season WHERE id = ?', [$seasonId]);

        return new BonusSchedule($first, $lead, $last);
    }
}
