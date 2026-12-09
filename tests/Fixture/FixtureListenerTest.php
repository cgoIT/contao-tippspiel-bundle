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

use Cgoit\TippspielBundle\EventListener\FixtureListener;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FixtureListenerTest extends TestCase
{
    private function listener(): FixtureListener
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        return new FixtureListener($this->createStub(Connection::class), $translator);
    }

    public function testMatchdayLabelShowsSingleDateOrRange(): void
    {
        $this->assertSame('1. Spieltag (29.08.2026 – 30.08.2026)', $this->listener()->matchdayLabel('1. Spieltag', '29.08.2026', '30.08.2026'));
        $this->assertSame('2. Spieltag (04.09.2026)', $this->listener()->matchdayLabel('2. Spieltag', '04.09.2026', '04.09.2026'));
    }

    public function testSameClubIsRejected(): void
    {
        $this->expectExceptionMessageIsOrContains('ERR.tippspielSameClub');

        $this->listener()->assertDifferentClubs('3', '3');
    }

    public function testDifferentClubsAreAccepted(): void
    {
        $this->listener()->assertDifferentClubs('3', '4');
        $this->listener()->assertDifferentClubs('', '4');

        $this->addToAssertionCount(1);
    }

    public function testFinishedWithoutResultIsRejected(): void
    {
        $this->expectExceptionMessageIsOrContains('ERR.tippspielFinishedWithoutResult');

        $this->listener()->assertFinishedHasResult('finished', '2', '');
    }

    public function testFinishedWithResultAndOpenFixturesAreAccepted(): void
    {
        $this->listener()->assertFinishedHasResult('finished', '2', '0');
        $this->listener()->assertFinishedHasResult('scheduled', '', '');

        $this->addToAssertionCount(1);
    }
}
