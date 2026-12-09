<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\DataSource\OpenLigaDb;

use Cgoit\TippspielBundle\DataSource\DataSourceException;
use Cgoit\TippspielBundle\DataSource\OpenLigaDb\OpenLigaDbClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenLigaDbClientTest extends TestCase
{
    private function client(MockResponse $response): OpenLigaDbClient
    {
        return new OpenLigaDbClient(new MockHttpClient($response), new NullLogger());
    }

    public function testMapsFixturesResultsAndGoals(): void
    {
        $fixtures = $this->client(new MockResponse((string) file_get_contents(__DIR__.'/../fixtures/matchdata.json')))->fetchFixtures('bl1', 2026);

        // Das Spiel ohne Anstoß ist unbrauchbar und wird übersprungen
        $this->assertCount(2, $fixtures);

        $played = $fixtures[0];
        $this->assertSame(1001, $played->id);
        $this->assertSame(1, $played->matchday);
        $this->assertSame('2026-08-22T18:30:00+00:00', $played->kickoff->format('c'));
        $this->assertSame(40, $played->home->id);
        $this->assertTrue($played->finished);
        $this->assertSame([1, 1], [$played->halftime?->home, $played->halftime?->away]);
        $this->assertSame([3, 1], [$played->final?->home, $played->final?->away]);

        // Tore nach Zwischenstand sortiert; Seite aus der Änderung des Stands, auch beim Eigentor
        $this->assertSame([10, 11, 12, 13], array_column($played->goals, 'id'));
        $this->assertSame(['home', 'away', 'home', 'home'], array_column($played->goals, 'scoringSide'));
        $this->assertTrue($played->goals[0]->penalty);
        $this->assertTrue($played->goals[1]->ownGoal);
        $this->assertNull($played->goals[3]->minute);
        $this->assertTrue($played->goals[3]->overtime);
    }

    public function testScheduledFixtureHasNoResults(): void
    {
        $scheduled = $this->client(new MockResponse((string) file_get_contents(__DIR__.'/../fixtures/matchdata.json')))->fetchFixtures('bl1', 2026)[1];

        $this->assertFalse($scheduled->finished);
        $this->assertNull($scheduled->halftime);
        $this->assertNull($scheduled->final);
        $this->assertSame([], $scheduled->goals);
    }

    public function testNetworkErrorBecomesDataSourceException(): void
    {
        $this->expectException(DataSourceException::class);

        $this->client(new MockResponse('', ['http_code' => 503]))->fetchFixtures('bl1', 2026);
    }

    public function testInvalidJsonBecomesDataSourceException(): void
    {
        $this->expectException(DataSourceException::class);

        $this->client(new MockResponse('<html>'))->fetchFixtures('bl1', 2026);
    }
}
