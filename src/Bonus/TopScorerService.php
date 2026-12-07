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
use Symfony\Component\Clock\ClockInterface;

/**
 * Spielerfragen (5a): Namensvorschläge aus den Torschützen früherer Saisons und Lösung „Torschützenkönig“
 * aus den Toren der Datenquelle. Es gibt keine Kader, Spieler sind Namen.
 */
class TopScorerService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Torschützen der letzten drei Saisons mit Toren (Eigentore zählen nicht), alphabetisch.
     *
     * @return list<string>
     */
    public function suggestions(): array
    {
        return array_map(
            'strval',
            $this->db->fetchFirstColumn(
                "SELECT DISTINCT g.scorer FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid
             WHERE g.ownGoal = 0 AND g.scorer <> '' AND f.pid IN (SELECT id FROM (SELECT DISTINCT s.id, s.yearStart FROM tl_tippspiel_season s JOIN tl_tippspiel_fixture f2 ON f2.pid = s.id JOIN tl_tippspiel_goal g2 ON g2.pid = f2.id ORDER BY s.yearStart DESC LIMIT 3) recent)
             ORDER BY g.scorer",
            ),
        );
    }

    /**
     * Torschützenkönige der Saison: alle mit der höchsten Trefferzahl (Eigentore zählen nicht, Elfmeter schon).
     *
     * @return array<string, int> Name => Tore
     */
    public function topScorers(int $seasonId): array
    {
        $goals = array_map(
            'intval',
            $this->db->fetchAllKeyValue(
                "SELECT g.scorer, COUNT(*) FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid
             WHERE f.pid = ? AND g.ownGoal = 0 AND g.scorer <> '' GROUP BY g.scorer",
                [$seasonId],
            ),
        );

        if ([] === $goals) {
            return [];
        }

        $max = max($goals);

        return array_filter($goals, static fn (int $n): bool => $n === $max);
    }

    /**
     * Trägt die Torschützenkönige als Lösung ein und ordnet abweichend geschriebene Tipps („Harry Kane“ zu „H. Kane“)
     * über Nachname und Anfangsbuchstabe zu.
     *
     * @return array{added: list<string>, aliases: list<string>, unmatched: list<string>}|null null, wenn es keine Spielerfrage ist
     */
    public function apply(int $questionId): array|null
    {
        $question = $this->db->fetchAssociative('SELECT pid, type FROM tl_tippspiel_bonus_question WHERE id = ?', [$questionId]);

        if (false === $question || 'player' !== $question['type']) {
            return null;
        }

        $known = [];

        foreach ($this->db->fetchFirstColumn('SELECT player FROM tl_tippspiel_bonus_solution WHERE pid = ?', [$questionId]) as $name) {
            $known[AnswerKey::player((string) $name)] = true;
        }

        $kings = $this->topScorers((int) $question['pid']);
        $result = ['added' => [], 'aliases' => [], 'unmatched' => []];

        foreach (array_keys($kings) as $name) {
            if (!isset($known[AnswerKey::player($name)])) {
                $this->insert($questionId, $name);

                $known[AnswerKey::player($name)] = true;
                $result['added'][] = $name;
            }
        }

        foreach (array_unique(array_map('strval', $this->db->fetchFirstColumn("SELECT player FROM tl_tippspiel_bonus_prediction WHERE question = ? AND player <> ''", [$questionId]))) as $tip) {
            if (isset($known[AnswerKey::player($tip)])) {
                continue;
            }

            if ($this->matchesAny($tip, array_keys($kings))) {
                $this->insert($questionId, $tip);

                $known[AnswerKey::player($tip)] = true;
                $result['aliases'][] = $tip;
            } else {
                $result['unmatched'][] = $tip;
            }
        }

        return $result;
    }

    /**
     * @param list<string> $scorers
     */
    private function matchesAny(string $tip, array $scorers): bool
    {
        [$tipInitial, $tipSurname] = $this->parts($tip);

        foreach ($scorers as $scorer) {
            [$initial, $surname] = $this->parts($scorer);

            if ($surname === $tipSurname && ('' === $tipInitial || $initial === $tipInitial)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{string, string} Anfangsbuchstabe des ersten Wortes (leer bei nur einem Wort) und Nachname
     */
    private function parts(string $name): array
    {
        $words = explode(' ', substr(AnswerKey::player($name), 2));
        $surname = array_pop($words);

        return [[] === $words ? '' : mb_substr($words[0], 0, 1), (string) $surname];
    }

    private function insert(int $questionId, string $name): void
    {
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => $questionId, 'tstamp' => $this->clock->now()->getTimestamp(), 'club' => 0, 'player' => $name]);
    }
}
