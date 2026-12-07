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

$GLOBALS['TL_LANG']['tl_tippspiel_club']['name'] = ['Name', 'Full club name.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['shortName'] = ['Short name', 'Short form for narrow layouts.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['logoUrl'] = ['Logo URL', 'Address of the club logo.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['externalId'] = ['Data source ID', 'Stays the same across seasons; empty for clubs created by hand.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['club_legend'] = 'Club';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['source_legend'] = 'Data source';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['new'] = ['New club', 'Create a new club'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['edit'] = ['Edit club', 'Edit club ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['delete'] = ['Delete club', 'Delete club ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['show'] = ['Details', 'Details of club ID %s'];
