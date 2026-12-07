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
 * Vergleichsschlüssel einer Antwort: Verein über die ID, Spieler über den Namen ohne Groß-/Kleinschreibung, Leerraum und Akzente.
 */
final class AnswerKey
{
    public static function club(int $clubId): string
    {
        return 'c:'.$clubId;
    }

    public static function player(string $name): string
    {
        $name = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
        $plain = transliterator_transliterate('Any-Latin; Latin-ASCII', $name);

        return 'p:'.(false === $plain ? $name : $plain);
    }

    /**
     * @param array{club?: mixed, player?: mixed} $row Datensatz mit den Feldern club (ID oder 0) und player (Name oder leer)
     */
    public static function ofRow(array $row): string|null
    {
        if ((int) ($row['club'] ?? 0) > 0) {
            return self::club((int) $row['club']);
        }

        return '' !== trim((string) ($row['player'] ?? '')) ? self::player((string) $row['player']) : null;
    }
}
