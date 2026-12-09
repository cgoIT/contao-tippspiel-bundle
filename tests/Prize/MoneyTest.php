<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Prize;

use Cgoit\TippspielBundle\Prize\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFormatsGerman(): void
    {
        $this->assertSame('1.234,50', Money::format('1234.5'));
    }

    public function testParsesGermanAndPlainInput(): void
    {
        $this->assertSame('12.50', Money::parse('12,5'));
        $this->assertSame('1234.50', Money::parse('1.234,50 €'));
        $this->assertSame('7.50', Money::parse('7.5'));
        $this->assertSame('20.00', Money::parse('20'));
    }

    public function testRejectsGarbage(): void
    {
        $this->expectException(\RuntimeException::class);

        Money::parse('zwölf');
    }
}
