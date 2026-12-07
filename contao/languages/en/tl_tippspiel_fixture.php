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

$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['matchday'] = ['Matchday', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['kickoff'] = ['Kick-off', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['homeClub'] = ['Home club', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['awayClub'] = ['Away club', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['status'] = ['Status', 'Derived from result and kick-off during synchronisation; set it yourself for fixtures created by hand.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['halftimeHome'] = ['Half-time home', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['halftimeAway'] = ['Half-time away', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['finalHome'] = ['Final score home', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['finalAway'] = ['Final score away', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['externalId'] = ['Data source fixture ID', 'Empty for fixtures created by hand.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['fixture_legend'] = 'Fixture';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['result_legend'] = 'Result';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['source_legend'] = 'Data source';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['scheduled'] = 'scheduled';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['live'] = 'live';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['finished'] = 'finished';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['new'] = ['New fixture', 'Create a new fixture'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['edit'] = ['Edit fixture', 'Edit fixture ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['children'] = ['Goals', 'Goals of fixture ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['copy'] = ['Copy fixture', 'Copy fixture ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['delete'] = ['Delete fixture', 'Delete fixture ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['show'] = ['Details', 'Details of fixture ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['matchdayGroup'] = 'Matchday %s';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['importFixtures'] = ['Import schedule', 'Load schedule and results of the season from the data source'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manual'] = ['Manually corrected', 'Set automatically when result or status is changed; uncheck and save to revoke, the data source applies again at the next sync.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualReason'] = ['Reason for correction', 'Required for every change of result or status of a fixture from the data source.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualPrevious'] = ['Previous state', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualBy'] = ['Corrected by', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualAt'] = ['Corrected at', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['sourceResult'] = ['Deviating data source state', 'Only filled when the data source reports something different after the correction; nothing is overwritten.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['correction_legend'] = 'Manual correction';
