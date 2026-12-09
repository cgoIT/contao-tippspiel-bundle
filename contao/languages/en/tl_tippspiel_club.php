<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_tippspiel_club']['name'] = ['Name', 'Full club name.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['shortName'] = ['Short name', 'Short form for narrow layouts.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['displayName'] = ['Short display name', 'Name for table and schedule on phones (e.g. Hamburg). Never overwritten by the import; empty falls back to the short name.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['abbreviation'] = ['Abbreviation', 'Official abbreviation (e.g. FCB) for narrow columns. Filled on import when empty; manual entries are kept.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['logo'] = ['Logo file', 'Local copy of the logo, downloaded on import from the logo URL. Clear it or delete the file to fetch it again.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['logoUrl'] = ['Logo URL', 'Address of the club logo.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['externalId'] = ['Data source ID', 'Stays the same across seasons; empty for clubs created by hand.'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['club_legend'] = 'Club';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['source_legend'] = 'Data source';
$GLOBALS['TL_LANG']['tl_tippspiel_club']['new'] = ['New club', 'Create a new club'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['edit'] = ['Edit club', 'Edit club ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['delete'] = ['Delete club', 'Delete club ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_club']['show'] = ['Details', 'Details of club ID %s'];
