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

use Cgoit\TippspielBundle\Bonus\AnswerKey;
use Doctrine\DBAL\Connection;

/**
 * Sucht einen Spieler im Kader einer Saison anhand eines Namens: erst exakt, sonst über Nachname und Anfangsbuchstabe;
 * nur eindeutige Treffer zählen.
 */
class PlayerLookup
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return int Spieler-ID oder 0
     */
    public function find(int $seasonId, string $name, int $clubId = 0): int
    {
        $name = trim($name);

        // Schreibweise „Nachname, Vorname“ der Datenquelle
        if (1 === preg_match('/^([^,]+),\s*([^,]+)$/u', $name, $m)) {
            $name = trim($m[2]).' '.trim($m[1]);
        }

        if ('' === $name) {
            return 0;
        }

        $sql = 'SELECT p.id, p.name FROM tl_tippspiel_squad s JOIN tl_tippspiel_player p ON p.id = s.player WHERE s.pid = ?';
        $params = [$seasonId];

        if ($clubId > 0) {
            $sql .= ' AND s.club = ?';
            $params[] = $clubId;
        }

        $players = $this->db->fetchAllKeyValue($sql, $params);
        $exact = array_keys(array_filter($players, static fn (string $n): bool => AnswerKey::player($n) === AnswerKey::player($name)));

        if (1 === \count($exact)) {
            return (int) $exact[0];
        }

        if ([] !== $exact) {
            return 0;
        }

        [$initial, $surname] = $this->parts($name);
        $similar = array_keys(array_filter($players, function (string $n) use ($initial, $surname): bool {
            [$i, $s] = $this->parts($n);

            return $s === $surname && ('' === $initial || $i === $initial);
        }));

        return 1 === \count($similar) ? (int) $similar[0] : 0;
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
}
