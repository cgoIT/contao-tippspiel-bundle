<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

// Frontend-Module nur dort, wo ein Element in Layout-Spalten oder auf Startseiten gebraucht wird (sonst Inhaltselemente)
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_latest_winners'] = '{title_legend},name,headline,type;{tippspiel_legend},tippspielSeason,tippspielMatchdays;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_stake_notice'] = '{title_legend},name,type;{tippspiel_legend},tippspielSeason,tippspielStakeText;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_status'] = '{title_legend},name,headline,type;{tippspiel_legend},tippspielSeason,jumpTo;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';
$GLOBALS['TL_DCA']['tl_module']['palettes']['tippspiel_top_ranking'] = '{title_legend},name,headline,type;{tippspiel_legend},tippspielSeason,tippspielTopCount;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielSeason'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_tippspiel_season.title',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielMatchdays'] = [
    'inputType' => 'text',
    'default' => 5,
    'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 5],
];

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielStakeText'] = [
    'inputType' => 'textarea',
    'explanation' => 'insertTags',
    'eval' => ['mandatory' => true, 'rte' => 'tinyMCE', 'helpwizard' => true, 'tl_class' => 'clr'],
    'sql' => 'mediumtext NULL',
];

$GLOBALS['TL_DCA']['tl_module']['fields']['tippspielTopCount'] = [
    'inputType' => 'text',
    'default' => 5,
    'eval' => ['rgxp' => 'natural', 'minval' => 1, 'tl_class' => 'w50'],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 5],
];
