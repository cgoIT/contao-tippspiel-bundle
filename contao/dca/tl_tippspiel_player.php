<?php

declare(strict_types=1);


/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\DataContainer;
use Contao\DC_Table;

// Spieler mit eindeutiger Kennung; entsteht durch den Kader-Import und kann hier korrigiert werden.
$GLOBALS['TL_DCA']['tl_tippspiel_player'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'identity' => 'index',
                'externalId' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['lastname', 'firstname'],
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'panelLayout' => 'sort,search,limit',
        ],
        'label' => ['fields' => ['name', 'birthdate'], 'showColumns' => true],
        'operations' => ['edit', 'delete', 'show'],
    ],
    'palettes' => [
        'default' => '{player_legend},firstname,lastname,name,birthdate;{source_legend},externalId',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'firstname' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'lastname' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        // Anzeigename; wird beim Import aus Vor- und Nachname gebildet
        'name' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // JJJJ-MM-TT, leer wenn unbekannt
        'birthdate' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 10, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 10, 'default' => ''],
        ],
        // Name plus Geburtsdatum in normalisierter Form; erkennt denselben Spieler in späteren Saisons wieder
        'identity' => ['sql' => ['type' => 'string', 'length' => 255, 'default' => '']],
        // Kennung des Spielers bei der Spieldatenquelle (Torschützen-ID), 0 = noch nicht zugeordnet
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
    ],
];
