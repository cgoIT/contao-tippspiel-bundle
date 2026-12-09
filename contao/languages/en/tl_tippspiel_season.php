<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_tippspiel_season']['title'] = ['Title', 'For example "Bundesliga 2026/2027".'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['leagueShortcut'] = ['League code', 'League code at the data source, for example "bl1".'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['yearStart'] = ['Start year', 'Year in which the season starts.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['yearEnd'] = ['End year', 'Year in which the season ends.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['matchdays'] = ['Matchdays', 'Number of matchdays.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['fixturesPerMatchday'] = ['Fixtures per matchday', 'Number of fixtures on one matchday.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['active'] = ['Active', 'The active season is shown in the front end.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringMode'] = ['Scoring mode', 'How predictions are scored. The question mark explains each mode with examples.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['maxPoints'] = ['Maximum points', 'Basis of the deviation formula.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['pointsPerDeviation'] = ['Deduction per goal of deviation', 'Points deducted for each goal of deviation.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['minPoints'] = ['Minimum points', 'Minimum points for a correct tendency.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['exactBonus'] = ['Bonus for exact prediction', 'Extra points for an exact hit.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicExactPoints'] = ['Points for exact result', 'Only for the classic scoring modes.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicDifferencePoints'] = ['Points for correct difference', 'Only for the classic scoring modes.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicTendencyPoints'] = ['Points for correct tendency', 'Only for the classic scoring modes.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusPoints'] = ['Matchday bonus: points', 'Extra points for the matchday bonus.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusRequiredHits'] = ['Matchday bonus: required hits', 'Number of hits on a matchday from which the bonus applies.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusMinimumAccuracy'] = ['Matchday bonus: minimum accuracy', 'What counts as a hit.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tableWinPoints'] = ['League table: points per win', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tableDrawPoints'] = ['League table: points per draw', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['closingLeadMinutes'] = ['Closing time: lead (minutes)', 'Predictions are closed this many minutes before kick-off.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['season_legend'] = 'Season';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoring_legend'] = 'Scoring';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonus_legend'] = 'Matchday bonus';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['table_legend'] = 'League table';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tipping_legend'] = 'Predictions';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['classic'] = 'Classic (result, difference, tendency)';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['classic_without_difference'] = 'Classic without difference';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['goal_difference'] = 'Goal difference';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['goal_deviation'] = 'Goal deviation';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['1'] = 'Tendency';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['2'] = 'Difference';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['3'] = 'Exact result';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['new'] = ['New season', 'Create a new season'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['edit'] = ['Edit season', 'Edit season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['children'] = ['Fixtures', 'Fixtures of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['clubs'] = ['Clubs', 'Clubs of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['copy'] = ['Copy season', 'Copy season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['delete'] = ['Delete season', 'Delete season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['show'] = ['Details', 'Details of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['importFixtures'] = ['Import schedule', 'Load schedule and results of season ID %s from the data source'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusActive'] = ['Matchday bonus active', 'Extra points when enough predictions of a matchday are hits.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['rules_legend'] = 'More rules';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['adjustments'] = ['Points adjustments', 'Points adjustments of the league table'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['champions'] = ['Champions', 'Who won the season, several on a tie. If empty, the suggestion from the current ranking is shown and only stored when you save. One star per season: golden for the latest finished season, otherwise silver (inactive seasons only).'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['champion_legend'] = 'Champions';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trend_legend'] = 'Club trends';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendsActive'] = ['Show club trends', 'Short trend texts such as "3 defeats in a row" next to the clubs on the prediction page.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendsFromMatchday'] = ['First matchday with trends', 'No trends are shown before this matchday.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendWins'] = ['Wins in a row from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendDraws'] = ['Draws in a row from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendLosses'] = ['Defeats in a row from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendWinless'] = ['Games without a win from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendUnbeaten'] = ['Games without a defeat from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstWinAfter'] = ['First win after X games without a win, X from', 'Also applies to the first win and first draw of the season.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstLossAfter'] = ['First defeat after X games without a defeat, X from', 'Also applies to the first defeat of the season.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstPointAfter'] = ['First point after X defeats, X from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstDropAfter'] = ['First dropped point after X wins, X from', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonus'] = ['Bonus questions', 'Bonus questions of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prize_legend'] = 'Stakes and prizes';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizesActive'] = ['Stakes and prizes', 'Use stake, pot and prize distribution for this season.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['stakeAmount'] = ['Stake', 'Amount each player pays for the season.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeMode'] = ['Distribution', 'Percentage of the pot or fixed amounts per place.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeMatchdayWin'] = ['Prize per matchday win (€)', '0 = no matchday prize. Shared on ties; the total over all matchdays is taken from the pot first.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeHighest'] = ['Prize for highest matchday win (€)', '0 = no prize. Taken from the pot first.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeHighestMode'] = ['On a tie for the highest matchday', 'All share the prize, or the youngest matchday wins alone.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeModes'] = ['percentage' => 'percentage', 'fixed' => 'fixed amounts'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['highestModes'] = ['shared' => 'share the prize', 'youngest' => 'youngest matchday wins'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['stakes'] = ['Stakes', 'Stakes of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizes'] = ['Prizes per place', 'Prizes per place of season ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['moneyInvalid'] = 'Please enter an amount such as 12.50.';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squadSource'] = ['Squad source (Wikipedia)', 'Title or address of the Wikipedia page with this season\'s squads, for example "Kader der deutschen Fußball-Bundesliga 2026/27". Empty: no squad import for this season. The data is licensed under CC BY-SA 4.0; the source is credited in the frontend.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squad_legend'] = 'Player squads';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squad'] = ['Player squad', 'Squad of season ID %s'];
