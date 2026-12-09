<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Squad;

use Cgoit\TippspielBundle\Bonus\AnswerKey;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Importiert die Kader einer Saison aus der Wikipedia-Seite, die an der Saison hinterlegt ist (squadSource).
 */
class SquadImporter
{
    /**
     * Weniger Spieler gelten als fehlerhafte Seite; der bestehende Kader bleibt dann unverändert.
     */
    private const int MINIMUM_PLAYERS = 100;

    public function __construct(
        private readonly Connection $db,
        private readonly WikipediaClient $client,
        private readonly WikipediaSquadParser $parser,
        private readonly PlayerLinker $linker,
        private readonly SquadSettings $settings,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Alle Saisons mit hinterlegter Quelle, die aktiv sind; leer, wenn der Import abgeschaltet ist.
     *
     * @return array<int, array<string, mixed>|\Throwable>
     */
    public function importActive(): array
    {
        if (!$this->settings->enabled()) {
            return [];
        }

        $results = [];

        foreach ($this->db->fetchFirstColumn("SELECT id FROM tl_tippspiel_season WHERE active = 1 AND squadSource <> ''") as $id) {
            try {
                $results[(int) $id] = $this->import((int) $id);
            } catch (\RuntimeException $e) {
                $this->logger->warning(\sprintf('Kader-Import Saison %d: %s', $id, $e->getMessage()));
                $results[(int) $id] = $e;
            }
        }

        return $results;
    }

    /**
     * @return array{players: int, created: int, clubs: int, unmatched: list<string>, answers: int, goals: int}
     *
     * @throws \RuntimeException
     */
    public function import(int $seasonId): array
    {
        $source = trim((string) $this->db->fetchOne('SELECT squadSource FROM tl_tippspiel_season WHERE id = ?', [$seasonId]));

        if ('' === $source) {
            throw new \RuntimeException('Für diese Saison ist keine Kader-Quelle hinterlegt.');
        }

        $squads = $this->parser->parse($this->client->wikitext($source));

        if (array_sum(array_map(count(...), $squads)) < self::MINIMUM_PLAYERS) {
            throw new \RuntimeException('Die Seite enthält zu wenige Spieler; der Kader bleibt unverändert.');
        }

        $clubs = $this->seasonClubs($seasonId);
        $now = $this->clock->now()->getTimestamp();
        $unmatched = [];
        $rows = [];
        $created = 0;

        foreach ($squads as $heading => $players) {
            $clubId = $this->matchClub($heading, $clubs);

            if (0 === $clubId) {
                $unmatched[] = $heading;
                continue;
            }

            foreach ($players as $player) {
                [$id, $isNew] = $this->player($player, $now);
                $created += (int) $isNew;
                $rows[$id] = ['pid' => $seasonId, 'tstamp' => $now, 'club' => $clubId, 'player' => $id, 'number' => $player->number, 'position' => $player->position];
            }
        }

        $this->db->transactional(
            function () use ($seasonId, $rows): void {
                $this->db->delete('tl_tippspiel_squad', ['pid' => $seasonId]);

                foreach ($rows as $row) {
                    $this->db->insert('tl_tippspiel_squad', $row);
                }
            },
        );

        $this->refreshClubs();

        $this->db->update('tl_tippspiel_season', ['lastSquadAt' => $now], ['id' => $seasonId]);

        return [
            'players' => \count($rows),
            'created' => $created,
            'clubs' => \count($squads) - \count($unmatched),
            'unmatched' => $unmatched,
            'answers' => $this->linker->linkAnswers($seasonId),
            'goals' => $this->linker->linkGoals($seasonId),
        ];
    }

    /**
     * Setzt bei jedem Spieler den Verein der zuletzt importierten Saison (für Filter und Sortierung der Backend-Liste).
     */
    private function refreshClubs(): void
    {
        $this->db->executeStatement('UPDATE tl_tippspiel_player SET currentClub = COALESCE((SELECT q.club FROM tl_tippspiel_squad q JOIN tl_tippspiel_season s ON s.id = q.pid WHERE q.player = tl_tippspiel_player.id ORDER BY s.yearStart DESC LIMIT 1), 0)');
    }

    /**
     * @return array{int, bool} Spieler-ID und ob der Spieler neu angelegt wurde
     */
    private function player(SquadPlayer $player, int $now): array
    {
        $identity = AnswerKey::player($player->name()).'|'.$player->birthdate;
        $id = $this->db->fetchOne('SELECT id FROM tl_tippspiel_player WHERE identity = ? ORDER BY id LIMIT 1', [$identity]);

        if (false !== $id) {
            return [(int) $id, false];
        }

        $this->db->insert('tl_tippspiel_player', ['tstamp' => $now, 'firstname' => $player->firstname, 'lastname' => $player->lastname, 'name' => $player->name(), 'birthdate' => '' === $player->birthdate ? null : new \DateTimeImmutable($player->birthdate.' 12:00:00', new \DateTimeZone('UTC'))->getTimestamp(), 'identity' => $identity]);

        return [(int) $this->db->lastInsertId(), true];
    }

    /**
     * @return array<int, array{name: string, short: string}>
     */
    private function seasonClubs(int $seasonId): array
    {
        $clubs = [];

        foreach ($this->db->fetchAllAssociative('SELECT id, name, shortName FROM tl_tippspiel_club WHERE id IN (SELECT homeClub FROM tl_tippspiel_fixture WHERE pid = ? UNION SELECT awayClub FROM tl_tippspiel_fixture WHERE pid = ?)', [$seasonId, $seasonId]) as $club) {
            $clubs[(int) $club['id']] = ['name' => (string) $club['name'], 'short' => (string) $club['shortName']];
        }

        return $clubs;
    }

    /**
     * @param array<int, array{name: string, short: string}> $clubs
     */
    private function matchClub(string $heading, array $clubs): int
    {
        $wanted = $this->plain($heading);

        foreach ($clubs as $id => $club) {
            if ($wanted === $this->plain($club['name'])) {
                return $id;
            }
        }

        $found = [];

        foreach ($clubs as $id => $club) {
            $short = $this->plain($club['short']);

            if (\strlen($short) >= 4 && str_contains($wanted, $short)) {
                $found[] = $id;
            }
        }

        return 1 === \count($found) ? $found[0] : 0;
    }

    private function plain(string $name): string
    {
        $plain = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $name);

        return (string) preg_replace('/[^a-z0-9]+/', '', false === $plain ? mb_strtolower($name) : $plain);
    }
}
