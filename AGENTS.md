# Steelers.de – AI Agent Instructions

Custom Contao 5.7 CMS application for the **Bietigheim Steelers** ice hockey team website.

## Stack

| Layer          | Technology                               |
| -------------- | ---------------------------------------- |
| CMS            | Contao 5.7 (Symfony-based)               |
| PHP            | 8.4                                      |
| Namespace      | `App\` → `src/`                          |
| Frontend build | Vite 3 + Tailwind CSS 3.2 (in `assets/`) |
| Vue            | 3.2                                      |
| Deployment     | Deployer (`deploy.php`)                  |

## Build Commands

**Frontend** – run from `assets/`:

```bash
npm run build          # Full production build (CSS + JS)
npm run css-build      # Tailwind CSS only
npm run js-build       # Vite JS only (main + form configs)
npm run css-dev        # Watch CSS
npm run js-dev         # Watch JS
```

**Backend** – run from project root:

```bash
composer install
vendor/bin/contao-setup   # Run after composer install/update
```

## Project Structure

```
src/
  Controller/          # Symfony controllers (season tickets, seats API, content elements, frontend modules)
  Cron/                # Scheduled cron jobs
  Dca/                 # Data Container Array classes (Contao backend config)
  EventListener/       # Contao hook listeners (tagged contao.hook in services.yml)
  Migration/           # Database migrations
  Model/               # Contao models (Games, Players, Seats, SeasonTicket, …)
  Page/                # Custom page type controllers
  Twig/                # AppExtension with custom Twig filters/functions
  Utils/               # External API adapters (DEL, Hockeydata, Holema, Tilastot)

assets/                # Frontend source (JS, CSS, Vue components)
  js/main.js           # Main JS entrypoint → files/js/index.js
  css/                 # Tailwind source
  vite.config.js       # Main Vite config
  vite-form.config.js  # Separate form/Vueform build config
  tailwind.config.cjs  # Custom brand colors/fonts

contao/
  dca/                 # DCA overrides (table configuration)
  languages/           # Translation files
  templates/           # Contao legacy templates
  config/              # Contao-specific config

config/
  services.yml         # Service definitions, tags, public Utils
  config.yml           # Contao image sizes, backend badge
  routes.yml

files/
  css/steelers.css     # Compiled CSS output
  js/index.js          # Compiled JS output

templates/             # Twig template overrides
  steelers/            # template overrides for steelers theme
  business/            # template overrides for business theme

deploy.php             # Deployer deployment recipe
```

## Key Conventions

- **Service tags**: Frontend modules → `contao.frontend_module`; hook listeners → `contao.hook` (see `config/services.yml`)
- **Utils are public services**: API adapters in `src/Utils/` are declared `public: true` so Contao can resolve them outside the DI container
- **Frontend build output** lands in `files/css/` and `files/js/`, not in `assets/` — do not edit compiled files
- **Tailwind brand tokens**: `steelgreen` (#046a38 nav), `steelpogreen` (#00994c), `steelblue` (#009cde) — use these instead of generic colors
- **Vueform** is configured in `assets/vueform.config.js` and built with the separate form config
- **No automated PHP test suite** — `tests/` only contains Twig template tests; test logic manually via the dev site
- **Shared deployment files** (`config/config.yml`, `files/steelers/`) persist across releases and are never overwritten by Deployer

## Deployment

Deployment happens ONLY in github actions. Never from the local development system!
In deployment npm build happens in the action, and results get deployed.

```bash
dep deploy prod    # Deploy to steelers.de (keeps 5 releases)
dep deploy dev     # Deploy to dev.steelers.de (keeps 3 releases)
```

Only these paths are uploaded per release: `config/`, `contao/`, `files/steelers/`, `files/gameday/`, `files/js/`, `files/css/`, `templates/`, `src/`, `composer.json/lock`.  
OPcache is cleared automatically via Cachetool after each deployment.

## External Integrations

- `ApiDEL.php` – Importer for League Data (Scores and statistics) from DEL (German ice hockey league)
- `ApiHockeydata.php` – Importer for League Data (Scores and statistics) from Oberliga (third German ice hockey league)
- `ApiHolema.php` – Importer for League Data (Scores and statistics) from DEL2 (second German ice hockey league)
- `TilastotApi.php` – Player statistics
- `Mixpanel` – Analytics (triggered in `GeneratePageListener`)

## Environment

- all prompts and the agents run on a local development system. there is no access to the database or log files on this machine.
- node is not available on the production machine

## Theming

### Contao Twig Template Structure (short)

- Base folder: `/templates`
- Structure maps to context:
  - e.g. `/templates/content_element/text.html.twig`
- Naming defines binding:
  - `<type>/<element>.html.twig`

#### Variants

- Stored in subfolder:
  - `/templates/content_element/text/highlight.html.twig`
- Folder = base element, file = variant name
- Selectable in backend

#### Themes

- Theme override:
  - `/templates/<theme>/content_element/text.html.twig`
- Same structure as global

#### Resolution

1. Theme template
2. Global template
3. Core fallback

## Contao Content Elements (short)

### Text

- text, headline, list, table, html, code, description_list

### Link

- hyperlink, toplink

### File

- download, downloads

### Media

- image, gallery, video_audio, vimeo, youtube

### Misc (nested)

- accordion, element_group, content_slider

### Include

- article, content_element, form, module, comments, custom_template, article_teaser

### Legacy

- wrapper_start, wrapper_stop, separator

## Notes

- Each element maps to: `/templates/content_element/<name>.html.twig`
- Variants: `/templates/content_element/<name>/<variant>.html.twig`

## Contao Navigation Modules (short)

### Modules

- navigation → hierarchical menu from page tree
- custom_navigation → manual page selection (no hierarchy)
- breadcrumb → current page path
- quick_navigation → dropdown to jump to pages (tree-based)
- quick_link → dropdown with manual page selection
- book_navigation → prev / next / up navigation

---

## Key Fields (common patterns)

### navigation

- start level
- stop level
- hard limit
- reference page
- show hidden / protected
- navigation template
- module template (`mod_navigation`)

### custom_navigation

- selected pages
- show protected
- navigation template
- module template (`mod_customnav`)

### breadcrumb

- show hidden
- module template (`mod_breadcrumb`)

### quick_navigation

- label
- start/stop level
- hard limit
- reference page
- module template (`mod_quicknav`)

### quick_link

- selected pages
- label
- module template (`mod_quicklink`)

### book_navigation

- reference page
- show hidden / protected
- module template (`mod_booknav`)

---

## Template Structure

`/templates/<theme>/mod_<module>.html.twig`

## Navigation Templates (Important)

Contao navigation rendering is split into 2 templates and both must stay CMS-driven:

1. Wrapper template: `/templates/<theme>/mod_navigation.html.twig`

- Responsibility: outer `<nav>`, skip links, wrapper classes/attributes, placement of `{{ items|raw }}`.
- Data comes from Contao module context (`class`, `cssID`, `style`, `request`, `skipId`, `skipNavigation`, `ariaLabel`, `items`).
- Do not hardcode navigation URLs in wrapper chrome. If a logo/home link is needed, resolve it dynamically (e.g. insert tags or module data).

2. Item template: `/templates/<theme>/nav_default.html.twig`

- Responsibility: recursive list markup for each page item.
- Use Contao item fields exactly (`item.href`, `item.link`, `item.class`, `item.isActive`, `item.subitems`, `item.target`, `item.rel`, `item.accesskey`).
- Keep recursive output via `{{ item.subitems|default|raw }}` so submenu trees render correctly.

Reference behavior in Contao core:

- `contao/core-bundle/contao/templates/twig/mod_navigation.html.twig`
- `contao/core-bundle/contao/templates/twig/nav_default.html.twig`

## Business Footer (business.steelers.de)

The footer is fully CMS-driven. Only the `<footer>` chrome (background, decorative shapes,
grid-reveal attributes, `.container`) and the logo live in `templates/fe_page_business.html.twig`.

Content flow: hidden resource page → article (template `mod_article_business_footer`) →
content elements → rendered into the layout footer section via `{{insert_article::<alias>}}`
inside an HTML module.

Element structure inside the article:

```
footer_cta                                  # row 1: headline, text, buttons
element_group  (variant footer_main)        # row 2 wrapper, renders dividers between children
├── footer_about                            # logo (hardcoded), text, optional form
└── element_group (variant footer_columns)  # right-hand grid
    ├── footer_linklist                     # one link column (repeatable)
    └── footer_contact                      # address / mail / phone column
footer_bottom                               # row 3: copyright, legal links, social icons
```

- Controllers: `src/Controller/ContentElement/Footer*Controller.php`, all extending
  `AbstractFooterElementController` (MCW row parsing + insert-tag/URL resolution).
- Templates live in `templates/content_element/`, **not** in `templates/business/`. A template
  under a theme folder only resolves when a theme context is active — the backend renders
  content elements without one and throws _"Could neither find template … nor the legacy
  fallback template …"_. Theme folders are only safe for templates that are never rendered
  in the backend.
- Fields and palettes: `contao/dca/tl_content.php`, labels in `contao/languages/de/tl_content.php`
  (element category `business_footer`).
- Repeatable lists use `multiColumnWizard`; the URL columns support the Contao page picker.
- The theme's `<symbol>` sprite is not shipped — icons are inlined via
  `templates/business/icon.html.twig` (`{% include ... with {icon: 'facebook'} only %}`).
- Newsletter form templates: `form_wrapper_business_newsletter`, `form_text_business_newsletter`,
  `form_submit_business_newsletter`. Do not reuse the theme's `footer-newsletter-form` id —
  `files/business/js/main.js` would intercept the Contao submit.
- `files/business/css/style.css` is the theme's precompiled Tailwind build and is **not** rebuilt
  by `npm run build`. Only use classes that already exist in that file.

## Weitere Business-Theme-Elemente

Alle drei stammen aus `services.html` des SecureVest-Themes.

**Logo-Slider** (Frontend-Modul `partner_slider_module`)

- `src/Controller/FrontendModule/PartnerSliderModule.php`, Template
  `templates/business/frontend_module/partner_slider_module.html.twig`.
- Zeigt nur Partner mit hinterlegtem Logo. Die Laufanimation kommt aus
  `files/business/js/main.js` (Klasse `.marquee-slider`): das Skript dupliziert den Inhalt
  genau **einmal** und springt bei halber Scrollbreite zurück. Ist ein Durchlauf schmaler
  als der Viewport, entsteht eine Lücke – deshalb wiederholt der Controller die Logo-Liste
  bis `MIN_ITEMS` (12) erreicht ist.
- Palette/Felder: `contao/dca/tl_module.php`, Labels in `contao/languages/de/modules.php`.

**FAQ** (Contao-FAQ-Bundle)

- Kein eigenes Modul: das Kernmodul „FAQ-Seite“ (`faqpage`) bekommt unter
  _Template_ `mod_faqpage_business` zugewiesen → `templates/mod_faqpage_business.html.twig`.
- Die Modul-Überschrift bildet den Abschnittstitel. Sind mehrere FAQ-Kategorien gewählt,
  wird deren `headline` als Zwischentitel ausgegeben.

**Preisliste** (Inhaltselement `business_pricing`, Kategorie `business_elements`)

- `src/Controller/ContentElement/BusinessPricingController.php`, Template
  `templates/content_element/business_pricing.html.twig` (global, **nicht** im Theme-Ordner –
  siehe Hinweis bei den Footer-Elementen).
- Bewusst ohne den Monatlich/Jährlich-Umschalter des Themes; der Zeitraum ist je Paket ein
  freies Textfeld. Pakete werden per `multiColumnWizard` gepflegt (`pricingPlans`),
  Leistungen zeilenweise im Textarea `features`.
- Bringt keinen eigenen `<section>`/`.container`-Rahmen mit – den liefert das Artikel-Template
  (`mod_article_business_container`).

**Werbe-Rechner** (Inhaltselement `business_ad_calculator`, Vorlage `business.png` im Repo-Root, kein Theme-HTML)

- `src/Controller/ContentElement/BusinessAdCalculatorController.php`, Template
  `templates/content_element/business_ad_calculator.html.twig` (global).
- Rahmen: ohne eigenen `<section>`/`.container` (Artikel mit Container-Template).
- Konfiguration als **JSON in einer einzigen Spalte** (`tl_content.adcalcConfig`, Code-Editor, `save_callback` validiert und formatiert). Aufbau siehe `BusinessAdCalculatorController::EXAMPLE_CONFIG` (zugleich Vorbelegung des Felds): `audience`, `mailTo`, `button`, `note`, `products[]` (je `loops`, `spots`, `durations`), `media`, `steps`, `info`. Neue Optionen = JSON-Schlüssel im Controller lesen, keine DB-Änderung.
- Rechnung im Browser (Inline-`<script>` im Template, deploy-sicher):
  `(Preis Spotpaket + Aufschlag Schleife) × Spieltage × (1 − Rabatt %)`;
  Sichtkontakte = Spieltage × Zuschauerschnitt × Einblendungen je Spiel.
- „Jetzt anfragen“ ist ein `mailto:` mit der Auswahl in Betreff/Text.
- Das Theme-CSS kennt Raster/Auswahlkarten nicht (`col-span-*`, `space-y-5/6`, `self-start`
  fehlen im Build) – diese Stellen stehen im scoped `<style>` des Templates (Präfix `adcalc-`).
- Schritt „Schleife“ entfällt, wenn für den Tab keine Schleifen gepflegt sind.

**Zeitstrahl** (Inhaltselement `business_timeline`, aus `about-us.html`)

- `src/Controller/ContentElement/BusinessTimelineController.php`, Template
  `templates/content_element/business_timeline.html.twig`.
- Das Theme-Markup ist auf **genau vier Eintraege pro Block** ausgelegt: Desktop vier Spalten
  mit waagerechter Linie, mobil zwei Spalten mit senkrechter Linie. Der Controller zerlegt die
  Eintraege deshalb in Vierergruppen; jede Gruppe ist ein eigener `[data-journey-section]`-Block
  mit eigener Linie (`animation.js` verarbeitet beliebig viele davon).
- Position innerhalb der Gruppe steuert die Varianten: gerader Index → Karte unter der Linie
  (`md:mt-32`, Pfeil oben), ungerader Index → Karte darueber (`md:-mt-8`, Pfeil unten).
  Die mobile Zeile (Index 0/1 vs. 2/3) steuert `pt-0`/`pt-10` und `top-14`/`top-23.5`.
- Kein eigener `<section>`/`.container` – gehoert in einen Container-Artikel.

**Team** (Inhaltselement `business_team`, aus `about-us.html`)

- `src/Controller/ContentElement/BusinessTeamController.php`, Template
  `templates/content_element/business_team.html.twig`.
- **Bringt als einziges Business-Inhaltselement seinen eigenen `<section>` mit**, weil der
  dunkle Hintergrund (`bg-secondary`) ueber die volle Breite laufen muss. Gehoert deshalb in
  einen Artikel **ohne** Container-Template.
- Zeilen ohne Foto werden uebersprungen: die Karte baut ueber `aspect-410/520` auf dem Bild auf
  und haette sonst keine Hoehe.
- Social-Links sind feste Spalten (Facebook, Instagram, X, LinkedIn) – das Theme liefert nur
  fuer diese vier ein Symbol.

Die kleine Ueberschrift ueber der H2 nutzen alle drei Elemente ueber das gemeinsame Feld
`businessLabel`.

Neue Icons (`question_mark`, `check_badge`, `team_facebook`, `team_instagram`, `team_twitter`,
`team_linkedin`) liegen in `templates/business/icon.html.twig`.

### Theme-Markup nicht anfassen

CSS und HTML des SecureVest-Themes sind aufeinander abgestimmt und `files/business/css/style.css`
ist ein fertiger Tailwind-Build. Beim Uebernehmen eines Theme-Abschnitts die Klassen und die
Verschachtelung **unveraendert** aus der HTML-Datei kopieren – auch scheinbar redundante Klassen.
Zum Pruefen alle `class`-Attribute des gerenderten Abschnitts mit denen der Theme-Datei
vergleichen (Whitespace normalisiert).

## Formular-Bestätigungsseite

Alle Formulare teilen sich **eine** Bestätigungsseite; der Bestätigungstext kommt aus dem
Formular selbst (`tl_form.confirmation`). Für ein neues Formular müssen also weder eine Seite
noch ein Artikel angelegt werden.

Einrichtung (einmalig): eine ganz normale Seite anlegen (z. B. `/danke`), darin einen Artikel
und an der gewünschten Stelle das Frontend-Modul **„Formular-Bestätigung“** einbinden.
Drumherum ist der Artikel frei gestaltbar. Pro Formular: _Weiterleitungsseite_ auf diese Seite
setzen und den Bestätigungstext füllen. Ein eigener Seitentyp ist nicht nötig.

Ablauf:

1. `App\Controller\FrontendModule\FormConfirmationModule` (Modultyp
   `form_confirmation_module`) liest den Formular-Alias aus `auto_item`, lädt das Formular
   (unbekannter Alias → 404) und gibt den Text aus. Ohne Alias bleibt das Modul stumm, der
   übrige Artikel wird trotzdem ausgegeben. Das Modul setzt `noindex,nofollow` und
   `private, no-store` – letzteres wandert über die Fragment-Cache-Merge-Logik in die
   Seitenantwort.
2. `App\EventListener\FormConfirmationRedirectListener` (kernel.response) hängt an die
   Weiterleitung nach dem Absenden den Alias an: `/danke` → `/danke/mein-formular`. Der
   Eingriff passiert bewusst erst an der fertigen Weiterleitung und **nicht** im
   `processFormData`-Hook, damit Notification Center und Leads unberührt bleiben.
3. Den bereits mit den übermittelten Werten befüllten Text legt Contao vor der Weiterleitung
   in der Flash-Bag ab (`Contao\Form::SESSION_CONFIRMATION_KEY`). Beim Reload oder Direktaufruf
   ist er weg – dann wird `confirmation` ohne Formulardaten ausgegeben und übrig gebliebene
   `##token##`-Platzhalter werden entfernt.

**Erkennung der Bestätigungsseite:** Der Listener hängt den Alias nur an, wenn die Zielseite
das Modul tatsächlich ausgibt – geprüft werden die Layout-Module der Seite und die
Inhaltselemente ihrer veröffentlichten Artikel (verschachtelte Elemente, z. B. in einer
Elementgruppe, werden auf ihren Artikel zurückgeführt). Dadurch bleiben die Weiterleitungen
aller Formulare unverändert, die noch auf eine eigene Dankeseite zeigen: ein zusätzlicher
Pfadteil würde dort zu einem 404 führen (unbenutzter Routen-Parameter). Nicht erkannt wird
das Modul, wenn es nur über `{{insert_module::…}}` eingebunden ist – dann bleibt der Alias weg
und die Seite zeigt den Text nicht mehr an.

- Template: `templates/frontend_module/form_confirmation_module.html.twig`, Theme-Override
  `templates/business/frontend_module/form_confirmation_module.html.twig`. Markup und Klassen
  entsprechen dem Textelement in der Variante `small`. Variablen: `message` (HTML), `form`.
- Palette: `contao/dca/tl_module.php`, Label in `contao/languages/de/modules.php`.

## Sponsor-Events (ein Formular für mehrere Events)

Ein Sponsor-Event (`tl_sponsors_event`, Backend-Modul _Sponsor Events_) verweist auf ein
Contao-Formular und bekommt beim Speichern einen Zugriffslink
`…/<seite>?token=<access_token>`. Mehrere Events dürfen dasselbe Formular **und** dieselbe
Notification-Center-Nachricht nutzen; die eventspezifischen Texte stehen deshalb am Event:

| Feld                  | Wofür                                          |
| --------------------- | ---------------------------------------------- |
| `confirmationText`    | Text der Bestätigungsseite (TinyMCE)           |
| `notificationSubject` | Betreff der E-Mail-Benachrichtigung            |
| `notificationText`    | Text der E-Mail-Benachrichtigung (nur Rohtext) |

Welches Event gemeint ist, steht ausschließlich im URL-Parameter `token`. Contao-Formulare
senden per POST an die aktuelle URL, der Parameter ist beim Absenden also noch vorhanden –
`App\Sponsors\SponsorsEventResolver` liest ihn (nur veröffentlichte Events) und wird von
beiden Ersetzungswegen genutzt.

**Bereiche (Sponsoren / Kids-Club)** – Kids-Club-Events laufen über dieselbe Tabelle,
dasselbe Modul und dieselben Tokens/Insert-Tags (`sponsor_event_*`); das Backend-Modul heißt
_Sponsoren & Kids-Club Events_. Einziger Unterschied ist `tl_sponsors_event.area`
(`sponsors`/`kidsclub`): Es bestimmt den Kalender (`SponsorsEventDca::CALENDARS`) und damit
über dessen `jumpTo` die Zielseite des Zugriffslinks.

Einrichtung Kids-Club:

1. `contao:migrate --migrations-only` (`SponsorsEventAreaMigration` legt `area` an).
2. Contao-Formular mit dem Namen des Kindes anlegen. Die Mitgliedschaft im Kids-Club wird
   **nicht** geprüft, Eltern- und Geburtsdaten liegen aus der Kids-Club-Anmeldung vor.
   Kein Feldname darf `begleitperson` enthalten, dann zählt jede Anmeldung einen Platz.
3. Seite mit dem Modul _Sponsor-Event Formular_ anlegen.
4. Ein Event mit Bereich _Kids-Club_ speichern (legt den Kalender _Kids-Club Events_ an),
   im Kalender die Seite als Weiterleitungsseite eintragen und den Zugriffslink neu laden.

**Bestätigungsseite** – nutzt unverändert die dynamische Bestätigungsseite (siehe oben).
`App\InsertTag\SponsorsEventInsertTag` stellt Insert-Tags bereit, die in
_Formular → Bestätigungstext_ (`tl_form.confirmation`) eingesetzt werden:

- `{{sponsor_event_confirmation}}` – der Text aus dem Event (HTML)
- `{{sponsor_event_title}}`, `{{sponsor_event_date}}`, `{{sponsor_event_time}}`

Contao ersetzt sie beim Absenden und legt das Ergebnis wie gewohnt in der Flash-Bag ab;
`FormConfirmationModule` und `FormConfirmationRedirectListener` bleiben unberührt. Weil Contao
erst die `##Formular-Tokens##` und danach die Insert-Tags auflöst, kann der Event-Text selbst
**keine** `##Formularfelder##` enthalten – die gehören in den Bestätigungstext des Formulars
drumherum. Ohne gültiges Token (Reload, Direktaufruf) liefern die Tags einen Leerstring.

**E-Mail-Benachrichtigung** – `App\EventListener\SponsorsEventNotificationTokenListener`
hängt beim `CreateParcelEvent` Tokens an das Parcel (also vor dem Versand und auch bei
asynchroner Zustellung serialisiert). In der Notification-Center-Nachricht stehen nur die
Platzhalter:

- Betreff: `##sponsor_event_subject##`
- Textmail: `##sponsor_event_text##`
- HTML-Mail: `##sponsor_event_text_html##` (Sonderzeichen maskiert, Zeilenumbrüche als `<br>`)
- zusätzlich `##sponsor_event_title##`, `##sponsor_event_date##`, `##sponsor_event_time##`

Die Tokens werden nur gesetzt, wenn `tl_sponsors_event.form_id` zum abgeschickten Formular
passt (`FormConfigStamp`) – ein zufälliger `token`-Parameter beeinflusst so keine anderen
Formulare. Beschreibungen für die Vorschlagsliste liegen in
`contao/languages/de/nc_tokens.php`.

Die drei Spalten legt `App\Migration\SponsorsEventTextsMigration` an, damit sie sich mit
`contao:migrate --migrations-only` ausrollen lassen – der Schema-Abgleich ist auf diesem
Datenbestand nicht benutzbar (siehe _Lokale Docker-Umgebung_).

**Teilnehmerbegrenzung (optional)** – die Checkbox `limitParticipants` schaltet eine
Subpalette frei:

| Feld                   | Wofür                                                 |
| ---------------------- | ----------------------------------------------------- |
| `maxParticipants`      | Anzahl der Plätze (`minval` 1)                        |
| `participantCount`     | belegte Plätze, im Backend korrigierbar               |
| `showParticipantCount` | „5 von 40 Plätzen belegt“ über dem Formular anzeigen  |
| `bookedOutText`        | Hinweis statt des Formulars; leer → Fallback im Modul |

`App\EventListener\SponsorsEventParticipantListener` (`processFormData`) zählt
`participantCount` bei jeder Anmeldung atomar hoch (`SET participantCount =
participantCount + ?`). **Gezählt werden Personen**: die Anmeldung selbst belegt einen
Platz, eine ausgefüllte Begleitperson einen zweiten. Gezählt wird unabhängig von
`limitParticipants`, damit der Stand stimmt, wenn die Begrenzung später eingeschaltet
wird. Der Zähler liegt bewusst am Event und nicht in den Leads: mehrere Events teilen
sich ein Formular, und `tl_lead` hat keine belastbare Event-Zuordnung (das versteckte
Feld `sponsor_event_title` ist nur ein per JS gefüllter Titel-String).

Als Begleitperson zählt ein gefülltes Formularfeld, dessen Name `begleitperson` enthält
(Marker-Konvention wie `-singleuse-` im `SingleUseSelectFormListener`; ohne Trennzeichen,
weil das Formular sowohl `vorname_begleitperson` als auch `email-begleitperson` benutzt).
Berücksichtigt werden nur `tl_form_field`-Typen aus `COMPANION_FIELD_TYPES`
(`text`, `textarea`): **„Anrede Begleitperson“ ist ein Select ohne Leeroption** und
liefert auch ohne Begleitung immer `herr` – als Auswahlfeld würde es bei jeder Anmeldung
eine Begleitperson vortäuschen.

Ist `participantCount >= maxParticipants`, rendert `SponsorsEventFormModule` das Formular
**gar nicht erst**. Damit wird auch eine gleichzeitig abgeschickte Anmeldung nicht mehr
verarbeitet – der Absender sieht dann den Ausgebucht-Hinweis statt einer Bestätigung.
Die Formularseite antwortet ohnehin mit `no-cache, no-store, private`, der Stand ist
also immer live.

Beim **letzten freien Platz** kann dadurch um eins überbucht werden: bei 39/40 ist das
Formular noch sichtbar, und eine Anmeldung mit Begleitperson landet bei 41/40. Wer das
verhindern will, müsste die Begleitperson-Felder in einem `validateFormField`-Hook
ablehnen, solange weniger als zwei Plätze frei sind.

Die Spalten legt `App\Migration\SponsorsEventParticipantsMigration` an. Die Listenansicht
zeigt bei begrenzten Events den Stand hinter dem Titel (`SponsorsEventDca::formatListLabel`).
Das Template nutzt nur Klassen, die in `sponsors_event_form.html.twig` schon vorkommen –
so ist kein Tailwind-Rebuild nötig.

**Datum ist optional** – für Events, deren Termin erst kurzfristig feststeht, darf
`startDate` leer bleiben. Was daran hängt:

- Das Formular-Template gibt dann „Termin wird noch bekanntgegeben“ aus. Der Guard um
  `format_date` ist Pflicht: Twig setzt einen leeren Wert auf „jetzt“, ohne `{% if %}`
  stünde dort das heutige Datum.
- Der gespiegelte Kalendereintrag bekommt `startDate`, `endDate`, `startTime` und
  `endTime` als `NULL`. Contao sucht Termine über `startTime BETWEEN …`, der Eintrag
  taucht deshalb in keiner Terminliste auf, bis das Datum nachgetragen wird.
- `SponsorsEventResolver::formatDate()` liefert einen Leerstring, `{{sponsor_event_date}}`
  und `##sponsor_event_date##` bleiben also leer. Texte, die „Am ‹Datum› um ‹Zeit› Uhr“
  schreiben, müssen das selbst abfangen – das betrifft `tl_form.confirmation` und die
  Event-Texte, nicht den Code.
- In der Backend-Liste steht „Termin offen“. Sortiert wird nach `startDate DESC`, und
  Contao behandelt den leeren Wert als `0` – undatierte Events stehen deshalb ganz unten.
  Der Datumsfilter findet sie nicht (Contao filtert mit `startDate=''`, das trifft kein
  `NULL`).

Fallstricke:

- `startTime` speichert Contao als Zeitstempel, nicht als `19:00`; formatiert wird über
  `SponsorsEventResolver::formatTime()`, damit Mail und Formularseite dasselbe anzeigen.
- `title` wird mit kodierten Entities gespeichert (`&#35;`), `notificationSubject`/
  `notificationText` dank `decodeEntities` nicht – deshalb dekodiert nur
  `SponsorsEventResolver::formatTitle()`.
- Das versteckte Formularfeld `sponsor_event_title`, das
  `templates/frontend_module/sponsors_event_form.html.twig` per JS füllt, ist durch
  `##sponsor_event_title##` überflüssig geworden, bleibt aber für bestehende
  Benachrichtigungen erhalten.

## Auktionen (Trikot- und Charityauktion)

Fans bieten über normale Contao-Formulare („Trikotauktion“, „Charityauktion“) mit
_Eingaben speichern_ → Zieltabelle **`steelers_auktion`**. Die Formularfelder heißen deshalb
exakt wie die Spalten (`player`, `gebot`, `vorname`, …). Die Tabelle hat trotz fehlendem
`tl_`-Präfix ein DCA (`contao/dca/steelers_auktion.php`) und ist im Backend unter
_Inhalte → Auktionsgebote_ sichtbar (nur ansehen, korrigieren, löschen – z. B. alte Gebote
vor einer neuen Auktion).

- **Gebot**: Spalte `DECIMAL(10,2)`, Formularfeld mit Eingabeprüfung **„Betrag“**
  (`rgxp = amount`, `App\EventListener\AmountFormFieldListener`, `validateFormField`).
  Erlaubt sind höchstens zwei Nachkommastellen mit Komma oder Punkt; weitergegeben
  (Datenbank, E-Mail, Hooks) wird immer mit Punkt. Tausenderpunkte werden abgelehnt.
  Mindest-/Höchstwert des Formularfelds prüft der Listener selbst, weil `FormText` sie bei
  allen Eingabeprüfungen außer `digit` verwirft. Das Feld wird als `type="text"` mit
  `inputmode="decimal"` gerendert (`templates/form_text.html.twig`) – `digit` ergäbe
  `type="number"` ohne `step`, das im Browser nur ganze Zahlen zulässt.
- **Höchstgebote**: Frontend-Modul `auction` (`App\Controller\FrontendModule\AuctionModule`,
  Template `templates/steelers/mod_auction.html5`). Im Modul wird das Auktionsformular
  gewählt; die Artikel kommen aus dessen Auswahlfeld `player`. Gebote werden über den
  Options-Wert zugeordnet und **nicht** nach Formular oder Zeitraum gefiltert – bleibt ein
  Gebot aus einer früheren Auktion mit gleichem Options-Wert stehen, zählt es mit.
- `tstamp` (Zeitpunkt des Gebots) füllt Contao beim Speichern automatisch; ältere Gebote
  haben `0`.
- `trikotsatz` ist für ein optionales **verstecktes Formularfeld** gleichen Namens gedacht
  (Feldtyp „Verstecktes Feld“, Wert z. B. der Name des Trikotsatzes). Formulare ohne das Feld
  speichern einen Leerstring. Wichtig: Contao schreibt **jedes** abgeschickte Feld in eine
  gleichnamige Spalte – ein Formularfeld ohne passende Spalte lässt das Speichern mit einem
  SQL-Fehler scheitern. Neue Felder also immer erst als Spalte (Migration + DCA) anlegen.
- `App\Migration\AuctionMigration` legt die Spalten an bzw. stellt sie um und setzt
  Gebotsfelder (`digit` → `amount`) sowie Module ohne Formular. Sie läuft erneut, falls ein Gebotsfeld wieder auf `digit` gesetzt wird.

## CleverReach-Anmeldungen (serverseitig, REST-API)

Newsletter-Formulare sind normale Contao-Formulare (eigenes Styling über die vorhandenen
`form_*`-Templates). Der Browser spricht nur mit steelers.de; die Anmeldung trägt
`App\EventListener\CleverReachFormListener` (`prepareFormData`) über die **CleverReach-REST-API**
ein. Der frühere Weg – POST auf die Flow-URL (`flow.cleverreach.com/fl/…/confirm`) – ist
abgelöst: CleverReach beantwortete ihn mit 302, verschickte aber keine Bestätigungsmail
(vermutlich Bot-Filter für Server-Anfragen), und die Antwort ließ keinen Rückschluss zu.

Geschaltet wird das über zwei Felder am Formular (Legende _CleverReach_):

| Feld                         | Wofür                                                                                |
| ---------------------------- | ------------------------------------------------------------------------------------ |
| `tl_form.cleverreachGroupId` | ID der Empfängerliste, in die eingetragen wird                                       |
| `tl_form.cleverreachFormId`  | ID des CleverReach-Formulars dieser Gruppe, über das die Double-Opt-In-Mail rausgeht |

Ist eines von beiden leer, tut der Listener nichts – ein weiteres Newsletter-Formular braucht
deshalb keinen Code, nur den Backend-Eintrag. Die Spalten legt `App\Migration\CleverReachFormMigration`
an; die alte Spalte `cleverreachUrl` wird nicht mehr gelesen und bleibt stehen.
Formular-IDs liefert `GET /v3/groups/{id}/forms`.

**API-Token** – als `cleverreach_api_token` in `config/parameters.yml` (steht nicht im Git, Vorlage:
`parameters.yml.example`). Der Parameter **muss vor dem Deploy auf dem Zielsystem stehen**, sonst
startet der Container nicht und die ganze Seite ist weg. Ein leerer Wert ist erlaubt; die
Newsletter-Formulare zeigen dann den Formularfehler.

**SDK** – `cleverreach/php-sdk` (v1.1, PSR-18). Es kennt nur Gruppen und Empfänger _lesen_; alle
Schreibaufrufe gehen deshalb über `CleverReachClient::request()`. Der Client ist in
`config/services.yml` verdrahtet: Symfonys `Psr18Client` mit 8 s Timeout je Anfrage und
`nyholm/psr7` als PSR-17-Fabrik.

**Ablauf**

1. `POST groups/{gruppe}/receivers` legt den Empfänger an – mit `registered`, aber **ohne
   `activated`**. Fehlen beide, aktiviert CleverReach sofort, und die Bestätigungsmail wäre
   wirkungslos.
2. `POST forms/{formular}/send/activate` mit `email` und `doidata` (IP, Seite ohne Query-String,
   User-Agent des Besuchers – der Nachweis für das Double-Opt-In) löst die Bestätigungsmail aus.
   Aktiv wird der Empfänger erst mit dem Klick darin.
3. Kennt die Gruppe die Adresse schon (400 mit „duplicate“/„already“/„exist“ im Text), wird nur
   Schritt 2 ausgeführt; lehnt CleverReach den dann ab (aktiver Empfänger), ist das **kein**
   Fehler – der Besucher soll nicht erfahren, ob die Adresse schon im Verteiler steht.

**Feldnamen** – `email` ist die Adresse, `tags` nimmt CleverReach-Tags auf, alle übrigen Felder
werden als `global_attributes` unter ihrem Feldnamen angelegt (`firstname`, `lastname`, …). Leere
Werte entfallen. Ein Attribut, das es in CleverReach nicht gibt, kann die Anmeldung scheitern
lassen – also nur Felder anlegen, die dort existieren. Die Einwilligungs-Checkbox heißt `tags` und
schickt `on`; dieser Wert wird nicht als Tag angelegt.

**Zusatzattribute per PUT** – Felder `attr-<name>-<id>` (z. B. `attr-lieblingsspieler-42`; `<name>`
nur zur Lesbarkeit, `<id>` ist die CleverReach-Attribut-ID) setzen nach dem Anlegen den Wert über
`PUT /v3/receivers/{email}/attributes/{id}` (Body `{"value": …}`). Sie gehen nicht in
`global_attributes`. Leere Werte entfallen. Scheitert ein Aufruf, steht eine Warnung im Log, die
Anmeldung läuft weiter. Bei bereits bekannten Empfängern (Duplikat) werden sie **nicht** gesetzt,
damit niemand über eine fremde Adresse Werte überschreiben kann.

**Warum `prepareFormData` und nicht `processFormData`** – scheitert die Übergabe, soll das
Formular einen Fehler anzeigen. `prepareFormData` läuft nach der Validierung, aber noch vor
Session, E-Mail-Versand, _Eingaben speichern_ und Weiterleitung, und Contao prüft direkt dahinter
`Form::hasErrors()` und bricht ab (`Form::processFormData()`, "see #6611"). Ein `Form::addError()`
im Listener wird damit zum echten Formularfehler: der Besucher bleibt mit seinen Eingaben auf dem
Formular stehen, es wird nichts gespeichert, keine Mail verschickt und nicht auf die
Bestätigungsseite weitergeleitet. In `processFormData` wäre das zu spät.

Die Meldung steht als `$GLOBALS['TL_LANG']['ERR']['cleverreach']` in
`contao/languages/de/default.php`. Ausgegeben wird sie vom Wrapper-Template über `errors`;
`form_wrapper.html.twig`, `form_wrapper_business_newsletter.html.twig` und
`form_wrapper_vip.html.twig` tun das, **`form_wrapper_season_tickets.html.twig` nicht** – dort
würde der Fehler stumm verschluckt.

Fallstricke:

- **`send/activate` ist als veraltet markiert** („use the new flow endpoints“), die REST-Spezifikation
  (`https://rest.cleverreach.com/v3/explorer/swagger.json`) enthält aber keinen Ersatz. Fällt der
  Endpunkt irgendwann weg, scheitert jede Anmeldung mit Formularfehler; im Log steht dann die
  Antwort von CleverReach.
- **Das SDK erwartet JSON-Objekt/-Array.** `send/activate` antwortet mit einem nackten Boolean;
  das SDK wirft dafür eine `CleverReachException` ohne Status und ohne `previous`. Der Listener
  wertet genau diese Kombination als Erfolg (Status < 400, siehe `call()`). Netzwerkfehler haben
  immer ein `previous`, HTTP-Fehler immer einen Status.
- Transportfehler (DNS, Verbindung, Timeout) werden einmal wiederholt (`ATTEMPTS`), HTTP-Antworten
  nie. Das Anlegen ist wiederholbar, weil ein Duplikat als bestehender Empfänger behandelt wird.
- Der Besucher sieht von CleverReach nichts. Der Listener protokolliert deshalb **jede** Übergabe
  (Gruppe, Formular) und jeden Fehler (Status, Meldung, die ersten 500 Zeichen der Antwort).
- Die Erkennung des Duplikats stützt sich auf den Fehlertext von CleverReach (`duplicate|already|exist`).
  Weicht der ab, landet ein bestehender Empfänger im Formularfehler – das Log zeigt dann den Wortlaut.
- CleverReach ist als Auftragsverarbeiter in der Datenschutzerklärung zu nennen.

`tests/EventListener/CleverReachFormListenerTest.php` prüft Anfragen, Anlegen ohne `activated`,
Duplikate, Fehlerfälle und Wiederholung gegen einen `MockHttpClient` (kein Netzzugriff). PHPUnit 13
verlangt PHP 8.4; mit einem älteren PHP lässt sich ein PHPUnit 12 mit dem Projekt-Autoloader als
`--bootstrap` nutzen.

## Lokale Docker-Umgebung

- Console-Befehle **immer als `www-data`** ausführen, sonst gehört `var/cache/prod` danach
  root und die Seite antwortet mit einem leeren HTTP 500 (ohne Log-Eintrag):
  `docker compose exec -u www-data web php vendor/bin/contao-console cache:clear`
- `contao:migrate` würde auf diesem Datenbestand viele Alt-Spalten entfernter Extensions
  löschen. Für neue DCA-Felder stattdessen gezielt das ausgeben lassen, was fehlt
  (`contao:migrate --dry-run`) und nur das entsprechende `ALTER TABLE ... ADD` ausführen.
- Der DB-Client im Container heißt `mariadb`, nicht `mysql`.
- Partner-Logos und andere Dateien unter `files/steelers/content/` fehlen lokal; `figure()`
  rendert dann `<img src alt>` ohne Quelle. Das ist ein Datenproblem, kein Template-Fehler.
- **`contao:filesync` niemals ohne Pfad aufrufen.** Weil die meisten Dateien lokal fehlen,
  loescht ein voller Lauf ~3000 `tl_files`-Eintraege und macht damit alle UUID-Referenzen
  (Partner-Logos, News-Bilder, Downloads) kaputt. Immer nur den betroffenen Teilbaum syncen:
  `contao:filesync files/business`. Zum Wiederherstellen von `tl_files` reicht der Dump unter
  `dev-docker/db/dumps/` – nur den `tl_files`-Abschnitt einspielen.

## Frontend-Login über Auth0

Mitglieder melden sich im Frontend über Auth0 an (Tenant `bietigheim-steelers.eu.auth0.com`),
nicht über das Contao-Loginformular. Registrierung und Passwörter liegen komplett bei Auth0;
auf steelers.de gibt es kein Registrierungsformular.

- **Routen** (`config/routes.yml`, `_scope: frontend`): `/auth0/login`, `/auth0/callback`,
  `/auth0/logout`. Verlinkt wird z. B. `/auth0/login?target=/mitglieder`; mit `&signup=1`
  öffnet Auth0 gleich die Registrierung. `target` muss ein Pfad auf dieser Seite sein.
- **Ablauf** (`App\Controller\Auth0Controller`): Authorization-Code-Flow mit PKCE, State und
  Nonce in der Session. `App\Auth0\Auth0Client` tauscht den Code serverseitig gegen den
  ID-Token und prüft Issuer, Audience, Ablauf und Nonce (die Signatur nicht: der Token kommt
  direkt vom Token-Endpunkt über TLS, OIDC Core 3.1.3.7). Eingeloggt wird über
  `Security::login()` mit dem Contao-Authenticator – wie beim Contao-Formular, also inklusive
  `lastLogin` und Weiterleitungsseite der Gruppe.
- **Mitglied** (`App\Auth0\Auth0MemberProvisioner`): Schlüssel ist die Auth0-`sub`
  (`tl_member.auth0Sub`), nicht die E-Mail. Ohne bestätigte E-Mail (`email_verified`) wird
  nichts angelegt. Ein bestehendes Mitglied ohne `auth0Sub` mit gleicher Adresse wird beim
  ersten Login übernommen. Neue Mitglieder bekommen den Benutzernamen `auth0_<hash>` und ein
  zufälliges Passwort (kein Passwort-Login).
- **Gruppen**: am Gruppendatensatz steht die Auth0-Rolle (`tl_member_group.auth0Role`, z. B.
  `sponsor`, `admin`, `helfer`). Bei jedem Login werden die Gruppen mit Rolle neu gesetzt
  (Rolle entzogen → Gruppe weg); Gruppen ohne Rolle bleiben unangetastet.
- **Rollen im Token**: eine Auth0-Action (Post Login) schreibt
  `api.idToken.setCustomClaim('https://steelers.de/roles', event.authorization.roles)`.
  Der Namespace steht in `config/services.yml` (`$rolesClaim`) und muss übereinstimmen. Die
  Action muss deployt **und** in den Login-Flow gezogen sein.
- **Parameter** (`config/parameters.yml`, nicht im Git): `auth0_domain`, `auth0_client_id`,
  `auth0_client_secret`. Müssen vor dem Deploy auf dem Zielsystem stehen (leer ist erlaubt,
  dann antwortet `/auth0/login` mit 503). Bei einer Custom Domain nur `auth0_domain` ändern.
- **Auth0-Application** (Regular Web Application): Callback `<host>/auth0/callback`, Logout-URL
  und Web Origin `<host>/`; lokal `http://localhost:5388/...` (nicht `127.0.0.1`).
- **Ausrollen**: `contao:migrate --migrations-only` (`Auth0MemberMigration` legt `auth0Sub` und
  `auth0Role` an), dann im Backend an den Gruppen die Rolle eintragen.
- Fehler stehen im Contao-Log (`Auth0 login failed: …`); für den Besucher gibt es eine
  schlichte Fehlerseite.

## Schrittassistent für Formulare

Progressive Enhancement für Contao-Formulare: ohne JavaScript bleibt es das normale Formular,
der Absende-Weg (POST, Hooks, E-Mail, Leads) ändert sich nicht. **Alles Formularspezifische steht im
Backend**, im Code gibt es keine Feldnamen, Texte oder Profile. Anleitung für die Redaktion:
`docs/formulare-schrittassistent.md`.

- **Aktivieren:** am Formular (_Formulare → Template_, `tl_form.customTpl`, **nicht** am
  Inhaltselement) `form_wrapper_steps` wählen. Der Wrapper bindet
  `templates/custom/form_steps.html.twig` ein (Skript + CSS inline, kein Build nötig).
- **Schritte** = Fieldsets (`fieldsetStart`). Bezeichnung = Überschrift, Feld `sfStepLead` =
  Untertitel (`data-step-lead`, `templates/form_fieldsetStart.html.twig`). Felder vor dem ersten
  Fieldset hängen am ersten Schritt, Felder nach einem Fieldset am vorigen; Captcha und
  Absenden-Knopf wandern in den letzten Schritt. Ohne Fieldset gibt es einen einzigen Schritt.
- **Felder an `tl_form_field`** (Spalten: `App\Migration\FormStepsMigration`):
  `sfMsgRequired`, `sfMsgInvalid`, `sfSumGroup`/`sfSumMin`/`sfSumUnit`/`sfSumMessage`, `sfStepLead`.
  Dazu die Contao-Bordmittel: Pflichtfeld, `minval`/`maxval`, Eingabeprüfung (inkl. _custom_ mit
  `customRgxp`), Standardwert, Autocomplete.
- **Server:** `App\EventListener\FormStepsRulesListener` reicht die Backend-Werte als
  `data-sf-*`-Attribute ans Eingabefeld (`loadFormField`), setzt dieselben Meldungen
  serverseitig ein und erzwingt die Summenregel (`validateFormField`) – auch ohne JavaScript.
  Contao leert den POST-Wert eines Feldes, sobald es geprüft ist; der Listener merkt sich die
  Werte deshalb selbst (`$seen`).
- **Preise** stehen in den Feldbeschriftungen (`= 15,00 € pro Person`) und Optionstexten
  (`zzgl. 3,95€`); die Zusammenfassung rechnet daraus.
- **Fehler:** Prüfung beim Verlassen eines Feldes, Fehlerliste mit Links, Fokus auf das erste Feld.
  Antwortet der Server mit Fehlern, springt der Assistent in den Schritt mit dem ersten Fehler.
- Entwurf liegt in `sessionStorage` (nur diese Browser-Sitzung) und wird beim erfolgreichen Absenden gelöscht.
- Lokal testen: das Formular `gruppenangebote` nutzt den Mailtransport `m365_noreply`. Ein gültiges
  Absenden verschickt also eine echte Mail an den Empfänger – zum Testen nur ungültige Daten senden.
- Ausrollen: `contao:migrate --migrations-only` (legt die Spalten an), dann das Formular im Backend
  umkonfigurieren.

## Rechnungen für Gruppenbestellungen

Jede Bestellung über das Formular mit dem Alias `gruppenangebote` wird als **Rechnungsentwurf**
in `tl_invoice` gespeichert. Die Mitarbeiter prüfen und bearbeiten die Rechnung im Backend und
versenden das PDF per E-Mail an eine interne Adresse.

Ablauf:

1. `App\EventListener\GroupOrderInvoiceListener` (`processFormData`, nur Alias `gruppenangebote`)
   legt den Entwurf an (Anschrift, Positionen, Betreff vorbefüllt) und verschickt zwei Mails über
   `App\Invoice\InvoiceMailer`: Eingangsbestätigung an den Besteller und eine Info mit Link an
   `app.invoice.recipient`. Mailfehler werden nur protokolliert, die Bestellung bleibt bestehen.
2. Der Link `/contao/rechnungen/<id>` (`InvoiceController`, `_scope: backend`) ist nur mit
   Backend-Login erreichbar. Die Seite bietet Bearbeitung aller Texte, Anschrift, MwSt.-Satz,
   Positionen (hinzufügen/entfernen, Summen live) und eine PDF-Vorschau (`/contao/rechnungen/<id>/pdf`).
3. „Speichern und per E-Mail senden“ vergibt beim **ersten** Versand die Rechnungsnummer, erzeugt das
   PDF und schickt es an die Adresse im Feld „PDF senden an“. Danach stehen `status=sent`, `sent_at`,
   `sent_to`, `sent_by`, `sent_count`. Eine versendete Rechnung zeigt einen deutlichen Hinweis mit
   Zeitpunkt, bleibt änderbar (`modified_after_sent` vermerkt spätere Änderungen) und kann erneut
   gesendet werden – mit der gleichen Nummer.
4. Die Liste steht im Backend unter _Ticketing → Gruppenrechnungen_ (`tl_invoice`). Rechnungen mit Nummer
   lassen sich nicht löschen, damit der Nummernkreis keine Lücken bekommt.

Wichtig:

- **Preise** stehen als Konstanten in `App\Invoice\GroupOrderPricing` (im Formular nur als Text in den
  Feldbeschriftungen). Preisänderungen an beiden Stellen nachziehen. Einzelpreise sind **Brutto**;
  Netto und MwSt. werden aus der Summe herausgerechnet (`InvoiceCalculator`, Cent-Arithmetik).
  Standard-MwSt.-Satz: `GroupOrderPricing::DEFAULT_VAT_RATE` (je Rechnung änderbar).
- **Nummernkreis**: `InvoiceNumberGeneratorInterface`, Standard `YearSequenceInvoiceNumberGenerator`
  (`JJJJ-NNNN`, Zähler je Jahr in `tl_invoice_counter`, atomar per `LAST_INSERT_ID`). Anderes Format:
  eigene Klasse schreiben und in `config/services.yml` als Alias für das Interface eintragen.
- **Briefpapier**: `files/steelers/briefpapier/rechnung.pdf` (Parameter `app.invoice.letterhead`). Fehlt
  die Datei, entsteht das PDF ohne Briefpapier. Der Schreibbereich (Ränder in mm) steht als
  `app.invoice.margins` in `config/services.yml` und muss zum Briefpapier passen.
- **Empfänger**: `app.invoice.recipient` (`config/services.yml`) für die Mitarbeiter-Info und als
  Vorbelegung für den PDF-Versand.
- **Mailtransport**: Standard-Transport wie bei den Dauerkarten (Absender `webseite@steelers.de`). Der
  PDF-Anhang ist bisher nur lokal gegen die Rechnungslogik geprüft, nicht gegen den Graph-Transport.
- **Contaos eigene Roh-Mail** des Formulars (`sendViaEmail`, Empfänger) wird nicht mehr gebraucht und
  sollte im Backend am Formular abgeschaltet werden, sonst gehen zwei Mails raus.
- Ausrollen: `contao:migrate --migrations-only` (`InvoiceMigration` legt `tl_invoice` und
  `tl_invoice_counter` an), `composer install` (mPDF, FPDI), Briefpapier hochladen.
- Tests: `tests/Invoice/InvoiceCalculatorTest.php`.

## Spieltagsmagazin (`/gameday`)

Digitales Magazin zum Heimspiel (Plan: `docs/spieltagsmagazin.md`). Zusammengestellt wird im
Backend unter _Inhalte → Spieltagsmagazin_; das Layout steckt im Code.

**Redaktion**

1. Ausgabe anlegen (Nummer, Spiel) – oder die letzte **kopieren**: Seiten und Bilder kommen mit,
   Adresse und Veröffentlichung nicht.
2. Symbol _Bilder, Vorschau & Veröffentlichen_ (`/contao/spieltagsmagazin/{id}`) öffnet den
   **Editor**: Seiten anlegen, Typ wechseln, sortieren, ausblenden, löschen, Texte und Zeilen
   bearbeiten, Liga-Import, Bilder, Spiel und Ausgabennummer. Gespeichert wird automatisch, die
   Vorschau läuft mit (Klick auf eine Seite wählt sie).
3. _Generieren & veröffentlichen_.

Der Editor (`App\Gameday\GamedayEditor`, Aktionen über `POST …/{id}/aktion`) baut seine Formulare
aus den Subpaletten von `contao/dca/tl_gameday_page.php` – neue Felder und Typen erscheinen von
selbst; unterstützt sind `text`, `textarea`, `select`, Datum und `multiColumnWizard` mit Text- und
Auswahlspalten. Änderungen im Editor erzeugen **keine Contao-Versionen**; gelöschte Seiten stehen
unter _System → Wiederherstellen_. Die Contao-Eingabemasken funktionieren weiterhin (dort auch die
Adresse der Ausgabe und Bilder aus der Dateiverwaltung).

Öffentlich ist immer nur der **zuletzt generierte Stand** (`tl_gameday_issue.snapshot`) unter
`/gameday/<alias>`; `/gameday` zeigt die veröffentlichte Ausgabe mit dem spätesten Spieltermin.

**Bilder ohne Dateiverwaltung** – wie bei den Grafiken in `steelers-tools` wird die Datei lokal
gewählt und im Browser zugeschnitten; hochgeladen wird nur der Ausschnitt (1,5-fache
Canvas-Größe). Er landet in `public/gameday-media/<Ausgabe>/` (Deployer-`shared_dirs`), der Pfad in
`tl_gameday_page.media` (Slot → Pfad). Dateien werden nie überschrieben oder gelöscht, weil
veröffentlichte Stände und kopierte Ausgaben darauf verweisen. Optional lässt sich in der
Eingabemaske stattdessen eine Datei aus der Contao-Dateiverwaltung wählen; der direkte Upload hat
Vorrang. Slots und Formate: `App\Gameday\MediaSlots`.

**Aufbau**

- **Design = Social-Media-Grafiken** (`steelers-tools`, Saison 26/27): dunkles Grün `#122418` mit
  Flammenmuster, Steelers-Grün `#008d36`, Grau `#d9d9d9`; **Gegnerseiten blau** (`#009cde`, wie die
  Auswärts-Grafiken). Schlagzeile in PP Right Grotesk Tall, darüber in Schreibschrift (Shatter
  Brush) ein Stück in die Buchstaben geschoben – die Schreibschrift ist die _Dachzeile_
  (`pageKicker`); fehlt sie, setzt das Seitentemplate einen Standard (`{% set kicker = … %}`).
  Titelseite: Überschrift immer **eine Zeile** über die volle Breite (höchstens 20 Zeichen; die
  Schriftgröße berechnet `CoverHeadline` aus den Zeichenbreiten der Schrift), darunter nur die
  Logos mit "Vs" und mittig das Datum mit Uhrzeit.
- Assets liegen in `files/gameday/` (mit `.public`, per `deploy.php` hochgeladen, **nicht** unter
  `files/steelers/`, das ein geteiltes Verzeichnis ist): `fonts/*.woff` (auf Latin gekürzt),
  `img/bg-dark*.webp` (Textur), `img/flames-*.webp` (Flammenband, transparent), Logos. Hintergründe
  und Flammen sind aus den Story-Vorlagen von `steelers-tools` abgeleitet (`stories/home|away/
tor-steelers.png`, unterer Rand von `stand-erstes-drittel.png` / `sieg-steelers.png`); ein neues
  Saison-Artwork wird auf demselben Weg ersetzt. Nach dem ersten Deploy einmal prüfen, dass
  `public/files/gameday` als Symlink existiert (`contao:symlinks`).
- **Schriftlizenzen:** PP Right Grotesk liefert die Website schon aus; **Shatter Brush** ist in den
  Social-Media-Grafiken im Einsatz, die Datei trägt aber nur "All rights reserved" – ob eine
  Web-Einbettung lizenziert ist, ist nicht geklärt.
- Jede Seite ist ein fester Canvas **720 × 1280 px**, skaliert über `--gd-scale`. Seitentemplates
  haben deshalb keine Breakpoints. Rahmen: `templates/gameday/_page_frame.html.twig`, je Typ
  `templates/gameday/page/<typ>.html.twig`.
- Neuer Seitentyp: `MediaSlots::PAGE_TYPES`, Subpalette in `contao/dca/tl_gameday_page.php`
  (neue Spalten per Migration), Label, Template; Datenlogik optional als
  `App\Gameday\GamedayPageType` in `src/Gameday/PageType/` (wird automatisch gefunden).
- Styles: `assets/css/gameday.css` → `files/css/gameday.css`; Script `assets/js/gameday.js`
  (`page-flip@2.0.7`, seit 2021 ungepflegt, deshalb fest gepinnt) → `files/js/gameday.js`.
  Beides baut `npm run build`.
- Die öffentlichen Routen haben bewusst **kein `_scope`** (keine Contao-Seite): nicht in Navigation,
  Suche und Sitemap; Titel und Open-Graph-Tags setzt `templates/gameday/viewer.html.twig`.
  Antwort ist `public, max-age=0` mit ETag: Contao-Cache und Browser fragen jedes Mal nach, damit
  erneutes Generieren sofort sichtbar ist.

**Daten**

- Steelers-Daten kommen live aus den importierten Tabellen und werden beim Generieren eingefroren.
- _Daten vom Liga-Import holen_ (Kader/Topscorer) schreibt die Zeilen in die Seite und setzt die
  Checkbox zurück; danach sind sie von Hand änderbar. Gefüllte Zeilen gehen der Automatik vor.
- **DEL2:** `roster.json/{Runde}/{Team}` und `playerstats.json/{Runde}/{Team}` antworten mit unserem
  Schlüssel für fremde Teams mit **403**. `HolemaProvider` nutzt deshalb das ligaweite
  `playerstats.json/{Runde}`. DEL (`league-team-stats/{Jahr}/{Liga}/{Team-ID}.json`) wurde gegen die
  Live-API geprüft, Oberliga (`GetTeamDetails`) nur gegen Testdaten.
- Bilanz und Spielplan kennen nur importierte Spiele (nur Steelers); die Bilanzzahlen sind
  überschreibbar, der Spielplan hat freie Zusatzzeilen.
- Gegnerspieler haben keine Fotos; bei Topscorern lässt sich je Spieler eines hochladen (hängt am
  Namen).
- Bilder aus der Dateiverwaltung liegen im Snapshot als `assets/images/`-Adressen: nach
  _Systemwartung → Bildcache leeren_ die Ausgaben neu generieren. Direkt hochgeladene Bilder sind
  davon nicht betroffen.

**Ausrollen:** `contao:migrate --migrations-only` (`GamedayMigration`). Tests: `tests/Gameday/`.

## Matchcenter (Live-Spieldaten für die App)

Zweite Datenquelle neben Holema. Die Adresse steht als `matchcenter_api_url` in `config/parameters.yml`
(nicht in den Quellcode schreiben), angehängt wird `/{id}` mit `tl_tilastot_client_games.id` (nur Holema-Runden). Code in `src/Matchcenter/`, Tests in `tests/Matchcenter/`.

- Nur `MatchcenterCron` (minütlich) und `app:matchcenter:fetch <id>` fragen die fremde API an.
  `GET /api/v1/games/{id}/matchcenter` und `/games` lesen ausschließlich aus `tl_matchcenter`.
- Die Abfragefenster stehen in `PollSchedule`; außerhalb davon wird nichts angefragt.
- Der Stand wird nicht in die Spieltabelle geschrieben (der Holema-Import würde ihn überschreiben),
  `MatchcenterOverlay` legt ihn beim Ausliefern darüber.
- Voraussetzung auf dem Server: Crontab `* * * * * … vendor/bin/contao-console contao:cron`. Contaos
  Web-Cron läuft bei reinen API-Zugriffen nicht.

## Backend-Menügruppen

`contao/config/config.php` fügt direkt unter _Inhalte_ zwei eigene Gruppen ein (Contao kennt keine
verschachtelten Kategorien):

- _Ticketing_: Sitzplätze, Dauerkarten Bestellungen, Gruppenrechnungen
- _Partner_: Partner, Sponsoren & Kids-Club Events

Porsche Camps, Auktionsgebote und Spieltagsmagazin bleiben unter _Inhalte_. Benutzerrechte hängen am
Modulschlüssel, nicht an der Gruppe.

Die Position setzt `App\EventListener\BackendMenuListener` (vor dem Notification Center), die
Gruppen-Icons stehen in `files/backend/menu.css` (mit `.public`, per `deploy.php` hochgeladen).

## Formular-Kategorien

Die Formularliste im Backend ist nach `tl_form.category` gruppiert (statt nach Anfangsbuchstabe).
Die Kategorie ist ein Freitextfeld mit Vorschlägen aus den vorhandenen Werten – eine neue Kategorie
entsteht durch Eintippen, es gibt keine feste Liste. Titel enthalten nur noch „Formular – Variante“.

- DCA: `contao/dca/tl_form.php` (Sortierung `category, title`, `label.group_callback`),
  Callbacks in `App\Dca\FormCategoryDca` (leere Kategorie → Gruppe „Ohne Kategorie“).
- `App\Migration\FormCategoryMigration` legt die Spalte an und teilt Titel mit mindestens zwei
  Trennern (`-`/`–`) in Kategorie und Rest; Titel mit nur einem Trenner und der Alias bleiben unverändert.
- Ausrollen: `contao:migrate --migrations-only`. Nicht in der Vorschau geprüft: ob `datalist` im
  Textfeld die Vorschläge anzeigt und ob die Gruppenüberschriften die Kategorie zeigen – lokal ansehen.

## News-Push (App, Firebase Cloud Messaging)

Neu sichtbare News lösen einen Push an das FCM-Topic `news` aus. Contao feuert kein Ereignis, wenn
„Anzeigen ab“ erreicht wird – deshalb pollt `App\Push\NewsPushCron` (minütlich) und
`App\Push\NewsPushSender` sucht News mit `published`, `start`/`stop` im Fenster und
`push_sent_at IS NULL`.

- **Altersgrenze:** nur News, deren Datum bzw. „Anzeigen ab“ (der spätere Wert) höchstens 6 Stunden zurückliegt.
- **Ausgeschlossen:** Archiv 7 (Videoportal), konfiguriert als `$excludedArchives` in `config/services.yml`.
- **Doppelversand:** `push_sent_at` wird vor dem Senden atomar gesetzt; scheitert FCM, wird es auf `NULL`
  zurückgesetzt und der nächste Lauf versucht es erneut (solange die Altersgrenze nicht greift). Fehler stehen im Log.
- **Kategorien (hierarchisch):** Topic `news` = alle News, `news_category_<id>` je Kategorie
  (`NewsPushSender::categoryTopic`). Gesendet wird per FCM-Bedingung an `news` plus die Topics der News-Kategorien
  **und aller Vorfahren** (`tl_news_category.pid`): wer „1. Mannschaft“ abonniert, bekommt auch deren Unterkategorien.
  Die Bedingung stellt Geräte mit mehreren passenden Abos nur einmal zu (max. 5 Topics je Bedingung, darüber mehrere
  Nachrichten). Die App holt den Baum über `GET /api/v1/news/categories` und abonniert entweder `news` **oder** Kategorie-Topics.
  News ohne Kategorie erreichen nur `news`. Verschiebt man eine Kategorie im Baum, gilt das sofort für neue Pushes.
- **Geräte-Registrierung:** `POST /api/v1/devices` / `DELETE /api/v1/devices/{token}`
  (`App\Controller\Api\DevicesController`, `App\Push\DeviceRegistry`). `{token}` ist die Firebase Installation ID (FID)
  der App; ein klassisches FCM-Token geht auch. Die App schickt nur FID und Topics;
  der Server abonniert sie über die FCM-v1-API `registrations/{id}/topicSubscriptions` (`FcmClient::subscribe`, Auth wie beim Senden; 409 = Abo besteht schon, 404 = ID unbekannt; die alte Instance-ID-API läuft 2027 aus). Eine neue FID startet ohne Abos, die App registriert sich dann komplett neu; verwaiste alte FIDs bleiben in `tl_app_device` stehen. Erlaubt sind
  `news`, `games`, `results` und `news_category_<id>` (nur veröffentlichte Kategorien). Gespeichert wird der Soll-Stand
  je Token in `tl_app_device` (nur DCA), damit ein erneutes Registrieren nur die Differenz bei FCM ändert.
  Rate-Limit 30 Anfragen/15 min je IP; ohne FCM-Parameter antwortet die API mit 503. `games` und `results` werden nur
  abonniert, gesendet wird dafür noch nichts.
- **Payload:** `notification.title` = Überschrift, `notification.body` = „Kategorie: Teaser“ (ohne HTML, max. 180 Zeichen; ohne Teaser nur die Kategorie),
  `data.newsId`. Auth per OAuth-Token aus der Service-Account-JSON (`google/auth`, Token im `cache.app`).
- **Parameter** (`config/parameters.yml`, nicht im Git, **vor dem Deploy** anlegen): `fcm_project_id`,
  `fcm_service_account_file` (absoluter Pfad, außerhalb von `public/`, nicht im Git). Leer = es wird nichts gesendet.
- **Ausrollen:** Die Spalte `push_sent_at` entsteht allein über das DCA (`contao/dca/tl_news.php`), keine Migration.
  Den Altbestand schützt die Altersgrenze von 6 Stunden; News aus den letzten 6 Stunden vor dem ersten Deploy
  könnten einmalig einen Push auslösen – falls nötig direkt nach dem Anlegen der Spalte
  `UPDATE tl_news SET push_sent_at = NOW()` ausführen. Dazu Crontab für `contao:cron` (siehe Matchcenter).
- Nicht gegen FCM getestet (kein Zugang lokal); lokal läuft PHP 8.3, `composer.lock` wurde mit
  `--ignore-platform-req=php` aktualisiert.

## Podcast

Frontend-Modul **„Podcast“** (`podcast_module`): alle Folgen aus dem RSS-Feed mit nativem Audio-Player,
die neuesten 10 offen, ältere eingeklappt. Code in `src/Podcast/`, Template
`templates/frontend_module/podcast_module.html.twig`, Tests in `tests/Podcast/`.

- Feed-Adresse und die optionalen Abo-Links stehen am Modul (`tl_module.podcast*`, nur DCA).
- `PodcastCron` (stündlich) holt den Feed; die Liste liegt ohne Ablauf in `cache.app`. Nur wenn dort nichts
  steht, holt der Seitenaufruf selbst. Bei Fehlern bleibt der letzte Stand (Meldung im Log).
- Cover werden nach `public/podcast-media/` kopiert (Deployer-`shared_dirs`). Audio lädt der Browser erst
  beim Abspielen direkt vom Hoster (Downloads zählen dort) – in der Datenschutzerklärung nennen.
