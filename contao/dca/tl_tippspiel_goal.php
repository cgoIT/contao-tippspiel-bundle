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
            'panelLayout' => 'limit',
        ],
        'label' => ['fields' => ['minute', 'scoreHome', 'scoreAway', 'scorer'], 'format' => "%s' &nbsp; %s:%s &nbsp; %s"],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{goal_legend},minute,scoreHome,scoreAway,scorer,scoringSide;{flags_legend},penalty,ownGoal,overtime;{source_legend},externalId',
    ],
    'fields' => [
        'id' => ['sql' => 'int(10) unsigned NOT NULL auto_increment'],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_fixture.id',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'tstamp' => ['sql' => 'int(10) unsigned NOT NULL default 0'],
        // Die Datenquelle liefert die Minute nicht immer
        'minute' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w25'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => 'smallint(5) unsigned NULL default NULL',
        ],
        // Zwischenstand nach diesem Tor
        'scoreHome' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'scoreAway' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'scorer' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'w50 clr'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        // Seite, der das Tor gutgeschrieben wird (bei Eigentoren die begünstigte Seite)
        'scoringSide' => [
            'inputType' => 'select',
            'options' => ['home', 'away'],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w25'],
            'sql' => "varchar(4) NOT NULL default 'home'",
        ],
        'penalty' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        'ownGoal' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        'overtime' => ['inputType' => 'checkbox', 'eval' => ['tl_class' => 'w25'], 'sql' => ['type' => 'boolean', 'default' => false]],
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => 'int(10) unsigned NULL default NULL',
        ],
    ],
];
