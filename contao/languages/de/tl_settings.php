<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_settings']['tippspiel_legend'] = 'Tippspiel';
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationReminder'] = ['Benachrichtigung Tipperinnerung', 'Benachrichtigung des Typs „Tippspiel: Tipperinnerung“ aus dem Notification Center.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationRanking'] = ['Benachrichtigung Ranglisten-Mail', 'Benachrichtigung des Typs „Tippspiel: Rangliste“ aus dem Notification Center.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationAdminRegistration'] = ['Benachrichtigung Admin: neue Registrierung', 'Benachrichtigung des Typs „Tippspiel: Neue Registrierung“; geht an die Absenderadresse der Installation, sobald ein Tipper seine E-Mail-Adresse bestätigt hat.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationApproved'] = ['Benachrichtigung Tipper: freigeschaltet', 'Benachrichtigung des Typs „Tippspiel: Konto freigeschaltet“; geht an den Tipper nach der Freischaltung.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielReminderHours'] = ['Erinnerung: Vorlauf in Stunden', 'Wie viele Stunden vor dem ersten offenen Anstoß des Spieltags erinnert wird (Standard: 24). Für mehrere Erinnerungen mehrere Zahlen mit Komma trennen, zum Beispiel „24,2“ für eine Erinnerung 24 Stunden und eine zweite 2 Stunden vorher.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationMailing'] = ['Benachrichtigung Rundmail', 'Benachrichtigung des Typs „Tippspiel: Rundmail“; wird für Rundmails aus dem Backend benutzt.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielNotificationConfirmation'] = ['Benachrichtigung Tippbestätigung', 'Benachrichtigung des Typs „Tippspiel: Tippbestätigung“; geht nach jeder Tippabgabe an den Tipper.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingMode'] = ['Ranglisten-Mail: Zeitpunkt', 'Sofort nach dem letzten Spiel oder zu einer festen Uhrzeit am Folgetag.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingModes'] = ['nextday' => 'Folgetag zur Uhrzeit', 'immediate' => 'Sofort nach Spieltagsende'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingTime'] = ['Ranglisten-Mail: Uhrzeit', 'Uhrzeit am Folgetag im Format HH:MM (Standard: 08:00).'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingPlaces'] = ['Ranglisten-Mail: Anzahl Plätze', 'Wie viele Plätze die Ranglisten in der Mail zeigen (Standard: 10).'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielPageTipping'] = ['Seite Tippen', 'Ziel des Links in der Tipperinnerung.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielPageRanking'] = ['Seite Rangliste', 'Ziel des Links in der Ranglisten-Mail.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielSquadDisabled'] = ['Kader-Import abschalten', 'Schaltet den täglichen Abruf der Spielerkader (Cron) und den Befehl tippspiel:squad ab. Dann gibt es bei Spielerfragen keine Auswahlliste, sondern ein Textfeld. Nur anhaken, wenn keine Torschützenfrage angeboten wird.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielStylesDisabled'] = ['Standard-Styling abschalten', 'Das Tippspiel liefert ein neutrales Stylesheet mit (bundles/cgoittippspiel/frontend.css). Anhaken, wenn dein Theme die Tippspiel-Elemente selbst gestaltet. Die Farben lassen sich auch ohne Abschalten über die CSS-Variablen --tippspiel-primary, --tippspiel-surface, --tippspiel-text und weitere in :root überschreiben.'];
