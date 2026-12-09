<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Fixture;

use Cgoit\TippspielBundle\Scoring\Scoreline;
use Doctrine\DBAL\Connection;

/**
 * Zwischenstand eines laufenden Spiels: der Spielstand nach dem letzten Tor, ohne Tor 0:0.
 */
class LiveScoreProvider
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function score(int $fixtureId): Scoreline
    {
        $goal = $this->db->fetchAssociative('SELECT scoreHome, scoreAway FROM tl_tippspiel_goal WHERE pid = ? ORDER BY scoreHome + scoreAway DESC, id DESC LIMIT 1', [$fixtureId]);

        return false === $goal ? new Scoreline(0, 0) : new Scoreline((int) $goal['scoreHome'], (int) $goal['scoreAway']);
    }
}
