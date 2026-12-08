<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_reminder'] = ['Tippspiel: Tipperinnerung', 'Erinnerung an offene Tipps vor dem Spieltag.'];
$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_ranking'] = ['Tippspiel: Rangliste', 'Rangliste nach Spieltagsende.'];

$common = [
    'recipient_email' => 'E-Mail-Adresse des Tippers',
    'member_name' => 'Anredename (Vorname, sonst Benutzername)',
    'member_username' => 'Benutzername',
    'site_name' => 'Name der Seite',
    'season' => 'Saison',
    'matchday' => 'Spieltag',
    'link_main' => 'Link zur Seite der Mail (Tippen bzw. Rangliste)',
    'link_imprint' => 'Link zum Impressum (leer, wenn nicht eingestellt)',
    'link_privacy' => 'Link zum Datenschutz (leer, wenn nicht eingestellt)',
    'link_profile' => 'Link zum Profil (leer, wenn nicht eingestellt)',
];

foreach ([
    'tippspiel_reminder' => ['closing' => 'Tippschluss des ersten offenen Spiels', 'open_count' => 'Anzahl offener Tipps'],
    'tippspiel_ranking' => ['own_place' => 'Platz in der Saisonrangliste', 'own_points' => 'Punkte am Spieltag', 'season_points' => 'Punkte der Saison', 'ranking_top' => 'Spitze der Rangliste als Text', 'ranking_top_html' => 'Spitze der Rangliste als HTML'],
] as $type => $extra) {
    foreach ($common + $extra as $token => $label) {
        $GLOBALS['TL_LANG']['nc_tokens'][$type][$token] = $label;
    }
}
