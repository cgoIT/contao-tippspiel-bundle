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
 * Je Verein höchstens ein Trend, in dieser Rangfolge: 1 Trendwende bzw. erstes Saisonereignis (selten, wirft den bisherigen
 * Verlauf um), 2 laufende Serie, 3 ohne Sieg/Niederlage.
 */
final class TrendCalculator
{
    /**
     * @param list<string> $results
     * @param bool         $playedLast Der Verein hat am letzten berücksichtigten Spieltag gespielt (Aktualitätsregel)
     */
    public function trend(array $results, bool $playedLast, TrendRules $rules): TrendText|null
    {
        if (!$rules->enabled || !$playedLast || [] === $results) {
            return null;
        }

        $last = $results[\count($results) - 1];
        $streak = $this->trailing($results, static fn (string $r): bool => $r === $last);

        return $this->firstOfSeason($results, $last, $rules)
            ?? $this->turn($results, $last, $streak, $rules)
            ?? $this->series($last, $streak, $rules)
            ?? $this->without($results, $rules);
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
    private function without(array $results, TrendRules $rules): TrendText|null
    {
        $winless = $this->trailing($results, static fn (string $r): bool => 'W' !== $r);
        $unbeaten = $this->trailing($results, static fn (string $r): bool => 'L' !== $r);

        return match (true) {
            $winless >= $rules->winless => new TrendText('winless', $winless),
            $unbeaten >= $rules->unbeaten => new TrendText('unbeaten', $unbeaten),
            default => null,
        };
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
