<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

use Contao\DataContainer;
use Contao\DC_Table;

// Rundmail des Admins (5c a): der Datensatz ist zugleich das Protokoll des Versands.
$GLOBALS['TL_DCA']['tl_tippspiel_mailing'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => true,
        'sql' => ['keys' => ['id' => 'primary']],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['tstamp DESC'],
            'flag' => DataContainer::SORT_DAY_DESC,
            'panelLayout' => 'search,limit',
        ],
        'label' => [
            'fields' => ['subject', 'circle', 'sentAt', 'sentCount'],
            'showColumns' => true,
        ],
        'operations' => [
            'edit',
            'delete',
            'show',
            'send' => ['icon' => 'resend.svg'],
        ],
    ],
    'palettes' => [
        'default' => '{mailing_legend},subject,circle,message;{report_legend},sentAt,sentBy,sentCount,report',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'subject' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'circle' => [
            'inputType' => 'select',
            'options' => ['active', 'all'],
            'reference' => &$GLOBALS['TL_LANG']['tl_tippspiel_mailing']['circles'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 8, 'default' => 'active'],
        ],
        'message' => [
            'inputType' => 'textarea',
            'eval' => ['mandatory' => true, 'rte' => 'tinyMCE', 'allowHtml' => true, 'helpwizard' => false, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],
        'sentAt' => [
            'inputType' => 'text',
            'flag' => DataContainer::SORT_DAY_DESC,
            'eval' => ['rgxp' => 'datim', 'readonly' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'sentBy' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'sentCount' => [
            'inputType' => 'text',
            'eval' => ['readonly' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'report' => [
            'inputType' => 'textarea',
            'eval' => ['readonly' => true, 'rows' => 8, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],
    ],
];
