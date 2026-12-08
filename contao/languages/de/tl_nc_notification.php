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
$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_admin_registration'] = ['Tippspiel: Neue Registrierung', 'Hinweis an den Admin, dass ein Tipper auf Freischaltung wartet.'];
$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_member_approved'] = ['Tippspiel: Konto freigeschaltet', 'Mail an den Tipper nach der Freischaltung.'];
$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_confirmation'] = ['Tippspiel: Tippbestätigung', 'Bestätigung der abgegebenen Tipps.'];
$GLOBALS['TL_LANG']['tl_nc_notification']['type']['tippspiel_mailing'] = ['Tippspiel: Rundmail', 'Rundmail des Admins an die Tipper.'];

foreach (['tippspiel_admin_registration', 'tippspiel_member_approved', 'tippspiel_mailing'] as $type) {
    foreach (['recipient_email' => 'E-Mail-Adresse des Empfängers', 'site_name' => 'Name der Seite', 'member_username' => 'Benutzername', 'member_name' => 'Anredename (Vorname, sonst Benutzername)', 'member_fullname' => 'Vor- und Nachname', 'member_email' => 'E-Mail-Adresse des Mitglieds'] as $token => $label) {
        $GLOBALS['TL_LANG']['nc_tokens'][$type][$token] = $label;
    }
}

$common = [
    'recipient_email' => 'E-Mail-Adresse des Tippers',
    'member_name' => 'Anredename (Vorname, sonst Benutzername)',
    'member_username' => 'Benutzername',
    'site_name' => 'Name der Seite',
    'season' => 'Saison',
    'matchday' => 'Spieltag',
    'link_main' => 'Link zur Seite der Mail (Tippen bzw. Rangliste)',
];

$GLOBALS['TL_LANG']['nc_tokens']['tippspiel_mailing']['mailing_subject'] = 'Betreff der Rundmail';
$GLOBALS['TL_LANG']['nc_tokens']['tippspiel_mailing']['mailing_body'] = 'Text der Rundmail (HTML)';

foreach ([
    'tippspiel_reminder' => ['closing' => 'Tippschluss des ersten offenen Spiels', 'open_count' => 'Anzahl offener Tipps', 'tips' => 'Spiele des Spieltags mit den eigenen Tipps als Text', 'tips_html' => 'Spiele des Spieltags mit den eigenen Tipps als HTML'],
    'tippspiel_confirmation' => ['tips' => 'Abgegebene Tipps des Spieltags als Text', 'tips_html' => 'Abgegebene Tipps des Spieltags als HTML', 'submitted_at' => 'Zeitpunkt der Bestätigung'],
    'tippspiel_ranking' => ['own_place' => 'Platz in der Saisonrangliste', 'own_points' => 'Punkte am Spieltag', 'season_points' => 'Punkte der Saison', 'matchday_place' => 'Platz am Spieltag', 'season_trend' => 'Veränderung in der Saisonrangliste', 'ranking_top' => 'Spitze der Saisonrangliste als Text', 'ranking_top_html' => 'Spitze der Saisonrangliste als HTML', 'matchday_top' => 'Spitze des Spieltags als Text', 'matchday_top_html' => 'Spitze des Spieltags als HTML'],
] as $type => $extra) {
    foreach ($common + $extra as $token => $label) {
        $GLOBALS['TL_LANG']['nc_tokens'][$type][$token] = $label;
    }
}
