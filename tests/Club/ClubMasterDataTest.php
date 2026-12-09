<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Club;

use Cgoit\TippspielBundle\Club\ClubMasterData;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ClubMasterDataTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/tippspiel-logo-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
    }

    public function testFillsEmptyAbbreviationKeepsManualOneAndStoresLogoLocally(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT, abbreviation TEXT, logoUrl TEXT, logo TEXT)');
        $db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'FC Bayern München', 'abbreviation' => '', 'logoUrl' => 'https://x.test/a.svg', 'logo' => '']);
        $db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'Borussia Dortmund', 'abbreviation' => 'DOR', 'logoUrl' => 'https://x.test/b.svg', 'logo' => '']);
        $db->insert('tl_tippspiel_club', ['id' => 3, 'name' => 'Böse GmbH', 'abbreviation' => '', 'logoUrl' => 'https://x.test/c.svg', 'logo' => '']);

        $http = new MockHttpClient(static fn (string $method, string $url): MockResponse => str_ends_with($url, 'c.svg')
            ? new MockResponse('<svg xmlns="http://www.w3.org/2000/svg" xmlns:s="http://www.w3.org/2000/svg"><script>alert(1)</script><s:script>alert(2)</s:script><a href="java&#115;cript:alert(3)"><rect/></a></svg>', ['response_headers' => ['content-type' => 'image/svg+xml']])
            : new MockResponse('<svg xmlns="http://www.w3.org/2000/svg"/>', ['response_headers' => ['content-type' => 'image/svg+xml; charset=utf-8']]));

        $result = new ClubMasterData($db, $http, new NullLogger(), $this->dir)->complete();

        $this->assertSame(['abbreviations' => 1, 'logos' => 3], $result);
        $this->assertSame('FCB', $db->fetchOne('SELECT abbreviation FROM tl_tippspiel_club WHERE id = 1'));
        $this->assertSame('DOR', $db->fetchOne('SELECT abbreviation FROM tl_tippspiel_club WHERE id = 2'));
        $this->assertSame('files/tippspiel/logos/1.svg', $db->fetchOne('SELECT logo FROM tl_tippspiel_club WHERE id = 1'));
        $this->assertFileExists($this->dir.'/files/tippspiel/logos/1.svg');
        $this->assertSame('files/tippspiel/logos/3.svg', $db->fetchOne('SELECT logo FROM tl_tippspiel_club WHERE id = 3'));
        $this->assertStringNotContainsString('alert', (string) file_get_contents($this->dir.'/files/tippspiel/logos/3.svg'), 'aktive Inhalte werden entfernt');
    }
}
