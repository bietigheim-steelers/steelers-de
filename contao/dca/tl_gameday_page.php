<?php

/*
 * Seiten einer Magazin-Ausgabe. Neuen Seitentyp hinzufügen: Eintrag in MediaSlots::PAGE_TYPES,
 * Subpalette hier, Label in contao/languages/de/tl_gameday_page.php, Template
 * templates/gameday/page/<typ>.html.twig, bei Datenlogik eine Klasse in src/Gameday/PageType
 * (siehe AGENTS.md).
 *
 * "media" hält die direkt hochgeladenen Bilder (Slot => Pfad) und hat bewusst kein Eingabefeld.
 */

use App\Dca\GamedayDca;
use App\Gameday\MediaSlots;
use Contao\DataContainer;
use Contao\DC_Table;

$gdColumn = static fn (string $key, string $style, string $inputType = 'text', array $eval = []): array => [
    'label' => &$GLOBALS['TL_LANG']['tl_gameday_page']['col_'.$key],
    'inputType' => $inputType,
    'eval' => ['style' => $style, 'decodeEntities' => true] + $eval,
];

$gdRows = static fn (array $columns): array => [
    'inputType' => 'multiColumnWizard',
    'eval' => ['columnFields' => $columns, 'tl_class' => 'clr'],
    'sql' => 'mediumblob NULL',
];

$gdString = static fn (int $length = 255): array => [
    'inputType' => 'text',
    'eval' => ['maxlength' => $length, 'decodeEntities' => true, 'tl_class' => 'w50'],
    'sql' => "varchar($length) NOT NULL default ''",
];

$gdFile = [
    'inputType' => 'fileTree',
    'eval' => ['fieldType' => 'radio', 'filesOnly' => true, 'extensions' => '%contao.image.valid_extensions%', 'tl_class' => 'clr'],
    'sql' => 'binary(16) NULL',
];

$gdDate = [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
    'sql' => "varchar(11) NOT NULL default ''",
];

$head = 'pageHeadline,pageKicker,';
$background = ',gdBackgroundFile';

$GLOBALS['TL_DCA']['tl_gameday_page'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_gameday_issue',
        'enableVersioning' => true,
        'onsubmit_callback' => [[GamedayDca::class, 'fetchLeagueData']],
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
            'headerFields' => ['title', 'issueNumber', 'alias', 'generatedAt'],
            'panelLayout' => 'filter;search,limit',
            'child_record_callback' => [GamedayDca::class, 'pageRecord'],
        ],
        'operations' => [
            'edit',
            'copy',
            'cut',
            'delete',
            'toggle' => [
                'href' => 'act=toggle&amp;field=published',
                'icon' => 'visible.svg',
                'primary' => true,
            ],
            'show',
        ],
    ],

    'palettes' => [
        '__selector__' => ['pageType'],
        'default' => '{page_legend},pageType;{publish_legend},published',
    ],

    'subpalettes' => [
        'pageType_cover' => $head.'gdText,gdImageFile',
        'pageType_editorial' => $head.'gdText,gdAuthor,gdAuthorRole,gdImageFile'.$background,
        'pageType_text' => $head.'gdText,gdImageFile'.$background,
        'pageType_image' => 'pageHeadline,gdLink,gdImageFile',
        'pageType_playlist' => $head.'gdPlaylist,gdText'.$background,
        'pageType_standings' => $head.'gdText'.$background,
        'pageType_roster' => $head.'gdTeam,gdFetch,gdRoster'.$background,
        'pageType_topscorer' => $head.'gdTeam,gdFetch,gdScorers'.$background,
        'pageType_head_to_head' => $head.'gdH2hGames,gdH2hWins,gdH2hLosses,gdH2hGoals,gdText'.$background,
        'pageType_season_results' => $head.'gdText'.$background,
        'pageType_facts' => $head.'gdFacts'.$background,
        'pageType_schedule' => $head.'gdDateFrom,gdDateTo,gdScheduleRows'.$background,
        'pageType_quiz' => $head.'gdQuiz'.$background,
        'pageType_imprint' => $head.'gdImprint,gdText'.$background,
    ],

    'fields' => [
        'id' => ['sql' => 'int(10) unsigned NOT NULL auto_increment'],
        'pid' => [
            'foreignKey' => 'tl_gameday_issue.title',
            'sql' => 'int(10) unsigned NOT NULL default 0',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'sorting' => ['sql' => 'int(10) unsigned NOT NULL default 0'],
        'tstamp' => ['sql' => 'int(10) unsigned NOT NULL default 0'],
        'pageType' => [
            'filter' => true,
            'inputType' => 'select',
            'options' => MediaSlots::PAGE_TYPES,
            'reference' => &$GLOBALS['TL_LANG']['tl_gameday_page']['types'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'submitOnChange' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(32) NOT NULL default ''",
        ],
        'published' => [
            'toggle' => true,
            'filter' => true,
            'default' => true,
            'inputType' => 'checkbox',
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'pageHeadline' => ['search' => true, 'save_callback' => [[GamedayDca::class, 'checkHeadline']]] + $gdString(),
        'pageKicker' => $gdString(),
        'gdBackgroundFile' => $gdFile,
        'gdImageFile' => $gdFile,
        'media' => ['eval' => ['doNotShow' => true], 'sql' => 'text NULL'],
        'gdText' => [
            'search' => true,
            'inputType' => 'textarea',
            'eval' => ['rows' => 12, 'decodeEntities' => true, 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
        'gdAuthor' => $gdString(),
        'gdAuthorRole' => $gdString(),
        'gdLink' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'url', 'decodeEntities' => true, 'dcaPicker' => true, 'maxlength' => 2048, 'tl_class' => 'clr wizard'],
            'sql' => "varchar(2048) NOT NULL default ''",
        ],
        'gdPlaylist' => $gdRows(['title' => $gdColumn('title', 'width:280px'), 'artist' => $gdColumn('artist', 'width:240px')]),
        'gdTeam' => [
            'inputType' => 'select',
            'options' => ['own', 'opponent'],
            'reference' => &$GLOBALS['TL_LANG']['tl_gameday_page']['teams'],
            'eval' => ['tl_class' => 'w50'],
            'sql' => "varchar(16) NOT NULL default 'own'",
        ],
        'gdFetch' => [
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true, 'tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'gdRoster' => $gdRows([
            'number' => $gdColumn('number', 'width:60px'),
            'name' => $gdColumn('name', 'width:240px'),
            'position' => $gdColumn('position', 'width:130px', 'select') + [
                'options' => ['G', 'D', 'F'],
                'reference' => &$GLOBALS['TL_LANG']['tl_gameday_page']['positions'],
            ],
            'info' => $gdColumn('info', 'width:160px'),
        ]),
        'gdScorers' => $gdRows([
            'number' => $gdColumn('number', 'width:50px'),
            'name' => $gdColumn('name', 'width:220px'),
            'position' => $gdColumn('position', 'width:60px'),
            'games' => $gdColumn('games', 'width:60px'),
            'goals' => $gdColumn('goals', 'width:60px'),
            'assists' => $gdColumn('assists', 'width:60px'),
            'points' => $gdColumn('points', 'width:60px'),
        ]),
        'gdH2hGames' => $gdString(16),
        'gdH2hWins' => $gdString(16),
        'gdH2hLosses' => $gdString(16),
        'gdH2hGoals' => $gdString(16),
        'gdFacts' => $gdRows(['number' => $gdColumn('factNumber', 'width:120px'), 'text' => $gdColumn('factText', 'width:480px')]),
        'gdDateFrom' => $gdDate,
        'gdDateTo' => $gdDate,
        'gdScheduleRows' => $gdRows([
            'date' => $gdColumn('date', 'width:130px'),
            'time' => $gdColumn('time', 'width:70px'),
            'home' => $gdColumn('home', 'width:200px'),
            'away' => $gdColumn('away', 'width:200px'),
        ]),
        'gdQuiz' => $gdRows([
            'question' => $gdColumn('question', 'width:300px'),
            'player' => $gdColumn('player', 'width:200px', 'select', ['includeBlankOption' => true]) + [
                'options_callback' => [GamedayDca::class, 'playerOptions'],
            ],
            'answer' => $gdColumn('answer', 'width:200px'),
        ]),
        'gdImprint' => $gdRows(['label' => $gdColumn('label', 'width:200px'), 'value' => $gdColumn('value', 'width:400px')]),
    ],
];
