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
 * Ergebnis einer Tippabgabe. Abgelehnte Spiele tragen den Grund: closed, invalid oder incomplete.
 */
final readonly class SaveResult
{
    /**
     * @param array<int, string> $rejected Spiel-ID => Grund
     */
    public function __construct(
        public int $saved = 0,
        public int $deleted = 0,
        public array $rejected = [],
    ) {
    }
}
