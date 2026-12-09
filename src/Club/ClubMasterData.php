<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Club;

use Doctrine\DBAL\Connection;
use enshrined\svgSanitize\Sanitizer;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Ergänzt Vereine nach dem Import: Kürzel (nur wenn leer, Handpflege bleibt) und lokale Kopie des Logos.
 * Logos liegen unter files/tippspiel/logos und werden nicht von fremden Servern eingebunden.
 */
class ClubMasterData
{
    /**
     * Gängige Kürzel; unbekannte Vereine bleiben leer und werden im Backend gepflegt.
     */
    public const ABBREVIATIONS = [
        '1. FC Heidenheim 1846' => 'FCH',
        '1. FC Kaiserslautern' => 'FCK',
        '1. FC Köln' => 'KOE',
        '1. FC Nürnberg' => 'FCN',
        '1. FC Union Berlin' => 'FCU',
        '1. FSV Mainz 05' => 'M05',
        'Bayer 04 Leverkusen' => 'B04',
        'Borussia Dortmund' => 'BVB',
        'Borussia Mönchengladbach' => 'BMG',
        'DSC Arminia Bielefeld' => 'DSC',
        'Eintracht Braunschweig' => 'EBS',
        'Eintracht Frankfurt' => 'SGE',
        'Energie Cottbus' => 'FCE',
        'FC Augsburg' => 'FCA',
        'FC Bayern München' => 'FCB',
        'FC Ingolstadt 04' => 'FCI',
        'FC Schalke 04' => 'S04',
        'FC St. Pauli' => 'STP',
        'Fortuna Düsseldorf' => 'F95',
        'Hamburger SV' => 'HSV',
        'Hannover 96' => 'H96',
        'Hertha BSC' => 'BSC',
        'Holstein Kiel' => 'KSV',
        'Karlsruher SC' => 'KSC',
        'RB Leipzig' => 'RBL',
        'SC Freiburg' => 'SCF',
        'SC Paderborn 07' => 'SCP',
        'SpVgg Greuther Fürth' => 'SGF',
        'SV 07 Elversberg' => 'SVE',
        'SV Darmstadt 98' => 'D98',
        'SV Werder Bremen' => 'SVW',
        'TSG Hoffenheim' => 'TSG',
        'VfB Stuttgart' => 'VFB',
        'VfL Bochum' => 'BOC',
        'VfL Wolfsburg' => 'WOB',
    ];

    private const array TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];

    public function __construct(
        private readonly Connection $db,
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * @return array{abbreviations: int, logos: int}
     */
    public function complete(): array
    {
        $abbreviations = $logos = 0;

        foreach ($this->db->fetchAllAssociative('SELECT id, name, abbreviation, logoUrl, logo FROM tl_tippspiel_club') as $club) {
            $update = [];

            if ('' === (string) $club['abbreviation'] && isset(self::ABBREVIATIONS[$club['name']])) {
                $update['abbreviation'] = self::ABBREVIATIONS[$club['name']];
                ++$abbreviations;
            }

            if ('' !== (string) $club['logoUrl'] && ('' === (string) $club['logo'] || !is_file($this->projectDir.'/'.$club['logo']))) {
                $path = $this->download((int) $club['id'], (string) $club['logoUrl']);

                if (null !== $path) {
                    $update['logo'] = $path;
                    ++$logos;
                }
            }

            if ([] !== $update) {
                $this->db->update('tl_tippspiel_club', $update, ['id' => $club['id']]);
            }
        }

        return ['abbreviations' => $abbreviations, 'logos' => $logos];
    }

    private function download(int $id, string $url): string|null
    {
        try {
            $response = $this->http->request('GET', $url, ['timeout' => 10, 'max_duration' => 20, 'headers' => ['User-Agent' => 'contao-tippspiel-bundle']]);
            $type = strtolower(trim(explode(';', $response->getHeaders()['content-type'][0] ?? '')[0]));
            $body = $response->getContent();
        } catch (\Throwable $e) {
            $this->logger->warning(\sprintf('Logo von Verein %d nicht geladen: %s', $id, $e->getMessage()));

            return null;
        }

        // SVG kann Skript enthalten und wird unter der eigenen Domain ausgeliefert: nur bereinigt speichern
        if ('svg' === (self::TYPES[$type] ?? '')) {
            $sanitizer = new Sanitizer();
            $sanitizer->removeRemoteReferences(true);

            $body = (string) $sanitizer->sanitize($body);
        }

        if (!isset(self::TYPES[$type]) || '' === $body || \strlen($body) > 1_000_000) {
            $this->logger->warning(\sprintf('Logo von Verein %d abgelehnt (Typ %s).', $id, $type));

            return null;
        }

        $relative = \sprintf('files/tippspiel/logos/%d.%s', $id, self::TYPES[$type]);

        try {
            $fs = new Filesystem();
            $fs->dumpFile($this->projectDir.'/'.$relative, $body);

            // Contao liefert nur Ordner mit „.public“ über public/files aus (Verknüpfung per contao:symlinks)
            $fs->dumpFile($this->projectDir.'/files/tippspiel/logos/.public', '');
        } catch (IOExceptionInterface $e) {
            $this->logger->warning(\sprintf('Logo von Verein %d nicht gespeichert: %s', $id, $e->getMessage()));

            return null;
        }

        return $relative;
    }
}
