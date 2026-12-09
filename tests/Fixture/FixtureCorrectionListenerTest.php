<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Fixture;

use Cgoit\TippspielBundle\EventListener\FixtureCorrectionListener;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\MockClock;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FixtureCorrectionListenerTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $fixture = ['externalId' => 1001, 'status' => 'finished', 'finalHome' => 1, 'finalAway' => 0, 'halftimeHome' => 1, 'halftimeAway' => 0, 'manual' => 0, 'manualPrevious' => ''];

    private function listener(): FixtureCorrectionListener
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        return new FixtureCorrectionListener($this->createStub(Security::class), new MockClock('2026-09-01 12:00:00 UTC'), $translator);
    }

    public function testChangeMarksCorrectionWithPreviousValueAndRequiresReason(): void
    {
        $values = $this->listener()->apply(['finalHome' => '3', 'manualReason' => 'Torkorrektur', 'manual' => ''], $this->fixture, 'admin', true);

        $this->assertSame([1, 'admin', '1:0 (HZ 1:0), finished'], [$values['manual'], $values['manualBy'], $values['manualPrevious']]);
        $this->assertSame(1_788_264_000, $values['manualAt']);

        $this->expectExceptionMessageIsOrContains('ERR.tippspielCorrectionReason');

        $this->listener()->apply(['finalHome' => '3'], $this->fixture, 'admin', true);
    }

    public function testOnlyAdminsMayCorrect(): void
    {
        $this->expectExceptionMessageIsOrContains('ERR.tippspielCorrectionAdminOnly');

        $this->listener()->apply(['finalHome' => '3', 'manualReason' => 'x'], $this->fixture, 'editor', false);
    }

    public function testSecondCorrectionKeepsOriginalPreviousValue(): void
    {
        $current = ['manual' => 1, 'manualPrevious' => '1:0 (HZ 1:0), finished', 'finalHome' => 3] + $this->fixture;

        $values = $this->listener()->apply(['finalHome' => '4', 'manualReason' => 'nochmal'], $current, 'admin', true);

        $this->assertSame('1:0 (HZ 1:0), finished', $values['manualPrevious']);
    }

    public function testRevokeClearsNoteAndUnrelatedChangesAndHandMadeFixturesAreUntouched(): void
    {
        $revoked = $this->listener()->apply(['manual' => ''], ['manual' => 1] + $this->fixture, 'admin', true);
        $this->assertEqualsCanonicalizing(['manualAt' => 0, 'manualBy' => '', 'manualReason' => '', 'manualPrevious' => '', 'sourceResult' => '', 'manual' => ''], $revoked);

        $this->assertSame(['matchday' => '2'], $this->listener()->apply(['matchday' => '2'], $this->fixture, 'admin', true));
        $this->assertSame(['finalHome' => '9'], $this->listener()->apply(['finalHome' => '9'], ['externalId' => null] + $this->fixture, 'editor', false));
    }
}
