<?php

/*
 * Ausgaben des Spieltagsmagazins (Inhalte > Spieltagsmagazin). Die Seiten einer Ausgabe stehen in
 * tl_gameday_page. Bilder hochladen, Vorschau und Veröffentlichen laufen über
 * /contao/spieltagsmagazin/{id} (App\Controller\Backend\GamedayAdminController).
 * Tabellen: App\Migration\GamedayMigration.
 */

use App\Dca\GamedayDca;
use Contao\DataContainer;
use Contao\DC_Table;

$GLOBALS['TL_DCA']['tl_gameday_issue'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ctable' => ['tl_gameday_page'],
        'switchToEdit' => true,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'alias' => 'index',
            ],
        ],
    ],

    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_UNSORTED,
            'fields' => ['id DESC'],
            'panelLayout' => 'search,limit',
        ],
        'label' => [
            'fields' => ['title'],
            'label_callback' => [GamedayDca::class, 'issueLabel'],
        ],
        'operations' => [
            'editor' => [
                'route' => 'backend_gameday_edit',
                'icon' => 'theme_import.svg',
                'primary' => true,
            ],
            'edit',
            'children',
            'copy',
            'delete',
            'toggle' => [
                'href' => 'act=toggle&amp;field=published',
                'icon' => 'visible.svg',
                'primary' => true,
            ],
        ],
    ],

    'palettes' => [
        'default' => '{issue_legend},title,issueNumber,gameId,alias;{publish_legend},published',
    ],

    'fields' => [
        'id' => ['sql' => 'int(10) unsigned NOT NULL auto_increment'],
        'tstamp' => ['sql' => 'int(10) unsigned NOT NULL default 0'],
        'title' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'issueNumber' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 16, 'tl_class' => 'w50'],
            'sql' => "varchar(16) NOT NULL default ''",
        ],
        'gameId' => [
            'inputType' => 'select',
            'options_callback' => [GamedayDca::class, 'gameOptions'],
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'alias' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'alias', 'doNotCopy' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
            'save_callback' => [[GamedayDca::class, 'saveAlias']],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'published' => [
            'toggle' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'generatedAt' => ['eval' => ['doNotCopy' => true, 'rgxp' => 'datim'], 'sql' => 'int(10) unsigned NOT NULL default 0'],
        'generatedBy' => ['eval' => ['doNotCopy' => true], 'sql' => "varchar(255) NOT NULL default ''"],
        'snapshot' => ['eval' => ['doNotCopy' => true, 'doNotShow' => true], 'sql' => 'mediumtext NULL'],
    ],
];
