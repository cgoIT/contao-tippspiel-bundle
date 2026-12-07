<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Trend;

use Cgoit\TippspielBundle\Trend\TrendCalculator;
use Cgoit\TippspielBundle\Trend\TrendRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TrendCalculatorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function cases(): iterable
    {
        // Kategorie 1: laufende Serie
        yield 'siege in folge' => ['WWWW', ['win_streak:4']];
        yield 'zu kurze siegesserie' => ['DLWW', []];
        yield 'unentschieden in folge' => ['WDDDD', ['draw_streak:4', 'unbeaten:5']];
        // Kategorie 2: ohne Sieg / ohne Niederlage; Doppelaussagen entfallen
        yield 'drei niederlagen ergeben genau einen text' => ['WWLLL', ['loss_streak:3']];
        yield 'seit fünf spielen ohne sieg' => ['WLDLDL', ['winless:5']];
        yield 'seit fünf spielen ohne niederlage' => ['LWDWDW', ['unbeaten:5']];
        yield 'serie und ohne niederlage nebeneinander' => ['DWDWWW', ['win_streak:3', 'unbeaten:6']];
        // Kategorie 3: erstes Saisonereignis (erst nach genug Spielen ohne dieses Ergebnis)
        yield 'erster saisonsieg' => ['DLDLW', ['first_win']];
        yield 'erste saisonniederlage' => ['WDWWL', ['first_loss']];
        yield 'erstes remis' => ['WLLLD', ['winless:4', 'first_draw']];
        yield 'zu früh für erstes saisonereignis' => ['DW', []];
        // Kategorie 4: Trendwende, nur wenn Kategorie 3 nicht belegt ist
        yield 'erster sieg nach fünf spielen ohne sieg' => ['WLDLLLW', ['first_win_after:5']];
        yield 'erste niederlage nach vier ungeschlagenen' => ['LWWWDL', ['first_loss_after:4']];
        yield 'erster punktgewinn nach vier niederlagen' => ['DLLLLD', ['winless:6', 'first_point_after:4']];
        yield 'erster punktverlust nach fünf siegen' => ['LDWWWWWD', ['unbeaten:7', 'first_drop_after:5']];
        yield 'nichts bemerkenswertes' => ['WDLWD', []];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('cases')]
    public function testCategories(string $sequence, array $expected): void
    {
        $texts = (new TrendCalculator())->texts(str_split($sequence), true, new TrendRules());

        $this->assertSame($expected, array_map(static fn ($t): string => 0 === $t->count ? $t->key : $t->key.':'.$t->count, $texts));
    }

    public function testNoTrendWhenClubDidNotPlayLastMatchdayOrDisabledOrEmpty(): void
    {
        $calculator = new TrendCalculator();

        $this->assertSame([], $calculator->texts(str_split('WWWW'), false, new TrendRules()));
        $this->assertSame([], $calculator->texts(str_split('WWWW'), true, new TrendRules(enabled: false)));
        $this->assertSame([], $calculator->texts([], true, new TrendRules()));
    }
}
