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

$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['matchday'] = ['Spieltag', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['kickoff'] = ['Anstoß', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['homeClub'] = ['Heimverein', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['awayClub'] = ['Gastverein', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['status'] = ['Status', 'Wird bei der Synchronisation aus Ergebnis und Anstoß abgeleitet; bei von Hand angelegten Spielen setzen Sie ihn selbst.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['halftimeHome'] = ['Halbzeit Heim', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['halftimeAway'] = ['Halbzeit Gast', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['finalHome'] = ['Endstand Heim', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['finalAway'] = ['Endstand Gast', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['externalId'] = ['Spiel-Kennung bei der Datenquelle', 'Leer bei von Hand angelegten Spielen.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['fixture_legend'] = 'Spiel';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['result_legend'] = 'Ergebnis';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['source_legend'] = 'Datenquelle';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['scheduled'] = 'angesetzt';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['live'] = 'läuft';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['statuses']['finished'] = 'beendet';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['new'] = ['Neues Spiel', 'Ein neues Spiel anlegen'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['edit'] = ['Spiel bearbeiten', 'Spiel ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['children'] = ['Tore', 'Tore des Spiels ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['copy'] = ['Spiel kopieren', 'Spiel ID %s kopieren'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['delete'] = ['Spiel löschen', 'Spiel ID %s löschen'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['show'] = ['Details', 'Details des Spiels ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['matchdayGroup'] = '%s. Spieltag';
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['importFixtures'] = ['Spielplan importieren', 'Spielplan und Ergebnisse der Saison von der Datenquelle laden'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manual'] = ['Manuell korrigiert', 'Wird beim Ändern von Ergebnis oder Status automatisch gesetzt; Haken entfernen und speichern hebt die Korrektur auf, beim nächsten Abgleich gilt wieder die Datenquelle.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualReason'] = ['Grund der Korrektur', 'Pflicht bei jeder Änderung von Ergebnis oder Status eines Spiels aus der Datenquelle.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualPrevious'] = ['Vorheriger Stand', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualBy'] = ['Korrigiert von', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['manualAt'] = ['Korrigiert am', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['sourceResult'] = ['Abweichender Stand der Datenquelle', 'Nur gefüllt, wenn die Datenquelle nach der Korrektur etwas anderes meldet; überschrieben wird nichts.'];
$GLOBALS['TL_LANG']['tl_tippspiel_fixture']['correction_legend'] = 'Manuelle Korrektur';
