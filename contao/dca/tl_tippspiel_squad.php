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

// Kader eines Vereins in einer Saison; wird ausschließlich vom Kader-Import gepflegt.
$GLOBALS['TL_DCA']['tl_tippspiel_squad'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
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
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            // Nach Vereinsname und Rückennummer; Contao sortiert sonst nur nach der gespeicherten ID
            'fields' => ['(SELECT name FROM tl_tippspiel_club WHERE tl_tippspiel_club.id = tl_tippspiel_squad.club)', 'number'],
            'headerFields' => ['title', 'leagueShortcut'],
            'disableGrouping' => true,
            'panelLayout' => 'filter;limit',
        ],
        'label' => ['fields' => ['club', 'number', 'player', 'position'], 'format' => '%s &nbsp; Nr. %s &nbsp; <strong>%s</strong> &nbsp; %s'],
        'operations' => ['show'],
    ],
    'palettes' => ['default' => 'club,player,number,position'],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'club' => [
            'filter' => true,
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
