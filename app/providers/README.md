# Suchdienste (APIs) als Module

Jede Datei `app/providers/<id>.php` ist ein Suchdienst. Die Suchmaschine findet sie von selbst (`smProviders()` in `app/lib/providers.php`).
Was für alle Dienste gleich ist (Freischalten, Standard, Wahl des Kontos, Limit, Zähler, Kontingente, Zwischenspeicher, Pause bei Störungen,
Ausweich-Suchmaschine, Verwaltung → Suchdienste und → Verbrauch), erledigt der Kern. Ein Dienst sagt nur, **was er kann** und **wie man ihn fragt**.

Vorlagen: `brave.php` (GET mit Key im Kopf), `dataforseo.php` (POST mit Basic Auth, Guthaben, mehrere Suchmaschinen) und `perplexity.php` (klein, nur Web, Guthaben selbst mitgerechnet).

## So kommt ein neuer Dienst dazu

1. Datei `app/providers/<id>.php` anlegen. `<id>`: Kleinbuchstaben, Ziffern, `_` (z. B. `dataforseo`). Erste Zeile nach `<?php`: `defined('SM_VERSION') || exit;`
2. Darin eine Funktion `smProvider_<id>(): array` mit der Beschreibung (unten), dazu die Funktionen für Anfrage und Antwort.
3. Englische Texte für alle `t('…')` in `app/lang/en.php` eintragen (die Tests prüfen das).
4. In der **Verwaltung → Suchdienste** taucht der Dienst auf: in der Übersicht freischalten, dann bekommt er unter Suchdienste und Verbrauch einen eigenen Unterreiter mit allen seinen Einstellungen. Key eintragen, fertig.
5. Alles, was nur diesen Dienst betrifft, gehört in seinen Bereich (`admin`), nie unter *Einstellungen* der Konten.

## Die Beschreibung

```php
function smProvider_beispiel(): array
{
    return [
        'name'  => 'Beispiel Search',      // voller Name (Fußzeile, Fehlermeldungen)
        'badge' => 'Beispiel',             // kurzer Name (Tabellen, Hinweise)
        'kinds' => ['web', 'news'],        // welche Reiter er kann: web, images, news, videos. Nur diese sieht das Konto.
        'limit' => 1000,                   // Standard-Bremse in Requests pro Abrechnungszeitraum (0 = ohne)
        'cost'  => 1,                      // Credits pro Suche (so wird gezählt)
        'site'  => 'https://example.com/dashboard',   // Dashboard des Dienstes (Link in der Verwaltung)
        'key_hint' => 'abc…',              // Platzhalter im Key-Feld
        'cache_minutes' => 60,             // nur, wenn der Dienst kurzes Speichern verlangt. Sonst: Zwischenspeicher in Stunden (bis 168)
        'request'   => 'smBeispielRequest',   // Pflicht: baut die Anfrage
        'normalize' => 'smBeispielNormalize', // Pflicht: macht aus der Antwort das einheitliche Format
        'headers'   => 'smBeispielHeaders',   // freiwillig: Kopfzeilen auswerten (Restguthaben, Reset-Datum → smProvApiSave())
        'plans' => [                       // freiwillig: Karten unter Suchdienste/Verbrauch. Der Plan mit der Id des Dienstes ist die Suche selbst.
            'beispiel' => ['plan' => 'Search', 'name' => t('Suche'), 'price' => 0.002, 'limit' => 1000, 'credit' => 0.0, 'desc' => t('…')],
        ],
        // freiwillig: Zusatzdienste mit eigenem Key (Ids suggest, spell, answer kennt die Oberfläche), dazu ex_request und ex_parse
        'extras' => [],
        // freiwillig: eigene Einstellungen im Bereich Verwaltung → Suchdienste → <Dienst>, unter den Plan-Karten
        'admin' => 'smBeispielAdmin',          // function (array $me): void, gibt ein <section class="panel"> aus
        'admin_save' => 'smBeispielAdminSave', // function (): string, speichert aus $_POST, liefert Fehlertext oder ''
        // freiwillig, seit 4.8:
        'key_help' => t('…'),              // eigener Hilfetext unter dem Key-Feld (z. B. „login:passwort“)
        'timeout'  => 6,                   // Wartegrenze in Sekunden (Standard 15), in der Verwaltung als p_<id>_wait änderbar
        'engines'  => ['google' => 'Google', 'yahoo' => 'Yahoo'],   // Suchmaschinen beim Dienst (nur „Alle“), kommt als $p['engine']
        'engines_help' => t('…'),          // eigener Hinweis unter dieser Wahl in den Einstellungen (sonst der von DataForSEO)
        'no_fresh' => ['videos'],          // Reiter ohne Zeitraum beim Dienst: der Kern fragt einmal ohne und filtert nach 'ts'
        // freiwillig, seit 4.8.5:
        'links' => 'smBeispielLinks',      // function (array $res): array, bessert Adressen bei jedem Anzeigen nach (auch aus dem Zwischenspeicher)
        'go'    => 'smBeispielGo',         // function (string $u, bool $bg): string, für Links auf ?a=go&p=<id>&u=…: Ziel zum Weiterleiten
                                           // ($bg = Abfrage des Skripts im Hintergrund, Antwort {"url": …}). Beispiel: Google-Umleitungen bei DataForSEO
    ];
}
```

- `credit` = Guthaben pro Monat in Dollar (Brave: 5). Mit `0` zeigt die Karte nur die Kosten, kein Restguthaben.
- Plan mit `'real' => true`: Die Karte zeigt die echten Dollar, die der Dienst mit `smPlanAddCost($planId, $usd)` meldet (z. B. aus der Antwort), statt Requests × Preis.
- Plan mit `'balance' => 'smBeispielBalance'`: Funktion ohne Pflicht-Argumente, liefert `['balance' => Dollar, 'today' => Dollar, 'at' => Zeit]` oder `null`.
  Die Karte zeigt das Guthaben direkt vom Dienst (z. B. DataForSEO, das Guthaben verfällt nicht). Mit `smProvApiSave($id, ['left' => …])` hält die Suchmaschine an, bevor es nicht mehr reicht.
- `'balance_own' => true` dazu: Der Stand kommt nicht vom Dienst, sondern wird selbst mitgerechnet (die Karte sagt das so).
- Kann ein Dienst nicht alle Reiter (`kinds`), übernimmt sie ein anderer eingerichteter Dienst des Kontos (`smProvForKind()`).
- Zusatzdienste (`extras`) haben eine Id pro Dienst (z. B. `dfs_suggest`) und sagen mit `'use' => 'suggest'`, wofür sie sind. `'shared_key' => true`: nutzt den Key der Suche.
  `'default_off' => true`: läuft erst, wenn der Administrator ihn einschaltet (für Dienste, die pro Anfrage spürbar kosten).
- Ohne `plans` gibt es automatisch eine einfache Karte für die Suche.
- Der Key, das Limit, der Stichtag usw. liegen in den Einstellungen als `p_<id>_key`, `p_<id>_limit` … (macht der Kern).

## Anfrage: `request(array $p, string $key): array`

`$p` (aus `smSearchParams()`): `kind` (web, images, news, videos), `q`, `page` (1–10), `count`, `country` (z. B. DE oder ALL), `lang` (z. B. de),
`lr` (ausdrücklich gewählte Sprache oder ''), `ui` (Sprache der Oberfläche), `safe` (off, moderate, strict), `fresh` ('' , ph, pd, pw, pm, py),
`from`/`to` (eigener Zeitraum Y-m-d oder ''), `exact` und `verb` (wortgenau).

Zurück kommt `['url' => …, 'method' => 'GET' oder 'POST', 'headers' => ['Kopf: Wert', …], 'body' => '…']`.
Für die Tests lässt sich die Adresse umlenken: `smProvBase('<id>', 'https://api.example.com/')` liest `SM_API_BASE_<ID>`.

## Antwort: `normalize(array $p, array $data): array`

Die JSON-Antwort (nur bei HTTP 200) als einheitliches Ergebnis, so wie `smNormWeb()`, `smNormImages()`, `smNormNews()` und `smNormVideos()` in `brave.php`:

```php
['results' => [
    ['title' => '…', 'url' => 'https://…', 'host' => 'example.org', 'desc' => '…', 'age' => '…', 'date' => 0, 'thumb' => '', …],
 ], 'more' => true, 'altered' => '', …]
```

Zusätzlich möglich: `'shown'` am Treffer (angezeigte Adresse, z. B. die Brotkrume statt einer Umleitung), `'related'` (ähnliche Suchen) und
`'places'` (Orte mit `title`, `info`, `hours`, `rating`, `votes`, `phone`, dazu `['places']` in `order`).

Am einfachsten: die Felder genau so füllen wie die Brave-Funktionen. Adressen immer durch `smLink()`, Hostnamen durch `smHost()`.
Vorschaubilder: `smImg()` nimmt nur Braves Bild-Proxy an. Bilder anderer Quellen gehen durch `smImgExt()`: bekannte Bildserver (Google, YouTube, DataForSEO) über den eigenen Bild-Proxy, alles andere fällt weg. Neue Bildserver dort eintragen.

Fehler (HTTP ≠ 200, kaputtes JSON) behandelt der Kern: Credits werden gutgeschrieben (außer die Anfrage ging raus und die Antwort kam nicht an, z. B. zu langsam: Das kann der Dienst berechnen), der Dienst pausiert kurz, die Suche geht zur Ausweich-Suchmaschine.
