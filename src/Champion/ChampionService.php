<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Champion;

use Doctrine\DBAL\Connection;

/**
 * Meistersterne (P1.13): je gewonnener Saison ein Stern, golden für die zuletzt abgeschlossene Saison mit Meister, sonst silbern.
 */
class ChampionService
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array<int, list<string>> Mitglied => Sterne ("gold" zuerst, danach "silver")
     */
    public function stars(): array
    {
        $stars = [];
        $latest = null;

        // Laufende Saisons zählen nicht; absteigend, damit die erste Saison mit Meister die goldene ist
        foreach ($this->db->fetchAllAssociative('SELECT yearStart, champions FROM tl_tippspiel_season WHERE active = 0 AND champions IS NOT NULL ORDER BY yearStart DESC') as $season) {
            $members = self::members($season['champions']);

            if ([] === $members) {
                continue;
            }

            $latest ??= $season['yearStart'];

            foreach ($members as $member) {
                $stars[$member][] = $season['yearStart'] === $latest ? 'gold' : 'silver';
            }
        }

        return $stars;
    }

    /**
     * @return list<int>
     */
    public static function members(mixed $value): array
    {
        $list = \is_string($value) && '' !== $value ? @unserialize($value, ['allowed_classes' => false]) : [];

        return \is_array($list) ? array_values(array_map(intval(...), $list)) : [];
    }
}
