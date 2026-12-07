<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['BE_MOD']['tippspiel'] = [
    'tippspiel_season' => [
        'tables' => ['tl_tippspiel_season', 'tl_tippspiel_season_club', 'tl_tippspiel_fixture', 'tl_tippspiel_goal'],
    ],
    'tippspiel_club' => [
        'tables' => ['tl_tippspiel_club'],
    ],
];

$GLOBALS['TL_LANG']['MOD']['tippspiel'] = 'Prediction game';
$GLOBALS['TL_LANG']['MOD']['tippspiel_season'] = ['Seasons and fixtures', 'Seasons with rules, schedule and results'];
$GLOBALS['TL_LANG']['MOD']['tippspiel_club'] = ['Clubs', 'Clubs playing in the seasons'];
$GLOBALS['TL_LANG']['ERR']['tippspielSameClub'] = 'The home and away club must not be the same.';
$GLOBALS['TL_LANG']['ERR']['tippspielFinishedWithoutResult'] = 'A finished fixture needs a final result.';
$GLOBALS['TL_LANG']['CTE']['tippspiel'] = 'Prediction game';
$GLOBALS['TL_LANG']['CTE']['tippspiel_predictions'] = ['Predictions', 'Matchday view where the logged-in member submits predictions'];
$GLOBALS['TL_LANG']['CTE']['tippspiel_matchday_ranking'] = ['Matchday ranking', 'Points and predictions of all members per matchday'];
$GLOBALS['TL_LANG']['CTE']['tippspiel_season_ranking'] = ['Season ranking', 'Overall standings of the season with cut-off'];
$GLOBALS['TL_LANG']['CTE']['tippspiel_table'] = ['League table', 'Table of the season calculated from the results'];
$GLOBALS['TL_LANG']['CTE']['tippspiel_schedule'] = ['Schedule', 'Matches and results of a matchday'];
$GLOBALS['TL_LANG']['CTE']['tippspiel_members'] = ['Members', 'All players with champion stars, member since and seasons'];
$GLOBALS['TL_LANG']['ERR']['tippspielCorrectionReason'] = 'Please enter a reason for the correction.';
$GLOBALS['TL_LANG']['ERR']['tippspielCorrectionAdminOnly'] = 'Only administrators may correct results.';
