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
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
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
            'fields' => ['kickoff', 'homeClub', 'awayClub', 'finalHome', 'finalAway'],
            'format' => '%s &nbsp; %s – %s &nbsp; [%s:%s]',
        ],
        'global_operations' => [
            'importFixtures' => ['icon' => 'sync.svg', 'primary' => true],
        ],
        'operations' => ['edit', 'children', 'copy', 'delete', 'show'],
    ],
    'palettes' => [
        'default' => '{fixture_legend},matchday,kickoff,homeClub,awayClub;'
            .'{result_legend},halftimeHome,halftimeAway,finalHome,finalAway,status;'
            .'{correction_legend},manual,manualReason,manualPrevious,manualBy,manualAt,sourceResult;'
            .'{source_legend},externalId',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'matchday' => [
            'inputType' => 'text',
            'default' => 1,
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
        ],
        // Anstoß als Zeitstempel (UTC), die Anzeige übernimmt Contao in der Zeitzone der Installation
        'kickoff' => [
            'inputType' => 'text',
            'default' => time(),
            'sorting' => true,
            'eval' => ['rgxp' => 'datim', 'mandatory' => true, 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'homeClub' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'awayClub' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'status' => [
            'inputType' => 'select',
            'default' => FixtureStatus::Scheduled->value,
            'filter' => true,
            'options' => array_column(FixtureStatus::cases(), 'value'),
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'scheduled'],
        ],
        'halftimeHome' => $score(),
        'halftimeAway' => $score(),
        'finalHome' => $score(),
        'finalAway' => $score(),
        // Manuelle Ergebniskorrektur (9.1); Vermerke setzt FixtureCorrectionListener
        'manual' => [
            'inputType' => 'checkbox',
            'filter' => true,
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'manualReason' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'manualPrevious' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'manualBy' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'manualAt' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'rgxp' => 'datim', 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        // Stand der Datenquelle, solange er vom manuellen Ergebnis abweicht
        'sourceResult' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Spiel-ID der Datenquelle; leer bei von Hand angelegten Spielen
        'externalId' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'doNotCopy' => true, 'tl_class' => 'w50'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
    ],
];
