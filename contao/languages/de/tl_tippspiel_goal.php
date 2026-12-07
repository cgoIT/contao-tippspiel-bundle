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

$GLOBALS['TL_LANG']['tl_tippspiel_goal']['minute'] = ['Minute', 'Leer, wenn die Datenquelle keine Minute liefert.'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoreHome'] = ['Zwischenstand Heim', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoreAway'] = ['Zwischenstand Gast', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scorer'] = ['Torschütze', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['scoringSide'] = ['Gutgeschrieben für', 'Bei Eigentoren die begünstigte Seite.'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['penalty'] = ['Elfmeter', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['ownGoal'] = ['Eigentor', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['overtime'] = ['Nachspielzeit', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['externalId'] = ['Tor-Kennung bei der Datenquelle', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['goal_legend'] = 'Tor';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['flags_legend'] = 'Merkmale';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['source_legend'] = 'Datenquelle';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides']['home'] = 'Heimverein';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['sides']['away'] = 'Gastverein';
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['new'] = ['Neues Tor', 'Ein Tor eintragen'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['edit'] = ['Tor bearbeiten', 'Tor ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_tippspiel_goal']['delete'] = ['Tor löschen', 'Tor ID %s löschen'];
