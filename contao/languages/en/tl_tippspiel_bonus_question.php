<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['title'] = ['Question', 'For example "Which club will win the league?".'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['type'] = ['Answer type', 'Club (selection) or player (name field).'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['answers'] = ['Number of answers', '2 for "Which two clubs get relegated?"; each answer is scored on its own.'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['active'] = ['Active', 'Only active questions appear in the frontend.'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['endsMatchday'] = ['Question ends: matchday', 'Predictions close after the last match of this matchday ends (last kick-off plus 2 hours), calculated from the schedule.'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['endsAt'] = ['Question ends: date', 'Fixed date; takes precedence over the matchday.'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['calcMatchday'] = ['Effective from matchday', 'From this matchday the points count in the rankings. Can be changed at any time; when postponing, change the end of the question as well.'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['question_legend'] = 'Question';
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['timing_legend'] = 'Timing';
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['types']['club'] = 'Club';
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['types']['player'] = 'Player';
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['new'] = ['Add question', 'Create a bonus question'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['children'] = ['Point tiers', 'Point tiers of question ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['solutions'] = ['Correct answers', 'Correct answers of question ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['edit'] = ['Edit', 'Edit ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['delete'] = ['Delete', 'Delete ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['copyPrevious'] = ['Copy questions of previous season', 'Copy questions with tiers from the previous season; matchdays stay, fixed dates move by one year'];
