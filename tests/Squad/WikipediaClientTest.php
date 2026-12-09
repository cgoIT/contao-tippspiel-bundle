<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Squad;

use Cgoit\TippspielBundle\Squad\WikipediaClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WikipediaClientTest extends TestCase
{
    public function testResolvesTitlesAndAddressesAndRejectsForeignHosts(): void
    {
        $client = new WikipediaClient(new MockHttpClient());

        $this->assertSame(['de.wikipedia.org', 'Kader der Bundesliga 2026/27'], $client->resolve('Kader der Bundesliga 2026/27'));
        $this->assertSame(['de.wikipedia.org', 'Kader der Bundesliga 2026/27'], $client->resolve('https://de.wikipedia.org/wiki/Kader_der_Bundesliga_2026%2F27'));
        $this->assertSame(['en.wikipedia.org', 'Squads'], $client->resolve('https://en.wikipedia.org/w/index.php?title=Squads'));
        $this->assertSame('https://de.wikipedia.org/wiki/Kader_2026/27', $client->pageUrl('Kader 2026/27'));
        $this->assertSame('', $client->pageUrl('https://example.com/wiki/X'));

        $this->expectException(\RuntimeException::class);

        $client->resolve('https://example.com/wiki/X');
    }

    public function testReadsWikitextAndReportsMissingPages(): void
    {
        $ok = new WikipediaClient(new MockHttpClient(new MockResponse(json_encode(['parse' => ['wikitext' => 'Inhalt']], JSON_THROW_ON_ERROR))));
        $this->assertSame('Inhalt', $ok->wikitext('Seite'));

        $missing = new WikipediaClient(new MockHttpClient(new MockResponse(json_encode(['error' => ['code' => 'missingtitle']], JSON_THROW_ON_ERROR))));
        $this->expectException(\RuntimeException::class);

        $missing->wikitext('Seite');
    }
}
