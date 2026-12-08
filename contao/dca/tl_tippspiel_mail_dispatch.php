<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

/* Versandprotokoll; der eindeutige Schlüssel garantiert je Tipper, Mailart, Spieltag und Zeitpunkt höchstens eine Mail (5c). */
$GLOBALS['TL_DCA']['tl_tippspiel_mail_dispatch'] = [
    'config' => [
        'sql' => ['keys' => ['id' => 'primary', 'kind,season,matchday,slot,member' => 'unique']],
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'kind' => ['sql' => ['type' => 'string', 'length' => 16, 'default' => '']],
        'season' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'matchday' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0]],
        'slot' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0]],
        'member' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'sentAt' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
    ],
];
