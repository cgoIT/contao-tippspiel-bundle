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
    ['Klassisch (Standard)', 'Feste Punkte je Genauigkeit: Ergebnistipp (exakt), Differenztipp (richtiger Ausgang und gleiche Tordifferenz) oder Tendenztipp (nur der Ausgang stimmt). Ein Remis mit anderer Höhe zählt als Differenztipp.<br><br>Beispiel mit den Standardwerten (4 / 3 / 2), Ergebnis 3:1: Tipp 3:1 = 4 Punkte, 4:2 = 3, 2:1 = 2, 0:1 = 0.'],
    ['Torabweichung', 'Bei richtiger Tendenz (Sieg, Remis oder Niederlage richtig) werden von den Höchstpunkten für jedes Tor Abweichung Punkte abgezogen. Die Abweichung ist |Tore Heim − Tipp Heim| + |Tore Gast − Tipp Gast|, auch bei einem Remis. Ein exakter Tipp erhält die Höchstpunkte plus den Zuschlag, eine falsche Tendenz 0 Punkte, mindestens gibt es bei richtiger Tendenz die Mindestpunkte.<br><br>Beispiel mit den Standardwerten, Ergebnis 3:2: Tipp 3:2 = 12 Punkte, 2:1 = 8, 1:0 = 6, 0:3 = 0.'],
    ['Tordifferenz', 'Wie die Torabweichung, aber abgezogen wird nur die Differenz der Tordifferenzen. Ein Tipp mit derselben Tordifferenz wie das Ergebnis erhält deshalb die vollen Höchstpunkte. Bei einem Remis zählt die Torabweichung.<br><br>Beispiel mit den Standardwerten, Ergebnis 3:2: Tipp 3:2 = 12 Punkte, 2:1 = 10, 1:0 = 10, 3:1 = 9, 0:3 = 0.'],
    ['Klassisch ohne Differenz', 'Wie „Klassisch“, aber ohne Differenztipp: Es gibt nur Punkte für den exakten Tipp oder für die richtige Tendenz.<br><br>Beispiel mit den Standardwerten, Ergebnis 3:1: Tipp 3:1 = 4 Punkte, 4:2 = 2, 2:1 = 2, 0:1 = 0.'],
];
