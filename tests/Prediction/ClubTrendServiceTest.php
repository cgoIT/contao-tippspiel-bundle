<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Prediction;

use Cgoit\TippspielBundle\Prediction\ClubTrendService;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

class ClubTrendServiceTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $season = [
        'id' => 1,
        'trendsActive' => 1,
        'trendsFromMatchday' => 1,
        'trendWins' => 3,
        'trendDraws' => 4,
        'trendLosses' => 3,
        'trendWinless' => 4,
        'trendUnbeaten' => 4,
        'trendFirstWinAfter' => 3,
        'trendFirstLossAfter' => 3,
        'trendFirstPointAfter' => 4,
        'trendFirstDropAfter' => 4,
    ];

    public function testTrendsFromSeasonResultsOnlyForClubsThatPlayedTheLastMatchday(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE tl_tippspiel_fixture (id INTEGER PRIMARY KEY, pid INTEGER, matchday INTEGER, kickoff INTEGER, homeClub INTEGER, awayClub INTEGER, status TEXT, finalHome INTEGER, finalAway INTEGER)');

        // Verein 1 gewinnt dreimal in Folge; Verein 2 verliert nach einem Remis, spielt aber den dritten Spieltag mit; Spieltag 4 ist offen
        foreach ([
            [1, 1, 1, 2, 2, 0], [2, 1, 3, 4, 1, 1], [3, 2, 3, 1, 0, 1], [4, 2, 2, 4, 1, 1],
            [5, 3, 1, 4, 3, 1], [6, 3, 2, 3, 0, 0],
        ] as [$id, $matchday, $home, $away, $goalsHome, $goalsAway]) {
            $db->insert('tl_tippspiel_fixture', ['id' => $id, 'pid' => 1, 'matchday' => $matchday, 'kickoff' => $id, 'homeClub' => $home, 'awayClub' => $away, 'status' => 'finished', 'finalHome' => $goalsHome, 'finalAway' => $goalsAway]);
        }

        $db->insert('tl_tippspiel_fixture', ['id' => 7, 'pid' => 1, 'matchday' => 4, 'kickoff' => 7, 'homeClub' => 1, 'awayClub' => 2, 'status' => 'scheduled']);

        $trends = (new ClubTrendService($db))->forMatchday($this->season, 4);

        $this->assertSame(['win_streak'], array_map(static fn ($t): string => $t->key, $trends[1]));
        $this->assertSame(3, $trends[1][0]->count);
        $this->assertArrayNotHasKey(2, $trends);

        $this->assertSame([], (new ClubTrendService($db))->forMatchday(['trendsActive' => 0] + $this->season, 4));
        $this->assertSame([], (new ClubTrendService($db))->forMatchday(['trendsFromMatchday' => 5] + $this->season, 4));
    }
}
