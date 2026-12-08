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

// Eingegangener Einsatz eines Mitglieds in einer Saison (4.3): ein Eintrag heißt „bezahlt", wer keinen hat, ist offen.
$GLOBALS['TL_DCA']['tl_tippspiel_stake'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,member' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['paidAt DESC'],
            'headerFields' => ['title', 'stakeAmount'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['member', 'paidAt', 'note'],
            'format' => '%s <span class="tl_gray">bezahlt am %s %s</span>',
        ],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{stake_legend},member,paidAt,note',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'member' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_member.username',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'paidAt' => [
            'inputType' => 'text',
            'default' => time(),
            'eval' => ['rgxp' => 'date', 'mandatory' => true, 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'note' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
    ],
];
