<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\EventListener;

use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;

/**
 * Ist bei einer abgeschlossenen Saison noch kein Meister eingetragen, zeigt das Feld den Vorschlag aus der Rangliste (gemeinsamer Platz 1 = mehrere Meister).
 * Gespeichert wird erst, wenn der Admin das Formular speichert.
 */
class ChampionSuggestionListener
{
    public function __construct(
        private readonly SeasonRankingService $ranking,
        private readonly Connection $db,
    ) {
    }

    #[AsCallback('tl_tippspiel_season', 'fields.champions.load')]
    public function suggest(mixed $value, DataContainer $dc): mixed
    {
        if (!empty($value) || !$dc->id) {
            return $value;
        }

        $season = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = ?', [$dc->id]);

        // laufende Saison: es gibt noch keinen Meister
        if (false === $season || $season['active']) {
            return $value;
        }

        $leaders = array_column(array_filter($this->ranking->build($season, 0)['rows'], static fn (array $r): bool => 1 === $r['place']), 'member');

        return [] === $leaders ? $value : serialize(array_map(strval(...), $leaders));
    }
}
