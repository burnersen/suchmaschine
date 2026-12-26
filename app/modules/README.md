# Werkzeuge bauen: ein Ordner pro Werkzeug

Jedes Werkzeug ist ein Ordner `app/modules/<id>/`. Mehr als diese Seite und das Beispiel in `_beispiel/` braucht man nicht zu lesen, um ein Werkzeug zu bauen oder zu ändern.

**Die drei Regeln**

1. **Ordner anlegen = Werkzeug ist da.** Es erscheint von selbst in der Übersicht, in der Werkzeug-Suche, als Kürzel (`!id`), in der Verwaltung (Zugang), in der Hilfe und, falls vorhanden, als Sofort-Antwort und in der Schnittstelle.
2. **Ordner weg = Werkzeug ist weg.** Löschen, mit `_` am Anfang umbenennen oder `'enabled' => false` ins Manifest schreiben. Nichts sonst muss angefasst werden.
3. **Ein Werkzeug braucht nie ein anderes Werkzeug.** Gemeinsames liegt im Kern (`app/lib/`, `app/assets/cf/`, `app/assets/kit/`).

Schnellstart: `_beispiel` kopieren, den Ordner und alle Vorkommen von `beispiel` umbenennen, fertig. Der Ordnername (`id`) besteht aus 2 bis 16 Kleinbuchstaben.

## Dateien eines Werkzeugs

Nur `manifest.php` ist Pflicht. Alles andere legt man an, wenn man es braucht.

| Datei | Wozu | Liefert |
|---|---|---|
| `manifest.php` | Angaben zum Werkzeug, reine Daten | `return [ … ];` |
| `view.php` | HTML auf der Seite des Werkzeugs: Formular, das ohne JavaScript läuft, oder Ersatz für die App | HTML |
| `<id>.js` | Browser-App, hängt sich als `CF.views.<id>` ein | – |
| `<id>.css` | eigene Stile | – |
| `tool.php` | Haken für die Seite: `query`, `boot`, `open`, `post`, `error`, `search` | `return [ 'haken' => function … ];` |
| `api.php` | Aktionen für `CF.api('aktion', daten)` | `return [ 'aktion' => function (array $d, ?array $me): array … ];` |
| `instant.php` | Sofort-Antwort im Suchfeld erkennen | `return function (string $raw, string $l, ?array $me): ?array … ;` |
| `card.php` | Sofort-Antwort zeichnen | HTML |
| `card.js` | kleines Skript zur Sofort-Antwort (im Manifest unter `card`) | – |
| `lib.php` | Funktionen des Werkzeugs, wird vor allen anderen PHP-Dateien des Ordners geladen | Funktionen `sm<Id>…()` |
| `en.php` | englische Texte für `t('…')` | `return [ 'Deutsch' => 'English' ];` |
| `en.js` | englische Texte für `T('…')` in der App | `CF.EN = Object.assign(CF.EN \|\| {}, { … });` |

Jede PHP-Datei beginnt mit `<?php defined('SM_VERSION') || exit;`. Funktionen stehen nur in `lib.php` (die anderen Dateien geben etwas zurück und können mehrfach gelesen werden). Ausgeliefert werden nur `.js` und `.css` direkt im Ordner, nie PHP.

## manifest.php

```php
<?php defined('SM_VERSION') || exit;
return [
    'name'    => 'Würfel',                       // Pflicht. Deutsch, die englische Fassung steht in en.php
    'desc'    => 'Kurze Beschreibung',           // unter dem Namen in der Übersicht
    'icon'    => '🎲',
    'group'   => 'Alltag und Zufall',            // Gruppe der Übersicht (Liste: SM_TOOL_GROUPS in app/lib/modules.php), neue entstehen von selbst
    'order'   => 20,                             // Platz in der Gruppe
    'kw'      => 'würfel zufall',                // Suchwörter für „Werkzeug finden“
    'new'     => true,                           // Abzeichen „neu“
    'enabled' => true,                           // false = aus
    'bangs'   => ['w' => 'text'],                // !w hallo öffnet ?a=tools&tool=<id>&text=hallo. !<id> gibt es immer.
    'access'  => 'public',                       // Empfehlung: 'public' (jeder) oder 'login' (nur mit Konto)
    'account' => false,                          // true = braucht technisch ein Konto, nie öffentlich
    'rare'    => true,                           // optional: selten gebraucht, Verwaltung → Werkzeuge → Aufräumen schaltet es mit aus
    'advice'  => 'Ein Satz für die Verwaltung, warum öffentlich oder nicht.',
    'app'     => true,                           // Browser-App: lädt cf/ui.js, 'uses', 'scripts', cf/boot.js
    'uses'    => ['kit/calc'],                   // gemeinsame Bausteine (siehe unten)
    'scripts' => ['wuerfel.js'],                 // eigene Skripte, in dieser Reihenfolge
    'styles'  => ['wuerfel.css'],
    'wasm'    => false,                          // WebAssembly in der CSP erlauben (Scan-Engine)
    'camera'  => false,                          // Kamera auf dieser Seite erlauben
    'media'   => false,                          // Videos und Ton vom Gerät (blob:) und von fremden https-Adressen abspielen und im Browser lesen
    'offline' => false,                          // true = läuft ganz im Browser (kein api.php, kein Netz): die installierte App legt es auf dem Gerät ab
    'api'     => ['roll' => ['rate' => [30, 60], 'login' => false]],   // Aktionen aus api.php. rate = [Aufrufe, Sekunden]
    'instant' => 20,                             // hat instant.php. Zahl = Reihenfolge, kleine zuerst (Rechner: 90)
    'card'    => ['scripts' => ['card.js'], 'styles' => []],           // was card.php zusätzlich braucht
    'help'    => [['Würfel', ['würfel', '2w20'], ['dice', '2d20']]],   // Zeile in der Hilfe: Text, Beispiele, englische Beispiele
];
```

Das Manifest enthält nur feste Werte (kein `t()`, keine Abfragen), denn es wird zwischengespeichert. Texte übersetzt der Kern bei der Ausgabe.

## Was der Kern für das Werkzeug erledigt

Das Werkzeug **beschreibt**, der Kern **prüft**. Niemals selbst nachbauen:

| Thema | Wer | Wie |
|---|---|---|
| Zugang | Kern | `access`, `account` und die Wahl des Administrators (Verwaltung → Werkzeuge: öffentlich, nur mit Konto, aus). Gilt für Seite, Schnittstelle, Kürzel und Sofort-Antwort. |
| Anmeldung, Formular-Kennzeichen (CSRF) | Kern | Jeder POST wird geprüft, bevor Code des Werkzeugs läuft. |
| Tempo | Kern | `rate` im Manifest, sonst 120 Aufrufe in 5 Minuten (Gäste 30), pro Konto oder Adresse. Antwort bei zu vielen: HTTP 429. |
| CSP, Kamera, WebAssembly, Medien | Kern | Angaben `wasm`, `camera` und `media`. Eingebettete Skripte und Stile sind verboten, darum eigene Dateien. |
| Dateien ausliefern | Kern | `?a=asset&f=m/<id>/<datei>`, nur `.js` und `.css` eingeschalteter Werkzeuge. |
| Abrufe ins Netz | Kern | Nur über `smNetChain()`, `smNetOnce()`, `smNetCheckMany()`, `smNetSocket()` (Adressen von Besuchern, prüfen auf öffentliche Ziele) und `smFetchJson()` (fest eingebaute https-Adressen, mit Zwischenspeicher). `curl_…`, `fsockopen` und Ähnliches im Werkzeug lässt der Test durchfallen. |
| Daten | Kern | Tabellen legt `smMigrate()` in `app/lib/db.php` an, Einstellungen über `smSetting()`. Zwischenspeicher: `smCacheGet()`, `smCacheSet()`. |

## Die Teile im Einzelnen

### view.php

Läuft in `app/views/tools.php` und hat diese Helfer:

| Helfer | Wirkung |
|---|---|
| `$g('feld', 'vorgabe')` | Feld aus der Adresse |
| `$form('id', ' data-x')` | öffnet `<form method="get">` mit den versteckten Feldern, schließen mit `</form>` |
| `$sel('name', [wert => text], $aktuell)` | Auswahlliste |
| `$result('id')` | zeigt an dieser Stelle das Ergebnis oder die Fehlermeldung |
| `$ex('2w20')` | Beispiel zum Anklicken (sucht danach) |
| `$me`, `$prefs`, `$de`, `$state` | Konto oder `null`, Einstellungen, Sprache Deutsch?, Bundesland |

Ergebnisse entstehen so: `tool.php` → `query` macht aus den Feldern eine Anfrage wie im Suchfeld, `instant.php` beantwortet sie, `card.php` zeichnet sie, `$result()` setzt sie ein. So rechnen Formular und Suchfeld immer gleich.

### tool.php: Haken

```php
return [
    'query'  => function (callable $g): string { … },        // Felder → Anfrage ('' = nichts zu tun)
    'boot'   => function (?array $me): array { … },          // Startdaten für die App: CF.boot.data
    'open'   => function (?array $me): void { … },           // vor der Seite: Datei senden, weiterleiten (dann exit)
    'post'   => function (array $me): void { … },            // Formular speichern (nur angemeldet), danach geht es zurück zum Werkzeug
    'error'  => function (array $card): string { … },        // Fehlertext statt Karte ('' = Karte zeigen)
    'search' => function (callable $g): string { … },        // Formular in der Karte (?card=<id>&…) → neue Suche
];
```

### api.php: Schnittstelle

```php
return [
    'roll' => function (array $d, ?array $me): array {       // $d = Daten aus CF.api('roll', {…})
        $n = (int)smApiStr($d, 'n', 3);                      // Text aus $d, gekürzt. Adresse: smApiUrl($d, 'url')
        if ($n < 1) throw new SmFail(t('Bitte eine Zahl eingeben.'));   // Meldung an den Benutzer
        return ['rolls' => [random_int(1, 6)]];              // kommt in der App als r.rolls an, {ok: true} ergänzt der Kern
    },
];
```

Jede Aktion muss im Manifest unter `api` stehen. Aufruf: `POST ?a=tools&tool=<id>&api=<aktion>`. Für alle da: `resolve` (Weiterleitungen einer Adresse) und `check` (viele Adressen prüfen) in `app/lib/tools_api.php`, beide nur mit Konto.

### instant.php und card.php: Sofort-Antwort

```php
return function (string $raw, string $l, ?array $me): ?array {   // $raw = Eingabe, $l = klein, ohne doppelte Leerzeichen
    if (!preg_match('/^(würfel|dice)$/u', $l)) return null;       // nicht zuständig: null, die Suche geht weiter
    return ['type' => 'dice', 'rolls' => [random_int(1, 6)]];     // 'type' ist Pflicht, 'module' ergänzt der Kern
};
```

Muster eng fassen und vorn und hinten verankern (`^…$`), sonst schluckt das Werkzeug normale Suchen. `card.php` bekommt `$c` (die Antwort), `$q` (die Anfrage), `$me`, `$inTools` (steht unter dem Formular des Werkzeugs) und `$nf` (Zahl hübsch). Klassen für das Aussehen: `ia__label`, `ia__big`, `ia__form`, `ia__table`, `muted small` (alle in `app/assets/app.css`). Hat ein Werkzeug mehrere Arten von Antworten, unterscheidet `card.php` nach `$c['type']`.

Skripte zur Karte (`card.js`) bekommen die Helfer des Kerns über `window.SM`: `SM.$`, `SM.$$`, `SM.copy(text, knopf)`, `SM.rnd(n)`, `SM.lang`.

### <id>.js: die App

```js
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, input } = CF;

CF.views.wuerfel = {                       // Name = Ordnername
    mount(root, params) {                  // params: Werte aus der Adresse oder von CF.go('wuerfel', {…})
        fill(root, el('div', { class: 'stack' }, btn(T('Würfeln'), 'btn-primary', async () => {
            const r = await CF.api('roll', { n: 1 });
            CF.toast(String(r.rolls[0]));
        })));
        return () => { /* aufräumen beim Verlassen (freiwillig) */ };
    },
};
})();
```

Wichtige Bausteine aus `app/assets/cf/ui.js`:

| Baustein | Zweck |
|---|---|
| `el(tag, {class, text, …}, kinder…)`, `fill(root, …)` | HTML bauen und einsetzen |
| `btn(text, klasse, fn, symbol)`, `ibtn(symbol, titel, fn)`, `input({…})`, `select(…)`, `field(…)` | Bedienelemente |
| `T('Text %s', wert)` | übersetzen (Englisch aus `en.js`) |
| `CF.api('aktion', daten)` | eigene Schnittstelle. Anderes Werkzeug: `CF.api('x', d, { tool: 'kurzlinks' })`, vorher `CF.has('kurzlinks')` |
| `CF.go('qr', { text })` | zu einem anderen Werkzeug springen (prüft selbst, ob es das gibt) |
| `CF.ls.get/set('schlüssel', wert)` | im Browser merken |
| `CF.copy`, `CF.toast`, `CF.msg`, `CF.card`, `CF.modal`, `CF.confirm`, `CF.download` | Kopieren, Meldungen, Kästen, Dialoge, Dateien |
| `CF.boot` | Startdaten: `tool`, `lang`, `user`, `data` (aus dem Haken `boot`) |

## Gemeinsame Bausteine ('uses')

Im Manifest ohne `.js` nennen. Sie werden nach `cf/ui.js` und vor den eigenen Skripten geladen.

| Baustein | Inhalt |
|---|---|
| `kit/calc` | `CF.Calc`: Zahlen lesen und ausgeben (`num`, `fmt`, `money`), Zahlenfeld, Ergebnis-Tabelle |
| `kit/net` | `CF.Net`: Eingabezeile mit Knopf (`askBar`), Aufbau (`shell`), Schlüssel/Wert-Tabelle (`kv`), Warte-Anzeige |
| `kit/time` | `CF.Time`: Zeit anzeigen und lesen (`hms`, `parseDur`), Ton am Ende, Bildschirm wach halten |
| `kit/dev` | `CF.Dev`: Textfeld für Code, Ausgabe-Kasten, Kopier-Knopf, UTF-8, Hex, Base64 |
| `kit/share` | `CF.Share`: QR-Dialog zu einem Link, Säulen-Statistik (braucht `cf/qr`, `cf/render`) |
| `cf/qr`, `cf/render`, `cf/bars` | QR-Code und Strichcodes berechnen und zeichnen |
| `cf/create`, `cf/print` | Codes aus Inhalt, Format und Design erzeugen, drucken, ZIP |
| `cf/numbers`, `cf/gs1`, `cf/ticket`, `cf/parse` | Prüfziffern, GS1, Fahrkarten, Inhalt eines Codes deuten |
| `cf/store`, `cf/engine` | Verlauf im Browser, Scan-Engine (WebAssembly) |

Auf dem Server für alle da: `app/lib/dates.php` (Datum, Feiertage, Arbeitstage), `smParseNumber()`, `smFmtNumber()` in `app/lib/util.php`, `app/lib/net.php` (Abrufe), `app/lib/shortlinks.php` (Kurzlinks, Schnipsel), `app/lib/qr.php` (QR als SVG).

Braucht ein zweites Werkzeug etwas, das bisher in einem Werkzeug steckt, zieht es in `kit/` (Browser) oder `app/lib/` (Server). Nie aus einem anderen Modul-Ordner laden.

## Texte und Übersetzungen

Im Code steht Deutsch: `t('Text')` in PHP, `T('Text')` im Skript. Englisch kommt in `en.php` und `en.js` des Werkzeugs. Texte, die der Kern schon kennt („Kopieren“, „Speichern“ …), braucht man nicht noch einmal. `php tests/run.php` meldet jeden Text ohne englische Fassung.

## Zugang: öffentlich, nur mit Konto, aus

Das Manifest macht einen Vorschlag (`access`, `advice`). Der Administrator entscheidet unter *Verwaltung → Werkzeuge*. Abfragen im Code: `smToolAllowed($id, $me)`, `smToolAccess($id)`, `smToolInfo($id)` (liefert `null`, wenn es das Werkzeug nicht gibt oder es aus ist).

Wer im Kern auf ein bestimmtes Werkzeug verweist (ein Link, ein Knopf), fragt vorher `smToolInfo('id')`, damit nichts ins Leere zeigt.

**Updates:** Ein Update bringt die mitgelieferten Werkzeuge immer wieder mit. Dauerhaft ausschalten geht darum über *Verwaltung → Werkzeuge → Aus*. Eigene Ordner (die kein Release mitbringt) rührt ein Update nie an.

## Prüfen

```sh
php tests/run.php            # Aufbau jedes Werkzeugs, Übersetzungen, Sicherheit, Ein- und Aushängen
php tests/smoke.php          # startet die Suchmaschine und ruft jedes Werkzeug mit allen Dateien auf
php tools/build-release.php  # alles zusammen, dazu der Installer
```

Die Tests prüfen jedes Werkzeug von selbst mit, auch ein neues: Pflichtangaben, Dateien vorhanden, App meldet sich als `CF.views.<id>` an, Aktionen aus dem Manifest stehen in `api.php`, Kürzel gibt es nur einmal, kein eigener Griff ins Netz, alle Texte haben eine englische Fassung.

## Checkliste für ein neues Werkzeug

1. `_beispiel` nach `app/modules/<id>/` kopieren, nicht gebrauchte Dateien löschen.
2. `manifest.php` ausfüllen. Für die Verwaltung `access` und `advice` ehrlich setzen: Fragt das Werkzeug fremde Server oder kostet es Rechenzeit, dann `'login'`.
3. App (`<id>.js`) oder Formular (`view.php` mit `tool.php` → `query`) bauen. Am besten beides: Dann läuft es auch ohne JavaScript.
4. Englische Texte in `en.php` und `en.js`.
5. `php tools/build-release.php` muss durchlaufen.
