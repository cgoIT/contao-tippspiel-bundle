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

$GLOBALS['TL_DCA']['tl_tippspiel_goal'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_fixture',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,externalId' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['scoreHome', 'scoreAway'],
            'headerFields' => ['matchday', 'kickoff', 'homeClub', 'awayClub'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => ['fields' => ['minute', 'scoreHome', 'scoreAway', 'scorer'], 'format' => "%s' &nbsp; %s:%s &nbsp; %s"],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{goal_legend},minute,scoreHome,scoreAway,scorer,scoringSide;{flags_legend},penalty,ownGoal,overtime;{source_legend},externalId',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_fixture.id',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        // Die Datenquelle liefert die Minute nicht immer
        'minute' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w25'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        // Zwischenstand nach diesem Tor
        'scoreHome' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
        ],
        'scoreAway' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
        ],
        'scorer' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Seite, der das Tor gutgeschrieben wird (bei Eigentoren die begünstigte Seite)
        'scoringSide' => [
            'inputType' => 'select',
            'options' => ['home', 'away'],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 4, 'default' => 'home'],
        ],
        'penalty' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        'ownGoal' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        'overtime' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        // Kennung des Torschützen bei der Datenquelle (0 = unbekannt); verknüpft das Tor mit einem Spieler
        'scorerExternalId' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
    ],
];
