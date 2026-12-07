<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Regression;

use Cgoit\TippspielBundle\League\LeagueTable;
use Cgoit\TippspielBundle\Ranking\MatchdayScorer;
use Cgoit\TippspielBundle\Ranking\RankingAggregator;
use Cgoit\TippspielBundle\Ranking\RankingBuilder;
use Cgoit\TippspielBundle\Ranking\RankingStats;
use Cgoit\TippspielBundle\Scoring\MatchdayBonusRules;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoreCalculator;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Cgoit\TippspielBundle\Scoring\ScoringRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regressionstest (Pflichtenheft 8.1): ganze Saisons mit bekannten Tipps und unabhängig ermittelten Punkten.
 *
 * Datensatz: CSV in tests/Regression/data, optional ein größerer Satz über TIPPSPIEL_REGRESSION_DIR.
 * Stufe 1 rechnet mit den Ergebnissen, die dem Referenzsystem vorlagen: Abweichung muss 0 sein.
 * Stufe 2 rechnet mit den Ergebnissen der Datenquelle: Abweichungen sind nur dort erlaubt, wo sich Ergebnisse unterscheiden.
 */
final class PointsRegressionTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int}>
     */
    public static function seasons(): iterable
    {
        $dir = self::dataDir();

        foreach (array_unique(array_column(self::csv($dir.'/expected.csv'), 'season')) as $season) {
            yield 'Saison '.$season => [$dir, (int) $season];
        }
    }

    #[DataProvider('seasons')]
    public function testPointsMatchReferenceWithReferenceResults(string $dir, int $season): void
    {
        $diffs = $this->deviations($dir, $season, 'home', 'away');

        $this->assertSame([], $diffs, 'Abweichungen: '.implode('; ', \array_slice($diffs, 0, 10)));
    }

    #[DataProvider('seasons')]
    public function testDeviationsWithSourceResultsAreExplainedByDifferingResults(string $dir, int $season): void
    {
        $differing = [];

        foreach (self::csv($dir.'/fixtures.csv') as $row) {
            if ((int) $row['season'] === $season && '' !== $row['home'] && ($row['home'] !== $row['openHome'] || $row['away'] !== $row['openAway'])) {
                $differing[] = (int) $row['matchday'];
            }
        }

        $unexplained = array_filter(
            $this->deviations($dir, $season, 'openHome', 'openAway'),
            static fn (string $d): bool => [] === $differing || (int) explode('/', $d)[0] < min($differing),
        );

        $this->assertSame([], array_values($unexplained), 'Abweichung ohne abweichendes Ergebnis: '.implode('; ', \array_slice($unexplained, 0, 10)));
    }

    #[DataProvider('seasons')]
    public function testMatchdayPlacesMatchReference(string $dir, int $season): void
    {
        [, $stats] = $this->calculate($dir, $season, 'home', 'away');
        $expected = [];

        foreach (self::csv($dir.'/expected.csv') as $row) {
            // Platz 0: kein Tipp an diesem Spieltag, das Mitglied steht nicht in der Rangliste
            if ((int) $row['season'] === $season && '' !== $row['place'] && '0' !== $row['place']) {
                $expected[(int) $row['matchday']][(int) $row['member']] = (int) $row['place'];
            }
        }

        $diffs = [];

        foreach ($expected as $matchday => $places) {
            $rows = (new RankingBuilder())->build(array_map(
                static fn (int $member): RankingStats => $stats[$matchday][$member] ?? new RankingStats($member),
                array_keys($places),
            ));

            foreach ($rows as $row) {
                if ($row->place !== $places[$row->stats->memberId]) {
                    $diffs[] = \sprintf('%d/%d: Platz erwartet %d, berechnet %d', $matchday, $row->stats->memberId, $places[$row->stats->memberId], $row->place);
                }
            }
        }

        $this->assertSame([], $diffs, 'Abweichungen: '.implode('; ', \array_slice($diffs, 0, 10)));
    }

    #[DataProvider('seasons')]
    public function testSeasonPlacesMatchReference(string $dir, int $season): void
    {
        [, $stats] = $this->calculate($dir, $season, 'home', 'away');
        $expected = $questions = [];

        foreach (self::csv($dir.'/expected.csv') as $row) {
            if ((int) $row['season'] !== $season) {
                continue;
            }

            $questions[(int) $row['matchday']][(int) $row['member']] = (int) $row['questions'];

            // Platz 0: nicht in der Referenzrangliste (kein gewerteter Tipp oder, vereinzelt, vom Altsystem ausgeblendet)
            if ('' !== $row['seasonPlace'] && '0' !== $row['seasonPlace']) {
                $expected[(int) $row['matchday']][(int) $row['member']] = (int) $row['seasonPlace'];
            }
        }

        ksort($stats);

        $diffs = [];

        foreach ($expected as $matchday => $places) {
            $upTo = array_filter($stats, static fn (int $day): bool => $day <= $matchday, ARRAY_FILTER_USE_KEY);
            $total = (new RankingAggregator())->sum(array_map('array_values', $upTo), $questions[$matchday] ?? []);

            // Nur Mitglieder, die auch die Referenzrangliste führt; das Altsystem blendet einzelne Mitglieder in einzelnen Saisons aus
            $rows = (new RankingBuilder())->build(array_values(array_filter($total, static fn (RankingStats $s): bool => $s->tips > 0 && isset($places[$s->memberId]))));

            foreach ($rows as $row) {
                if (($places[$row->stats->memberId] ?? 0) !== $row->place) {
                    $diffs[] = \sprintf('%d/%d: Saisonplatz erwartet %d, berechnet %d', $matchday, $row->stats->memberId, $places[$row->stats->memberId] ?? 0, $row->place);
                }
            }
        }

        $this->assertSame([], $diffs, 'Abweichungen: '.implode('; ', \array_slice($diffs, 0, 10)));
    }

    public function testLeagueTableMatchesReference(): void
    {
        $dir = self::dataDir();

        if (!is_file($dir.'/tables.csv')) {
            $this->markTestSkipped('Datensatz enthält keine Referenztabellen.');
        }

        $rows = self::csv($dir.'/tables.csv');
        $diffs = [];

        foreach (array_unique(array_column($rows, 'season')) as $season) {
            $clubs = $results = [];

            foreach (self::csv($dir.'/fixtures.csv') as $fx) {
                if ($fx['season'] === $season && '' !== $fx['home']) {
                    $clubs[(int) $fx['homeTeam']] = $clubs[(int) $fx['awayTeam']] = true;
                    $results[(int) $fx['matchday']][] = [(int) $fx['homeTeam'], (int) $fx['awayTeam'], new Scoreline((int) $fx['home'], (int) $fx['away'])];
                }
            }

            ksort($results);

            $played = [];

            foreach ($results as $matchday => $day) {
                $played = array_merge($played, $day);
                $table = (new LeagueTable())->build(array_keys($clubs), $played, []);

                foreach ($table as $row) {
                    foreach ($rows as $exp) {
                        if ($exp['season'] === $season && (int) $exp['matchday'] === $matchday && (int) $exp['team'] === $row->clubId) {
                            $actual = [$row->place, $row->played, $row->won, $row->drawn, $row->lost, $row->goalsFor, $row->goalsAgainst, $row->points];
                            $expected = array_map('intval', [$exp['place'], $exp['played'], $exp['won'], $exp['drawn'], $exp['lost'], $exp['goalsFor'], $exp['goalsAgainst'], $exp['points']]);

                            if ($actual !== $expected) {
                                $diffs[] = \sprintf('%s/%d/Verein %d: erwartet %s, berechnet %s', $season, $matchday, $row->clubId, implode(',', $expected), implode(',', $actual));
                            }
                        }
                    }
                }
            }
        }

        $this->assertSame([], $diffs, 'Abweichungen: '.implode('; ', \array_slice($diffs, 0, 10)));
    }

    public function testDatasetCoversMatchdaysWithEightAndNineHits(): void
    {
        $dir = self::dataDir();
        $hits = $this->hitsPerMemberAndMatchday($dir);

        $this->assertContains(8, $hits, 'Datensatz enthält keinen Spieltag mit 8 Treffern');
        $this->assertContains(9, $hits, 'Datensatz enthält keinen Spieltag mit 9 Treffern');
    }

    private static function dataDir(): string
    {
        $env = getenv('TIPPSPIEL_REGRESSION_DIR');

        return false !== $env && '' !== $env ? $env : __DIR__.'/data';
    }

    /**
     * @return list<array<string, string>>
     */
    private static function csv(string $file): array
    {
        $handle = fopen($file, 'r');
        $header = fgetcsv($handle, null, ',', '"', '');
        $rows = [];

        while (false !== ($line = fgetcsv($handle, null, ',', '"', ''))) {
            $rows[] = array_combine($header, $line);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Abweichungen als „Spieltag/Mitglied: erwartet X, berechnet Y (Spieltagspunkte|Summe)".
     *
     * @return list<string>
     */
    private function deviations(string $dir, int $season, string $homeColumn, string $awayColumn): array
    {
        [$perMatchday] = $this->calculate($dir, $season, $homeColumn, $awayColumn);
        $total = [];
        $diffs = [];

        foreach (self::csv($dir.'/expected.csv') as $row) {
            if ((int) $row['season'] !== $season) {
                continue;
            }

            $md = (int) $row['matchday'];
            $member = (int) $row['member'];
            $points = $perMatchday[$md][$member] ?? 0;
            $total[$member] = ($total[$member] ?? 0) + $points;

            if ($points !== (int) $row['points']) {
                $diffs[] = \sprintf('%d/%d: Spieltag erwartet %d, berechnet %d', $md, $member, $row['points'], $points);
            }

            if ($total[$member] !== (int) $row['total']) {
                $diffs[] = \sprintf('%d/%d: Summe erwartet %d, berechnet %d', $md, $member, $row['total'], $total[$member]);
            }
        }

        return $diffs;
    }

    /**
     * @return array{0: array<int, array<int, int>>, 1: array<int, array<int, RankingStats>>} Punkte und Kennzahlen je Spieltag und Mitglied
     */
    private function calculate(string $dir, int $season, string $homeColumn, string $awayColumn): array
    {
        $fixtures = [];
        $results = [];

        foreach (self::csv($dir.'/fixtures.csv') as $row) {
            if ((int) $row['season'] === $season && '' !== $row[$homeColumn] && '' !== $row[$awayColumn]) {
                $fixtures[(int) $row['fixture']] = (int) $row['matchday'];
                $results[(int) $row['matchday']][(int) $row['fixture']] = new Scoreline((int) $row[$homeColumn], (int) $row[$awayColumn]);
            }
        }

        $predictions = [];

        foreach (self::csv($dir.'/tips.csv') as $row) {
            $fixture = (int) $row['fixture'];

            if ((int) $row['season'] === $season && isset($fixtures[$fixture])) {
                $predictions[$fixtures[$fixture]][(int) $row['member']][$fixture] = new Scoreline((int) $row['home'], (int) $row['away']);
            }
        }

        $rules = new ScoringRules(ScoringMode::GoalDeviation, 10, 1, 1, 2);
        $bonusRules = new MatchdayBonusRules(10, 9);
        $scorer = new MatchdayScorer();
        $points = $stats = [];

        foreach ($results as $matchday => $matchdayResults) {
            $scored = $scorer->score($matchdayResults, $predictions[$matchday] ?? [], $rules, $bonusRules);

            foreach ($scored['stats'] as $entry) {
                $stats[$matchday][$entry->memberId] = $entry;
                $points[$matchday][$entry->memberId] = $entry->points;
            }
        }

        return [$points, $stats];
    }

    /**
     * @return list<int> Trefferzahlen (mindestens Tendenz) aller Mitglieder an allen Spieltagen
     */
    private function hitsPerMemberAndMatchday(string $dir): array
    {
        $hits = [];
        $fixtures = [];

        foreach (self::csv($dir.'/fixtures.csv') as $row) {
            if ('' !== $row['home']) {
                $fixtures[(int) $row['fixture']] = [(int) $row['matchday'], new Scoreline((int) $row['home'], (int) $row['away'])];
            }
        }

        $calculator = new ScoreCalculator();

        foreach (self::csv($dir.'/tips.csv') as $row) {
            if (!isset($fixtures[(int) $row['fixture']])) {
                continue;
            }

            [$md, $result] = $fixtures[(int) $row['fixture']];
            $accuracy = $calculator->accuracy($result, new Scoreline((int) $row['home'], (int) $row['away']));
            $key = $row['season'].'/'.$md.'/'.$row['member'];
            $hits[$key] = ($hits[$key] ?? 0) + (int) $accuracy->isAtLeast(PredictionAccuracy::Tendency);
        }

        return array_values($hits);
    }
}
