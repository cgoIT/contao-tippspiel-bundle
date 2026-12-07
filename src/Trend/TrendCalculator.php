<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Trend;

/**
 * Vereinstrends (5b) aus der Ergebnisfolge eines Vereins; „W" Sieg, „D" Unentschieden, „L" Niederlage, aufsteigend nach Spieltag.
 * Höchstens ein Text je Kategorie: 1 laufende Serie, 2 ohne Sieg/Niederlage, 3 erstes Saisonereignis, 4 Trendwende (nur ohne 3).
 */
final class TrendCalculator
{
    /**
     * @param list<string> $results
     * @param bool         $playedLast Der Verein hat am letzten berücksichtigten Spieltag gespielt (Aktualitätsregel)
     *
     * @return list<TrendText>
     */
    public function texts(array $results, bool $playedLast, TrendRules $rules): array
    {
        if (!$rules->enabled || !$playedLast || [] === $results) {
            return [];
        }

        $last = $results[\count($results) - 1];
        $streak = $this->trailing($results, static fn (string $r): bool => $r === $last);

        $texts = [];
        $series = $this->series($last, $streak, $rules);

        if (null !== $series) {
            $texts[] = $series;
        }

        $without = $this->without($results, $series, $rules);

        if (null !== $without) {
            $texts[] = $without;
        }

        $first = $this->firstOfSeason($results, $last, $rules);
        $turn = null === $first ? $this->turn($results, $last, $streak, $rules) : $first;

        if (null !== $turn) {
            $texts[] = $turn;
        }

        return $texts;
    }

    private function series(string $last, int $streak, TrendRules $rules): TrendText|null
    {
        return match (true) {
            'W' === $last && $streak >= $rules->wins => new TrendText('win_streak', $streak),
            'D' === $last && $streak >= $rules->draws => new TrendText('draw_streak', $streak),
            'L' === $last && $streak >= $rules->losses => new TrendText('loss_streak', $streak),
            default => null,
        };
    }

    /**
     * @param list<string> $results
     */
    private function without(array $results, TrendText|null $series, TrendRules $rules): TrendText|null
    {
        $winless = $this->trailing($results, static fn (string $r): bool => 'W' !== $r);
        $unbeaten = $this->trailing($results, static fn (string $r): bool => 'L' !== $r);

        // Doppelaussage unterdrücken: „3 Niederlagen in Folge" sagt schon „seit 3 Spielen ohne Sieg"
        $sameAsSeries = static fn (array $keys, int $count): bool => null !== $series && \in_array($series->key, $keys, true) && $series->count === $count;

        if ($winless >= $rules->winless && !$sameAsSeries(['loss_streak', 'draw_streak'], $winless)) {
            return new TrendText('winless', $winless);
        }

        if ($unbeaten >= $rules->unbeaten && !$sameAsSeries(['win_streak', 'draw_streak'], $unbeaten)) {
            return new TrendText('unbeaten', $unbeaten);
        }

        return null;
    }

    /**
     * Erster Saisonsieg, erstes Remis, erste Niederlage; erst nach mindestens so vielen Spielen ohne dieses Ergebnis, wie die Trendwende verlangt.
     *
     * @param list<string> $results
     */
    private function firstOfSeason(array $results, string $last, TrendRules $rules): TrendText|null
    {
        if (1 !== \count(array_keys($results, $last, true))) {
            return null;
        }

        $earlier = \count($results) - 1;

        return match (true) {
            'W' === $last && $earlier >= $rules->firstWinAfter => new TrendText('first_win'),
            'D' === $last && $earlier >= $rules->firstWinAfter => new TrendText('first_draw'),
            'L' === $last && $earlier >= $rules->firstLossAfter => new TrendText('first_loss'),
            default => null,
        };
    }

    /**
     * @param list<string> $results
     */
    private function turn(array $results, string $last, int $streak, TrendRules $rules): TrendText|null
    {
        $before = \array_slice($results, 0, \count($results) - $streak);
        $beforeLast = \array_slice($results, 0, -1);
        $unbeatenNow = $this->trailing($results, static fn (string $r): bool => 'L' !== $r);
        $winlessNow = $this->trailing($results, static fn (string $r): bool => 'W' !== $r);

        if ('W' === $last && 1 === $streak && ($x = $this->trailing($before, static fn (string $r): bool => 'W' !== $r)) >= $rules->firstWinAfter) {
            return new TrendText('first_win_after', $x);
        }

        if ('L' === $last && 1 === $streak && ($x = $this->trailing($before, static fn (string $r): bool => 'L' !== $r)) >= $rules->firstLossAfter) {
            return new TrendText('first_loss_after', $x);
        }

        if ('L' !== $last && 1 === $unbeatenNow && ($x = $this->trailing($beforeLast, static fn (string $r): bool => 'L' === $r)) >= $rules->firstPointAfter) {
            return new TrendText('first_point_after', $x);
        }

        if ('W' !== $last && 1 === $winlessNow && ($x = $this->trailing($beforeLast, static fn (string $r): bool => 'W' === $r)) >= $rules->firstDropAfter) {
            return new TrendText('first_drop_after', $x);
        }

        return null;
    }

    /**
     * Anzahl der Ergebnisse am Ende der Folge, auf die das Kriterium zutrifft.
     *
     * @param list<string>           $results
     * @param callable(string): bool $matches
     */
    private function trailing(array $results, callable $matches): int
    {
        $count = 0;

        for ($i = \count($results) - 1; $i >= 0 && $matches($results[$i]); --$i) {
            ++$count;
        }

        return $count;
    }
}
