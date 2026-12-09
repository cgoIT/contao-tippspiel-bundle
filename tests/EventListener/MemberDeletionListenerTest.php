<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\EventListener;

use Cgoit\TippspielBundle\EventListener\MemberDeletionListener;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class MemberDeletionListenerTest extends TestCase
{
    public function testRemovesMailTracesOfTheDeletedMemberOnly(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT)');
        $db->executeStatement('CREATE TABLE tl_tippspiel_mail_dispatch (id INTEGER PRIMARY KEY, member INTEGER)');
        $db->executeStatement('CREATE TABLE tl_tippspiel_mailing (id INTEGER PRIMARY KEY, report TEXT)');
        $db->insert('tl_member', ['id' => 7, 'username' => 'anna']);
        $db->insert('tl_tippspiel_mail_dispatch', ['member' => 7]);
        $db->insert('tl_tippspiel_mail_dispatch', ['member' => 8]);
        $db->insert('tl_tippspiel_mailing', ['id' => 1, 'report' => "Fehler:\nanna: smtp\nbernd: smtp"]);

        $listener = new MemberDeletionListener($db);
        $listener->onCloseAccount(7, 'close_deactivate');

        $this->assertSame(2, (int) $db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_mail_dispatch'), 'Deaktivieren löscht nichts');

        $listener->onCloseAccount(7, 'close_delete');

        $this->assertSame([8], array_map(intval(...), $db->fetchFirstColumn('SELECT member FROM tl_tippspiel_mail_dispatch')));
        $this->assertSame("Fehler:\nbernd: smtp", $db->fetchOne('SELECT report FROM tl_tippspiel_mailing'));
    }
}
