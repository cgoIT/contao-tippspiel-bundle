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

/** Einstellungen des Tippspiels, die nicht an eine Saison gebunden sind (System > Einstellungen). */
$pages = ['tippspielPageTipping', 'tippspielPageRanking'];

foreach ($pages as $field) {
    $GLOBALS['TL_DCA']['tl_settings']['fields'][$field] = [
        'inputType' => 'pageTree',
        'eval' => ['fieldType' => 'radio', 'tl_class' => 'w50 clr'],
    ];
}

foreach (['tippspielNotificationReminder', 'tippspielNotificationRanking', 'tippspielNotificationAdminRegistration', 'tippspielNotificationApproved', 'tippspielNotificationMailing', 'tippspielNotificationConfirmation'] as $field) {
    $GLOBALS['TL_DCA']['tl_settings']['fields'][$field] = [
        'inputType' => 'select',
        'foreignKey' => 'tl_nc_notification.title',
        'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    ];
}

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielReminderHours'] = [
    'inputType' => 'text',
    'eval' => ['maxlength' => 64, 'tl_class' => 'w50 clr'],
];

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielRankingMode'] = [
    'inputType' => 'select',
    'options' => ['nextday', 'immediate'],
    'reference' => &$GLOBALS['TL_LANG']['tl_settings']['tippspielRankingModes'],
    'eval' => ['tl_class' => 'w50 clr'],
];

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielRankingTime'] = [
    'inputType' => 'text',
    'eval' => ['maxlength' => 5, 'tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielRankingPlaces'] = [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'maxlength' => 3, 'tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielSquadDisabled'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 clr'],
];

$GLOBALS['TL_DCA']['tl_settings']['fields']['tippspielStylesDisabled'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

PaletteManipulator::create()
    ->addLegend('tippspiel_legend', null, PaletteManipulator::POSITION_APPEND)
    ->addField(['tippspielNotificationReminder', 'tippspielNotificationRanking', 'tippspielNotificationAdminRegistration', 'tippspielNotificationApproved', 'tippspielNotificationMailing', 'tippspielNotificationConfirmation', 'tippspielReminderHours', 'tippspielRankingMode', 'tippspielRankingTime', 'tippspielRankingPlaces', 'tippspielSquadDisabled', 'tippspielStylesDisabled', ...$pages], 'tippspiel_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_settings')
;
