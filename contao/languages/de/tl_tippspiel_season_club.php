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

$GLOBALS['TL_LANG']['tl_tippspiel_season_club']['club'] = ['Verein', 'Verein, der in dieser Saison spielt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season_club']['new'] = ['Verein hinzufügen', 'Einen Verein der Saison zuordnen'];
$GLOBALS['TL_LANG']['tl_tippspiel_season_club']['delete'] = ['Entfernen', 'Verein ID %s entfernen'];
$GLOBALS['TL_LANG']['tl_tippspiel_season_club']['importFixtures'] = ['Spielplan importieren', 'Vereine, Spielplan und Ergebnisse der Saison von der Datenquelle laden'];
