<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Champion;

use Doctrine\DBAL\Connection;

/**
 * Tipperübersicht (P1.14): Name, Meistersterne, Mitglied seit, Anzahl teilgenommener Saisons (mit mindestens einem Tipp).
 * Aufgeführt sind nur Tipper, die in der angegebenen Saison getippt haben.
 */
class MemberOverviewService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ChampionService $champions,
    ) {
    }

    /**
     * @return list<array{id: int, name: string, realName: string, since: int, seasons: int, stars: list<string>}>
     */
    public function members(int $seasonId): array
    {
        $stars = $this->champions->stars();
        $rows = [];

        foreach ($this->db->fetchAllAssociative(
            "SELECT m.id, m.username, m.firstname, m.lastname, m.dateAdded,
                (SELECT COUNT(DISTINCT f.pid) FROM tl_tippspiel_prediction p JOIN tl_tippspiel_fixture f ON f.id = p.fixture WHERE p.member = m.id) seasons
             FROM tl_member m WHERE m.disable = ''
               AND EXISTS (SELECT 1 FROM tl_tippspiel_prediction p JOIN tl_tippspiel_fixture f ON f.id = p.fixture WHERE p.member = m.id AND f.pid = ?)",
            [$seasonId],
        ) as $m) {
            $rows[] = ['id' => (int) $m['id'], 'name' => (string) $m['username'], 'realName' => trim($m['firstname'].' '.$m['lastname']), 'since' => (int) $m['dateAdded'], 'seasons' => (int) $m['seasons'], 'stars' => $stars[(int) $m['id']] ?? []];
        }

        usort($rows, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $rows;
    }
}
