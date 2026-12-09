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

/**
 * Liest die Kader aus dem Wikitext einer Übersichtsseite („Kader der deutschen Fußball-Bundesliga …“):
 * je Verein eine Überschrift der Ebene 3, darunter eine Tabelle mit Spielern ({{PersonZelle|Vorname|Nachname}}).
 */
class WikipediaSquadParser
{
    /**
     * @return array<string, list<SquadPlayer>> Vereinsname laut Überschrift => Spieler
     */
    public function parse(string $wikitext): array
    {
        $parts = preg_split('/^===\s*([^=\n]+?)\s*===\s*$/m', $wikitext, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $result = [];

        for ($i = 1; $i + 1 < \count($parts); $i += 2) {
            $players = $this->players($parts[$i + 1]);

            if ([] !== $players) {
                $result[trim($parts[$i])] = $players;
            }
        }

        return $result;
    }

    /**
     * @return list<SquadPlayer>
     */
    private function players(string $section): array
    {
        $players = [];

        foreach (preg_split('/^\|-\s*$/m', $section) ?: [] as $row) {
            if (1 === preg_match('/\{\{PersonZelle\|([^{}]*)\}\}/u', $row, $m)) {
                $args = array_values(array_filter(explode('|', $m[1]), static fn (string $a): bool => !str_contains($a, '=')));
                $first = trim($args[0] ?? '');
                $last = trim($args[1] ?? '');

                if ('' === $last) {
                    [$first, $last] = ['', $first];
                }
            } elseif (1 === preg_match('/^\|\s*(?:\{\{0\}\}\s*)?\d{1,2}\s*\|\|\s*(?:\{\{[^{}]*\}\})?\s*\|\|\s*(?:style="[^"]*"\s*\|\s*)?\[\[(?!Datei:|File:|Bild:)(?:[^\]|]*\|)?([^\]|]+)\]\]/mu', $row, $m)) {
                // Spieler ohne Vor- und Nachname-Vorlage, nur als Verweis (zum Beispiel „Rômulo“)
                $words = preg_split('/\s+/u', trim($m[1])) ?: [];
                $last = (string) array_pop($words);
                $first = implode(' ', $words);
            } else {
                continue;
            }

            if ('' === $last) {
                continue;
            }

            $birth = 1 === preg_match('/\{\{Alter\|(\d{4})\|(\d{1,2})\|(\d{1,2})\|/', $row, $b) ? \sprintf('%04d-%02d-%02d', $b[1], $b[2], $b[3]) : '';
            $number = 1 === preg_match('/^\|\s*(?:\{\{0\}\}\s*)?(\d{1,2})\b/m', $row, $n) ? (int) $n[1] : 0;
            $position = 1 === preg_match('/\|\s*(Tor|Abwehr|Mittelfeld|Sturm)\s*\|\|/u', $row, $p) ? $p[1] : '';

            $players[] = new SquadPlayer($first, $last, $birth, $number, $position);
        }

        return $players;
    }
}
