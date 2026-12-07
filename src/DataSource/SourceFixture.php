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

use Cgoit\TippspielBundle\Scoring\Scoreline;

final readonly class SourceFixture
{
    /**
     * @param list<SourceGoal> $goals
     */
    public function __construct(
        public int $id,
        public int $matchday,
        public \DateTimeImmutable $kickoff,
        public SourceClub $home,
        public SourceClub $away,
        public bool $finished,
        public Scoreline|null $halftime,
        public Scoreline|null $final,
        public array $goals,
    ) {
    }
}
