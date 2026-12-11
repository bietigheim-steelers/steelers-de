<?php

use Contao\DC_Table;

/**
 * Zwischenspeicher der Live-Spieldaten (App\Matchcenter). Nur der Cronjob
 * schreibt hier, es gibt bewusst kein Backend-Modul.
 */
$GLOBALS['TL_DCA']['tl_matchcenter'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'gameId' => 'unique',
            ],
        ],
    ],
    'fields' => [
        'id' => ['sql' => 'int(10) unsigned NOT NULL auto_increment'],
        'tstamp' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        // tl_tilastot_client_games.id
        'gameId' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        // letzter Abrufversuch, auch ein fehlgeschlagener
        'fetchedAt' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        'changedAt' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        'finishedAt' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        // gesetzt = wird nicht mehr abgefragt
        'finalAt' => ['sql' => "int(10) unsigned NOT NULL default 0"],
        'failures' => ['sql' => "smallint(5) unsigned NOT NULL default 0"],
        'state' => ['sql' => "varchar(16) NOT NULL default ''"],
        'lineupComplete' => ['sql' => "tinyint(1) NOT NULL default 0"],
        'payload' => ['sql' => 'mediumtext NULL'],
        'raw' => ['sql' => 'mediumtext NULL'],
    ],
];
