<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\DataSource;

final class ImportReport
{
    public private(set) int $clubsCreated = 0;
    public private(set) int $clubsUpdated = 0;
    public private(set) int $seasonClubsAdded = 0;
    public private(set) int $fixturesCreated = 0;
    public private(set) int $fixturesUpdated = 0;
    public private(set) int $fixturesUnchanged = 0;
    public private(set) int $fixturesMissingInSource = 0;
    public private(set) int $fixturesDeviatingFromManual = 0;
    public private(set) int $goalsWritten = 0;

    public function hasChanges(): bool
    {
        return $this->clubsCreated + $this->clubsUpdated + $this->seasonClubsAdded + $this->fixturesCreated + $this->fixturesUpdated + $this->goalsWritten > 0;
    }

    public function clubCreated(): void
    {
        ++$this->clubsCreated;
    }

    public function clubUpdated(): void
    {
        ++$this->clubsUpdated;
    }

    public function seasonClubAdded(): void
    {
        ++$this->seasonClubsAdded;
    }

    public function fixtureCreated(): void
    {
        ++$this->fixturesCreated;
    }

    public function fixtureUpdated(): void
    {
        ++$this->fixturesUpdated;
    }

    public function fixtureUnchanged(): void
    {
        ++$this->fixturesUnchanged;
    }

    public function fixtureMissingInSource(): void
    {
        ++$this->fixturesMissingInSource;
    }

    public function fixtureDeviatesFromManual(): void
    {
        ++$this->fixturesDeviatingFromManual;
    }

    public function goalWritten(): void
    {
        ++$this->goalsWritten;
    }
}
