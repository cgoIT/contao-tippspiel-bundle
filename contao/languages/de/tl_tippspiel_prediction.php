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

$GLOBALS['TL_LANG']['tl_tippspiel_prediction']['member'] = ['Mitglied', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_prediction']['fixture'] = ['Spiel', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_prediction']['goalsHome'] = ['Tore Heim', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_prediction']['goalsAway'] = ['Tore Gast', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_prediction']['submittedAt'] = ['Abgegeben am', ''];
