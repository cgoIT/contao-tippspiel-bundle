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

final readonly class SourceGoal
{
    /**
     * @param 'away'|'home' $scoringSide
     */
    public function __construct(
        public int $id,
        public int|null $minute,
        public int $scoreHome,
        public int $scoreAway,
        public string $scorer,
        public string $scoringSide,
        public bool $penalty,
        public bool $ownGoal,
        public bool $overtime,
        public int $scorerId = 0,
    ) {
    }
}
