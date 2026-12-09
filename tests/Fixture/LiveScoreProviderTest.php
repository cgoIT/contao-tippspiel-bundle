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

use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

final class LiveScoreProviderTest extends TestCase
{
    public function testGoalWithoutMinuteDoesNotLeaveAnOutdatedScore(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE tl_tippspiel_goal (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, minute INTEGER, scoreHome INTEGER, scoreAway INTEGER)');
        $db->insert('tl_tippspiel_goal', ['pid' => 1, 'minute' => 80, 'scoreHome' => 1, 'scoreAway' => 1]);
        $db->insert('tl_tippspiel_goal', ['pid' => 1, 'minute' => null, 'scoreHome' => 2, 'scoreAway' => 1]);

        $score = new LiveScoreProvider($db)->score(1);

        $this->assertSame([2, 1], [$score->home, $score->away]);
    }
}
