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

$GLOBALS['TL_LANG']['XPL']['tippspielScoringMode'] = [
    ['Classic (default)', 'Fixed points per accuracy: exact result, correct difference (right outcome and same goal difference) or correct tendency (only the outcome is right). A draw with a different score counts as a correct difference.<br><br>Example with the default values (4 / 3 / 2), result 3:1: prediction 3:1 = 4 points, 4:2 = 3, 2:1 = 2, 0:1 = 0.'],
    ['Classic without difference', 'Like “Classic”, but without the correct difference: points only for the exact result or the correct tendency.<br><br>Example with the default values, result 3:1: prediction 3:1 = 4 points, 4:2 = 2, 2:1 = 2, 0:1 = 0.'],
    ['Goal deviation', 'With a correct tendency (win, draw or loss predicted correctly) one point is deducted from the maximum points for every goal of deviation. The deviation is |home goals − predicted home goals| + |away goals − predicted away goals|, also for a draw. An exact prediction earns the maximum points plus the bonus, a wrong tendency earns 0 points, and a correct tendency earns at least the minimum points.<br><br>Example with the default values, result 3:2: prediction 3:2 = 12 points, 2:1 = 8, 1:0 = 6, 0:3 = 0.'],
    ['Goal difference', 'Like goal deviation, but only the difference between the goal differences is deducted. A prediction with the same goal difference as the result therefore earns the full maximum points. For a draw, the goal deviation applies.<br><br>Example with the default values, result 3:2: prediction 3:2 = 12 points, 2:1 = 10, 1:0 = 10, 3:1 = 9, 0:3 = 0.'],
];
