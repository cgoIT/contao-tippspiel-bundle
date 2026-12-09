<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\ContaoManager;

use Cgoit\TippspielBundle\CgoitTippspielBundle;
use Cgoit\TippspielBundle\ContaoManager\Plugin;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use PHPUnit\Framework\TestCase;

final class PluginTest extends TestCase
{
    public function testRegistersTheBundle(): void
    {
        $bundles = new Plugin()->getBundles($this->createStub(ParserInterface::class));

        $this->assertCount(1, $bundles);
        $this->assertSame(CgoitTippspielBundle::class, $bundles[0]->getName());
    }
}
