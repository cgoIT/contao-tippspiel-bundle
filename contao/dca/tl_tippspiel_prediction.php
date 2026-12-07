<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

$GLOBALS['BE_MOD']['tippspiel'] = [
    'tippspiel_season' => [
        'tables' => ['tl_tippspiel_season', 'tl_tippspiel_season_club', 'tl_tippspiel_fixture', 'tl_tippspiel_goal'],
    ],
    'tippspiel_club' => [
        'tables' => ['tl_tippspiel_club'],
    ],
];

use Contao\DC_Table;

// Tipps werden ausschließlich im Frontend abgegeben; nachträglich ändert sie niemand, auch kein Administrator.
$GLOBALS['TL_DCA']['tl_tippspiel_prediction'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'notDeletable' => true,
        'notCopyable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'member,fixture' => 'unique',
                'fixture' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => ['mode' => 1, 'fields' => ['submittedAt']],
        'label' => ['fields' => ['member', 'fixture', 'goalsHome', 'goalsAway']],
    ],
    'palettes' => [
        'default' => 'member,fixture,goalsHome,goalsAway,submittedAt',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'member' => [
            'foreignKey' => 'tl_member.username',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'fixture' => [
            'foreignKey' => 'tl_tippspiel_fixture.id',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'goalsHome' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0]],
        'goalsAway' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0]],
        // Abgabezeitpunkt, maßgeblich für den Tippschluss
        'submittedAt' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
    ],
];
