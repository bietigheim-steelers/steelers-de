<?php

$t = &$GLOBALS['TL_LANG']['tl_gameday_page'];

$t['page_legend'] = 'Seite';
$t['publish_legend'] = 'Sichtbarkeit';
$t['pageType'] = ['Seitentyp', 'Bestimmt Layout und Felder.'];
$t['published'] = ['Seite anzeigen', 'Ausgeblendete Seiten kommen nicht ins Magazin.'];
$t['pageHeadline'] = ['Überschrift', 'Leer: Standardüberschrift des Seitentyps.'];
$t['pageKicker'] = ['Dachzeile', 'Kleine Zeile über der Überschrift.'];
$t['gdBackgroundFile'] = ['Hintergrundbild aus der Dateiverwaltung', 'Optional. Einfacher: unter "Bilder, Vorschau & Veröffentlichen" direkt hochladen (hat Vorrang).'];
$t['gdImageFile'] = ['Bild aus der Dateiverwaltung', 'Optional. Einfacher: unter "Bilder, Vorschau & Veröffentlichen" direkt hochladen (hat Vorrang).'];
$t['gdText'] = ['Text', 'Reiner Text; eine Leerzeile beginnt einen neuen Absatz.'];
$t['gdAuthor'] = ['Name', 'Wer grüßt?'];
$t['gdAuthorRole'] = ['Funktion', 'z. B. "Geschäftsführer".'];
$t['gdLink'] = ['Link', 'Ein Klick auf die Seite öffnet dieses Ziel (Adresse oder Pfad, keine Insert-Tags).'];
$t['gdPlaylist'] = ['Liste', 'Eintrag und optionaler Zusatz (höchstens 10 passen gut auf die Seite).'];
$t['gdTeam'] = ['Team', 'Steelers oder Gegner des zugeordneten Spiels.'];
$t['gdFetch'] = ['Daten vom Liga-Import holen', 'Beim Speichern werden die Zeilen unten überschrieben. Danach sind sie frei änderbar.'];
$t['gdRoster'] = ['Kader', 'Leer: bei den Steelers automatisch aus der Spielerverwaltung.'];
$t['gdScorers'] = ['Topscorer', 'Leer: bei den Steelers automatisch aus der Statistik. Angezeigt werden die ersten 5.'];
$t['gdH2hGames'] = ['Spiele', 'Leer: aus dem importierten Spielplan berechnet.'];
$t['gdH2hWins'] = ['Siege Steelers', 'Leer: berechnet.'];
$t['gdH2hLosses'] = ['Siege Gegner', 'Leer: berechnet.'];
$t['gdH2hGoals'] = ['Tore', 'Format "45:38". Leer: berechnet.'];
$t['gdFacts'] = ['Zahlen', 'Große Zahl mit Erklärung (höchstens 5 passen auf die Seite).'];
$t['gdDateFrom'] = ['Spiele ab', 'Leer: ab dem Spieltag.'];
$t['gdDateTo'] = ['Spiele bis', 'Leer: vier Wochen nach "ab".'];
$t['gdScheduleRows'] = ['Weitere Termine', 'Zusätzliche Zeilen, z. B. andere Partien des Spieltags.'];
$t['gdQuiz'] = ['Fragen', 'Antwort: Spieler wählen (mit Foto) oder frei eintragen.'];
$t['gdImprint'] = ['Impressum', 'Bezeichnung und Inhalt.'];

$t['col_title'] = 'Eintrag';
$t['col_artist'] = 'Zusatz';
$t['col_number'] = 'Nr.';
$t['col_name'] = 'Name';
$t['col_position'] = 'Position';
$t['col_info'] = 'Zusatz';
$t['col_games'] = 'Spiele';
$t['col_goals'] = 'Tore';
$t['col_assists'] = 'Vorl.';
$t['col_points'] = 'Punkte';
$t['col_factNumber'] = 'Zahl';
$t['col_factText'] = 'Erklärung';
$t['col_date'] = 'Datum';
$t['col_time'] = 'Uhrzeit';
$t['col_home'] = 'Heim';
$t['col_away'] = 'Gast';
$t['col_question'] = 'Frage';
$t['col_player'] = 'Spieler';
$t['col_answer'] = 'Antwort (frei)';
$t['col_label'] = 'Bezeichnung';
$t['col_value'] = 'Inhalt';

$t['teams'] = ['own' => 'Steelers', 'opponent' => 'Gegner'];
$t['positions'] = ['G' => 'Tor', 'D' => 'Verteidigung', 'F' => 'Sturm'];
$t['types'] = [
    'cover' => 'Titelseite',
    'editorial' => 'Grußwort',
    'text' => 'Textseite',
    'image' => 'Ganzseitiges Bild / Werbung',
    'playlist' => 'Liste',
    'standings' => 'Tabelle',
    'roster' => 'Kader',
    'topscorer' => 'Topscorer',
    'head_to_head' => 'Bilanz',
    'season_results' => 'Saison-Ergebnisse',
    'facts' => 'Zahlen',
    'schedule' => 'Spielplan / Termine',
    'quiz' => 'Kurzinterview',
    'imprint' => 'Impressum',
];

$t['new'] = ['Neue Seite', 'Eine neue Seite anlegen'];
$t['edit'] = ['Seite bearbeiten', 'Seite ID %s bearbeiten'];
$t['copy'] = ['Seite kopieren', 'Seite ID %s kopieren'];
$t['cut'] = ['Seite verschieben', 'Seite ID %s verschieben'];
$t['delete'] = ['Seite löschen', 'Seite ID %s löschen'];
$t['toggle'] = ['Ein-/Ausblenden', 'Seite ID %s ein- oder ausblenden'];
$t['show'] = ['Details', 'Details der Seite ID %s'];
