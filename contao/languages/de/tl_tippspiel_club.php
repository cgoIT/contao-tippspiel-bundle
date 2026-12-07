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

$GLOBALS['TL_LANG']['tl_tippspiel_club']['name'] = ['Name', 'Vollständiger Vereinsname.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['shortName'] = ['Kurzname', 'Kurzform für enge Darstellungen.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['logoUrl'] = ['Logo-Adresse', 'Adresse des Vereinslogos.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['externalId'] = ['Kennung bei der Datenquelle', 'Bleibt über alle Saisons gleich; leer bei von Hand angelegten Vereinen.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['club_legend'] = 'Verein';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['source_legend'] = 'Datenquelle';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['new'] = ['Neuer Verein', 'Einen neuen Verein anlegen'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['edit'] = ['Verein bearbeiten', 'Verein ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['delete'] = ['Verein löschen', 'Verein ID %s löschen'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['show'] = ['Details', 'Details des Vereins ID %s'];
