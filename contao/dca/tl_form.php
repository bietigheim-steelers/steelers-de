<?php

/*
 * Haengt dem Formular die CleverReach-Anbindung an.
 *
 * Sind Gruppe und Formular gefuellt, traegt App\EventListener\CleverReachFormListener
 * die Anmeldung ueber die CleverReach-REST-API ein. Die Spalten legt
 * App\Migration\CleverReachFormMigration an (contao:migrate ist auf diesem
 * Datenbestand nicht benutzbar, siehe AGENTS.md).
 */

use Contao\CoreBundle\DataContainer\PaletteManipulator;

/*
 * Kategorie: freier Text mit Vorschlaegen aus den vorhandenen Kategorien (dynamisch
 * erweiterbar). Die Liste ist danach nach Kategorie gruppiert, nicht nach Anfangsbuchstabe.
 * Die Spalte legt App\Migration\FormCategoryMigration an.
 */
PaletteManipulator::create()
    ->addField('category', 'title', PaletteManipulator::POSITION_AFTER)
    ->applyToPalette('default', 'tl_form');

$GLOBALS['TL_DCA']['tl_form']['fields']['category'] = [
    'inputType'        => 'text',
    'search'           => true,
    'filter'           => true,
    'sorting'          => true,
    'flag'             => 11,
    'options_callback' => ['App\Dca\FormCategoryDca', 'getCategories'],
    'eval'             => ['maxlength' => 128, 'tl_class' => 'w50', 'datalist' => true],
    'sql'              => "varchar(128) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form']['list']['sorting']['fields'] = ['category', 'title'];
$GLOBALS['TL_DCA']['tl_form']['list']['sorting']['flag'] = 11;
$GLOBALS['TL_DCA']['tl_form']['list']['label']['group_callback'] = ['App\Dca\FormCategoryDca', 'formatGroup'];

PaletteManipulator::create()
    ->addLegend('cleverreach_legend', 'store_legend', PaletteManipulator::POSITION_BEFORE, true)
    ->addField(['cleverreachGroupId', 'cleverreachFormId'], 'cleverreach_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_form');

$GLOBALS['TL_DCA']['tl_form']['fields']['cleverreachGroupId'] = [
    'inputType' => 'text',
    'eval'      => [
        'rgxp'      => 'digit',
        'maxlength' => 20,
        'tl_class'  => 'w50',
    ],
    'sql'       => "varchar(20) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form']['fields']['cleverreachFormId'] = [
    'inputType' => 'text',
    'eval'      => [
        'rgxp'      => 'digit',
        'maxlength' => 20,
        'tl_class'  => 'w50',
    ],
    'sql'       => "varchar(20) NOT NULL default ''",
];
