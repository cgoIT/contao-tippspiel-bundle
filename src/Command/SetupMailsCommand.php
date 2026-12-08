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

use Cgoit\TippspielBundle\NotificationType\RankingNotificationType;
use Cgoit\TippspielBundle\NotificationType\ReminderNotificationType;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Legt die Standard-Benachrichtigungen (HTML mit Text-Fallback, Kopf, Inhalt, Fuß) im Notification Center an und trägt sie in den Einstellungen ein.
 * Vorhandenes wird nicht verändert; Texte und Gestaltung lassen sich danach im Notification Center anpassen.
 */
#[AsCommand(name: 'cgoit:tippspiel:setup-mails', description: 'Legt die Standard-Benachrichtigungen für Tipperinnerung und Ranglisten-Mail an')]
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

        $definitions = [
            ReminderNotificationType::NAME => [
                'setting' => 'tippspielNotificationReminder',
                'title' => 'Tipperinnerung',
                'subject' => '##site_name##: Tippabgabe für den ##matchday##. Spieltag',
                'intro' => 'für den ##matchday##. Spieltag fehlen dir noch ##open_count## Tipp(s). Tippschluss ist am ##closing## Uhr.',
                'cta' => 'Jetzt tippen',
                'body' => '',
                'bodyText' => '',
            ],
            RankingNotificationType::NAME => [
                'setting' => 'tippspielNotificationRanking',
                'title' => 'Ranglisten-Mail',
                'subject' => '##site_name##: Rangliste nach dem ##matchday##. Spieltag',
                'intro' => 'am ##matchday##. Spieltag hast du ##own_points## Punkte geholt. In der Saisonrangliste stehst du auf Platz ##own_place## mit ##season_points## Punkten.',
                'cta' => 'Zur Rangliste',
                'body' => '<p style="margin:16px 0 4px;font-weight:bold">Die Spitze</p>##ranking_top_html##',
                'bodyText' => "Die Spitze:\n##ranking_top##\n",
            ],
        ];

        foreach ($definitions as $type => $d) {
            if ((int) Config::get($d['setting']) > 0) {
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
                    'recipients' => '##recipient_email##',
                    'email_sender_name' => '##site_name##',
                    'email_sender_address' => (string) Config::get('adminEmail'),
                    'email_subject' => $d['subject'],
                    'email_mode' => 'textAndHtml',
                    'email_text' => $this->text($d),
                    'email_html' => $this->html($d),
                ]);
            }

            Config::persist($d['setting'], (int) $notification);

            $output->writeln(\sprintf('%s: angelegt (Benachrichtigung %d)', $d['title'], $notification));
        }

        $output->writeln('Absenderadresse, Texte und die Seiten für die Links unter System > Einstellungen > Tippspiel prüfen.');

        return Command::SUCCESS;
    }

    /**
     * @param array<string, string> $d
     */
    private function text(array $d): string
    {
        return <<<TEXT
            Hallo ##member_name##,

            {$d['intro']}

            {$d['bodyText']}{if link_main!=""}{$d['cta']}: ##link_main##
            {endif}
            --
            ##site_name##
            {if link_imprint!=""}Impressum: ##link_imprint##
            {endif}{if link_privacy!=""}Datenschutz: ##link_privacy##
            {endif}{if link_profile!=""}Profil: ##link_profile##
            Dort kannst du diese Mails abbestellen.
            {endif}
            TEXT;
    }

    /**
     * Kopf, Inhalt und Fuß mit Inline-Styles (Mailprogramme kennen kein externes CSS); die Farben stehen hier an einer Stelle.
     *
     * @param array<string, string> $d
     */
    private function html(array $d): string
    {
        $dark = '#2b2d31';
        $accent = '#c8102e';

        return <<<HTML
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f2f2;font-family:Arial,Helvetica,sans-serif;color:#222">
            <tr><td align="center" style="padding:24px 12px">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff">
            <tr><td style="background:{$dark};color:#fff;padding:18px 24px;font-size:20px;font-weight:bold;border-bottom:4px solid {$accent}">##site_name##</td></tr>
            <tr><td style="padding:24px;font-size:15px;line-height:1.5">
            <p style="margin:0 0 12px">Hallo ##member_name##,</p>
            <p style="margin:0 0 12px">{$d['intro']}</p>
            {$d['body']}
            {if link_main!=""}<p style="margin:24px 0 0"><a href="##link_main##" style="background:{$accent};color:#fff;text-decoration:none;padding:10px 20px;display:inline-block;font-weight:bold">{$d['cta']}</a></p>{endif}
            </td></tr>
            <tr><td style="background:#ececec;padding:16px 24px;font-size:12px;line-height:1.5;color:#555">
            {if link_imprint!=""}<a href="##link_imprint##" style="color:#555">Impressum</a> &middot; {endif}{if link_privacy!=""}<a href="##link_privacy##" style="color:#555">Datenschutz</a> &middot; {endif}{if link_profile!=""}<a href="##link_profile##" style="color:#555">Profil</a>{endif}
            {if link_profile!=""}<br>Du erhältst diese Mail, weil du beim Tippspiel angemeldet bist. Im Profil kannst du sie abbestellen.{endif}
            </td></tr>
            </table>
            </td></tr>
            </table>
            HTML;
    }
}
