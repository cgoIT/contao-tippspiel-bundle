<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Fixture;

/**
 * Ergebnis eines Spiels als Text, etwa „2:1 (HZ 1:0), finished"; für Protokoll und Vergleich bei manueller Korrektur (9.1).
 */
final class ResultLabel
{
    public static function format(int|string|null $finalHome, int|string|null $finalAway, int|string|null $halftimeHome, int|string|null $halftimeAway, string $status): string
    {
        $final = null === $finalHome || null === $finalAway ? '–' : $finalHome.':'.$finalAway;
        $half = null === $halftimeHome || null === $halftimeAway ? '' : ' (HZ '.$halftimeHome.':'.$halftimeAway.')';

        return $final.$half.', '.$status;
    }

    /**
     * @param array<string, mixed> $row Spiel mit den Feldern finalHome, finalAway, halftimeHome, halftimeAway, status
     */
    public static function ofRow(array $row): string
    {
        return self::format($row['finalHome'] ?? null, $row['finalAway'] ?? null, $row['halftimeHome'] ?? null, $row['halftimeAway'] ?? null, (string) ($row['status'] ?? ''));
    }
}
