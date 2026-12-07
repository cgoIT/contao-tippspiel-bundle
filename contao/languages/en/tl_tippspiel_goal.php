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

$GLOBALS['TL_LANG']['tl_tippspiel_goal']['minute'] = ['Minute', 'Empty if the data source does not provide a minute.'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoreHome'] = ['Score home', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoreAway'] = ['Score away', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scorer'] = ['Scorer', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoringSide'] = ['Credited to', 'For own goals, the side that benefits.'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['penalty'] = ['Penalty', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['ownGoal'] = ['Own goal', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['overtime'] = ['Stoppage time', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['externalId'] = ['Data source goal ID', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['goal_legend'] = 'Goal';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['flags_legend'] = 'Attributes';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['source_legend'] = 'Data source';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides']['home'] = 'Home club';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides']['away'] = 'Away club';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['new'] = ['New goal', 'Add a goal'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['edit'] = ['Edit goal', 'Edit goal ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['delete'] = ['Delete goal', 'Delete goal ID %s'];
