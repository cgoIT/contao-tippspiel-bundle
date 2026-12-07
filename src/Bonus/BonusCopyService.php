<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Bonus;

use Doctrine\DBAL\Connection;
use Symfony\Component\Clock\ClockInterface;

/**
 * Übernimmt die Bonusfragen mit Staffeln aus der Vorsaison derselben Liga (5a): Spieltagsangaben bleiben,
 * feste Datumsangaben rücken um ein Jahr vor; Lösungen und Tipps werden nicht kopiert.
 */
class BonusCopyService
{
    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @return int Anzahl kopierter Fragen; -1 wenn die Saison schon Fragen hat, 0 wenn es keine Vorsaison mit Fragen gibt
     */
    public function copyFromPrevious(int $seasonId): int
    {
        $season = $this->db->fetchAssociative('SELECT leagueShortcut, yearStart FROM tl_tippspiel_season WHERE id = ?', [$seasonId]);

        if (false === $season) {
            return 0;
        }

        if ($this->db->fetchOne('SELECT COUNT(*) FROM tl_tippspiel_bonus_question WHERE pid = ?', [$seasonId]) > 0) {
            return -1;
        }

        $source = $this->db->fetchOne(
            'SELECT s.id FROM tl_tippspiel_season s WHERE s.leagueShortcut = ? AND s.yearStart < ? AND EXISTS (SELECT 1 FROM tl_tippspiel_bonus_question q WHERE q.pid = s.id) ORDER BY s.yearStart DESC LIMIT 1',
            [$season['leagueShortcut'], $season['yearStart']],
        );

        if (false === $source) {
            return 0;
        }

        $now = $this->clock->now()->getTimestamp();
        $shift = static fn (mixed $at): int|null => null === $at ? null : (new \DateTimeImmutable('@'.$at))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->modify('+1 year')->getTimestamp();
        $copied = 0;

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_bonus_question WHERE pid = ? ORDER BY sorting, id', [$source]) as $q) {
            $this->db->insert('tl_tippspiel_bonus_question', [
                'pid' => $seasonId,
                'tstamp' => $now,
                'sorting' => $q['sorting'],
                'title' => $q['title'],
                'type' => $q['type'],
                'answers' => $q['answers'],
                'active' => $q['active'],
                'endsMatchday' => $q['endsMatchday'],
                'endsAt' => $shift($q['endsAt']),
                'calcMatchday' => $q['calcMatchday'],
            ]);

            $newId = (int) $this->db->lastInsertId();

            foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_tippspiel_bonus_tier WHERE pid = ?', [$q['id']]) as $t) {
                $this->db->insert('tl_tippspiel_bonus_tier', ['pid' => $newId, 'tstamp' => $now, 'points' => $t['points'], 'untilMatchday' => $t['untilMatchday'], 'untilAt' => $shift($t['untilAt'])]);
            }

            ++$copied;
        }

        return $copied;
    }
}
