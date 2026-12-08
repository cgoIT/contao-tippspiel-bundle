<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Cgoit\TippspielBundle\Prize\Money;
use Contao\DataContainer;
use Contao\DC_Table;

// Gewinn eines Platzes (4.3): Prozent vom Pott oder fester Betrag, je nach Verteilungsart der Saison.
$GLOBALS['TL_DCA']['tl_tippspiel_prize'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,place' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['place'],
            'headerFields' => ['title', 'stakeAmount', 'prizeMode'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'operations' => ['edit', 'delete'],
    ],
    'palettes' => [
        'default' => '{prize_legend},place,amount',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        // PrizeListener schlägt für neue Einträge den nächsten freien Platz vor
        'place' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'minval' => 1, 'tl_class' => 'w50'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
        ],
        'amount' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 12, 'tl_class' => 'w50'],
            'load_callback' => [static fn ($v) => Money::format($v)],
            'save_callback' => [static fn ($v) => Money::parse($v)],
            'sql' => ['type' => 'decimal', 'precision' => 8, 'scale' => 2, 'default' => '0.00'],
        ],
    ],
];
