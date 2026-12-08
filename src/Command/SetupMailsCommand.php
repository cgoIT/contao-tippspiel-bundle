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
 * Legt die Standard-Benachrichtigungen (nur Inhalt, HTML mit automatischem Text-Fallback; Kopf und Fuß kommen aus dem Mail-Template mail_tippspiel) im Notification Center an und trägt sie in den Einstellungen ein.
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
            ],
            RankingNotificationType::NAME => [
                'setting' => 'tippspielNotificationRanking',
                'title' => 'Ranglisten-Mail',
                'subject' => '##site_name##: Rangliste nach dem ##matchday##. Spieltag',
                'intro' => 'am ##matchday##. Spieltag hast du ##own_points## Punkte geholt. In der Saisonrangliste stehst du auf Platz ##own_place## mit ##season_points## Punkten.',
                'cta' => 'Zur Rangliste',
                'body' => '<p style="margin:16px 0 4px;font-weight:bold">Die Spitze</p>##ranking_top_html##',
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
                $this->db->insert('tl_nc_message', ['pid' => $notification, 'tstamp' => time(), 'title' => $d['title'], 'gateway' => $gateway, 'email_template' => 'mail_tippspiel', 'published' => 1]);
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
                    'email_mode' => 'htmlAndAutoText',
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
     * Nur der Inhalt; Kopf und Fuß liefert das Mail-Template (mail_tippspiel), den Text-Fallback erzeugt das Notification Center daraus.
     *
     * @param array<string, string> $d
     */
    private function html(array $d): string
    {
        return <<<HTML
            <p>Hallo ##member_name##,</p>
            <p>{$d['intro']}</p>
            {$d['body']}
            {if link_main!=""}<p style="margin-top:20px"><a class="button" href="##link_main##">{$d['cta']}</a></p>{endif}
            HTML;
    }
}
