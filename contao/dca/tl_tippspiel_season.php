<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Cgoit\TippspielBundle\Prize\Money;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Contao\DataContainer;
use Contao\DC_Table;

/** Ganzzahlfeld mit Standardwert. */
$int = static fn (int $default, string $class = 'w25', int|null $sqlDefault = null): array => [
    'inputType' => 'text',
    'default' => $default,
    'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => $class],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => $sqlDefault ?? $default],
];

/** Geldbetrag in Euro. */
$money = static fn (int $default): array => [
    'inputType' => 'text',
    'default' => number_format($default, 2, '.', ''),
    'eval' => ['mandatory' => true, 'maxlength' => 12, 'tl_class' => 'w25'],
    'load_callback' => [Money::format(...)],
    'save_callback' => [Money::parse(...)],
    'sql' => ['type' => 'decimal', 'precision' => 8, 'scale' => 2, 'default' => number_format($default, 2, '.', '')],
];

$GLOBALS['TL_DCA']['tl_tippspiel_season'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ctable' => ['tl_tippspiel_fixture', 'tl_tippspiel_season_club', 'tl_tippspiel_adjustment', 'tl_tippspiel_bonus_question', 'tl_tippspiel_stake', 'tl_tippspiel_prize'],
        'switchToEdit' => true,
        // Liga und Startjahr sind eindeutig, und Einsätze dürfen nicht mitkopiert werden
        'notCopyable' => true,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'leagueShortcut,yearStart' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['yearStart DESC'],
            'flag' => DataContainer::SORT_DESC,
            'panelLayout' => 'filter;search,limit',
        ],
        'label' => [
            'fields' => ['title', 'leagueShortcut', 'active'],
            'showColumns' => true,
        ],
        'operations' => [
            'edit',
            'children' => ['href' => 'table=tl_tippspiel_fixture', 'icon' => 'children.svg', 'primary' => true],
            'clubs' => ['href' => 'table=tl_tippspiel_season_club', 'icon' => 'group.svg', 'primary' => true],
            'bonus' => ['href' => 'table=tl_tippspiel_bonus_question', 'icon' => 'featured.svg', 'primary' => true],
            'squad' => ['href' => 'table=tl_tippspiel_squad', 'icon' => 'member.svg'],
            'prizes' => ['href' => 'table=tl_tippspiel_prize', 'icon' => 'tablewizard.svg'],
            'stakes' => ['href' => 'table=tl_tippspiel_stake', 'icon' => 'chart.svg'],
            'adjustments' => ['href' => 'table=tl_tippspiel_adjustment', 'icon' => 'edit.svg'],
            'importFixtures' => ['icon' => 'sync.svg'],
            'sendRanking' => ['icon' => 'resend.svg'],
            'delete',
            'show',
        ],
    ],
    'palettes' => [
        '__selector__' => ['scoringMode', 'bonusActive', 'trendsActive', 'prizesActive'],
        'default' => '{season_legend},title,leagueShortcut,active,yearStart,yearEnd,matchdays,fixturesPerMatchday;'
            .'{scoring_legend},scoringMode;'
            .'{bonus_legend:hide},bonusActive;'
            .'{squad_legend:hide},squadSource;'
            .'{trend_legend:hide},trendsActive;'
            .'{prize_legend:hide},prizesActive;'
            .'{champion_legend:hide},champions;'
            .'{rules_legend:hide},tableWinPoints,tableDrawPoints,closingLeadMinutes',
    ],
    // Je Berechnungsart erscheinen nur die Felder, die sie auch verwendet
    'subpalettes' => [
        'scoringMode_goal_deviation' => 'maxPoints,pointsPerDeviation,minPoints,exactBonus',
        'scoringMode_goal_difference' => 'maxPoints,pointsPerDeviation,minPoints,exactBonus',
        'scoringMode_classic' => 'classicExactPoints,classicDifferencePoints,classicTendencyPoints',
        'scoringMode_classic_without_difference' => 'classicExactPoints,classicTendencyPoints',
        'bonusActive' => 'bonusPoints,bonusRequiredHits,bonusMinimumAccuracy',
        'prizesActive' => 'stakeAmount,prizeMode,prizeMatchdayWin,prizeHighest,prizeHighestMode',
        'trendsActive' => 'trendsFromMatchday,trendWins,trendDraws,trendLosses,trendWinless,trendUnbeaten,trendFirstWinAfter,trendFirstLossAfter,trendFirstPointAfter,trendFirstDropAfter',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        // Zeitpunkte des letzten Spielplan-Abgleichs und Kader-Imports (nur für die Übersicht im Backend)
        'lastSyncAt' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'lastSquadAt' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'title' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Wikipedia-Seite mit den Kadern der Saison (Titel oder Adresse); leer = kein Kader-Import
        'squadSource' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Kennung der Liga bei der Datenquelle (zum Beispiel „bl1")
        'leagueShortcut' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 32, 'tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 32, 'default' => ''],
        ],
        'active' => [
            'inputType' => 'checkbox',
            'filter' => true,
            'eval' => ['tl_class' => 'w25 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'yearStart' => $int((int) date('Y'), 'w25 clr', 0) + ['filter' => true],
        'yearEnd' => $int((int) date('Y') + 1, 'w25', 0),
        'matchdays' => $int(34),
        'fixturesPerMatchday' => $int(9),
        'scoringMode' => [
            'inputType' => 'select',
            'default' => ScoringMode::Classic->value,
            'options' => [ScoringMode::Classic->value, ScoringMode::ClassicWithoutDifference->value, ScoringMode::GoalDeviation->value, ScoringMode::GoalDifference->value],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes'],
            'explanation' => 'tippspielScoringMode',
            'eval' => ['mandatory' => true, 'submitOnChange' => true, 'helpwizard' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 32, 'default' => 'classic'],
        ],
        'maxPoints' => $int(10),
        'pointsPerDeviation' => $int(1),
        'minPoints' => $int(1),
        'exactBonus' => $int(2),
        'classicExactPoints' => $int(4),
        'classicDifferencePoints' => $int(3),
        'classicTendencyPoints' => $int(2),
        'bonusActive' => [
            'inputType' => 'checkbox',
            'default' => true,
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'bonusPoints' => $int(10),
        'bonusRequiredHits' => array_replace_recursive($int(9), ['eval' => ['minval' => 1]]),
        'bonusMinimumAccuracy' => [
            'inputType' => 'select',
            'default' => PredictionAccuracy::Tendency->value,
            'options' => [PredictionAccuracy::Tendency->value, PredictionAccuracy::Difference->value, PredictionAccuracy::Exact->value],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies'],
            'eval' => ['tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => PredictionAccuracy::Tendency->value],
        ],
        // Vereinstrends auf der Tippseite (5b)
        'trendsActive' => [
            'inputType' => 'checkbox',
            'default' => true,
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'trendsFromMatchday' => $int(1),
        'trendWins' => $int(3),
        'trendDraws' => $int(4),
        'trendLosses' => $int(3),
        'trendWinless' => $int(4),
        'trendUnbeaten' => $int(4),
        'trendFirstWinAfter' => $int(3),
        'trendFirstLossAfter' => $int(3),
        'trendFirstPointAfter' => $int(4),
        'trendFirstDropAfter' => $int(4),
        // Meister der Saison; mehrere möglich (Punktgleichheit)
        'champions' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_member.username',
            'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
            'eval' => ['multiple' => true, 'chosen' => true, 'tl_class' => 'clr'],
            'sql' => 'blob NULL',
        ],
        // Einsätze und Gewinne (4.3): Verteilung nach Plätzen in tl_tippspiel_prize, dazu optionale Spieltagspreise
        'prizesActive' => [
            'inputType' => 'checkbox',
            'filter' => true,
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'stakeAmount' => $money(20),
        'prizeMode' => [
            'inputType' => 'select',
            'default' => 'percentage',
            'options' => ['percentage', 'fixed'],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeModes'],
            'eval' => ['tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'percentage'],
        ],
        'prizeMatchdayWin' => $money(0),
        'prizeHighest' => $money(0),
        'prizeHighestMode' => [
            'inputType' => 'select',
            'default' => 'shared',
            'options' => ['shared', 'youngest'],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_season']['highestModes'],
            'eval' => ['tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'shared'],
        ],
        'tableWinPoints' => $int(3),
        'tableDrawPoints' => $int(1),
        'closingLeadMinutes' => $int(5),
    ],
];
