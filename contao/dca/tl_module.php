<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_predictions'] = '{title_legend},name,headline,type;{tippspiel_legend},tippspielSeason;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_matchday_ranking'] = $GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_predictions'];
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_season_ranking'] = $GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_predictions'];
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_table'] = $GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_predictions'];
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_schedule'] = $GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_predictions'];
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_members'] = '{title_legend},name,headline,type;{tippspiel_legend},tippspielSeason,tippspielShowRealName;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielSeason'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_tippspiel_season.title',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielShowRealName'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];
