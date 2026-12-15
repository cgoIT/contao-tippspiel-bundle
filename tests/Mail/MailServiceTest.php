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

use Cgoit\TippspielBundle\Mail\MailService;
use Cgoit\TippspielBundle\Mail\MailSettings;
use Cgoit\TippspielBundle\Ranking\MatchdayRankingService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class MailServiceTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $kickoff = new \DateTimeImmutable('2026-09-12 15:30', new \DateTimeZone('UTC'))->getTimestamp();

        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, username TEXT, firstname TEXT, email TEXT, disable TEXT, tippspielPending TEXT, tippspielMailReminder TEXT, tippspielMailRanking TEXT)');
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, leagueShortcut TEXT, yearStart INTEGER, active INTEGER, closingLeadMinutes INTEGER)');
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, homeClub INTEGER, awayClub INTEGER, kickoff INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)');
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_prediction (id INTEGER PRIMARY KEY, member INTEGER, fixture INTEGER, goalsHome INTEGER, goalsAway INTEGER)');
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, shortName TEXT, abbreviation TEXT, logo TEXT)');
        $this->db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'Heim']);
        $this->db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'Gast']);
        $this->db->executeStatement('CREATE TABLE tl_tippspiel_mail_dispatch (id INTEGER PRIMARY KEY, kind TEXT, season INTEGER, matchday INTEGER, slot INTEGER, member INTEGER, sentAt INTEGER, UNIQUE (kind, season, matchday, slot, member))');

        $this->db->insert('tl_tippspiel_season', ['id' => 1, 'leagueShortcut' => 'bl1', 'yearStart' => 2026, 'active' => 1, 'closingLeadMinutes' => 5]);
        $this->db->insert('tl_tippspiel_season', ['id' => 2, 'leagueShortcut' => 'bl1', 'yearStart' => 2025, 'active' => 0, 'closingLeadMinutes' => 5]);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 10, 'pid' => 2, 'matchday' => 1, 'kickoff' => 1, 'status' => 'finished']);
        $this->db->insert('tl_tippspiel_fixture', ['id' => 11, 'pid' => 1, 'matchday' => 1, 'homeClub' => 1, 'awayClub' => 2, 'kickoff' => $kickoff, 'status' => 'scheduled']);

        // 1 und 4: freigeschaltet, offen (4 ohne bisherigen Tipp); 2: Erinnerung abgewählt; 3: deaktiviert; 5: schon vollständig getippt
        foreach ([[1, '', '1'], [2, '', '0'], [3, '1', '1'], [4, '', '1'], [5, '', '1']] as [$id, $disable, $reminder]) {
            $this->db->insert('tl_member', ['id' => $id, 'username' => 'u'.$id, 'firstname' => 'Vorname', 'email' => $id.'@example.com', 'disable' => $disable, 'tippspielPending' => '', 'tippspielMailReminder' => $reminder, 'tippspielMailRanking' => '1']);
        }

        foreach ([1, 2, 3, 5] as $id) {
            $this->db->insert('tl_tippspiel_prediction', ['member' => $id, 'fixture' => 10]);
        }

        $this->db->insert('tl_tippspiel_prediction', ['member' => 5, 'fixture' => 11]);
    }

    public function testReminderGoesOnceToApprovedTippersWithOpenTipsAndSubscription(): void
    {
        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->exactly(2))
            ->method('sendNotification')
            ->with(
                7,
                $this->callback(static fn (array $t): bool => 'https://example.com/tippen' === $t['link_main'] && str_ends_with($t['recipient_email'], '@example.com')),
                'de',
            )
            ->willReturn($this->delivered())
        ;

        $service = new MailService($this->db, $mailer, new MockClock('2026-09-11 16:00', 'UTC'), $this->createStub(SeasonRankingService::class), $this->createStub(MatchdayRankingService::class));

        $this->assertSame(2, $service->run($this->settings()));
        $this->assertSame(0, $service->run($this->settings()));
    }

    public function testConfirmationListsTipsAndReminderShowsMissingOnes(): void
    {
        $this->db->update('tl_tippspiel_prediction', ['goalsHome' => 2, 'goalsAway' => 1], ['member' => 5, 'fixture' => 11]);

        $tokens = [];

        $mailer = $this->createStub(NotificationCenter::class);
        $mailer
            ->method('sendNotification')
            ->willReturnCallback(
                function (int $id, array $t) use (&$tokens): ReceiptCollection {
                    $tokens[$id.$t['member_username']] = $t;

                    return $this->delivered();
                },
            )
        ;

        $service = new MailService($this->db, $mailer, new MockClock('2026-09-11 16:00', 'UTC'), $this->createStub(SeasonRankingService::class), $this->createStub(MatchdayRankingService::class));
        $settings = new MailSettings(7, 8, [24], false, '08:00', ['tipping' => 'https://example.com/tippen'], 'Tippspiel', 10, 9);

        $this->assertTrue($service->confirmTips($this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = 1'), 1, 5, $settings));
        $this->assertStringContainsString('Heim - Gast   2:1', (string) $tokens['9u5']['tips']);
        $this->assertStringContainsString('2026', (string) $tokens['9u5']['submitted_at']);

        $service->run($settings);
        $this->assertStringContainsString('Heim - Gast   noch kein Tipp', (string) $tokens['7u1']['tips']);
    }

    public function testPendingMemberGetsNothing(): void
    {
        $this->db->update('tl_member', ['tippspielPending' => '1'], ['id' => 4]);
        $this->db->update('tl_member', ['tippspielPending' => '1'], ['id' => 1]);

        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->never())
            ->method('sendNotification')
        ;

        $this->assertSame(0, new MailService($this->db, $mailer, new MockClock('2026-09-11 16:00', 'UTC'), $this->createStub(SeasonRankingService::class), $this->createStub(MatchdayRankingService::class))->run($this->settings()));
    }

    public function testNoReminderBeforeLeadTime(): void
    {
        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->never())
            ->method('sendNotification')
        ;

        $service = new MailService($this->db, $mailer, new MockClock('2026-09-10 12:00', 'UTC'), $this->createStub(SeasonRankingService::class), $this->createStub(MatchdayRankingService::class));

        $this->assertSame(0, $service->run($this->settings()));
    }

    public function testFailedDeliveryIsRetried(): void
    {
        $mailer = $this->createStub(NotificationCenter::class);
        $mailer
            ->method('sendNotification')
            ->willThrowException(new \RuntimeException('smtp'))
        ;

        $service = new MailService($this->db, $mailer, new MockClock('2026-09-11 16:00', 'UTC'), $this->createStub(SeasonRankingService::class), $this->createStub(MatchdayRankingService::class));

        $this->assertSame(0, $service->run($this->settings()));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_mail_dispatch'));
    }

    public function testRankingMailAfterMatchdayEndOnlyOnce(): void
    {
        $this->db->update('tl_tippspiel_fixture', ['status' => 'finished', 'finalHome' => 1, 'finalAway' => 0], ['id' => 11]);

        $rankings = $this->createStub(SeasonRankingService::class);
        $rankings
            ->method('build')
            ->willReturn([
                'rows' => [
                    ['member' => 1, 'name' => 'u1', 'place' => 1, 'points' => 4, 'last' => 4, 'previousPlace' => 2],
                    ['member' => 5, 'name' => 'u5', 'place' => 2, 'points' => 3, 'last' => 3, 'previousPlace' => 2],
                ],
                'lastMatchday' => 1,
                'live' => false,
            ])
        ;

        $matchdays = $this->createStub(MatchdayRankingService::class);
        $matchdays
            ->method('build')
            ->willReturn([
                'fixtures' => [],
                'rows' => [
                    ['member' => 5, 'name' => 'u5', 'place' => 1, 'points' => 3],
                    ['member' => 1, 'name' => 'u1', 'place' => 2, 'points' => 2],
                ],
            ])
        ;

        $tokens = [];

        $mailer = $this->createMock(NotificationCenter::class);
        $mailer
            ->expects($this->exactly(2))
            ->method('sendNotification')
            ->willReturnCallback(
                function (int $id, array $t) use (&$tokens): ReceiptCollection {
                    $tokens[$t['member_username']] = $t;

                    return $this->delivered();
                },
            )
        ;

        $early = new MailService($this->db, $mailer, new MockClock('2026-09-13 07:00', 'UTC'), $rankings, $matchdays);
        $this->assertSame(0, $early->run($this->settings()));

        $service = new MailService($this->db, $mailer, new MockClock('2026-09-13 08:00', 'UTC'), $rankings, $matchdays);
        $this->assertSame(2, $service->run($this->settings()));
        $this->assertSame(0, $service->run($this->settings()));
        $this->assertSame('2', $tokens['u1']['matchday_place']);
        $this->assertSame('aufgestiegen von Platz 2', $tokens['u1']['season_trend']);
        $this->assertSame('unverändert', $tokens['u5']['season_trend']);
        $this->assertStringContainsString('1. u5 (3 Punkte)', (string) $tokens['u1']['matchday_top']);

        // Kopfzeile, genau eine hervorgehobene Zeile (die eigene) und Platzwechsel nur in der Saisontabelle
        $this->assertStringContainsString('Punkte</th>', (string) $tokens['u1']['ranking_top_html']);
        $this->assertSame(1, substr_count((string) $tokens['u1']['matchday_top_html'], 'background:#fdecef'));
        $this->assertMatchesRegularExpression('/background:#fdecef[^>]*><td[^>]*>1\.<\/td><td[^>]*>u1</', (string) $tokens['u1']['ranking_top_html']);
        $this->assertMatchesRegularExpression('/background:#fdecef[^>]*><td[^>]*>2\.<\/td><td[^>]*>u5</', (string) $tokens['u5']['ranking_top_html']);
        $this->assertStringContainsString('▲ 1', (string) $tokens['u1']['ranking_top_html']);
        $this->assertStringNotContainsString('▲', (string) $tokens['u1']['matchday_top_html']);
    }

    private function settings(): MailSettings
    {
        return new MailSettings(7, 8, [24, 2], false, '08:00', ['tipping' => 'https://example.com/tippen', 'ranking' => 'https://example.com/rangliste'], 'Tippspiel');
    }

    private function delivered(): ReceiptCollection
    {
        return $this->createConfiguredStub(ReceiptCollection::class, ['count' => 1, 'wereAllDelivered' => true]);
    }
}
