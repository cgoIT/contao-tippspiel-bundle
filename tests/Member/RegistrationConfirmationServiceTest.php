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

use Cgoit\TippspielBundle\Member\RegistrationConfirmationService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class RegistrationConfirmationServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, firstname TEXT, lastname TEXT, email TEXT, disable INTEGER, tippspielPending INTEGER, tstamp INTEGER)');
        $this->db->insert('tl_member', ['id' => 1, 'username' => 'neu', 'firstname' => 'Max', 'lastname' => 'Muster', 'email' => 'neu@example.com', 'disable' => 0, 'tippspielPending' => 0]);
    }

    public function testLocksAccountMarksPendingAndMailsAdmin(): void
    {
        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->once())
            ->method('sendNotification')
            ->with(
                5,
                $this->callback(
                    function (array $t): bool {
                        $this->assertSame('admin@example.com', $t['recipient_email']);
                        $this->assertSame('Max Muster', $t['member_fullname']);

                        return true;
                    },
                ),
                'de',
            )
            ->willReturn($this->createConfiguredStub(ReceiptCollection::class, ['count' => 1, 'wereAllDelivered' => true]))
        ;

        $this->assertSame('notified', new RegistrationConfirmationService($this->db, $mailer)->confirm(1, 5, 'admin@example.com', 'Tippspiel'));

        $row = $this->db->fetchAssociative('SELECT * FROM tl_member WHERE id = 1');
        $this->assertSame([1, 1], [(int) $row['disable'], (int) $row['tippspielPending']]);
    }

    public function testStaysLockedWithoutAdminAddress(): void
    {
        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->never())
            ->method('sendNotification')
        ;

        $this->assertSame('notified_no_mail', new RegistrationConfirmationService($this->db, $mailer)->confirm(1));
        $this->assertSame(1, (int) $this->db->fetchOne('SELECT disable FROM tl_member WHERE id = 1'));
    }

    public function testUnknownMember(): void
    {
        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->never())
            ->method('sendNotification')
        ;

        $this->assertSame('unknown', new RegistrationConfirmationService($this->db, $mailer)->confirm(9, 5, 'admin@example.com'));
    }
}
