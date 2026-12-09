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

use Cgoit\TippspielBundle\Fixture\FixtureStatus;
use Cgoit\TippspielBundle\Fixture\FixtureStatusResolver;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use PHPUnit\Framework\TestCase;

final class FixtureStatusResolverTest extends TestCase
{
    private function resolve(bool $finished, Scoreline|null $final, string $now): FixtureStatus
    {
        return new FixtureStatusResolver()->resolve($finished, $final, new \DateTimeImmutable('2026-08-22 18:30:00'), new \DateTimeImmutable($now));
    }

    public function testFutureFixtureIsScheduled(): void
    {
        $this->assertSame(FixtureStatus::Scheduled, $this->resolve(false, null, '2026-08-22 18:29:59'));
    }

    public function testFixtureIsLiveAfterKickoff(): void
    {
        $this->assertSame(FixtureStatus::Live, $this->resolve(false, new Scoreline(1, 0), '2026-08-22 19:30:00'));
    }

    public function testFixtureIsNotLiveForeverWhenSourceStaysSilent(): void
    {
        $this->assertSame(FixtureStatus::Scheduled, $this->resolve(false, null, '2026-08-22 21:30:00'));
    }

    public function testFinishedNeedsAResult(): void
    {
        $this->assertSame(FixtureStatus::Finished, $this->resolve(true, new Scoreline(2, 2), '2026-08-23 10:00:00'));
        $this->assertSame(FixtureStatus::Scheduled, $this->resolve(true, null, '2026-08-23 10:00:00'));
    }
}
