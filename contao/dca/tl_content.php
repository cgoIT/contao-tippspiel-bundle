<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$palette = static fn (string $fields = '{tippspiel_legend},tippspielSeason;'): string => '{type_legend},type,headline;'.$fields.'{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_predictions'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_matchday_ranking'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_season_ranking'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_table'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_bonus'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_all_time_ranking'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_winners'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_prizes'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_stake_notice'] = $palette('{tippspiel_legend},tippspielSeason;{text_legend},text;');
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_matchday_winners'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_bonus_ranking'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_schedule'] = $palette();
$GLOBALS['TL_DCA']['tl_content']['palettes']['tippspiel_members'] = $palette('{tippspiel_legend},tippspielSeason,tippspielShowRealName;');

$GLOBALS['TL_DCA']['tl_content']['fields']['tippspielSeason'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_tippspiel_season.title',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['tippspielShowRealName'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];
