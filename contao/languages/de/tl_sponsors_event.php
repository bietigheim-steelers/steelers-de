<?php

$GLOBALS['TL_LANG']['tl_sponsors_event']['title'][0]       = 'Titel';
$GLOBALS['TL_LANG']['tl_sponsors_event']['title'][1]       = 'Bitte geben Sie einen Titel für das Event ein.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['area'][0]        = 'Bereich';
$GLOBALS['TL_LANG']['tl_sponsors_event']['area'][1]        = 'Legt den Kalender und damit die Zielseite des Zugriffslinks fest. Nach einer Änderung speichern und den neuen Link verwenden.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['areas']          = ['sponsors' => 'Sponsoren', 'kidsclub' => 'Kids-Club'];
$GLOBALS['TL_LANG']['tl_sponsors_event']['startDate'][0]   = 'Datum';
$GLOBALS['TL_LANG']['tl_sponsors_event']['startDate'][1]   = 'Datum des Events. Kann leer bleiben, wenn der Termin noch nicht feststeht – dann erscheint im Formular statt des Datums ein Hinweis und der Kalendereintrag taucht in keiner Terminliste auf, bis das Datum nachgetragen wird.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['noDateText'][0]  = 'Text statt Datum';
$GLOBALS['TL_LANG']['tl_sponsors_event']['noDateText'][1]  = 'Wird anstelle des Datums angezeigt, wenn kein Datum angegeben ist (z. B. „Herbst 2027“). Bleibt das Feld leer, erscheint „Termin wird noch bekanntgegeben“.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['startTime'][0]  = 'Startzeit';
$GLOBALS['TL_LANG']['tl_sponsors_event']['startTime'][1]   = 'Startzeit des Events (z. B. 14:30).';
$GLOBALS['TL_LANG']['tl_sponsors_event']['teaser'][0] = 'Teaser';
$GLOBALS['TL_LANG']['tl_sponsors_event']['teaser'][1] = 'Kurzbeschreibung/Teaser des Events.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['form_id'][0]     = 'Formular';
$GLOBALS['TL_LANG']['tl_sponsors_event']['form_id'][1]     = 'Wählen Sie das Formular aus, das für dieses Event verwendet werden soll.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['limitParticipants'][0] = 'Teilnehmerzahl begrenzen';
$GLOBALS['TL_LANG']['tl_sponsors_event']['limitParticipants'][1] = 'Ist die maximale Teilnehmerzahl erreicht, wird das Formular nicht mehr angezeigt.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['maxParticipants'][0] = 'Maximale Teilnehmerzahl';
$GLOBALS['TL_LANG']['tl_sponsors_event']['maxParticipants'][1] = 'Anzahl der verfügbaren Plätze. Gezählt werden Personen: eine Anmeldung belegt einen Platz, eine ausgefüllte Begleitperson einen zweiten.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['participantCount'][0] = 'Bereits belegte Plätze';
$GLOBALS['TL_LANG']['tl_sponsors_event']['participantCount'][1] = 'Wird bei jeder Anmeldung automatisch hochgezählt (mit Begleitperson um zwei) und kann hier korrigiert werden – z. B. um den aktuellen Stand eines Events einzutragen, das schon vor der Begrenzung Anmeldungen hatte.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['showParticipantCount'][0] = 'Stand im Formular anzeigen';
$GLOBALS['TL_LANG']['tl_sponsors_event']['showParticipantCount'][1] = 'Zeigt über dem Formular an, wie viele Plätze belegt sind (z. B. „4 von 40 Plätzen belegt“).';
$GLOBALS['TL_LANG']['tl_sponsors_event']['bookedOutText'][0] = 'Hinweis bei ausgebuchtem Event';
$GLOBALS['TL_LANG']['tl_sponsors_event']['bookedOutText'][1] = 'Wird anstelle des Formulars ausgegeben, sobald alle Plätze belegt sind. Bleibt das Feld leer, erscheint ein allgemeiner Hinweis.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['confirmationText'][0] = 'Text der Bestätigungsseite';
$GLOBALS['TL_LANG']['tl_sponsors_event']['confirmationText'][1] = 'Wird nach dem Absenden auf der Bestätigungsseite ausgegeben. Damit dieser Text erscheint, muss im Formular unter "Bestätigungstext" das Insert-Tag {{sponsor_event_confirmation}} stehen. Weitere Insert-Tags: {{sponsor_event_title}}, {{sponsor_event_date}}, {{sponsor_event_time}}. Formularfelder (##feldname##) gehören in den Bestätigungstext des Formulars, nicht hierher.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notificationSubject'][0] = 'Betreff der E-Mail-Benachrichtigung';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notificationSubject'][1] = 'Im Notification Center muss als Betreff ##sponsor_event_subject## eingetragen sein.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notificationText'][0] = 'Text der E-Mail-Benachrichtigung';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notificationText'][1] = 'Reiner Text ohne HTML. Im Notification Center muss im Text-Feld ##sponsor_event_text## und im HTML-Feld ##sponsor_event_text_html## stehen (dort werden Zeilenumbrüche automatisch zu &lt;br&gt; umgewandelt).';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notes'][0]       = 'Interne Notizen';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notes'][1]       = 'Optionale interne Notizen zu diesem Event.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['access_link'][0] = 'Zugriffslink';
$GLOBALS['TL_LANG']['tl_sponsors_event']['access_link'][1] = 'Dieser Link kann an die Eingeladenen (Sponsor bzw. Kids-Club-Mitglieder) verschickt werden. Nur mit diesem Link kann das Formular ausgefüllt werden. Bitte zuerst speichern, damit der Link generiert wird.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['published'][0]   = 'Veröffentlicht';
$GLOBALS['TL_LANG']['tl_sponsors_event']['published'][1]   = 'Event veröffentlichen.';

$GLOBALS['TL_LANG']['tl_sponsors_event']['addImage'][0]  = 'Ein Bild hinzufügen';
$GLOBALS['TL_LANG']['tl_sponsors_event']['addImage'][1]  = 'Dem Event ein Bild hinzufügen.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['singleSRC'][0] = 'Quelldatei';
$GLOBALS['TL_LANG']['tl_sponsors_event']['singleSRC'][1] = 'Bitte wählen Sie eine Datei aus der Dateiübersicht.';

// Legends
$GLOBALS['TL_LANG']['tl_sponsors_event']['title_legend']       = 'Titel';
$GLOBALS['TL_LANG']['tl_sponsors_event']['date_legend']        = 'Datum & Uhrzeit';
$GLOBALS['TL_LANG']['tl_sponsors_event']['teaser_legend'] = 'Teaser';
$GLOBALS['TL_LANG']['tl_sponsors_event']['image_legend']       = 'Bild';
$GLOBALS['TL_LANG']['tl_sponsors_event']['form_legend']        = 'Formular';
$GLOBALS['TL_LANG']['tl_sponsors_event']['participants_legend'] = 'Teilnehmerzahl';
$GLOBALS['TL_LANG']['tl_sponsors_event']['confirmation_legend'] = 'Bestätigungsseite';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notification_legend'] = 'E-Mail-Benachrichtigung';
$GLOBALS['TL_LANG']['tl_sponsors_event']['notes_legend']  = 'Notizen';
$GLOBALS['TL_LANG']['tl_sponsors_event']['access_legend'] = 'Zugriffslink';
$GLOBALS['TL_LANG']['tl_sponsors_event']['publish_legend']= 'Veröffentlichung';

// Operations
$GLOBALS['TL_LANG']['tl_sponsors_event']['edit']   = ['Bearbeiten', 'Event ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_sponsors_event']['copy']   = ['Kopieren', 'Event ID %s kopieren'];
$GLOBALS['TL_LANG']['tl_sponsors_event']['delete'] = ['Löschen', 'Event ID %s löschen'];
$GLOBALS['TL_LANG']['tl_sponsors_event']['show']   = ['Details', 'Details von Event ID %s anzeigen'];
$GLOBALS['TL_LANG']['tl_sponsors_event']['toggle'] = ['Veröffentlichen', 'Event ID %s veröffentlichen/verstecken'];

// Errors
$GLOBALS['TL_LANG']['tl_sponsors_event']['invalidToken'] = 'Ungültiger oder abgelaufener Zugriffslink.';
$GLOBALS['TL_LANG']['tl_sponsors_event']['noToken']      = 'Kein Zugriffstoken angegeben.';
