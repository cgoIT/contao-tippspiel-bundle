<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Mail;

/**
 * Einstellungen des Mailversands, aus den Systemeinstellungen gelesen (MailSettingsFactory).
 */
final readonly class MailSettings
{
    /**
     * @param list<int>             $reminderHours            Vorlauf der Erinnerungen vor dem ersten offenen Anstoß, in Stunden
     * @param string                $rankingTime              Uhrzeit „HH:MM“ am Folgetag
     * @param int                   $confirmationNotification Benachrichtigung der Tippbestätigung (0 = keine)
     * @param int                   $rankingPlaces            Anzahl der Plätze in den Ranglisten der Mail
     * @param array<string, string> $links                    tipping, ranking (leer = nicht gesetzt)
     */
    public function __construct(
        public int $reminderNotification,
        public int $rankingNotification,
        public array $reminderHours = [24],
        public bool $rankingImmediate = false,
        public string $rankingTime = '08:00',
        public array $links = [],
        public string $siteName = '',
        public int $rankingPlaces = 10,
        public int $confirmationNotification = 0,
    ) {
    }
}
