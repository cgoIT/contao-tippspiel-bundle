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

use Cgoit\TippspielBundle\Squad\PlayerLinker;
use Cgoit\TippspielBundle\Squad\PlayerLookup;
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
        private readonly PlayerLookup $lookup,
        private readonly PlayerLinker $linker,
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
            strval(...),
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
            intval(...),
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

        $seasonId = (int) $question['pid'];

        $this->linker->linkGoals($seasonId);
        $this->linker->linkAnswers($seasonId);

        $known = [];

        foreach ($this->db->fetchAllAssociative('SELECT player, playerId FROM tl_tippspiel_bonus_solution WHERE pid = ?', [$questionId]) as $row) {
            $known[AnswerKey::player((string) $row['player'])] = true;

            if ((int) $row['playerId'] > 0) {
                $known[AnswerKey::playerId((int) $row['playerId'])] = true;
            }
        }

        $kings = $this->topScorers($seasonId);
        $result = ['added' => [], 'aliases' => [], 'unmatched' => []];

        foreach (array_keys($kings) as $name) {
            $playerId = $this->playerId($seasonId, $name);

            if (!isset($known[AnswerKey::player($name)]) && !($playerId > 0 && isset($known[AnswerKey::playerId($playerId)]))) {
                $this->insert($questionId, $name, $playerId);

                $known[AnswerKey::player($name)] = true;
                $playerId > 0 && $known[AnswerKey::playerId($playerId)] = true;
                $result['added'][] = $name;
            }
        }

        $tips = [];

        foreach ($this->db->fetchAllAssociative("SELECT player, playerId FROM tl_tippspiel_bonus_prediction WHERE question = ? AND player <> ''", [$questionId]) as $row) {
            $tips[(string) $row['player']] = (int) $row['playerId'];
        }

        foreach ($tips as $tip => $tipPlayerId) {
            if (isset($known[AnswerKey::player($tip)]) || ($tipPlayerId > 0 && isset($known[AnswerKey::playerId($tipPlayerId)]))) {
                continue;
            }

            if ($this->matchesAny($tip, array_keys($kings))) {
                $this->insert($questionId, $tip, $tipPlayerId);

                $known[AnswerKey::player($tip)] = true;
                $tipPlayerId > 0 && $known[AnswerKey::playerId($tipPlayerId)] = true;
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

    /**
     * Spieler-ID des Torschützen: über die Torschützen-Kennung der Datenquelle, sonst über den Namen im Kader.
     */
    private function playerId(int $seasonId, string $name): int
    {
        $id = $this->db->fetchOne(
            'SELECT p.pid FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid JOIN tl_tippspiel_player_source p ON p.externalId = g.scorerExternalId WHERE f.pid = ? AND g.scorer = ? AND g.scorerExternalId > 0 LIMIT 1',
            [$seasonId, $name],
        );

        return false !== $id ? (int) $id : $this->lookup->find($seasonId, $name);
    }

    private function insert(int $questionId, string $name, int $playerId = 0): void
    {
        $this->db->insert('tl_tippspiel_bonus_solution', ['pid' => $questionId, 'tstamp' => $this->clock->now()->getTimestamp(), 'club' => 0, 'player' => $name, 'playerId' => $playerId]);
    }
}
