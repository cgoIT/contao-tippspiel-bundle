<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Cgoit\TippspielBundle\Bonus\BonusType;
use Contao\DataContainer;
use Contao\DC_Table;

// Bonusfrage einer Saison (4.2, 5a); Staffeln und Lösungen hängen als Unterelemente an der Frage.
$GLOBALS['TL_DCA']['tl_tippspiel_bonus_question'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_tippspiel_season',
        'ctable' => ['tl_tippspiel_bonus_tier', 'tl_tippspiel_bonus_solution'],
        'switchToEdit' => true,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'headerFields' => ['title', 'leagueShortcut'],
            'disableGrouping' => true,
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['title', 'calcMatchday'],
            'format' => '%s <span class="tl_gray">(wirksam ab Spieltag %s)</span>',
        ],
        'global_operations' => [
            'copyPrevious' => ['icon' => 'copy.svg', 'primary' => true],
        ],
        'operations' => [
            'edit',
            'children' => ['href' => 'table=tl_tippspiel_bonus_tier', 'icon' => 'children.svg', 'primary' => true],
            'solutions' => ['href' => 'table=tl_tippspiel_bonus_solution', 'icon' => 'ok.svg', 'primary' => true],
            'copy',
            'delete',
            'show',
        ],
    ],
    'palettes' => [
        'default' => '{question_legend},title,type,answers,active;'
            .'{timing_legend},endsMatchday,endsAt,calcMatchday',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => [
            'foreignKey' => 'tl_tippspiel_season.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'sorting' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'title' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'type' => [
            'inputType' => 'select',
            'default' => BonusType::Club->value,
            'options' => array_column(BonusType::cases(), 'value'),
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_bonus_question']['types'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'club'],
        ],
        'answers' => [
            'inputType' => 'text',
            'default' => 1,
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'minval' => 1, 'maxval' => 10, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 1],
        ],
        'active' => [
            'inputType' => 'checkbox',
            'default' => true,
            'filter' => true,
            'eval' => ['tl_class' => 'w25 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        // Tippschluss: Spieltag (erster Anstoß) oder festes Datum, das Datum geht vor
        'endsMatchday' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w25 clr'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'endsAt' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'save_callback' => [static fn ($v) => '' === $v ? null : $v],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
        'calcMatchday' => [
            'inputType' => 'text',
            'default' => 34,
            'eval' => ['rgxp' => 'natural', 'mandatory' => true, 'tl_class' => 'w25 clr'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 34],
        ],
    ],
];
