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

$GLOBALS['TL_DCA']['tl_tippspiel_season_club'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,club' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            // Alphabetisch nach Vereinsname; Contao sortiert Standardlisten sonst nur nach der gespeicherten ID
            'fields' => ['(SELECT name FROM tl_tippspiel_club WHERE tl_tippspiel_club.id = tl_tippspiel_season_club.club)'],
            'headerFields' => ['title', 'leagueShortcut'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => ['fields' => ['club']],
        'global_operations' => [
            'importFixtures' => ['icon' => 'sync.svg', 'primary' => true],
        ],
        'operations' => ['delete'],
    ],
    'palettes' => [
        'default' => 'club',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'club' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
    ],
];
