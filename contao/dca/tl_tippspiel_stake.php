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

// Einsatz eines Mitglieds in einer Saison (4.3): StakeListener legt für alle Zahlungspflichtigen einen Eintrag an,
// „bezahlt" lässt sich per Symbol umschalten (Datum = heute, in der Bearbeitungsmaske änderbar).
$GLOBALS['TL_DCA']['tl_tippspiel_stake'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'notCreatable' => true,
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
            'fields' => ['paid', 'id'],
            'headerFields' => ['title', 'stakeAmount'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'operations' => [
            'edit',
            'toggle' => ['href' => 'act=toggle&field=paid', 'icon' => 'visible.svg', 'primary' => true],
        ],
    ],
    'palettes' => [
        'default' => '{stake_legend},member,paid,paidAt,note',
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
            'eval' => ['disabled' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'paid' => [
            'inputType' => 'checkbox',
            'toggle' => true,
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        // leer, solange nicht bezahlt; StakeListener setzt beim Bezahlen das Tagesdatum, wenn keines eingetragen ist
        'paidAt' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'note' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
    ],
];
