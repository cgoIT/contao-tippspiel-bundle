<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Mail;

use Cgoit\TippspielBundle\Mail\MailingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class MailingServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, firstname TEXT, lastname TEXT, email TEXT, disable TEXT, tippspielPending TEXT)');
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_mailing (id INTEGER PRIMARY KEY, subject TEXT, circle TEXT, message TEXT, sentAt INTEGER DEFAULT 0, sentBy TEXT, sentCount INTEGER, report TEXT)');

        // a: aktiv, b: ohne Mail, c: deaktiviert, d: wartet auf Freischaltung (beim Anlegen deaktiviert), e: aktiv, Versand schlägt fehl
        foreach ([['a', 'a@x.de', '', ''], ['b', '', '', ''], ['c', 'c@x.de', '1', ''], ['d', 'd@x.de', '1', '1'], ['e', 'e@x.de', '', '']] as [$name, $mail, $disable, $pending]) {
            $this->db->insert('tl_member', ['username' => $name, 'firstname' => 'Vor '.$name, 'lastname' => '', 'email' => $mail, 'disable' => $disable, 'tippspielPending' => $pending]);
        }

        $this->db->insert('tl_tippspiel_mailing', ['id' => 1, 'subject' => 'Hallo ##member_name##', 'circle' => 'active', 'message' => "Zeile 1\nZeile <2>"]);
    }

    public function testSkipsAndLogsMembersWithoutMailOrDeactivated(): void
    {
        $list = new MailingService($this->db, $this->createStub(NotificationCenter::class), new MockClock())->recipients('active');

        $this->assertSame(['a', 'e'], array_column($list['recipients'], 'username'));
        $this->assertSame(['b: keine E-Mail-Adresse', 'c: Konto deaktiviert', 'd: wartet auf Freischaltung'], $list['skipped']);
    }

    public function testFailingRecipientDoesNotAbortAndRunIsLoggedOnce(): void
    {
        $tokens = [];

        $notifications = $this->createMock(NotificationCenter::class);
        $notifications
            ->method('sendNotification')
            ->willReturnCallback(
                function (int $id, array $t) use (&$tokens): ReceiptCollection {
                    $this->assertGreaterThan(0, (int) $this->db->fetchOne('SELECT sentAt FROM tl_tippspiel_mailing WHERE id = 1'), 'vor dem ersten Versand reserviert');

                    if ('e' === $t['member_username']) {
                        throw new \RuntimeException('smtp');
                    }

                    $tokens[$t['member_username']] = $t;

                    return $this->createConfiguredStub(ReceiptCollection::class, ['count' => 1, 'wereAllDelivered' => true]);
                },
            )
        ;

        $service = new MailingService($this->db, $notifications, new MockClock('2026-09-01 10:00', 'UTC'));

        $this->assertSame(['sent' => 1, 'failed' => 1], $service->send(1, 5, 'Tippspiel', 'admin'));
        $this->assertSame('Hallo Vor a', $tokens['a']['mailing_subject']);
        $this->assertSame('Zeile 1<br />'."\n".'Zeile &lt;2&gt;', $tokens['a']['mailing_body']);

        $row = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_mailing WHERE id = 1');
        $this->assertSame('admin', $row['sentBy']);
        $this->assertStringContainsString('e: smtp', (string) $row['report']);
        $this->assertStringContainsString('b: keine E-Mail-Adresse', (string) $row['report']);

        $this->assertSame(['sent' => 0, 'failed' => 0], $service->send(1, 5, 'Tippspiel', 'admin'), 'zweiter Versand wird verweigert');
    }

    public function testEditorHtmlIsKeptAndPlaceholdersAreEscaped(): void
    {
        $this->db->update('tl_tippspiel_mailing', ['message' => '<p>Hallo <strong>##member_name##</strong></p>'], ['id' => 1]);
        $this->db->update('tl_member', ['firstname' => 'A<b>'], ['username' => 'a']);

        $bodies = [];

        $notifications = $this->createMock(NotificationCenter::class);
        $notifications
            ->method('sendNotification')
            ->willReturnCallback(
                function (int $id, array $t) use (&$bodies): ReceiptCollection {
                    $bodies[$t['member_username']] = $t['mailing_body'];

                    return $this->createConfiguredStub(ReceiptCollection::class, ['count' => 1, 'wereAllDelivered' => true]);
                },
            )
        ;

        new MailingService($this->db, $notifications, new MockClock('2026-09-01 10:00', 'UTC'))->send(1, 5, 'Tippspiel', 'admin');

        $this->assertSame('<p>Hallo <strong>A&lt;b&gt;</strong></p>', $bodies['a']);
    }
}
