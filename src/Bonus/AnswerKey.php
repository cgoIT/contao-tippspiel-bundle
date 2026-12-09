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

/**
 * Vergleichsschlüssel einer Bonusantwort: Vereine und Spieler mit Kennung über ihre ID, übrige Spieler über den normalisierten Namen.
 */
final class AnswerKey
{
    public static function club(int $clubId): string
    {
        return 'c:'.$clubId;
    }

    public static function playerId(int $playerId): string
    {
        return 'i:'.$playerId;
    }

    public static function player(string $name): string
    {
        $name = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
        $plain = transliterator_transliterate('Any-Latin; Latin-ASCII', $name);

        return 'p:'.(false === $plain ? $name : $plain);
    }

    /**
     * Ordnet Namen, zu denen irgendwo eine Spieler-ID bekannt ist, dieser ID zu; so treffen sich Antworten mit und ohne ID.
     *
     * @param iterable<array{club?: mixed, player?: mixed, playerId?: mixed}> $rows
     *
     * @return array<string, string> Namensschlüssel => ID-Schlüssel
     */
    public static function aliases(iterable $rows): array
    {
        $aliases = [];

        foreach ($rows as $row) {
            if ((int) ($row['playerId'] ?? 0) > 0 && '' !== trim((string) ($row['player'] ?? ''))) {
                $aliases[self::player((string) $row['player'])] = self::playerId((int) $row['playerId']);
            }
        }

        return $aliases;
    }

    /**
     * @param array{club?: mixed, player?: mixed, playerId?: mixed} $row     Datensatz mit club (ID oder 0), playerId (ID oder 0) und player (Name oder leer)
     * @param array<string, string>                                 $aliases siehe aliases()
     */
    public static function ofRow(array $row, array $aliases = []): string|null
    {
        if ((int) ($row['club'] ?? 0) > 0) {
            return self::club((int) $row['club']);
        }

        if ((int) ($row['playerId'] ?? 0) > 0) {
            return self::playerId((int) $row['playerId']);
        }

        if ('' === trim((string) ($row['player'] ?? ''))) {
            return null;
        }

        $key = self::player((string) $row['player']);

        return $aliases[$key] ?? $key;
    }
}
