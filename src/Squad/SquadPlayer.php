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

final readonly class SquadPlayer
{
    public function __construct(
        public string $firstname,
        public string $lastname,
        public string $birthdate,
        public int $number,
        public string $position,
    ) {
    }

    public function name(): string
    {
        return trim($this->firstname.' '.$this->lastname);
    }
}
