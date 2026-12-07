<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Prediction;

/**
 * Tippfenster eines Spiels: offen bis zum Anstoß abzüglich Vorlauf. Der Schluss ist immer vor dem Anstoß.
 */
final readonly class PredictionWindow
{
    public function __construct(private int $leadMinutes = 5)
    {
    }

    public function closesAt(int $kickoff): int
    {
        return $kickoff - max(0, $this->leadMinutes) * 60;
    }

    public function isOpen(int $kickoff, \DateTimeInterface $now): bool
    {
        return $now->getTimestamp() < $this->closesAt($kickoff);
    }
}
