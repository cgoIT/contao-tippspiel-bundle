<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Dca;

use Cgoit\TippspielBundle\Scoring\ScoringMode;
use Cgoit\TippspielBundle\Scoring\ScoringRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DcaTest extends TestCase
{
    private const array TABLES = ['club', 'season', 'season_club', 'fixture', 'goal', 'prediction'];

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function tableProvider(): iterable
    {
        foreach (self::TABLES as $table) {
            yield $table => ['tl_tippspiel_'.$table];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $table): array
    {
        $GLOBALS['TL_DCA'] = [];
        $GLOBALS['TL_LANG'] = [];
        include __DIR__.'/../../contao/dca/'.$table.'.php';

        return $GLOBALS['TL_DCA'][$table];
    }

    #[DataProvider('tableProvider')]
    public function testEveryFieldHasSqlAndEveryPaletteFieldExists(string $table): void
    {
        $dca = $this->load($table);

        foreach ($dca['fields'] as $name => $field) {
            $this->assertArrayHasKey('sql', $field, $table.'.'.$name);
        }

        $palettes = [$dca['palettes']['default'], ...array_values($dca['subpalettes'] ?? [])];
        preg_match_all('/\w+/', preg_replace('/\{[^}]*\}/', '', implode(';', $palettes)), $matches);

        foreach ($matches[0] as $name) {
            $this->assertArrayHasKey($name, $dca['fields'], $table.'.'.$name);
        }
    }

    #[DataProvider('tableProvider')]
    public function testEveryTableHasGermanAndEnglishLanguageFile(string $table): void
    {
        foreach (['de', 'en'] as $language) {
            $this->assertFileExists(__DIR__.'/../../contao/languages/'.$language.'/'.$table.'.php');
        }
    }

    public function testSeasonDefaultsMatchScoringRulesDefaults(): void
    {
        $fields = $this->load('tl_tippspiel_season')['fields'];
        $rules = new ScoringRules();

        $this->assertSame($rules->mode->value, $fields['scoringMode']['default']);
        $this->assertContains($rules->mode->value, $fields['scoringMode']['options']);
        $this->assertSame($rules->maxPoints, $fields['maxPoints']['default']);
        $this->assertSame($rules->pointsPerGoalDeviation, $fields['pointsPerDeviation']['default']);
        $this->assertSame($rules->minPoints, $fields['minPoints']['default']);
        $this->assertSame($rules->exactBonus, $fields['exactBonus']['default']);
        $this->assertSame($rules->classicExactPoints, $fields['classicExactPoints']['default']);
        $this->assertSame($rules->classicDifferencePoints, $fields['classicDifferencePoints']['default']);
        $this->assertSame($rules->classicTendencyPoints, $fields['classicTendencyPoints']['default']);
        $this->assertCount(\count(ScoringMode::cases()), $fields['scoringMode']['options']);
    }
}
