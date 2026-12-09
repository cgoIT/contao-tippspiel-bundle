<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\EventListener;

use Cgoit\TippspielBundle\EventListener\PlayerListListener;
use Contao\DataContainer;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

final class PlayerListListenerTest extends TestCase
{
    public function testLabelShowsClubsPerSeasonAndMarksPlayersWithoutSourceId(): void
    {
        $GLOBALS['TL_LANG']['tl_tippspiel_player']['notLinked'] = 'nicht zugeordnet';

        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([
            'CREATE TABLE tl_tippspiel_squad (id INTEGER PRIMARY KEY, pid INTEGER, club INTEGER, player INTEGER)',
            'CREATE TABLE tl_tippspiel_club (id INTEGER PRIMARY KEY, name TEXT)',
            'CREATE TABLE tl_tippspiel_season (id INTEGER PRIMARY KEY, yearStart INTEGER)',
            'CREATE TABLE tl_tippspiel_player_source (id INTEGER PRIMARY KEY, pid INTEGER, externalId INTEGER)',
        ] as $sql) {
            $db->executeStatement($sql);
        }

        $db->insert('tl_tippspiel_club', ['id' => 1, 'name' => 'FC Alpha']);
        $db->insert('tl_tippspiel_club', ['id' => 2, 'name' => 'SV Beta']);
        $db->insert('tl_tippspiel_season', ['id' => 1, 'yearStart' => 2025]);
        $db->insert('tl_tippspiel_season', ['id' => 2, 'yearStart' => 2026]);
        $db->insert('tl_tippspiel_squad', ['pid' => 1, 'club' => 1, 'player' => 7]);
        $db->insert('tl_tippspiel_squad', ['pid' => 2, 'club' => 2, 'player' => 7]);

        $db->insert('tl_tippspiel_player_source', ['pid' => 8, 'externalId' => 55]);
        $db->insert('tl_tippspiel_player_source', ['pid' => 8, 'externalId' => 56]);

        $listener = new PlayerListListener($db, new RequestStack(), $this->createStub(RouterInterface::class));
        $dc = $this->createStub(DataContainer::class);

        $unlinked = $listener->label(['id' => 7], '', $dc, ['Max Muster', '01.02.1990', '', '0']);
        $this->assertSame('<span class="tl_red">Max Muster</span>', $unlinked[0]);
        $this->assertSame('SV Beta (2026/27), FC Alpha (2025/26)', $unlinked[2]);
        $this->assertSame('<span class="tl_red">nicht zugeordnet</span>', $unlinked[3]);

        $linked = $listener->label(['id' => 8], '', $dc, ['Max Muster', '01.02.1990', '', '']);
        $this->assertSame(['Max Muster', '01.02.1990', '-', '55, 56'], $linked);
        $this->assertSame('-', $listener->label(['id' => 99], '', $dc, ['X', '', '', '1'])[2]);
    }
}
