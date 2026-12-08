<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\CoreBundle\DataContainer\PaletteManipulator;

// Einsatzpflicht (4.3): Standard ja; wer nicht mitzahlt (zum Beispiel Admin), zählt weder für den Pott noch für Gewinne
$GLOBALS['TL_DCA']['tl_member']['fields']['tippspielPaysStake'] = [
    'inputType' => 'checkbox',
    'default' => true,
    'filter' => true,
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => true],
];

// Selbst registriert und noch nicht freigeschaltet (5e); RegistrationListener setzt es, ApproveMemberController löscht es
$GLOBALS['TL_DCA']['tl_member']['fields']['tippspielPending'] = [
    'inputType' => 'checkbox',
    'filter' => true,
    'eval' => ['doNotCopy' => true, 'tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$GLOBALS['TL_DCA']['tl_member']['list']['operations']['tippspielApprove'] = ['icon' => 'ok.svg', 'primary' => true];

PaletteManipulator::create()
    ->addLegend('tippspiel_legend', 'account_legend', PaletteManipulator::POSITION_AFTER)
    ->addField(['tippspielPending', 'tippspielPaysStake'], 'tippspiel_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_member')
;
