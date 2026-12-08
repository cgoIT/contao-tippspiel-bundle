<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Member;

use Cgoit\TippspielBundle\Member\MemberApprovalService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

class MemberApprovalServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, email TEXT, `groups` TEXT, disable INTEGER, tippspielPending INTEGER, tstamp INTEGER)');
        $this->db->executeStatement('CREATE TABLE tl_member_group (id INTEGER PRIMARY KEY, name TEXT, disable TEXT)');
        $this->db->insert('tl_member_group', ['id' => 4, 'name' => 'Tipper', 'disable' => 0]);
        $this->db->insert('tl_member', ['id' => 1, 'username' => 'neu', 'email' => 'neu@example.com', 'groups' => null, 'disable' => 1, 'tippspielPending' => 1]);
        $this->db->insert('tl_member', ['id' => 2, 'username' => 'alt', 'email' => 'alt@example.com', 'groups' => null, 'disable' => 1, 'tippspielPending' => 0]);
    }

    public function testApprovesPendingMemberAndSendsMail(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer
            ->expects($this->once())
            ->method('send')
            ->with($this->isInstanceOf(RawMessage::class))
        ;

        $this->assertSame('approved', (new MemberApprovalService($this->db, $mailer))->approve(1, 'admin@example.com', 'Tippspiel'));

        $row = $this->db->fetchAssociative('SELECT * FROM tl_member WHERE id = 1');
        $this->assertSame([0, 0, 'a:1:{i:0;s:1:"4";}'], [(int) $row['disable'], (int) $row['tippspielPending'], $row['groups']]);
    }

    public function testIgnoresMembersNotWaiting(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer
            ->expects($this->never())
            ->method('send')
        ;

        $this->assertSame('not_pending', (new MemberApprovalService($this->db, $mailer))->approve(2, 'admin@example.com', 'Tippspiel'));
        $this->assertSame(1, (int) $this->db->fetchOne('SELECT disable FROM tl_member WHERE id = 2'));
    }

    public function testMemberIsApprovedEvenWithoutSenderAddress(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer
            ->expects($this->never())
            ->method('send')
        ;

        $this->assertSame('approved_no_mail', (new MemberApprovalService($this->db, $mailer))->approve(1));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT disable FROM tl_member WHERE id = 1'));
    }
}
