<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Squad;

use Doctrine\DBAL\Connection;

/**
 * Verknüpft vorhandene Antworten und Tore mit den Spielern des Kaders. Wiederholbar; nur eindeutige Treffer werden gesetzt.
 */
class PlayerLinker
{
    public function __construct(
        private readonly Connection $db,
        private readonly PlayerLookup $lookup,
    ) {
    }

    /**
     * Ordnet Antworten (Tipps und Lösungen) der Spielerfragen einer Saison, die nur als Name vorliegen, einem Spieler zu.
     *
     * @return int Anzahl zugeordneter Antworten
     */
    public function linkAnswers(int $seasonId): int
    {
        $linked = 0;

        foreach (['tl_tippspiel_bonus_prediction' => 'question', 'tl_tippspiel_bonus_solution' => 'pid'] as $table => $questionColumn) {
            $rows = $this->db->fetchAllAssociative(\sprintf("SELECT t.id, t.player FROM %s t JOIN tl_tippspiel_bonus_question q ON q.id = t.%s WHERE q.pid = ? AND q.type = 'player' AND t.playerId = 0 AND t.player <> ''", $table, $questionColumn), [$seasonId]);

            foreach ($rows as $row) {
                $id = $this->lookup->find($seasonId, (string) $row['player']);

                if ($id > 0) {
                    $this->db->update($table, ['playerId' => $id, 'player' => $this->db->fetchOne('SELECT name FROM tl_tippspiel_player WHERE id = ?', [$id])], ['id' => $row['id']]);
                    ++$linked;
                }
            }
        }

        return $linked;
    }

    /**
     * Merkt sich zu Spielern des Kaders die Torschützen-Kennungen der Spieldatenquelle (auch mehrere je Spieler), damit Tore über die ID zugeordnet werden.
     *
     * @return int Anzahl neu verknüpfter Spieler
     */
    public function linkGoals(int $seasonId): int
    {
        $linked = 0;
        $known = array_flip(array_map(intval(...), $this->db->fetchFirstColumn('SELECT externalId FROM tl_tippspiel_player_source')));

        $goals = $this->db->fetchAllAssociative(
            "SELECT DISTINCT g.scorerExternalId, g.scorer, CASE WHEN g.scoringSide = 'home' THEN f.homeClub ELSE f.awayClub END AS club
             FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid
             WHERE f.pid = ? AND g.ownGoal = 0 AND g.scorerExternalId > 0 AND g.scorer <> ''",
            [$seasonId],
        );

        foreach ($goals as $goal) {
            $external = (int) $goal['scorerExternalId'];

            if (isset($known[$external])) {
                continue;
            }

            // Erst im Kader des Vereins, der das Tor erzielt hat; sonst in der ganzen Saison (Wechsel während der Saison)
            $id = $this->lookup->find($seasonId, (string) $goal['scorer'], (int) $goal['club']) ?: $this->lookup->find($seasonId, (string) $goal['scorer']);

            if ($id > 0) {
                $this->db->insert('tl_tippspiel_player_source', ['pid' => $id, 'tstamp' => time(), 'externalId' => $external, 'name' => trim((string) $goal['scorer'])]);
                $known[$external] = true;
                ++$linked;
            }
        }

        return $linked;
    }
}
