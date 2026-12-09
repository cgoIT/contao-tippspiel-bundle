<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;

/**
 * Entfernt beim Löschen eines Mitglieds seine Spuren in den Mailprotokollen. Tipps und Einsätze hängen danach nur noch
 * an einer Nummer ohne Person und bleiben für die Wertung erhalten.
 */
class MemberDeletionListener
{
    public function __construct(private readonly Connection $db)
    {
    }

    #[AsCallback('tl_member', 'config.ondelete')]
    public function onDelete(DataContainer $dc): void
    {
        $this->forget((int) $dc->id);
    }

    /**
     * Konto im Frontend schließen; nur beim Löschen, nicht beim Deaktivieren.
     */
    #[AsHook('closeAccount')]
    public function onCloseAccount(int|string $memberId, string $mode): void
    {
        if ('close_delete' === $mode) {
            $this->forget((int) $memberId);
        }
    }

    private function forget(int $memberId): void
    {
        $username = (string) $this->db->fetchOne('SELECT username FROM tl_member WHERE id = ?', [$memberId]);
        $this->db->delete('tl_tippspiel_mail_dispatch', ['member' => $memberId]);

        if ('' === $username) {
            return;
        }

        // Die Protokolle der Rundmails nennen Empfänger als Zeile "benutzername: Grund"
        foreach ($this->db->fetchAllKeyValue("SELECT id, report FROM tl_tippspiel_mailing WHERE report <> ''") as $id => $report) {
            $clean = preg_replace('/^'.preg_quote($username, '/').': .*(\R|$)/m', '', (string) $report);

            if ($clean !== $report) {
                $this->db->update('tl_tippspiel_mailing', ['report' => $clean], ['id' => $id]);
            }
        }
    }
}
