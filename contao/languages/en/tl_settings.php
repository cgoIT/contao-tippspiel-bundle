<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_settings']['tippspiel_legend'] = 'Prediction game';
$GLOBALS['TL_LANG']['tl_settings']['tippspielSquadDisabled'] = ['Disable squad import', 'Turns off the daily retrieval of the player squads (cron) and the tippspiel:squad command. Player questions then use a text field instead of a selection list. Only tick this if you do not offer a top scorer question.'];
$GLOBALS['TL_LANG']['tl_settings']['tippspielStylesDisabled'] = ['Disable default styling', 'The Tippspiel ships a neutral stylesheet (bundles/cgoittippspiel/frontend.css). Tick this if your theme styles the Tippspiel elements itself. The colours can also be overridden without disabling it, through the CSS variables --tippspiel-primary, --tippspiel-surface, --tippspiel-text and others in :root.'];
