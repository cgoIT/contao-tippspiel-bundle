<?php

declare(strict_types=1);


/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\DC_Table;

// Kader eines Vereins in einer Saison; wird ausschließlich vom Kader-Import gepflegt.
$GLOBALS['TL_DCA']['tl_tippspiel_squad'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'notDeletable' => true,
        'notCopyable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,player' => 'unique',
                'club' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => ['mode' => 1, 'fields' => ['club']],
        'label' => ['fields' => ['player', 'club', 'number', 'position']],
    ],
    'palettes' => ['default' => 'pid,club,player,number,position'],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'club' => [
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'player' => [
            'foreignKey' => 'tl_tippspiel_player.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'number' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0]],
        'position' => ['sql' => ['type' => 'string', 'length' => 16, 'default' => '']],
    ],
];
