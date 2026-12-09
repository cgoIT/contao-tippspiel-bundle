<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\System;

$GLOBALS['BE_MOD']['tippspiel'] = [
    'tippspiel_season' => [
        'tables' => ['tl_tippspiel_season', 'tl_tippspiel_season_club', 'tl_tippspiel_fixture', 'tl_tippspiel_goal', 'tl_tippspiel_adjustment', 'tl_tippspiel_bonus_question', 'tl_tippspiel_bonus_tier', 'tl_tippspiel_bonus_solution', 'tl_tippspiel_stake', 'tl_tippspiel_prize', 'tl_tippspiel_squad'],
    ],
    'tippspiel_mailing' => [
        'tables' => ['tl_tippspiel_mailing'],
    ],
    'tippspiel_club' => [
        'tables' => ['tl_tippspiel_club'],
    ],
    'tippspiel_player' => [
        'tables' => ['tl_tippspiel_player', 'tl_tippspiel_player_source'],
    ],
];

// Symbol der Modulgruppe in der Backend-Navigation
if (null !== ($request = System::getContainer()->get('request_stack')->getCurrentRequest()) && System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest($request)) {
    $GLOBALS['TL_CSS'][] = 'bundles/cgoittippspiel/backend.css|static';
}
