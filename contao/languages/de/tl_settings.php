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
$GLOBALS['TL_LANG']['tl_settings']['tippspielReminderHours'] = ['Erinnerung: Vorlauf in Stunden', 'Stunden vor dem ersten offenen Anstoß des Spieltags, mehrere durch Komma getrennt (Standard: 24,2).'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingMode'] = ['Ranglisten-Mail: Zeitpunkt', 'Sofort nach dem letzten Spiel oder zu einer festen Uhrzeit am Folgetag.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingModes'] = ['nextday' => 'Folgetag zur Uhrzeit', 'immediate' => 'Sofort nach Spieltagsende'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingTime'] = ['Ranglisten-Mail: Uhrzeit', 'Uhrzeit am Folgetag im Format HH:MM (Standard: 08:00).'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielPageTipping'] = ['Seite Tippen', 'Ziel des Links in der Tipperinnerung.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielPageRanking'] = ['Seite Rangliste', 'Ziel des Links in der Ranglisten-Mail.'];
