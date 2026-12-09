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

// Kennungen eines Spielers bei der Spieldatenquelle (Torschützen-ID). Ein Spieler kann mehrere haben,
// weil die Quelle dieselbe Person unter verschiedenen Schreibweisen führen kann („David Mokwa“ / „David Mokwa Ntusu“).
$GLOBALS['TL_DCA']['tl_tippspiel_player_source'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_player',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
                'externalId' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['externalId'],
            'headerFields' => ['name', 'birthdate'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => ['fields' => ['externalId', 'name'], 'format' => '%s &nbsp; %s'],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{source_legend},externalId,name',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_player.name',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        // Schreibweise der Quelle, nur zur Orientierung
        'name' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
    ],
];
