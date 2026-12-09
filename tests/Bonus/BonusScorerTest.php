<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Bonus;

use Cgoit\TippspielBundle\Bonus\AnswerKey;
use Cgoit\TippspielBundle\Bonus\BonusSchedule;
use Cgoit\TippspielBundle\Bonus\BonusScorer;
use PHPUnit\Framework\TestCase;

final class BonusScorerTest extends TestCase
{
    private const array TIERS = [[1000, 60], [2000, 30], [3000, 15]];

    public function testFirstTierAfterSubmissionDecides(): void
    {
        $scorer = new BonusScorer();

        $this->assertSame(60, $scorer->pointsPerHit(self::TIERS, 999));
        $this->assertSame(30, $scorer->pointsPerHit(self::TIERS, 1000));
        $this->assertSame(30, $scorer->pointsPerHit(self::TIERS, 1500));
        $this->assertSame(15, $scorer->pointsPerHit(self::TIERS, 2999));
    }

    public function testAfterLastDeadlineAndWithoutTiersNothing(): void
    {
        $scorer = new BonusScorer();

        $this->assertSame(0, $scorer->pointsPerHit(self::TIERS, 3000));
        $this->assertSame(0, $scorer->pointsPerHit([], 1));
        $this->assertSame(60, $scorer->pointsPerHit(array_reverse(self::TIERS), 1));
    }

    public function testEachAnswerIsScoredOnItsOwnWithItsOwnTier(): void
    {
        $answers = [[AnswerKey::club(7), 500], [AnswerKey::club(9), 1500], [AnswerKey::club(1), 500]];

        // zwei Lösungen (Absteiger), ein Tipp daneben: 60 + 30
        $this->assertSame(90, new BonusScorer()->score($answers, [AnswerKey::club(7), AnswerKey::club(9)], self::TIERS));
    }

    public function testOpenSolutionAndDuplicateAnswersGiveNothingExtra(): void
    {
        $scorer = new BonusScorer();

        $this->assertSame(0, $scorer->score([[AnswerKey::club(7), 500]], [], self::TIERS));
        $this->assertSame(60, $scorer->score([[AnswerKey::club(7), 500], [AnswerKey::club(7), 500]], [AnswerKey::club(7)], self::TIERS));
    }

    public function testPlayerNamesMatchIgnoringCaseSpacesAndAccents(): void
    {
        $this->assertSame(AnswerKey::player('Luis Díaz'), AnswerKey::player('  luis   diaz '));
        $this->assertNotSame(AnswerKey::player('M. Olise'), AnswerKey::player('M. Müller'));
        $this->assertNull(AnswerKey::ofRow(['club' => 0, 'player' => ' ']));
        $this->assertSame(AnswerKey::club(4), AnswerKey::ofRow(['club' => '4', 'player' => '']));
    }

    public function testScheduleResolvesDateBeforeMatchdayAndSubtractsLead(): void
    {
        $schedule = new BonusSchedule([1 => 10_000, 2 => 20_000], 5);

        $this->assertSame(10_000 - 300, $schedule->resolve(null, 1));
        $this->assertSame(777, $schedule->resolve(777, 1));
        $this->assertNull($schedule->resolve(null, 3));
        $this->assertNull($schedule->resolve(null, null));

        $withLast = new BonusSchedule([1 => 10_000], 5, [1 => 50_000]);
        $this->assertSame(50_000 + 7200, $withLast->resolveEnd(null, 1));
        $this->assertSame(777, $withLast->resolveEnd(777, 1));
        $this->assertNull($withLast->resolveEnd(null, 2));
    }
}
