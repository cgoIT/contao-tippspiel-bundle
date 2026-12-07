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

final readonly class SourceClub
{
    public function __construct(
        public int $id,
        public string $name,
        public string $shortName,
        public string $logoUrl,
    ) {
    }
}
