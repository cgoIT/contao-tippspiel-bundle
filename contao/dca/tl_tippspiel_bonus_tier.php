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

// Punktstaffel einer Bonusfrage (5a): Punkte je Treffer bis zu einem Stichtag (Datum oder Spieltag).
$GLOBALS['TL_DCA']['tl_tippspiel_bonus_tier'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_bonus_question',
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
            'fields' => ['points DESC'],
            'headerFields' => ['title', 'calcMatchday'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['points', 'untilMatchday', 'untilAt'],
            'format' => '%s Punkte bis Spieltag %s / Datum %s',
        ],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{tier_legend},points,untilMatchday,untilAt',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_bonus_question.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'points' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
        ],
        'untilMatchday' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w25'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'untilAt' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
    ],
];
