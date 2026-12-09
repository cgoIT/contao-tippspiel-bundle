<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\DC_Table;

// Bonustipps werden ausschließlich im Frontend abgegeben; nachträglich ändert sie niemand, auch kein Administrator.
$GLOBALS['TL_DCA']['tl_tippspiel_bonus_prediction'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'notDeletable' => true,
        'notCopyable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'member,question,position' => 'unique',
                'question' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => ['mode' => 1, 'fields' => ['submittedAt']],
        'label' => ['fields' => ['member', 'question', 'club', 'player']],
    ],
    'palettes' => [
        'default' => 'member,question,position,club,player,submittedAt',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'member' => [
            'foreignKey' => 'tl_member.username',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'question' => [
            'foreignKey' => 'tl_tippspiel_bonus_question.title',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'position' => ['sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 1]],
        'club' => [
            'foreignKey' => 'tl_tippspiel_club.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'player' => ['sql' => ['type' => 'string', 'length' => 255, 'default' => '']],
        // Eindeutige Kennung des Spielers (0 = nur als Name erfasst, zum Beispiel Altdaten oder freie Eingabe)
        'playerId' => [
            'foreignKey' => 'tl_tippspiel_player.name',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        // Zeitpunkt der letzten inhaltlichen Änderung der Antwort; maßgeblich für die Punktstaffel (5a)
        'submittedAt' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
    ],
];
