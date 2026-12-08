# Spieltagsmagazin ("Gameday") für steelers.de

## Ausgangslage

Die Adler Mannheim veröffentlichen zu jedem Heimspiel ein digitales Spieltagsmagazin
(<https://s3.adler-mannheim.de/gameday/202627-Ausgabe-10-DEL/index.html>). Die Analyse der
Vorlage zeigt: erzeugt mit **Flip PDF Plus 7.5.9**, also InDesign → PDF → statischer
Flipbook-Export als Ordner auf S3. Die 22 Seiten sind reine **Bilder** (720 × 1280 px,
9:16 Hochformat) – kein CMS, keine Datenanbindung. Tabelle, Kader und Statistiken werden
für jede Ausgabe von Hand gesetzt.

Auf steelers.de gibt es heute nur eine grobe Variante davon: eine Contao-Seite mit
Body-Klasse `digital_magazine` und einer Bildergalerie mit Scroll-Snap
([assets/css/content/digital-magazine.css](../assets/css/content/digital-magazine.css)) – die
Seiten werden also ebenfalls extern gestaltet und nur als Bilder hochgeladen.

**Ziel:** Das Magazin wird im Contao-Backend zusammengestellt. Das Layout steckt einmalig
im Code (Twig + Tailwind); pro Ausgabe tauscht die Redaktion nur Fotos, Texte und die
Spielzuordnung. Ein Klick friert alle Daten ein und veröffentlicht die Ausgabe unter einer
festen Adresse. Spätere Änderungen werden erneut an dieselbe Stelle generiert.

**Entscheidungen des Nutzers:** Snapshot + feste URL · echte Blätter-Animation ·
kein PDF-Export · Gegner-Kader und Gegner-Topscorer automatisch aus der Liga-API.

## Inhalt der Vorlage und Abbildung auf Seitentypen

Die 22 Adler-Seiten lassen sich auf **14 Seitentypen** abbilden:

| Adler-Seite | Typ | Datenquelle |
|---|---|---|
| 1 Cover | `cover` | Spiel (Datum, Zeit, Logos) + Foto |
| 2 Grußwort | `editorial` | manuell + Porträt |
| 12 Hymne · 15 Retro-Ecke · 17 Autogramme | `text` | manuell (+ Hintergrundfoto) |
| 5 · 13 · 18 · 22 Werbung | `image` | Bild + Link |
| 3 Warmup-Playlist | `playlist` | manuell (Titel/Interpret) + Infobox |
| 4 Liga-Tabelle | `standings` | `Standings` |
| 6 Kader Heim · 10 Kader Gast | `roster` | `Players` bzw. Liga-API |
| 7 Topscorer Heim · 11 Topscorer Gast | `topscorer` | `PlayerStats` bzw. Liga-API |
| 8 Bilanz | `head_to_head` | `Games` (vorbefüllt) + manuell korrigierbar |
| 9 Saison-Ergebnisse | `season_results` | `Games` |
| 16 Zahlen im Rückspiegel | `facts` | manuell (Zahl + Text) |
| 19 Spielplan · 20 Terminliste | `schedule` | `Games` + manuelle Zeilen |
| 14 „Wer würde am ehesten…“ | `quiz` | `Players` + manuell |
| 21 Impressum | `imprint` | manuell |

## Architektur

### 1. Fester Design-Canvas 720 × 1280

Jede Seite wird in **exakt 720 × 1280 px** gestaltet – wie bei den Adlern. Ein äußerer
Layer skaliert den Inhalt mit `transform: scale(var(--gd-scale))` auf die Bildschirmgröße.
Dadurch braucht kein Seitentemplate Breakpoints oder responsive Typografie: Das Layout wird
**einmal** festgelegt und sieht überall gleich aus. Das ist die technische Entsprechung von
„Design einmalig definieren, dann nur noch Fotos austauschen“.

Wichtig: Die Skalierung gehört auf den **inneren Inhalts-Layer jeder Seite**, nicht auf das
Buch. StPageFlip rechnet Zeigerkoordinaten über `getBoundingClientRect()`; eine Skalierung
oberhalb des Buchs würde die Blätter-Geometrie verfälschen.

### 2. Datenmodell – zwei neue Tabellen

Vorbild ist das bestehende Eltern/Kind-Paar `tl_app_screen` → `tl_app_block`
([contao/dca/tl_app_screen.php](../contao/dca/tl_app_screen.php),
[contao/dca/tl_app_block.php](../contao/dca/tl_app_block.php)): `ctable`/`ptable`,
`MODE_PARENT`, `sorting`, `__selector__` + Subpalette je Typ, `child_record_callback`.

**`tl_gameday_issue`** (Ausgabe)

| Feld | Zweck |
|---|---|
| `title` | interne Bezeichnung |
| `alias` | URL-Teil, eindeutig (`2026-27-10`) |
| `issueNumber` | Ausgabennummer für den Seitenkopf |
| `gameId` | Select auf `tl_tilastot_client_games` – liefert Datum, Uhrzeit, Gegner, Logos, Runde |
| `published` | Toggle |
| `generatedAt`, `generatedBy` | letzter Generierungslauf |
| `snapshot` | `MEDIUMTEXT`, JSON mit allen eingefrorenen Daten |

**`tl_gameday_page`** (Seite, `ptable = tl_gameday_issue`)

| Feld | Zweck |
|---|---|
| `pageType` | Select, `submitOnChange`, `__selector__` |
| `published` | Toggle (Seite ausblenden ohne löschen) |
| `pageHeadline`, `pageKicker`, `pageBackground` | für alle Typen |
| `gd*`-Felder | je Typ, über Subpaletten |

Wiederholbare Listen (Playlist, Zahlen, Quiz, Kader-Zeilen, Impressum) als
`multiColumnWizard`, genau wie `teamMembers` in [contao/dca/tl_content.php](../contao/dca/tl_content.php).
Spalte `blob NULL`, Auslesen mit `StringUtil::deserialize($v, true)`.

Registrierung in [contao/config/config.php](../contao/config/config.php):

```php
$GLOBALS['BE_MOD']['content']['gameday'] = array('tables' => array('tl_gameday_issue', 'tl_gameday_page'));
```

Tabellen anlegen: `src/Migration/GamedayMigration.php` nach dem Muster von
[src/Migration/AppAreaMigration.php](../src/Migration/AppAreaMigration.php) (Eltern + Kind in
einer Migration, Ausrollen mit `contao:migrate --migrations-only`). Der Schema-Abgleich ist
auf diesem Datenbestand nicht benutzbar.

### 3. Seitentypen als Registry (erweiterbar)

```php
interface GamedayPageType {
    public static function getType(): string;
    public function resolve(array $page, GamedayContext $context): array;
}
```

- Tag `app.gameday_page_type`, eingesammelt per `#[AutoconfigureTag]` + `#[TaggedLocator]`
  in `src/Gameday/GamedayPageTypeRegistry.php`.
- `GamedayContext` trägt Spiel, Runde, eigenes/gegnerisches Team und die Ausgabe.
- Typen ohne eigene Logik brauchen keine Klasse – ein `PassthroughPageType` reicht.
- Ein Template je Typ: `templates/gameday/page/<type>.html.twig`.

**Einen neuen Seitentyp hinzufügen** = Eintrag in Select + Subpalette, Labels,
Twig-Template, optional eine Resolver-Klasse. Das ist die geforderte Erweiterbarkeit.

Gemeinsamer Rahmen in `templates/gameday/_page_frame.html.twig`: Verlauf, Kopfzeile mit
Liga-Logo und „N° 10 | 2026/27“, Fußzeile mit Seitenzahl. Jedes Seitentemplate erbt daraus –
eine Designänderung wirkt auf alle Seiten.

### 4. Liga-Daten

**Eigenes Team** – alles liegt lokal, stündlich importiert von
[TilastotApi::refreshAll()](../src/Utils/TilastotApi.php):

- Tabelle: `Standings`, Sortierung wie in
  [StandingsModule](../src/Controller/FrontendModule/StandingsModule.php)
  (`points DESC, goalsfor-goalsagainst DESC, goalsfor DESC, goalsagainst ASC`)
- Kader: Abfrage aus [RosterModule](../src/Controller/FrontendModule/RosterModule.php)
  (Positionsgruppen, `ArrayUtil::sortByOrderField` für die Fotos, erstes Bild = Porträt)
- Topscorer: Join aus [ScorerModule](../src/Controller/FrontendModule/ScorerModule.php)
- Spiele / Ergebnisse / Bilanz: `Games`, Teams über `Standings::findByIdAndRound()`

**Gegner** – neu: `src/Gameday/Opponent/OpponentRosterProvider` mit je einer Implementierung
pro Liga-API, Dispatch über `$round->api` wie in `TilastotApi::refreshAll()`:

| API | Endpunkt für ein beliebiges Team | Status |
|---|---|---|
| Holema (DEL2) | `roster.json/{standingsid}/{teamId}` + `playerstats.json/{standingsid}/{teamId}` | Team-ID ist schon Parameter – direkt nutzbar |
| Hockeydata (Oberliga) | `GetTeamDetails` mit `teamId={gegner}` | Team-ID ist schon Parameter – direkt nutzbar |
| DEL | `league-team-stats/{year}/{league}/{teamId}.json` | Die `22` in [ApiDEL.php](../src/Utils/ApiDEL.php) ist fest verdrahtet; ob sie die Team-ID ist, muss gegen die Live-API geprüft werden |

Die Gegner-ID steht als `hometeam`/`awayteam` im Spiel und als `tilastotid` in `Standings`.

**Keine neue Spielertabelle.** Die Gegnerdaten werden beim Speichern der Seite in die
`multiColumnWizard`-Zeilen geschrieben: Checkbox „Kader vom Liga-Import holen“ →
`onsubmit_callback` holt die Daten, überschreibt die Zeilen, setzt die Checkbox zurück und
meldet das Ergebnis per `Message::addConfirmation()`. Damit sind die Daten automatisch da
**und** bleiben danach von Hand korrigierbar – das ist die Anforderung „automatisch, aber
nachträglich editierbar“. Fotos gibt es von der API nicht; beim Topscorer kann je Spieler
optional ein Bild hochgeladen werden.

### 5. Generieren und veröffentlichen

Backend-Screen `/contao/spieltagsmagazin/{id}`, aufgerufen als Zeilen-Operation
(`'route' => 'backend_gameday_edit'`) – exakt das Muster von
[src/Controller/Backend/InvoiceController.php](../src/Controller/Backend/InvoiceController.php)
(`_scope: backend`, CSRF-Token im Formular, Flash-Bag, Redirect nach POST).

Der Screen zeigt:

- links eine **Live-Vorschau** im iframe (`/contao/spieltagsmagazin/{id}/vorschau`), die
  ungefrorene, aktuelle Daten rendert,
- rechts Status (zuletzt generiert, öffentliche URL, Warnungen) und zwei Knöpfe:
  „Vorschau aktualisieren“ und „**Generieren & veröffentlichen**“.

`Generieren` (POST) löst `GamedaySnapshotBuilder` aus:

1. Für jede veröffentlichte Seite den Resolver laufen lassen → fertige Render-Daten,
   inklusive der über `contao.image.studio` aufgelösten Bild-URLs in den exakten
   Canvas-Größen.
2. Ergebnis als JSON in `tl_gameday_issue.snapshot` schreiben.
3. `published`, `generatedAt`, `generatedBy` setzen.

Die Bildableitungen landen in `assets/images/` – das ist ein `shared_dir` in
[deploy.php](../deploy.php) und übersteht Deployments.

### 6. Frontend – eigene feste URL, bewusst ohne Contao-Seitenbaum

**Kein eigener Seitentyp, keine Contao-Seite.** Das Magazin hängt nicht am Seitenbaum, nicht
an einem Layout und nicht an `PageRegular`. Die Hauptadresse steht **im Code** in
[config/routes.yml](../config/routes.yml) – eine Zeile, um sie zu ändern:

```yaml
gameday_latest:
  controller: App\Controller\GamedayController::latest
  path: /gameday
  methods: GET
gameday_issue:
  controller: App\Controller\GamedayController::show
  path: /gameday/{alias}
  methods: GET
  requirements: { alias: '[A-Za-z0-9_-]+' }
```

Bewusst **ohne `_scope`**, genau wie die `/api/v1/*`-Routen: kein Contao-Frontend-Bootstrap,
keine Firewall, kein Seitencache-Umweg. Das geht, weil der Snapshot bereits alle Bilder-URLs
und Texte fertig aufgelöst enthält – zum Ausliefern wird nur die eine Tabellenzeile gelesen.
Contaos Catch-all-Routing greift erst danach, das belegen die bestehenden `/api/v1/*`- und
`/auth0/*`-Routen.

`src/Controller/GamedayController.php` gibt ein **eigenständiges Twig-Dokument** zurück:

- `/gameday/<alias>` → diese Ausgabe aus dem Snapshot
- `/gameday` → neueste veröffentlichte Ausgabe
- unbekannter Alias oder nicht veröffentlicht → `NotFoundHttpException`
- `setPublic()` + `setMaxAge(0)` + ETag über `generatedAt` – Caches fragen jedes Mal nach und
  bekommen 304, solange nicht neu generiert wurde
- Weil keine Contao-Seite dahintersteht, setzt das Template **selbst** `<title>`,
  `description`, `canonical` und die Open-Graph-/Twitter-Tags (Bild = Cover der Ausgabe).
  Das ist für ein Magazin, das über Social Media geteilt wird, der wichtigste Punkt an
  diesem Schritt.

**Blätter-Animation:** [`page-flip`](https://github.com/Nodlik/StPageFlip) (StPageFlip)
**auf `2.0.7` gepinnt**. MIT, TypeScript, **null Laufzeit-Abhängigkeiten**, 916 Sterne,
Repository und Homepage passen zum Maintainer. Einschränkung, die bewusst in Kauf genommen
wird: letzter Commit April 2021, 48 offene Issues. Wegen der fehlenden Abhängigkeiten ist das
Risiko überschaubar und die Datei notfalls vendorbar. Konfiguration: HTML-Modus
(`loadFromHTML`), `usePortrait: true` → Handy eine Seite, Desktop Doppelseite; dazu
Tastatursteuerung, Seitenzähler und Thumbnail-Übersicht.

### 7. Assets

- **CSS**: `assets/css/gameday.css` → `files/css/gameday.css`, eigene Config
  `assets/tailwind-gameday.config.cjs`. Vorbild ist das bestehende `links.css`-Bundle.
  Um das Auseinanderdriften zu vermeiden, das die `tailwind-links.config.cjs` schon zeigt,
  wird die Hauptconfig per Spread wiederverwendet:

  ```js
  module.exports = { ...require('./tailwind.config.cjs'), content: ['../templates/gameday/**/*.twig'] };
  ```

- **JS**: `assets/js/gameday.js` → `files/js/gameday.js` über eine dritte Vite-Config nach
  dem Muster von `vite-form.config.js`.
- Beides in `npm run build` in [assets/package.json](../assets/package.json) ergänzen. Der Build
  läuft in `.github/workflows/deploy.yml` und wird mitdeployt – neue Tailwind-Klassen in
  `templates/` sind also unproblematisch.
- Marken-Tokens stehen schon bereit: `steelgreen #046a38`, `steelpogreen #00994c`,
  `steelblue #009cde`, `steelwhite #eef0eb`, `font-headline` (GroteskBlack), `font-sans`
  (PP Formula). Die `@font-face`-Regeln aus `assets/css/fonts/formula.css` müssen ins
  Gameday-Bundle importiert werden.

## Wichtigste Dateien

**Neu**

```
contao/dca/tl_gameday_issue.php
contao/dca/tl_gameday_page.php
contao/languages/de/tl_gameday_issue.php
contao/languages/de/tl_gameday_page.php
src/Migration/GamedayMigration.php
src/Dca/GamedayDca.php                       (Label-, Options-, onsubmit-Callbacks; public: true)
src/Gameday/GamedayContext.php
src/Gameday/GamedayPageType.php              (Interface)
src/Gameday/GamedayPageTypeRegistry.php
src/Gameday/PageType/*.php                   (je Typ mit Datenlogik)
src/Gameday/GamedaySnapshotBuilder.php
src/Gameday/Opponent/OpponentRosterProvider.php + Holema/Hockeydata/Del-Implementierungen
src/Controller/Backend/GamedayAdminController.php (Screen, Vorschau, Generieren)
src/Controller/GamedayController.php         (öffentliche Route, eigenständiges Dokument)
contao/templates/gameday_edit.html.twig      (Backend-Screen, eigenständiges Dokument)
templates/gameday/viewer.html.twig           (Flipbook-Hülle)
templates/gameday/_page_frame.html.twig      (Design-Rahmen, einmalig)
templates/gameday/page/<14 Typen>.html.twig
assets/css/gameday.css · assets/tailwind-gameday.config.cjs
assets/js/gameday.js · assets/vite-gameday.config.js
```

**Geändert**

```
contao/config/config.php      BE_MOD-Eintrag + TL_MODELS
config/routes.yml             gameday_latest / gameday_issue (öffentlich, ohne _scope)
                              backend_gameday_edit / _vorschau / _generate (_scope: backend)
config/services.yml           GamedayDca public, Tag app.gameday_page_type
assets/package.json           gameday-CSS/JS in "build"
AGENTS.md                     neuer Abschnitt "Spieltagsmagazin"
```

**Wiederverwenden statt neu schreiben**: Abfragen aus `RosterModule`, `ScorerModule`,
`StandingsModule`, `ScheduleModule`; `Standings::findByIdAndRound()` /
`Standings::parseLogo()`; `src/Api/GameSerializer.php` (löst die bekannte
`gamedate`-Zeitzonen-Unsauberkeit schon auf); `src/Api/ImageUrlBuilder.php` für UUID → URL;
`AbstractFooterElementController::parseLinks()` als Vorlage fürs MCW-Parsen.

## Reihenfolge

1. **Datenmodell + Backend-Modul** – Migration, beide DCAs, Labels, BE_MOD. Ergebnis:
   Ausgaben und Seiten lassen sich anlegen und sortieren.
2. **Design-Grundlage** – Canvas, `_page_frame`, CSS/JS-Bundles, Viewer-Hülle ohne Animation.
3. **Seitentypen** – Registry + die 14 Templates, zunächst alle mit manuellen Feldern.
4. **Liga-Daten** – Resolver für `standings`, `roster`, `topscorer`, `season_results`,
   `head_to_head`, `schedule`; danach der Gegner-Provider.
5. **Generieren** – Backend-Screen, Vorschau, `GamedaySnapshotBuilder`.
6. **Frontend** – öffentliche Route, Meta-/OG-Tags, Blätter-Animation, Thumbnail-Übersicht,
   Tastatur.
7. **AGENTS.md** ergänzen.

Nach Schritt 3 ist das Magazin bereits vollständig benutzbar (mit manuellen Inhalten);
Schritt 4 nimmt der Redaktion dann das Abtippen ab.

## Grenzen und Risiken (vorab geklärt)

- **Kompletter Liga-Spielplan ist lokal nicht vorhanden.** Holema und Hockeydata importieren
  ausschließlich Steelers-Spiele (`refreshGames` filtert auf `TEAM_ID`). Die Adler-Seite 19
  listet alle Partien des Spieltags – das geht hier nur über manuelle Zeilen oder eine
  Erweiterung der Importer. Der Typ `schedule` bekommt deshalb beides: automatische
  Steelers-Spiele in einem Zeitraum **und** manuelle Zeilen.
- **Bilanz „seit 1994“ ist nicht herleitbar.** `tl_tilastot_client_games` enthält nur die
  importierten Runden. Der Resolver füllt vor, was er findet; die vier Zahlen bleiben
  überschreibbar.
- **DEL-Endpunkt für fremde Teams ist unbestätigt** (siehe Tabelle oben). Falls er nicht
  existiert, bleibt für die DEL der manuelle Weg – die Zeilen sind ohnehin editierbar.
- **Keine Fotos der Gegnerspieler** aus der API.
- **Folge der Entkopplung vom Seitenbaum**: Das Magazin taucht nicht in Contaos Navigation,
  Suche und Sitemap auf. Verlinkt wird es von Hand (Startseite, Spielplan, Social Media);
  Titel, Beschreibung und Vorschaubild kommen aus dem Template statt aus den SEO-Feldern
  einer Seite. Das ist gewollt – hier nur festgehalten, damit es niemanden überrascht.
- **StPageFlip wird nicht mehr gepflegt** (letzter Commit 2021). Bewusste Entscheidung;
  Version pinnen, Abhängigkeit ist null, notfalls vendorn.
- **Korrektur zu AGENTS.md**: Dort steht „Tailwind CSS 4.3“. Installiert ist **Tailwind 3.2.4**
  mit klassischer `content`-Array-Config. Wird mit dem AGENTS.md-Update mitkorrigiert.
- Neue Bildgrößen gehören **nicht** in `config/config.yml` – die Datei ist ein Deployer
  `shared_file` und wird beim Deploy nicht überschrieben. Größen deshalb inline über
  `picture_config()` bzw. `ImageUrlBuilder`, wie im Projekt üblich.

## Verifikation

Es gibt keine PHP-Testsuite für Contao-Teile; geprüft wird lokal im Docker und mit gezielten
Unit-Tests dort, wo reine Logik vorliegt.

1. **Migration**
   ```
   docker compose exec -u www-data web php vendor/bin/contao-console contao:migrate --migrations-only
   ```
   Danach prüfen, dass `tl_gameday_issue` und `tl_gameday_page` existieren
   (`docker compose exec web mariadb …`). `contao:migrate` **nicht** ohne
   `--migrations-only` laufen lassen.

2. **Backend** – Inhalte → Spieltagsmagazin: Ausgabe anlegen, Spiel zuordnen, Seiten aller
   14 Typen anlegen, per Drag & Drop sortieren, einzelne Seiten ausblenden. Prüfen, dass die
   Subpalette beim Typwechsel umschaltet und die MCW-Zeilen speichern.

3. **Gegnerdaten** – auf einer `roster`-Seite „Kader vom Liga-Import holen“ setzen und
   speichern: Zeilen müssen gefüllt sein, die Checkbox wieder leer, eine Bestätigungsmeldung
   erscheinen. Danach eine Zeile von Hand ändern und erneut speichern – die Änderung muss
   bleiben.

4. **Vorschau** – `/contao/spieltagsmagazin/<id>` aufrufen: iframe zeigt alle Seiten im
   720 × 1280-Canvas. Jede Seite gegen die entsprechende Adler-Seite gegenprüfen.

5. **Generieren** – Knopf drücken, dann in der DB `snapshot`, `generatedAt`, `published`
   kontrollieren. Eine Seite im Backend ändern, **ohne** neu zu generieren die öffentliche
   URL aufrufen: Der alte Stand muss stehen bleiben. Danach neu generieren → gleiche URL,
   neuer Inhalt.

6. **Frontend** – `/gameday/<alias>` im Browser: Blättern per Wischen, Klick, Pfeiltasten;
   Doppelseite am Desktop, Einzelseite am Handy; Thumbnail-Übersicht; Links auf Werbeseiten
   funktionieren. Mit `resize_window` auf 375 × 812 und Desktop testen. `/gameday` muss die
   neueste Ausgabe zeigen, ein unbekannter Alias einen 404. Außerdem prüfen, dass die Route
   nicht von Contaos Catch-all geschluckt wird und dass `<title>` und die OG-Tags gesetzt
   sind (Quelltext bzw. Sharing-Debugger).

7. **Assets** – `cd assets && npm run build`, danach prüfen, dass `files/css/gameday.css` und
   `files/js/gameday.js` entstehen und `files/css/steelers.css` unverändert gebaut wird.

8. **Unit-Tests** für die reine Logik unter `tests/Gameday/`: Snapshot-Aufbau,
   Bilanz-Berechnung aus Spielen, Normalisierung der Gegner-API-Antworten (gegen
   `MockHttpClient`, kein Netzzugriff) – nach dem Muster von
   `tests/EventListener/CleverReachFormListenerTest.php`.
