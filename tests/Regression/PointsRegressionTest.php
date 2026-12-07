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

use Cgoit\TippspielBundle\Scoring\MatchdayBonusCalculator;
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
     * @return array{0: array<int, array<int, int>>}
     */
    private function calculate(string $dir, int $season, string $homeColumn, string $awayColumn): array
    {
        $fixtures = [];

        foreach (self::csv($dir.'/fixtures.csv') as $row) {
            if ((int) $row['season'] === $season && '' !== $row[$homeColumn] && '' !== $row[$awayColumn]) {
                $fixtures[(int) $row['fixture']] = [(int) $row['matchday'], new Scoreline((int) $row[$homeColumn], (int) $row[$awayColumn])];
            }
        }

        $rules = new ScoringRules(ScoringMode::GoalDeviation, 10, 1, 1, 2);
        $bonusRules = new MatchdayBonusRules(10, 9);
        $calculator = new ScoreCalculator();
        $points = [];
        $accuracies = [];

        foreach (self::csv($dir.'/tips.csv') as $row) {
            $fixture = (int) $row['fixture'];

            if ((int) $row['season'] !== $season || !isset($fixtures[$fixture])) {
                continue;
            }

            [$md, $result] = $fixtures[$fixture];
            $member = (int) $row['member'];
            $score = $calculator->calculate($result, new Scoreline((int) $row['home'], (int) $row['away']), $rules);
            $points[$md][$member] = ($points[$md][$member] ?? 0) + $score->points;
            $accuracies[$md][$member][] = $score->accuracy;
        }

        $bonus = new MatchdayBonusCalculator();

        foreach ($accuracies as $md => $members) {
            foreach ($members as $member => $list) {
                $points[$md][$member] += $bonus->bonus($list, $bonusRules);
            }
        }

        return [$points];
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
