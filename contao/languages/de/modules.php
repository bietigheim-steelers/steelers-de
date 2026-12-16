<?php

/*
 * This file is part of the DelClientBundle.
 *
 * (c) Dominik Sander <http://dominix-design.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * Back end modules
 */
$GLOBALS['TL_LANG']['MOD']['ticketing'] = 'Ticketing';
$GLOBALS['TL_LANG']['MOD']['partner'] = 'Partner';
$GLOBALS['TL_LANG']['MOD']['tilastot_rounds'] =array('Spielzeiten', 'Hier können Spielzeiten / Spielrunden bearbeitet werden.');
$GLOBALS['TL_LANG']['MOD']['tilastot_refresh'] = array('Aktualisieren', 'Hier können alle Daten von Holema manuell aktualisiert werden.');
$GLOBALS['TL_LANG']['MOD']['tilastot_games'] = array('Spielplan', 'Hier können alle Spiele bzw. Spielpläne bearbeitet werden.');
$GLOBALS['TL_LANG']['MOD']['tilastot_standings'] = array('Teams / Tabelle', 'Hier können Teams und Tabellenstand bearbeitet werden.');
$GLOBALS['TL_LANG']['MOD']['tilastot_players'] = array('Spieler / Scorer', 'Spieler und Spielerstatistik verwalten.');
$GLOBALS['TL_LANG']['MOD']['tilastot_partners'] = array('Partner', 'Partner verwalten.');
$GLOBALS['TL_LANG']['MOD']['tilastot_camps'] = array('Porsche Camps', 'Porsche Camps verwalten.');
$GLOBALS['TL_LANG']['MOD']['tilastot_seats'] = array('Sitzplätze', 'Sitzplätze verwalten.');
$GLOBALS['TL_LANG']['MOD']['tilastot_season_ticket'] = array('Dauerkarten Bestellungen', 'Dauerkarten Bestellungen verwalten.');
$GLOBALS['TL_LANG']['MOD']['gameday'] = array('Spieltagsmagazin', 'Digitales Magazin zum Heimspiel zusammenstellen und veröffentlichen.');

$GLOBALS['TL_LANG']['FMD']['steelers_season_modules'] = array('🇸🇱 Steelers Saison Module 🇸🇱', 'Steelers Saison Module');
$GLOBALS['TL_LANG']['FMD']['schedule_module'] = array('Spielplan', 'Spielplan');
$GLOBALS['TL_LANG']['FMD']['schedule_playoffs_module'] = array('Spielplan Playoffs', 'Spielplan Playoffs');
$GLOBALS['TL_LANG']['FMD']['standings_module'] = array('Tabelle', 'Tabelle');
$GLOBALS['TL_LANG']['FMD']['next_game_module'] = array('Nächstes Spiel', 'Nächstes Spiel');
$GLOBALS['TL_LANG']['FMD']['roster_module'] = array('Kader', 'Kader');
$GLOBALS['TL_LANG']['FMD']['player_module'] = array('Spieler Detailansicht', 'Spieler Detailansicht');

$GLOBALS['TL_LANG']['FMD']['steelers_content_modules'] = array('🇸🇱 Steelers Inhaltsmodule 🇸🇱', 'Steelers Inhaltsmodule');
$GLOBALS['TL_LANG']['FMD']['camps_module'] = array('Porsche Camps', 'Porsche Camps');

$GLOBALS['TL_LANG']['FMD']['tilastot'] = array('🇸🇱 Steelers Module 🇸🇱', 'Steelers Module');
$GLOBALS['TL_LANG']['FMD']['partner_list_module'] = array('Partnerliste', 'Partner als Liste bzw. Kachelübersicht – optional mit Branchenfilter und Verlinkung auf die Detailseite.');
$GLOBALS['TL_LANG']['FMD']['partner_reader_module'] = array('Partner Detailansicht', 'Zeigt einen einzelnen Partner mit Foto, Beschreibung und Branchen an. Der Partner wird über den Alias in der URL ermittelt.');
$GLOBALS['TL_LANG']['FMD']['partner_slider_module'] = array('Partner Logo-Slider', 'Partner-Logos als endlos laufendes Band. Es werden nur Partner mit hinterlegtem Logo angezeigt.');

$GLOBALS['TL_LANG']['FMD']['form_confirmation_module'] = array('Formular-Bestätigung', 'Gibt den Bestätigungstext des Formulars aus, dessen Alias in der URL steht. Einmalig in den Artikel der Bestätigungsseite einbinden – alle Formulare teilen sich diese Seite.');

$GLOBALS['TL_LANG']['tl_module']['tilastot_round'] = array('Spielzeit', 'Die Spielzeit für die die Tabelle angezeigt werden soll.');
$GLOBALS['TL_LANG']['tl_module']['tilastot_table_rows'] = array('Plätze', 'Wie viele Plätze sollen angezeigt werden. (für die Tabelle gilt: Es wird versucht der 1. Platz anzuzeigen. Sollte das nicht möglich sein, werden wenn möglich zwei Plätze hinter dem gewählten Team angezeigt.)');
$GLOBALS['TL_LANG']['tl_module']['tilastot_my_team'] = array('Hervorgehobenes Team', 'An diesem Team wird immer angezeigt, ungeachtet der gewählten Anzahl an Tabellenplätze.');

$GLOBALS['TL_LANG']['tl_module']['tilastot_partners_category'] = array('Kategorien', 'Nur Partner dieser Kategorien anzeigen. Ohne Auswahl werden alle Kategorien berücksichtigt.');
$GLOBALS['TL_LANG']['tl_module']['tilastot_partners_branche'] = array('Branchen', 'Die Liste auf diese Branchen beschränken. Ohne Auswahl werden alle Branchen angezeigt.');
$GLOBALS['TL_LANG']['tl_module']['tilastot_partner_filter'] = array('Branchenfilter anzeigen', 'Blendet über der Liste eine Filterleiste ein, mit der Besucher nach Branche filtern können.');
$GLOBALS['TL_LANG']['tl_module']['tilastot_partner_slider_link'] = array('Logos verlinken', 'Verlinkt jedes Logo auf die Detailseite (falls unten gewählt) und sonst auf die Website des Partners.');

$GLOBALS['TL_LANG']['tl_module']['tilastot_legend']  = 'Client Einstellungen';

$GLOBALS['TL_LANG']['MOD']['app'] = 'App';
$GLOBALS['TL_LANG']['MOD']['app_screens'] = array('Screens', 'Aufbau und Inhalte der mobilen App: Tabs, Menü und die Bausteine jedes Screens.');
$GLOBALS['TL_LANG']['MOD']['app_flags'] = array('Schalter', 'Funktionen der mobilen App ein- und ausschalten, ohne ein neues App-Release.');
$GLOBALS['TL_LANG']['MOD']['sponsors_events'] = array('Sponsoren & Kids-Club Events', 'Hier können Events für Sponsoren und den Kids-Club verwaltet werden.');
$GLOBALS['TL_LANG']['MOD']['invoices'] = array('Gruppenrechnungen', 'Rechnungen zu Gruppenbestellungen prüfen, bearbeiten und per E-Mail versenden.');
$GLOBALS['TL_LANG']['MOD']['auction_bids'] = array('Auktionsgebote', 'Gebote aus den Auktionsformularen (Zieltabelle steelers_auktion).');
$GLOBALS['TL_LANG']['FMD']['auction'] = array('Auktion: Höchstgebote', 'Listet alle Artikel aus dem Auswahlfeld "player" des gewählten Auktionsformulars mit dem jeweils höchsten Gebot.');

$GLOBALS['TL_LANG']['FMD']['ice_plan_module'] = array('Eisplan', 'Zeigt Trainingszeiten, Spiele und Hallenbelegung direkt aus den hochgeladenen Eisplan-PDFs (Eisplan_KW47-2026a.pdf) an.');
$GLOBALS['TL_LANG']['tl_module']['iceplan_legend'] = 'Eisplan';
$GLOBALS['TL_LANG']['tl_module']['iceplan_folder'] = array('Ordner mit den Eisplan-PDFs', 'In diesem Ordner werden die wöchentlichen PDFs (Eisplan_KW47-2026a.pdf) hochgeladen. Gibt es mehrere Versionen einer Woche (a, b, c …), zählt die höchste. Es ist kein weiterer Schritt nötig.');

$GLOBALS['TL_LANG']['FMD']['podcast_module'] = array('Podcast', 'Alle Folgen eines Podcasts mit Player, stündlich aus dem RSS-Feed aktualisiert.');
$GLOBALS['TL_LANG']['tl_module']['podcast_legend'] = 'Podcast';
$GLOBALS['TL_LANG']['tl_module']['podcastFeedUrl'] = array('Adresse des RSS-Feeds', 'Die Feed-Adresse aus dem Konto beim Podcast-Hoster.');
$GLOBALS['TL_LANG']['tl_module']['podcastSpotifyUrl'] = array('Link zu Spotify', 'Optional. Wird als Abo-Knopf über der Liste angezeigt.');
$GLOBALS['TL_LANG']['tl_module']['podcastAppleUrl'] = array('Link zu Apple Podcasts', 'Optional.');
$GLOBALS['TL_LANG']['tl_module']['podcastAmazonUrl'] = array('Link zu Amazon Music', 'Optional.');
