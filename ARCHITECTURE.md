# Aufbau der Suchmaschine

Diese Seite reicht, um sich im Code zurechtzufinden. Wer ein **Werkzeug** bauen oder ändern will, liest stattdessen nur [app/modules/README.md](app/modules/README.md) und schaut in `app/modules/_beispiel/`.

*English: this is the map of the code base. To build or change a tool, read [app/modules/README.md](app/modules/README.md) and the example in `app/modules/_beispiel/`.*

## Grundsätze

- **PHP 8.0+, SQLite, schlichtes JavaScript und CSS.** Kein Framework, kein Composer, kein npm, kein Build-Schritt für den Betrieb. Läuft auf normalem Webspace.
- **Ein Einstieg:** Jede Anfrage geht an `index.php`. Der Ordner `app/` ist von außen gesperrt, auch CSS und JavaScript liefert `index.php` aus (`?a=asset&f=…`).
- **Schlanker Kern, Werkzeuge als Module.** Der Kern (Suche, Konten, Sicherheit, Aussehen, Verwaltung) liegt in `app/lib/` und `app/views/`. Jedes Werkzeug ist ein eigener Ordner in `app/modules/`.
- **Sicherheit entscheidet der Kern.** Module beschreiben in ihrem Manifest, was sie brauchen. Anmeldung, Formular-Kennzeichen (CSRF), CSP, Tempo-Bremse und Abrufe ins Netz setzt der Kern durch.
- **Texte stehen auf Deutsch im Code** (`t('…')` in PHP, `T('…')` im Skript), Englisch in `app/lang/en.php`, `app/modules/<id>/en.php` und den `en.js`.
- **Nichts Geheimes im Code.** Keys, Konten und die Datenbank liegen in `data/` (nie im Git).

## Ordner

```
index.php              Einstieg: Version (SM_VERSION), Pfade, lädt app/lib/*.php, ruft smRun()
app/lib/               der Kern, eine Datei pro Thema (Tabelle unten), nur Funktionen
app/views/             HTML-Vorlagen des Kerns, Teile mit _ am Anfang werden eingebunden
app/lang/en.php        englische Texte des Kerns
app/assets/            CSS und JavaScript des Kerns, Schriften, Töne, Symbole
  app.css, app.js        Aussehen und Komfort für alle Seiten
  tools.css, tools.js    gemeinsames Aussehen der Werkzeug-Apps, Übersicht der Werkzeuge (Suche, Favoriten)
  cf/                    gemeinsame Bausteine der Apps (aus CodeForge): ui.js (Kern), boot.js (Start), QR, Strichcodes, Scan-Engine
  kit/                   gemeinsame Bausteine eigener Werkzeug-Familien: calc, net, time, dev, share
  vendor/                Scan-Engine zxing-wasm
app/modules/<id>/      ein Werkzeug pro Ordner: manifest.php, App, Formular, Schnittstelle, Sofort-Antwort, Texte
app/modules/_beispiel/ ausgeschaltete Vorlage für ein neues Werkzeug
tests/                 run.php (Funktionen und Module), smoke.php (startet alles und ruft jede Seite auf)
tools/                 build-release.php (bauen), installer-template.php, js-strings.php (Texte der Apps prüfen)
docs/                  Bilder für die README, Release-Notizen
data/                  entsteht beim Einrichten: Datenbank, Keys, Zwischenspeicher (nicht im Git)
```

## Weg einer Anfrage

`index.php` → `smRun()` in `app/lib/router.php`:

1. Ohne Datenbank: Dateien (`asset`), Manifest, Service Worker, Aussehen, Schriften.
2. Noch kein Konto: Einrichtung.
3. Ohne Anmeldung erreichbar: Kurzlink (`?s=`), Schnipsel (`?n=`), Uploads der Lesezeichen (mit persönlichem Schlüssel).
4. Anmeldung prüfen (`smUser()`), bei jedem POST das Formular-Kennzeichen (`smCsrfOk()`).
5. Gäste dürfen nur, was die Liste in `router.php` nennt, und nur, wenn die Seite öffentlich ist.
6. Seite nach `?a=…`: `tools` → `smPageTools()`, `settings`, `admin`, `read`, `pics`, sonst die Suche `smPageSearch()`.

Eine Seite sammelt ihre Daten und ruft `smRender('vorlage', [...])`. Das setzt die Sicherheits-Kopfzeilen (`smHeaders()`) und bettet die Vorlage in `views/layout.php` ein.

## Der Kern: app/lib/

| Datei | Aufgabe |
|---|---|
| `router.php` | Ablauf: welche Adresse führt wohin, was dürfen Gäste |
| `util.php` | Ausgabe (`h()`), Adressen (`smUrl()`), Kopfzeilen und CSP (`smHeaders()`), Vorlagen (`smRender()`), Zahlen und Datum anzeigen |
| `lang.php` | Sprache, `t()` |
| `db.php` | Datenordner, SQLite, Schema (`smMigrate()`), Einstellungen (`smSetting()`), Zwischenspeicher (`smCacheGet/Set()`) |
| `vault.php` | Datenbank neben den Webordner legen und zurückholen (`smVaultMove()`), damit sie unter Apache und nginx gleich gut geschützt ist |
| `auth.php` | Konten, Anmeldung, Sitzungen, Login-Token, CSRF, Bremsen (`smThrottle…()`, `smRateOk()`) |
| `modules.php` | **Werkzeuge als Module:** Ordner finden und merken, Zugang, Dateien, Kürzel, Schnittstelle, Sofort-Antworten |
| `page_tools.php`, `tools_api.php` | Seite „Werkzeuge“, gemeinsame Aktionen der Apps (`resolve`, `check`) |
| `net.php` | Abrufe ins Netz mit Schutz vor internen Zielen (SSRF): `smNetChain()`, `smNetOnce()`, `smNetSocket()`, `smFetchJson()` |
| `dates.php` | Datum lesen, Feiertage, Arbeitstage (für mehrere Werkzeuge) |
| `shortlinks.php`, `qr.php` | Kurzlinks und Schnipsel speichern und ausliefern, QR-Codes als SVG |
| `page_search.php` | Suche: Reiter, Filter, Sofort-Antwort oder Suchdienst |
| `search.php`, `providers.php`, `plans.php`, `extras.php`, `fallback.php` | Suchdienste: Grundlagen, freischalten und wählen, Limit und Zähler, Pläne, Vorschläge/Rechtschreibung/KI-Antwort, Ausweich-Suchmaschine. Die Dienste selbst (z. B. Brave) liegen in `app/providers/`, eine Datei pro Dienst (Anleitung: `app/providers/README.md`) |
| `filters.php`, `domains.php`, `bangs.php` | Treffer filtern, eigene Domain-Listen, Bangs und Linsen |
| `reader.php`, `page_read.php`, `pics.php`, `imgproxy.php` | Lesemodus, Rezepte, „Bilder groß“ und Sammlungen, Bild-Proxy |
| `watch.php` | Videos und Musik per Link abspielen (`?a=watch`): Links erkennen (`smWatchParse()`), Player des Dienstes, YouTube-Playlists mit Liste, eigene Playlists (`?a=watch&pl=…`) |
| `playlists.php` | Eigene Playlists im Konto (`?a=playlists`): Ordner beliebig tief, Playlists, Titel, „Zur Playlist“ (Tabellen `pl_folders`, `pl_lists`, `pl_items`) |
| `prefs.php`, `look.php`, `branding.php`, `page_settings.php` | persönliche Einstellungen, Aussehen, Logo |
| `page_admin.php`, `backup.php`, `update.php` | Verwaltung, Sicherung, Updates |
| `serve.php` | Dateien ausliefern: CSS, JavaScript (auch `m/<id>/…` der Module), Manifest, Service Worker |

**Ohne Internet:** Werkzeuge mit `'offline' => true` im Manifest legt die installierte App auf dem Gerät ab. `smOfflinePack()` in `modules.php` nennt Seiten und Dateien (`?a=tools&offpack=1`), `?a=tools&tool=<id>&off=1` ist die Fassung der Seite ohne Persönliches, `app/assets/sw.js` gleicht das Paket mit der Kennung `data-offkey` jeder Seite ab.

Eine neue Datei in `app/lib/` muss in die Liste in `index.php`.

## Werkzeuge: app/modules/

`app/lib/modules.php` liest alle `app/modules/<id>/manifest.php`. Ordner mit `_` am Anfang und Manifeste mit `'enabled' => false` zählen nicht. Das Ergebnis liegt in `data/modules.cache.php`. Pro Seitenaufruf wird nur verglichen, ob sich Ordner oder Manifeste geändert haben.

| Was | Funktion |
|---|---|
| alle eingeschalteten Module | `smModules()` |
| alle, die der Administrator nicht ausgeschaltet hat | `smTools()`, `smToolGroups()`, `smToolInfo($id)` |
| Zugang (öffentlich, nur mit Konto, aus) | `smToolAccess($id)`, `smToolAllowed($id, $me)`, gespeichert in der Einstellung `tool_access` |
| Kürzel `!id` | `smToolBang($t)` |
| Sofort-Antwort | `smInstant($q, $me)` fragt die `instant.php` der Module der Reihe nach |
| Schnittstelle | `smToolsApi()` prüft und ruft die `api.php` des Moduls |
| Dateien | `smModuleAsset('m/<id>/datei.js')`, `smToolAssets($manifest)` |

Auf diese Weise hängt nichts im Kern an einem bestimmten Werkzeug. Verweist der Kern doch einmal auf eines (Scan-Knopf im Suchfeld, „Kurzlink machen“), fragt er vorher `smToolInfo('id')`.

Was im Kern bleibt, obwohl Werkzeuge es benutzen: Kurzlinks und Schnipsel speichern und ausliefern (damit verteilte Links weiterlaufen), QR als SVG, die Seite „Bilder groß“, die eigene IP (`?a=myip`), die Wahl der Wetterquelle in den Einstellungen.

## Sicherheit: wo sie durchgesetzt wird

| Schutz | Stelle |
|---|---|
| Anmeldung, Sitzung, Gast-Regeln | `router.php`, `auth.php` |
| Formular-Kennzeichen (CSRF) bei jedem POST | `router.php` → `smCsrfOk()` |
| CSP und weitere Kopfzeilen | `smHeaders()` in `util.php`. Keine eingebetteten Skripte oder Stile. WebAssembly und Kamera nur, wenn ein Manifest sie verlangt. |
| Tempo-Bremse | `smRateOk()` (Schnittstelle der Werkzeuge), `smThrottle…()` (Anmeldung) |
| Abrufe ins Netz | nur über `net.php`. Ein Test verbietet Modulen eigene Verbindungen. |
| Dateien | `smServeAsset()` in `serve.php`: feste Liste und Muster, von Modulen nur `.js` und `.css` |
| Zugang zu Werkzeugen | `smToolAllowed()` in `modules.php`, überall dieselbe Abfrage |

## Wo ändere ich was?

| Vorhaben | Ort |
|---|---|
| Neues Werkzeug, neue Sofort-Antwort, neues Kürzel | neuer Ordner in `app/modules/` |
| Werkzeug ändern | nur dessen Ordner |
| Baustein für mehrere Werkzeuge | `app/assets/kit/` (Browser) oder `app/lib/` (Server) |
| Neue Seite `?a=…` | `router.php`, eine `page_*.php`, eine Vorlage in `views/` |
| Neue Einstellung der Installation | `smDefaults()` in `db.php`, Formular in `views/admin.php`, speichern in `page_admin.php` (die Komplettsicherung nimmt sie von selbst mit) |
| Neue Tabelle | `smMigrate()` in `db.php`, `SM_SCHEMA` erhöhen |
| Aussehen | `app/assets/app.css` (alle Seiten), `tools.css` (Werkzeug-Apps), `look.php` (Designs) |
| Neue Version | `SM_VERSION` in `index.php`, Text in `docs/release-notes/<Version>.md` |

## Prüfen und bauen

```sh
php tests/run.php            # Funktionen, Module, Übersetzungen, Sicherheit
php tests/smoke.php          # startet die Suchmaschine und ruft jede Seite und jedes Werkzeug auf
php tools/build-release.php  # beides, dazu der Installer dist/suchmaschine-install.php (siehe BUILD.md)
```

Der Bau packt alles unter `app/` ein, also auch jeden Modul-Ordner. Dazu kommt `app/release.json` mit der Liste der Dateien. Daran erkennt ein späteres Update, was es wegräumen darf: nur was ein Release mitgebracht hat, nie eigene Ordner.
