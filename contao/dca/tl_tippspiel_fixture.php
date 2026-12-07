<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Cgoit\TippspielBundle\Fixture\FixtureStatus;
use Contao\DataContainer;
use Contao\DC_Table;

/** Torfeld; leer heißt „noch kein Ergebnis". */
$score = static fn (): array => [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'tl_class' => 'w25'],
    'save_callback' => [static fn ($v) => '' === $v ? null : $v],
    'sql' => 'smallint(5) unsigned NULL default NULL',
];

$GLOBALS['TL_DCA']['tl_tippspiel_fixture'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'ctable' => ['tl_tippspiel_goal'],
        'switchToEdit' => true,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,matchday' => 'index',
                'pid,externalId' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['matchday', 'kickoff'],
            'headerFields' => ['title', 'leagueShortcut', 'yearStart'],
            'panelLayout' => 'filter;sort,search,limit',
        ],
        'label' => [
            'fields' => ['matchday', 'kickoff', 'homeClub', 'awayClub', 'finalHome', 'finalAway'],
            'format' => '%s '%s. Spieltag &nbsp; %s &nbsp; %s – %s &nbsp; [%s:%s]'nbsp;·'%s. Spieltag &nbsp; %s &nbsp; %s – %s &nbsp; [%s:%s]'nbsp; %s '%s. Spieltag &nbsp; %s &nbsp; %s – %s &nbsp; [%s:%s]'nbsp; %s – %s '%s. Spieltag &nbsp; %s &nbsp; %s – %s &nbsp; [%s:%s]'nbsp; [%s:%s]',
        ],
        'operations' => ['edit', 'children', 'copy', 'delete', 'show'],
    ],
    'palettes' => [
        'default' => '{fixture_legend},matchday,kickoff,homeClub,awayClub;'
            .'{result_legend},status,halftimeHome,halftimeAway,finalHome,finalAway;'
            .'{source_legend},externalId',
    ],
    'fields' => [
        'id' => ['sql' => 'int(10) unsigned NOT NULL auto_increment'],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'tstamp' => ['sql' => 'int(10) unsigned NOT NULL default 0'],
        'matchday' => [
            'inputType' => 'text',
            'default' => 1,
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        // Anstoß als Zeitstempel (UTC), die Anzeige übernimmt Contao in der Zeitzone der Installation
        'kickoff' => [
            'inputType' => 'text',
            'default' => time(),
            'sorting' => true,
            'eval' => ['rgxp' => 'datim', 'mandatory' => true, 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'homeClub' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'awayClub' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'status' => [
            'inputType' => 'select',
            'default' => FixtureStatus::Scheduled->value,
            'filter' => true,
            'options' => array_column(FixtureStatus::cases(), 'value'),
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w50 clr'],
            'sql' => "varchar(16) NOT NULL default 'scheduled'",
        ],
        'halftimeHome' => $score(),
        'halftimeAway' => $score(),
        'finalHome' => $score(),
        'finalAway' => $score(),
        // Spiel-ID der Datenquelle; leer bei von Hand angelegten Spielen
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => 'int(10) unsigned NULL default NULL',
        ],
    ],
];
