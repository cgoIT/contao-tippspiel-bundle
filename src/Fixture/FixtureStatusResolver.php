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

/**
 * Leitet den Status aus den Angaben der Datenquelle und der Uhrzeit ab. Der Rohwert der Quelle wird nie übernommen,
 * und ein Spiel bleibt nicht „live“, nur weil die Quelle nichts mehr liefert.
 */
final class FixtureStatusResolver
{
    /**
     * Anstoß bis spätestens drei Stunden danach gilt ein unbeendetes Spiel als laufend.
     */
    private const string LIVE_WINDOW = 'PT3H';

    public function resolve(bool $finished, Scoreline|null $final, \DateTimeImmutable $kickoff, \DateTimeImmutable $now): FixtureStatus
    {
        if ($finished && null !== $final) {
            return FixtureStatus::Finished;
        }

        if ($kickoff <= $now && $now < $kickoff->add(new \DateInterval(self::LIVE_WINDOW))) {
            return FixtureStatus::Live;
        }

        return FixtureStatus::Scheduled;
    }
}
