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

// Punktkorrektur eines Vereins in der Ligatabelle, zum Beispiel ein Punktabzug; gilt ab dem angegebenen Spieltag.
$GLOBALS['TL_DCA']['tl_tippspiel_adjustment'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['fromMatchday'],
            'headerFields' => ['title', 'leagueShortcut'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['club', 'points', 'fromMatchday', 'reason'],
            'format' => '%s: %s Punkte ab Spieltag %s (%s)',
        ],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{adjustment_legend},club,points,fromMatchday,reason',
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
        'points' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'digit', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'default' => 0],
        ],
        'fromMatchday' => [
            'inputType' => 'text',
            'default' => 1,
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 1],
        ],
        'reason' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
    ],
];
