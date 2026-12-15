<?php

/*
 * Push-Registrierungen der App (App\Push\DeviceRegistry, POST /api/v1/devices).
 *
 * Reine Datentabelle ohne Backend-Oberflaeche; sie entsteht ueber den Schema-Abgleich.
 * "topics" ist der Soll-Stand der FCM-Abos als JSON-Liste, damit ein erneutes Registrieren
 * nur die Differenz bei FCM aendert. Das Token ist der Schluessel.
 */

$GLOBALS['TL_DCA']['tl_app_device'] = [
    'config' => [
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'token' => 'unique',
            ],
        ],
    ],
    'fields' => [
        'id' => ['sql' => "int(10) unsigned NOT NULL auto_increment"],
        'tstamp' => ['sql' => "int(10) unsigned NOT NULL default '0'"],
        'token' => ['sql' => "varchar(255) BINARY NOT NULL default ''"],
        'platform' => ['sql' => "varchar(16) NOT NULL default ''"],
        'topics' => ['sql' => "text NULL"],
        'appVersion' => ['sql' => "varchar(32) NOT NULL default ''"],
        'locale' => ['sql' => "varchar(16) NOT NULL default ''"],
    ],
];
