<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\DataSource;

use Cgoit\TippspielBundle\Club\ClubMasterData;
use Cgoit\TippspielBundle\Fixture\FixtureStatusResolver;
use Cgoit\TippspielBundle\Fixture\ResultLabel;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Gleicht eine Saison mit der Datenquelle ab: Vereine, Vereinszugehörigkeit, Spielplan, Ergebnisse und Tore.
 * Idempotent; geschrieben wird nur bei echter Änderung. Von Hand angelegte Spiele (ohne Kennung der Quelle) bleiben unberührt.
 */
class SeasonImporter
{
    public function __construct(
        private readonly Connection $connection,
        private readonly DataSourceInterface $dataSource,
        private readonly FixtureStatusResolver $statusResolver,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
        private readonly ClubMasterData|null $masterData = null,
    ) {
    }

    /**
     * Gleicht alle aktiven Saisons ab. Ein Fehler bei einer Saison hält die übrigen nicht auf.
     *
     * @return array<int, ImportReport|DataSourceException>
     */
    public function importActive(bool $dryRun = false): array
    {
        $results = [];

        foreach ($this->connection->fetchFirstColumn('SELECT id FROM tl_tippspiel_season WHERE active = 1 AND leagueShortcut != \'\'') as $seasonId) {
            try {
                $results[(int) $seasonId] = $this->import((int) $seasonId, $dryRun);
            } catch (DataSourceException $e) {
                $this->logger->error($e->getMessage());
                $results[(int) $seasonId] = $e;
            }
        }

        return $results;
    }

    /**
     * @throws DataSourceException
     */
    public function import(int $seasonId, bool $dryRun = false): ImportReport
    {
        $season = $this->connection->fetchAssociative('SELECT leagueShortcut, yearStart FROM tl_tippspiel_season WHERE id = ?', [$seasonId]);

        if (false === $season || '' === $season['leagueShortcut']) {
            throw new DataSourceException(\sprintf('Saison %d hat keine Liga-Kennung.', $seasonId));
        }

        $sourceFixtures = $this->dataSource->fetchFixtures($season['leagueShortcut'], (int) $season['yearStart']);
        $report = new ImportReport();

        $this->connection->beginTransaction();

        try {
            $clubIds = $this->importClubs($sourceFixtures, $report);
            $this->assignClubs($seasonId, $clubIds, $report);
            $this->importFixtures($seasonId, $sourceFixtures, $clubIds, $report);

            $this->connection->update('tl_tippspiel_season', ['lastSyncAt' => time()], ['id' => $seasonId]);

            $dryRun ? $this->connection->rollBack() : $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();

            throw $e;
        }

        if (!$dryRun) {
            $this->masterData?->complete();
        }

        return $report;
    }

    /**
     * @param list<SourceFixture> $fixtures
     *
     * @return array<int, int> Kennung der Quelle => lokale ID
     */
    private function importClubs(array $fixtures, ImportReport $report): array
    {
        $existing = [];

        foreach ($this->connection->fetchAllAssociative('SELECT id, name, shortName, logoUrl, externalId FROM tl_tippspiel_club WHERE externalId IS NOT NULL') as $row) {
            $existing[(int) $row['externalId']] = $row;
        }

        $ids = [];

        foreach ($fixtures as $fixture) {
            foreach ([$fixture->home, $fixture->away] as $club) {
                if (isset($ids[$club->id])) {
                    continue;
                }

                $data = ['name' => $club->name, 'shortName' => $club->shortName, 'logoUrl' => $club->logoUrl];
                $row = $existing[$club->id] ?? null;

                if (null === $row) {
                    $this->connection->insert('tl_tippspiel_club', $data + ['tstamp' => $this->clock->now()->getTimestamp(), 'externalId' => $club->id]);
                    $ids[$club->id] = (int) $this->connection->lastInsertId();
                    $report->clubCreated();

                    continue;
                }

                $ids[$club->id] = (int) $row['id'];

                if ($data !== array_intersect_key($row, $data)) {
                    $this->connection->update('tl_tippspiel_club', $data + ['tstamp' => $this->clock->now()->getTimestamp()], ['id' => $row['id']]);
                    $report->clubUpdated();
                }
            }
        }

        return $ids;
    }

    /**
     * @param array<int, int> $clubIds
     */
    private function assignClubs(int $seasonId, array $clubIds, ImportReport $report): void
    {
        $assigned = array_map(intval(...), $this->connection->fetchFirstColumn('SELECT club FROM tl_tippspiel_season_club WHERE pid = ?', [$seasonId]));

        foreach (array_diff($clubIds, $assigned) as $clubId) {
            $this->connection->insert('tl_tippspiel_season_club', ['pid' => $seasonId, 'tstamp' => $this->clock->now()->getTimestamp(), 'club' => $clubId]);
            $report->seasonClubAdded();
        }
    }

    /**
     * @param list<SourceFixture> $sourceFixtures
     * @param array<int, int>     $clubIds
     */
    private function importFixtures(int $seasonId, array $sourceFixtures, array $clubIds, ImportReport $report): void
    {
        $existing = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM tl_tippspiel_fixture WHERE pid = ? AND externalId IS NOT NULL', [$seasonId]) as $row) {
            $existing[(int) $row['externalId']] = $row;
        }

        $now = $this->clock->now();

        foreach ($sourceFixtures as $source) {
            $data = [
                'matchday' => $source->matchday,
                'kickoff' => $source->kickoff->getTimestamp(),
                'homeClub' => $clubIds[$source->home->id],
                'awayClub' => $clubIds[$source->away->id],
                'status' => $this->statusResolver->resolve($source->finished, $source->final, $source->kickoff, $now)->value,
                'halftimeHome' => $source->halftime?->home,
                'halftimeAway' => $source->halftime?->away,
                'finalHome' => $source->final?->home,
                'finalAway' => $source->final?->away,
            ];

            $row = $existing[$source->id] ?? null;
            unset($existing[$source->id]);

            if (null === $row) {
                $this->connection->insert('tl_tippspiel_fixture', $data + ['pid' => $seasonId, 'tstamp' => $now->getTimestamp(), 'externalId' => $source->id]);
                $fixtureId = (int) $this->connection->lastInsertId();
                $report->fixtureCreated();
            } else {
                $fixtureId = (int) $row['id'];

                if (!empty($row['manual'])) {
                    $data = $this->keepManualResult($data, $row, $report);
                }

                if ($this->normalize($data) !== $this->normalize(array_intersect_key($row, $data))) {
                    $this->connection->update('tl_tippspiel_fixture', $data + ['tstamp' => $now->getTimestamp()], ['id' => $fixtureId]);
                    $report->fixtureUpdated();
                } else {
                    $report->fixtureUnchanged();
                }
            }

            $this->importGoals($fixtureId, $source->goals, $report);
        }

        foreach ($existing as $externalId => $row) {
            $this->logger->warning(\sprintf('Spiel %d (ID %d) ist in der Datenquelle nicht mehr vorhanden und bleibt unverändert.', $externalId, $row['id']));
            $report->fixtureMissingInSource();
        }
    }

    /**
     * Manuell korrigierte Spiele behalten Ergebnis und Status; weicht die Datenquelle ab, wird das vermerkt und protokolliert (9.1).
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function keepManualResult(array $data, array $row, ImportReport $report): array
    {
        $source = ResultLabel::ofRow($data);
        $differs = $source !== ResultLabel::ofRow($row);

        foreach (['status', 'halftimeHome', 'halftimeAway', 'finalHome', 'finalAway'] as $field) {
            unset($data[$field]);
        }

        $data['sourceResult'] = $differs ? $source : '';

        if ($differs && $source !== (string) $row['sourceResult']) {
            $this->logger->warning(\sprintf('Spiel %d (ID %d): Die Datenquelle weicht vom manuell korrigierten Ergebnis ab (%s).', $row['externalId'], $row['id'], $source));
            $report->fixtureDeviatesFromManual();
        }

        return $data;
    }

    /**
     * @param list<SourceGoal> $goals
     */
    private function importGoals(int $fixtureId, array $goals, ImportReport $report): void
    {
        $desired = [];

        foreach ($goals as $goal) {
            $desired[] = [
                'minute' => $goal->minute,
                'scoreHome' => $goal->scoreHome,
                'scoreAway' => $goal->scoreAway,
                'scorer' => $goal->scorer,
                'scoringSide' => $goal->scoringSide,
                'penalty' => (int) $goal->penalty,
                'ownGoal' => (int) $goal->ownGoal,
                'overtime' => (int) $goal->overtime,
                'externalId' => $goal->id,
                'scorerExternalId' => $goal->scorerId,
            ];
        }

        $columns = 'minute, scoreHome, scoreAway, scorer, scoringSide, penalty, ownGoal, overtime, externalId, scorerExternalId';
        $current = $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM tl_tippspiel_goal WHERE pid = ? ORDER BY externalId', $columns), [$fixtureId]);

        usort($desired, static fn (array $a, array $b): int => $a['externalId'] <=> $b['externalId']);

        if ($this->normalizeAll($desired) === $this->normalizeAll($current)) {
            return;
        }

        $this->connection->delete('tl_tippspiel_goal', ['pid' => $fixtureId]);

        foreach ($desired as $goal) {
            $this->connection->insert('tl_tippspiel_goal', $goal + ['pid' => $fixtureId, 'tstamp' => $this->clock->now()->getTimestamp()]);
            $report->goalWritten();
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeAll(array $rows): array
    {
        return array_map($this->normalize(...), $rows);
    }

    /**
     * Die Datenbank liefert Zahlen je nach Treiber als Text; für den Vergleich werden sie vereinheitlicht.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        ksort($row);

        return array_map(static fn (mixed $v): mixed => \is_string($v) && ctype_digit($v) ? (int) $v : $v, $row);
    }
}
