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
use PHPUnit\Framework\TestCase;

final class AnswerKeyTest extends TestCase
{
    public function testPlayerIdHasPriorityAndNamesFollowAliases(): void
    {
        $this->assertSame('i:5', AnswerKey::ofRow(['club' => 0, 'player' => 'Harry Kane', 'playerId' => 5]));
        $this->assertSame('c:3', AnswerKey::ofRow(['club' => 3, 'player' => '', 'playerId' => 0]));
        $this->assertNull(AnswerKey::ofRow(['club' => 0, 'player' => ' ', 'playerId' => 0]));

        $aliases = AnswerKey::aliases([['player' => 'Harry Kane', 'playerId' => 5], ['player' => 'Ohne', 'playerId' => 0]]);

        // eine Antwort nur mit Namen trifft die Antwort mit ID, auch bei anderer Groß-/Kleinschreibung und Leerzeichen
        $this->assertSame('i:5', AnswerKey::ofRow(['club' => 0, 'player' => ' harry  KANE ', 'playerId' => 0], $aliases));
        $this->assertSame('p:ohne', AnswerKey::ofRow(['club' => 0, 'player' => 'Ohne', 'playerId' => 0], $aliases));
    }
}
