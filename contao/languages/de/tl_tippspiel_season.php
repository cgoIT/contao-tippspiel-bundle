<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_tippspiel_season']['title'] = ['Bezeichnung', 'Zum Beispiel „Bundesliga 2026/2027“.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['leagueShortcut'] = ['Liga-Kennung', 'Kennung der Liga bei der Datenquelle, zum Beispiel „bl1“.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['yearStart'] = ['Startjahr', 'Jahr, in dem die Saison beginnt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['yearEnd'] = ['Endjahr', 'Jahr, in dem die Saison endet.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['matchdays'] = ['Spieltage', 'Anzahl der Spieltage.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['fixturesPerMatchday'] = ['Spiele je Spieltag', 'Anzahl der Spiele eines Spieltags.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['active'] = ['Aktiv', 'Die aktive Saison wird im Frontend angezeigt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringMode'] = ['Berechnungsart', 'Wie Tipps bewertet werden. Das Fragezeichen erklärt jede Berechnungsart mit Beispielen.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['maxPoints'] = ['Höchstpunkte', 'Basis der Abweichungsformel.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['pointsPerDeviation'] = ['Abzug je Tor Abweichung', 'Punkte, die je Tor Abweichung abgezogen werden.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['minPoints'] = ['Mindestpunkte', 'Mindestpunkte bei richtiger Tendenz.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['exactBonus'] = ['Zuschlag für exakten Tipp', 'Zusatzpunkte für den Volltreffer.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicExactPoints'] = ['Punkte Ergebnistipp', 'Nur für die Klassik-Berechnungsarten.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicDifferencePoints'] = ['Punkte Differenztipp', 'Nur für die Klassik-Berechnungsarten.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['classicTendencyPoints'] = ['Punkte Tendenztipp', 'Nur für die Klassik-Berechnungsarten.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusPoints'] = ['Spieltagsbonus: Punkte', 'Zusatzpunkte für den Spieltagsbonus.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusRequiredHits'] = ['Spieltagsbonus: benötigte Treffer', 'Anzahl der Treffer eines Spieltags, ab der der Bonus gilt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusMinimumAccuracy'] = ['Spieltagsbonus: Mindestgenauigkeit', 'Was als Treffer zählt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tableWinPoints'] = ['Ligatabelle: Punkte je Sieg', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tableDrawPoints'] = ['Ligatabelle: Punkte je Unentschieden', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['closingLeadMinutes'] = ['Tippschluss: Vorlauf (Minuten)', 'So viele Minuten vor Anstoß ist kein Tipp mehr möglich.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['season_legend'] = 'Saison';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoring_legend'] = 'Punkteberechnung';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonus_legend'] = 'Spieltagsbonus';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['table_legend'] = 'Ligatabelle';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['tipping_legend'] = 'Tippabgabe';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['classic'] = 'Klassisch (Ergebnis, Differenz, Tendenz)';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['classic_without_difference'] = 'Klassisch ohne Differenz';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['goal_difference'] = 'Tordifferenz';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['scoringModes']['goal_deviation'] = 'Torabweichung';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['1'] = 'Tendenz';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['2'] = 'Differenz';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['accuracies']['3'] = 'Ergebnis';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['new'] = ['Neue Saison', 'Eine neue Saison anlegen'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['edit'] = ['Saison bearbeiten', 'Saison ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['children'] = ['Spiele', 'Spiele der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['clubs'] = ['Vereine', 'Vereine der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['copy'] = ['Saison kopieren', 'Saison ID %s kopieren'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['delete'] = ['Saison löschen', 'Saison ID %s löschen'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['show'] = ['Details', 'Details der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['sendRanking'] = ['Ranglisten-Mail senden', 'Ranglisten-Mail für den letzten gewerteten Spieltag der Saison ID %s senden'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['importFixtures'] = ['Spielplan importieren', 'Spielplan und Ergebnisse der Saison ID %s von der Datenquelle laden'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonusActive'] = ['Spieltagsbonus aktiv', 'Zusatzpunkte, wenn genug Tipps eines Spieltags Treffer sind.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['rules_legend'] = 'Weitere Regeln';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['adjustments'] = ['Punktkorrekturen', 'Punktkorrekturen der Ligatabelle'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['champions'] = ['Meister', 'Wer die Saison gewonnen hat, bei Punktgleichheit mehrere. Ist das Feld leer, steht der Vorschlag aus der aktuellen Rangliste darin und wird erst mit Speichern übernommen. Je Saison gibt es einen Stern: golden für die zuletzt abgeschlossene Saison, sonst silbern (nur bei inaktiver Saison).'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['champion_legend'] = 'Meistersterne';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trend_legend'] = 'Vereinstrends';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendsActive'] = ['Vereinstrends anzeigen', 'Kurze Trendtexte wie „3 Niederlagen in Folge" neben den Vereinen auf der Tippseite.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendsFromMatchday'] = ['Erster Spieltag mit Trends', 'Vor diesem Spieltag erscheinen keine Trends.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendWins'] = ['Siege in Folge ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendDraws'] = ['Unentschieden in Folge ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendLosses'] = ['Niederlagen in Folge ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendWinless'] = ['Spiele ohne Sieg ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendUnbeaten'] = ['Spiele ohne Niederlage ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstWinAfter'] = ['Erster Sieg nach X Spielen ohne Sieg, X ab', 'Gilt auch für den ersten Saisonsieg und das erste Unentschieden der Saison.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstLossAfter'] = ['Erste Niederlage nach X Spielen ohne Niederlage, X ab', 'Gilt auch für die erste Saisonniederlage.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstPointAfter'] = ['Erster Punktgewinn nach X Niederlagen, X ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['trendFirstDropAfter'] = ['Erster Punktverlust nach X Siegen, X ab', ''];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['bonus'] = ['Bonusfragen', 'Bonusfragen der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prize_legend'] = 'Einsätze und Gewinne';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizesActive'] = ['Einsätze und Gewinne', 'Einsatz, Pott und Gewinnverteilung der Saison verwenden.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['stakeAmount'] = ['Einsatz', 'Betrag, den jeder Tipper für die Saison zahlt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeMode'] = ['Verteilungsart', 'Prozentual vom Pott oder feste Beträge je Platz.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeMatchdayWin'] = ['Preis je Spieltagssieg (€)', '0 = kein Spieltagspreis. Bei Gleichstand wird geteilt; die Summe über alle Spieltage kommt vorab aus dem Pott.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeHighest'] = ['Preis höchster Spieltagssieg (€)', '0 = kein Preis. Wird vorab aus dem Pott genommen.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeHighestMode'] = ['Bei Gleichstand beim höchsten Spieltag', 'Alle teilen den Preis, oder der jüngste Spieltag gewinnt allein.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizeModes'] = ['percentage' => 'prozentual', 'fixed' => 'feste Beträge'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['highestModes'] = ['shared' => 'Preis teilen', 'youngest' => 'jüngster Spieltag gewinnt'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['stakes'] = ['Einsätze', 'Einsätze der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['prizes'] = ['Gewinne je Platz', 'Gewinne je Platz der Saison ID %s'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['moneyInvalid'] = 'Bitte einen Betrag wie 12,50 eingeben.';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squadSource'] = ['Kader-Quelle (Wikipedia)', 'Titel oder Adresse der Wikipedia-Seite mit den Kadern dieser Saison, zum Beispiel „Kader der deutschen Fußball-Bundesliga 2026/27“. Leer: kein Kader-Import für diese Saison. Die Daten stehen unter CC BY-SA 4.0, die Quelle wird im Frontend genannt.'];
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squad_legend'] = 'Spielerkader';
$GLOBALS['TL_LANG']['tl_tippspiel_season']['squad'] = ['Spielerkader', 'Kader der Saison ID %s'];
