<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Command;

use Cgoit\TippspielBundle\NotificationType\AdminRegistrationNotificationType;
use Cgoit\TippspielBundle\NotificationType\ConfirmationNotificationType;
use Cgoit\TippspielBundle\NotificationType\MailingNotificationType;
use Cgoit\TippspielBundle\NotificationType\MemberApprovedNotificationType;
use Cgoit\TippspielBundle\NotificationType\RankingNotificationType;
use Cgoit\TippspielBundle\NotificationType\ReminderNotificationType;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Legt die Standard-Benachrichtigungen (Tipperinnerung, Rangliste, Registrierung, Freischaltung, Passwort vergessen, Kontaktformular) (nur Inhalt, HTML mit automatischem Text-Fallback; Kopf und Fuß kommen aus dem Mail-Template mail_default) im Notification Center an und trägt sie in den Einstellungen ein.
 * Vorhandenes wird nicht verändert; Texte und Gestaltung lassen sich danach im Notification Center anpassen.
 */
#[AsCommand(name: 'cgoit:tippspiel:setup-mails', description: 'Legt die Standard-Benachrichtigungen (Tipperinnerung, Rangliste, Registrierung, Freischaltung, Passwort vergessen, Kontaktformular) für Tipperinnerung und Ranglisten-Mail an')]
class SetupMailsCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly ContaoFramework $framework,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->framework->initialize();

        $gateway = $this->db->fetchOne("SELECT id FROM tl_nc_gateway WHERE type = 'mailer' ORDER BY id LIMIT 1");

        if (false === $gateway) {
            $this->db->insert('tl_nc_gateway', ['tstamp' => time(), 'title' => 'E-Mail', 'type' => 'mailer']);
            $gateway = $this->db->lastInsertId();
        }

        // Mail zur E-Mail-Bestätigung: Typ des Notification Centers, im Registrierungsmodul unter „Benachrichtigung“ auswählen (kein Eintrag in den Einstellungen)
        $definitions = [
            'member_registration' => [
                'setting' => null,
                'title' => 'Registrierung: E-Mail-Adresse bestätigen',
                'subject' => '##domain##: Bitte bestätige deine Registrierung',
                'greeting' => 'Hallo ##member_firstname##,',
                'intro' => 'schön, dass du beim Tippspiel mitmachen willst. Bitte bestätige zuerst deine E-Mail-Adresse. Danach schaltet der Admin dein Konto frei.',
                'body' => '',
                'cta' => ['E-Mail-Adresse bestätigen', 'link'],
                'sender' => '##domain##',
                'recipient' => '##member_email##',
            ],
            // Passwort vergessen: im Modul „Passwort vergessen“ unter „Benachrichtigung“ auswählen
            'member_password' => [
                'setting' => null,
                'title' => 'Passwort vergessen',
                'subject' => '##domain##: Passwort zurücksetzen',
                'greeting' => 'Hallo ##member_firstname##,',
                'intro' => 'du hast ein neues Passwort angefordert. Über den Button kannst du es festlegen; der Link ist nur begrenzte Zeit gültig. Wenn du das nicht warst, kannst du diese Mail ignorieren.',
                'body' => '',
                'cta' => ['Passwort zurücksetzen', 'link'],
                'sender' => '##domain##',
                'recipient' => '##recipient_email##',
            ],
            // Kontaktformular: im Formular unter „Benachrichtigung“ auswählen; geht an die Absenderadresse der Installation
            'core_form' => [
                'setting' => null,
                'title' => 'Kontaktformular',
                'subject' => 'Neue Nachricht über das Kontaktformular',
                'greeting' => 'Hallo,',
                'intro' => 'über das Kontaktformular ist eine Nachricht eingegangen:',
                'body' => '##html_data_filled##',
                'cta' => null,
                'sender' => '##domain##',
                'recipient' => '##admin_address##',
                'replyTo' => '##form_email##',
            ],
            AdminRegistrationNotificationType::NAME => [
                'setting' => 'tippspielNotificationAdminRegistration',
                'title' => 'Admin: neue Registrierung',
                'subject' => '##site_name##: Neue Registrierung wartet auf Freischaltung',
                'greeting' => 'Hallo,',
                'intro' => '##member_fullname## (##member_username##, ##member_email##) hat seine E-Mail-Adresse bestätigt und wartet auf Freischaltung im Backend unter Mitglieder.',
                'body' => '',
                'cta' => null,
            ],
            MemberApprovedNotificationType::NAME => [
                'setting' => 'tippspielNotificationApproved',
                'title' => 'Tipper: Konto freigeschaltet',
                'subject' => '##site_name##: Dein Konto ist freigeschaltet',
                'greeting' => 'Hallo ##member_name##,',
                'intro' => 'dein Konto wurde freigeschaltet. Du kannst dich ab sofort anmelden und tippen.',
                'body' => '',
                'cta' => null,
            ],
            MailingNotificationType::NAME => [
                'setting' => 'tippspielNotificationMailing',
                'title' => 'Rundmail',
                'subject' => '##mailing_subject##',
                'greeting' => 'Hallo ##member_name##,',
                'intro' => '',
                'body' => '##mailing_body##',
                'cta' => null,
            ],
            ConfirmationNotificationType::NAME => [
                'setting' => 'tippspielNotificationConfirmation',
                'title' => 'Tippbestätigung',
                'subject' => '##site_name##: Tipps für den ##matchday##. Spieltag abgegeben',
                'greeting' => 'Hallo ##member_name##,',
                'intro' => 'du hast erfolgreich Tipps für den ##matchday##. Spieltag abgegeben. Hier die Übersicht (Stand ##submitted_at## Uhr):',
                'body' => '##tips_html##<p>Bis zum Tippschluss kannst du deine Tipps noch ändern.</p>',
                'cta' => ['Tipps ansehen oder ändern', 'link_main'],
            ],
            ReminderNotificationType::NAME => [
                'setting' => 'tippspielNotificationReminder',
                'title' => 'Tipperinnerung',
                'subject' => '##site_name##: Tippabgabe für den ##matchday##. Spieltag',
                'greeting' => 'Hallo ##member_name##,',
                'intro' => 'für den ##matchday##. Spieltag fehlen dir noch ##open_count## Tipp(s). Tippschluss ist am ##closing## Uhr. Das ist dein Stand:',
                'body' => '##tips_html##',
                'cta' => ['Jetzt tippen', 'link_main'],
            ],
            RankingNotificationType::NAME => [
                'setting' => 'tippspielNotificationRanking',
                'title' => 'Ranglisten-Mail',
                'subject' => '##site_name##: Rangliste nach dem ##matchday##. Spieltag',
                'greeting' => 'Hallo ##member_name##,',
                'intro' => 'am ##matchday##. Spieltag hast du ##own_points## Punkte geholt. Damit warst du an diesem Spieltag Platz ##matchday_place##. In der Saisonrangliste stehst du auf Platz ##own_place## mit ##season_points## Punkten (##season_trend##).',
                'body' => '<p style="margin:16px 0 4px;font-weight:bold">Der Spieltag</p>##matchday_top_html##<p style="margin:16px 0 4px;font-weight:bold">Die Saison</p>##ranking_top_html##',
                'cta' => ['Zur Rangliste', 'link_main'],
            ],
        ];

        foreach ($definitions as $type => $d) {
            $configured = null !== $d['setting'] && (int) Config::get($d['setting']) > 0;

            if ($configured) {
                $output->writeln(\sprintf('%s: bereits eingestellt', $d['title']));

                continue;
            }

            $notification = $this->db->fetchOne('SELECT id FROM tl_nc_notification WHERE type = ? ORDER BY id LIMIT 1', [$type]);

            if (false === $notification) {
                $this->db->insert('tl_nc_notification', ['tstamp' => time(), 'title' => $d['title'], 'type' => $type]);
                $notification = $this->db->lastInsertId();
                $this->db->insert('tl_nc_message', ['pid' => $notification, 'tstamp' => time(), 'title' => $d['title'], 'gateway' => $gateway, 'email_template' => 'mail_default', 'published' => 1]);
                $message = $this->db->lastInsertId();

                $this->db->insert('tl_nc_language', [
                    'pid' => $message,
                    'tstamp' => time(),
                    'language' => 'de',
                    'fallback' => 1,
                    'recipients' => str_replace('##admin_address##', StringUtil::splitFriendlyEmail((string) Config::get('adminEmail'))[1], $d['recipient'] ?? '##recipient_email##'),
                    'email_replyTo' => $d['replyTo'] ?? '',
                    'email_sender_name' => $d['sender'] ?? '##site_name##',
                    'email_sender_address' => (string) Config::get('adminEmail'),
                    'email_subject' => $d['subject'],
                    'email_mode' => 'htmlAndAutoText',
                    'email_html' => $this->html($d),
                ]);
            }

            if (null !== $d['setting']) {
                Config::persist($d['setting'], (int) $notification);
            }

            $output->writeln(\sprintf('%s: angelegt (Benachrichtigung %d)', $d['title'], $notification));
        }

        $output->writeln('Absenderadresse und Texte im Notification Center, Benachrichtigungen und Seiten unter System > Einstellungen > Tippspiel prüfen. Die Mails zu Registrierung und Passwort vergessen im jeweiligen Modul, die Kontaktmail im Formular als Benachrichtigung auswählen.');

        return Command::SUCCESS;
    }

    /**
     * Nur der Inhalt; Kopf und Fuß liefert das Mail-Template (mail_default), den Text-Fallback erzeugt das Notification Center daraus.
     *
     * @param array<string, mixed> $d
     */
    private function html(array $d): string
    {
        $button = '';

        if (null !== $d['cta']) {
            [$label, $token] = $d['cta'];
            $button = \sprintf('{if %1$s!=""}<p style="margin-top:20px"><a class="button" href="##%1$s##">%2$s</a></p>{endif}', $token, $label);
        }

        return <<<HTML
            <p>{$d['greeting']}</p>
            <p>{$d['intro']}</p>
            {$d['body']}
            {$button}
            HTML;
    }
}
