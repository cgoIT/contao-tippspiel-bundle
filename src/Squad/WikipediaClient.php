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

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Holt den Wikitext einer Wikipedia-Seite über die MediaWiki-API (ein Abruf je Aufruf, mit eigener Kennung im User-Agent).
 */
class WikipediaClient
{
    private const string USER_AGENT = 'cgoit-contao-tippspiel-bundle/1.0 (Kader-Import; https://cgo-it.de)';

    public function __construct(private readonly HttpClientInterface $http)
    {
    }

    /**
     * @param string $source Seitentitel oder Adresse einer Wikipedia-Seite (nur *.wikipedia.org)
     *
     * @throws \RuntimeException
     */
    public function wikitext(string $source): string
    {
        [$host, $title] = $this->resolve($source);

        try {
            $data = $this->http->request(
                'GET',
                'https://'.$host.'/w/api.php',
                [
                    'query' => ['action' => 'parse', 'page' => $title, 'prop' => 'wikitext', 'format' => 'json', 'formatversion' => 2, 'redirects' => 1],
                    'headers' => ['User-Agent' => self::USER_AGENT, 'Accept' => 'application/json'],
                    'timeout' => 20,
                ],
            )->toArray();
        } catch (ExceptionInterface $e) {
            throw new \RuntimeException('Wikipedia nicht erreichbar: '.$e->getMessage(), 0, $e);
        }

        if (isset($data['error']) || !\is_string($data['parse']['wikitext'] ?? null)) {
            throw new \RuntimeException(\sprintf('Seite „%s“ nicht gefunden.', $title));
        }

        return $data['parse']['wikitext'];
    }

    /**
     * Adresse der Seite für den Quellenhinweis; leer, wenn die Angabe nicht auflösbar ist.
     */
    public function pageUrl(string $source): string
    {
        try {
            [$host, $title] = $this->resolve($source);
        } catch (\RuntimeException) {
            return '';
        }

        return 'https://'.$host.'/wiki/'.str_replace('%2F', '/', rawurlencode(str_replace(' ', '_', $title)));
    }

    /**
     * @return array{string, string} Host und Seitentitel
     */
    public function resolve(string $source): array
    {
        $source = trim($source);

        if (!preg_match('#^https?://#i', $source)) {
            return ['de.wikipedia.org', $source];
        }

        $url = parse_url($source);
        $host = strtolower((string) ($url['host'] ?? ''));

        if (1 !== preg_match('/^[a-z-]+\.wikipedia\.org$/', $host)) {
            throw new \RuntimeException('Nur Adressen von wikipedia.org sind erlaubt.');
        }

        parse_str((string) ($url['query'] ?? ''), $query);

        $title = \is_string($query['title'] ?? null) ? $query['title'] : rawurldecode((string) preg_replace('#^/wiki/#', '', (string) ($url['path'] ?? '')));

        return [$host, str_replace('_', ' ', $title)];
    }
}
