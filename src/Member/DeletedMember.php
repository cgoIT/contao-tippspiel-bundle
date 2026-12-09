<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Member;

/**
 * Tipps eines gelöschten Mitglieds bleiben (sonst verschöben sich alte Platzierungen), nur sein Name verschwindet.
 */
final class DeletedMember
{
    public const string NAME = '– gelöschter Tipper –';
}
