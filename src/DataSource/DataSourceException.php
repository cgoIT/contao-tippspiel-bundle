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

/**
 * Die Datenquelle ist nicht erreichbar oder liefert unbrauchbare Daten. Der Lauf wird abgebrochen und beim nächsten Mal wiederholt.
 */
class DataSourceException extends \RuntimeException
{
}
