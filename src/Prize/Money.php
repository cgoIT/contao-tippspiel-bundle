<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Prize;

/**
 * Geldbeträge: in der Datenbank mit Punkt, in der Oberfläche deutsch (1.234,50).
 */
final class Money
{
    public static function format(float|int|string|null $value): string
    {
        return number_format((float) $value, 2, ',', '.');
    }

    /**
     * @throws \RuntimeException bei unlesbarer Eingabe
     */
    public static function parse(mixed $value): string
    {
        $text = str_replace([' ', '€'], '', (string) $value);

        // mit Komma ist der Punkt ein Tausendertrenner, ohne Komma ein Dezimalpunkt
        if (str_contains($text, ',')) {
            $text = str_replace(['.', ','], ['', '.'], $text);
        }

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $text)) {
            throw new \RuntimeException($GLOBALS['TL_LANG']['tl_tippspiel_season']['moneyInvalid'] ?? 'Invalid amount');
        }

        return number_format((float) $text, 2, '.', '');
    }
}
