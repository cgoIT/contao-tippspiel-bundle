<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\DataSource\OpenLigaDb;

use Cgoit\TippspielBundle\DataSource\DataSourceException;
use Cgoit\TippspielBundle\DataSource\DataSourceInterface;
use Cgoit\TippspielBundle\DataSource\SourceClub;
use Cgoit\TippspielBundle\DataSource\SourceFixture;
use Cgoit\TippspielBundle\DataSource\SourceGoal;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client für api.openligadb.de. Unbrauchbare Einzelspiele werden übersprungen und protokolliert, nie als Fehler des ganzen Laufs behandelt.
 */
class OpenLigaDbClient implements DataSourceInterface
{
    private const int RESULT_HALFTIME = 1;
    private const int RESULT_FINAL = 2;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $baseUrl = 'https://api.openligadb.de',
    ) {
    }

    public function fetchFixtures(string $league, int $year): array
    {
        $url = \sprintf('%s/getmatchdata/%s/%d', $this->baseUrl, rawurlencode($league), $year);

        try {
            $matches = $this->httpClient->request('GET', $url, ['timeout' => 15])->toArray();
        } catch (ExceptionInterface $e) {
            throw new DataSourceException(\sprintf('Spielplan "%s %d" konnte nicht geladen werden: %s', $league, $year, $e->getMessage()), 0, $e);
        }

        $fixtures = [];

        foreach ($matches as $match) {
            try {
                $fixtures[] = $this->mapMatch($match);
            } catch (\Throwable $e) {
                $this->logger->warning(\sprintf('Spiel %s der Datenquelle übersprungen: %s', $match['matchID'] ?? '?', $e->getMessage()));
            }
        }

        return $fixtures;
    }

    /**
     * @param array<string, mixed> $match
     */
    private function mapMatch(array $match): SourceFixture
    {
        if (!\is_string($match['matchDateTimeUTC'] ?? null)) {
            throw new \UnexpectedValueException('Anstoß fehlt');
        }

        $home = $this->mapClub($match['team1']);
        $away = $this->mapClub($match['team2']);

        $halftime = null;
        $final = null;

        foreach ($match['matchResults'] ?? [] as $result) {
            $score = $this->mapScore($result);

            if (self::RESULT_HALFTIME === ($result['resultTypeID'] ?? null)) {
                $halftime = $score;
            } elseif (self::RESULT_FINAL === ($result['resultTypeID'] ?? null)) {
                $final = $score;
            }
        }

        return new SourceFixture(
            (int) $match['matchID'],
            (int) $match['group']['groupOrderID'],
            new \DateTimeImmutable($match['matchDateTimeUTC'], new \DateTimeZone('UTC')),
            $home,
            $away,
            true === ($match['matchIsFinished'] ?? false),
            $halftime,
            $final,
            $this->mapGoals($match['goals'] ?? []),
        );
    }

    /**
     * @param array<string, mixed> $team
     */
    private function mapClub(array $team): SourceClub
    {
        return new SourceClub(
            (int) $team['teamId'],
            (string) $team['teamName'],
            (string) ($team['shortName'] ?? ''),
            (string) ($team['teamIconUrl'] ?? ''),
        );
    }

    /**
     * @param array<string, mixed> $result
     */
    private function mapScore(array $result): Scoreline|null
    {
        if (!\is_int($result['pointsTeam1'] ?? null) || !\is_int($result['pointsTeam2'] ?? null) || $result['pointsTeam1'] < 0 || $result['pointsTeam2'] < 0) {
            return null;
        }

        return new Scoreline($result['pointsTeam1'], $result['pointsTeam2']);
    }

    /**
     * Die Seite ergibt sich aus der Änderung des Zwischenstands; so ist sie auch bei Eigentoren richtig.
     *
     * @param list<array<string, mixed>> $goals
     *
     * @return list<SourceGoal>
     */
    private function mapGoals(array $goals): array
    {
        usort($goals, static fn (array $a, array $b): int => [$a['scoreTeam1'] + $a['scoreTeam2'], $a['goalID']] <=> [$b['scoreTeam1'] + $b['scoreTeam2'], $b['goalID']]);

        $mapped = [];
        $previousHome = 0;

        foreach ($goals as $goal) {
            $scoreHome = (int) $goal['scoreTeam1'];

            $mapped[] = new SourceGoal(
                (int) $goal['goalID'],
                \is_int($goal['matchMinute'] ?? null) ? $goal['matchMinute'] : null,
                $scoreHome,
                (int) $goal['scoreTeam2'],
                (string) ($goal['goalGetterName'] ?? ''),
                $scoreHome > $previousHome ? 'home' : 'away',
                true === ($goal['isPenalty'] ?? false),
                true === ($goal['isOwnGoal'] ?? false),
                true === ($goal['isOvertime'] ?? false),
                (int) ($goal['goalGetterID'] ?? 0),
            );

            $previousHome = $scoreHome;
        }

        return $mapped;
    }
}
