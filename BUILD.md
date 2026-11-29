# Selbst bauen: vom Quellcode zur einen Installationsdatei

*English summary at the end.*

Nutzer bekommen genau **eine Datei**: `suchmaschine-install.php`. Hochladen, im Browser aufrufen, fertig. Im Quellcode ist das Programm dagegen auf viele kleine Dateien verteilt, damit man sich zurechtfindet. Diese Anleitung zeigt, wie aus dem Quellcode die eine Datei wird, und zwar so, dass jeder es auf dem eigenen Rechner nachmachen und mit dem offiziellen Release vergleichen kann.

## Kurzfassung

```sh
git clone https://github.com/burnersen/suchmaschine.git
cd suchmaschine
php tools/build-release.php
```

Danach liegt in `dist/` die fertige `suchmaschine-install.php`. Mehr braucht es nicht: kein Composer, kein npm, kein Docker, keine Internetverbindung.

## Was man braucht

- **PHP 8.0 oder neuer** auf der Kommandozeile (`php -v`)
- Erweiterungen: `pdo_sqlite`, `curl`, `mbstring`, `openssl` (fast immer schon dabei). Für die Tests mit Unterschrift zusätzlich `sodium`, für das ZIP `zip`, fürs App-Symbol `gd`. Fehlt etwas davon, sagt das Skript Bescheid.
- Sonst nichts. Kein Build-Werkzeug, keine Pakete aus dem Netz.

## Was beim Bauen passiert

`php tools/build-release.php` macht der Reihe nach:

| Schritt | Was | Wo im Code |
|---|---|---|
| 1 | Version aus `index.php` lesen (`define('SM_VERSION', …)`) | `tools/build-release.php` |
| 2 | Dateiliste: `index.php`, `LICENSE` und alles unter `app/` (auch jedes Werkzeug unter `app/modules/`), nach Namen sortiert, dazu die erzeugte `app/release.json` | ebenda |
| 3 | Jede PHP-Datei mit `php -l` auf Syntaxfehler prüfen | ebenda |
| 4 | Tests: `tests/run.php` (Rechner, Datum, Sicherheit, Übersetzungen …) und `tests/smoke.php` (Suchmaschine wirklich starten, einrichten, jede Seite aufrufen) | `tests/` |
| 5 | Installer zusammensetzen: Vorlage `tools/installer-template.php`, dahinter eine Zeile pro Datei | ebenda |
| 6 | Fertigen Installer zurücklesen, jede Prüfsumme kontrollieren und ihn mit `tests/smoke.php` echt installieren | ebenda |
| 7 | Unterschreiben, falls ein geheimer Schlüssel da ist (siehe unten) | ebenda |
| 8 | ZIP zum Entpacken von Hand und `SHA256SUMS` schreiben | ebenda |

Bricht ein Schritt ab, steht dabei, warum. Mit `--skip-tests` geht es schneller (nur zum Ausprobieren, nie für ein Release).

## So ist die Installationsdatei aufgebaut

```
<?php
… Installer: prüft PHP, zeigt eine Seite mit „Jetzt installieren“, schreibt die Dateien …
__halt_compiler();
index.php<TAB>sha256-Prüfsumme<TAB>Inhalt als Base64
LICENSE<TAB>…<TAB>…
app/lib/auth.php<TAB>…<TAB>…
…
```

- Oben steht ganz normales PHP (`tools/installer-template.php`), lesbar mit jedem Editor.
- `__halt_compiler();` beendet das PHP-Programm. Alles danach liest PHP nicht als Code, der Installer liest es als Daten.
- Pro Datei eine Zeile: Pfad, SHA-256 des Inhalts, Inhalt in Base64. Der Installer prüft jede Prüfsumme, bevor er schreibt, und schreibt nur nach `index.php`, `LICENSE` und `app/`. Der Ordner `data/` (Konten, Keys, Datenbank) wird nie angefasst.
- Dasselbe Format nimmt die Update-Funktion in der Verwaltung (`smPayloadParse()` in `app/lib/update.php`).

Man kann die Datei also jederzeit auseinandernehmen und nachsehen, was drin ist:

```sh
php -r '$r = file_get_contents("dist/suchmaschine-install.php");
foreach (explode("\n", substr($r, strpos($r, "__halt_compiler();") + 18)) as $l)
    if (trim($l) !== "") echo explode("\t", $l)[0], "\n";'
```

## Mit dem offiziellen Release vergleichen

Der Bau ist **wiederholbar**: gleicher Quellcode ergibt Byte für Byte dieselbe `suchmaschine-install.php` (keine Zeitstempel, feste Reihenfolge). So prüfst du, ob ein Release wirklich aus dem veröffentlichten Quellcode stammt:

```sh
git checkout 1.5.0                      # den Tag des Releases
php tools/build-release.php
sha256sum dist/suchmaschine-install.php # mit SHA256SUMS aus dem Release vergleichen
```

Nur das ZIP kann abweichen, weil ZIP-Dateien das Änderungsdatum der Dateien enthalten.

## Release auf GitHub

`.github/workflows/release.yml` führt **denselben Befehl** aus (`php tools/build-release.php --require-signature`) und hängt die Dateien an das Release. Auslösen: einen Tag wie `1.5.0` pushen oder unter *Actions → Release → Run workflow*. Text fürs Release: `docs/release-notes/<Version>.md`.

`.github/workflows/check.yml` baut und testet bei jedem Push und Pull Request, mit PHP 8.0 und 8.3.

## Updates unterschreiben (freiwillig)

Die Prüfsummen schützen vor kaputten Downloads, aber nicht davor, dass jemand ein Release austauscht. Dafür gibt es eine Unterschrift (Ed25519):

1. Einmalig ein Schlüsselpaar erzeugen: `php tools/sign-key.php`
2. Den **geheimen** Schlüssel auf GitHub speichern: *Settings → Secrets and variables → Actions → New repository secret*, Name `SM_SIGN_KEY`. Niemals committen oder weitergeben.
3. Den **öffentlichen** Schlüssel in `app/lib/update.php` bei `const SM_UPDATE_PUBKEY = '';` eintragen und committen.
4. Ab dem nächsten Release legt der Workflow `suchmaschine-install.php.sig` daneben. Installationen mit dieser Version spielen danach nur noch Updates mit gültiger Unterschrift ein.

Für dieses Repository ist das zurzeit **nicht** eingeschaltet (von 1.5.4 bis 1.5.5 war es das). Updates werden über die Prüfsummen kontrolliert.

Reihenfolge beachten: erst das Secret, dann den öffentlichen Schlüssel. Fehlt das Secret, bricht der Release-Workflow absichtlich ab, statt ein Release zu bauen, das keiner einspielen kann. Lokal bauen geht auch ohne Schlüssel, die Datei lässt sich ganz normal installieren.

## Eigene Releases mit eigenem Schlüssel (Fork)

Wer das Projekt forkt und eigene Releases baut, braucht nichts im Code zu ändern:

1. Eigenes Schlüsselpaar erzeugen: `php tools/sign-key.php`, den geheimen Teil im eigenen Fork als Secret `SM_SIGN_KEY` speichern.
2. Den öffentlichen Schlüssel in `app/lib/update.php` bei `SM_UPDATE_PUBKEY` eintragen, damit die eigenen Releases damit gebaut werden (der Release-Workflow prüft, dass Schlüssel und Secret zusammenpassen).
3. Bestehende Installationen, die künftig Updates aus dem Fork holen sollen, bekommen in `data/config.php` zwei Zeilen:

```php
return array (
  'db' => '…',                 // steht schon drin, nicht ändern
  'secret' => '…',             // steht schon drin, nicht ändern
  'update_url' => 'https://api.github.com/repos/NAME/REPO/releases/latest',
  'update_pubkey' => 'DEIN-ÖFFENTLICHER-SCHLÜSSEL',
);
```

Das geht absichtlich nur über die Datei und nicht in der Verwaltung im Browser: Wer nur ein Admin-Passwort erbeutet, kann so weder die Update-Quelle noch den Schlüssel umstellen.

## Wo was im Quellcode steht

Die Übersicht steht in [ARCHITECTURE.md](ARCHITECTURE.md): Ordner, Weg einer Anfrage, welche Datei im Kern wofür zuständig ist. Kurz:

```
index.php            Einstieg: Version, Pfade, lädt app/lib/, startet den Ablauf
app/lib/             der Kern, eine Datei pro Thema (router.php, page_*.php, auth.php, db.php, modules.php …)
app/modules/<id>/    die Werkzeuge, ein Ordner pro Werkzeug (manifest.php und was es sonst braucht)
app/views/           HTML-Vorlagen des Kerns
app/lang/en.php      englische Texte des Kerns
app/assets/          CSS, JavaScript, Schriften, Töne, Symbole, gemeinsame Bausteine der Werkzeug-Apps (cf/, kit/)
tests/               run.php (Funktionen, Module), smoke.php (alles einmal durchklicken)
tools/               build-release.php, installer-template.php, sign-key.php, js-strings.php
```

Eine neue PHP-Datei in `app/lib/` muss in `index.php` in die Liste der geladenen Dateien. Alles unter `app/` landet automatisch im Installer, also auch jeder Ordner unter `app/modules/`.

**Ein neues Werkzeug** ist ein neuer Ordner unter `app/modules/`: `_beispiel` kopieren, umbenennen, anpassen. Mehr steht in [app/modules/README.md](app/modules/README.md). Die Tests prüfen jedes Werkzeug von selbst mit: Aufbau, englische Texte (`t('…')` in PHP, `T('…')` im JavaScript, auch einzeln mit `php tools/js-strings.php`), kein eigener Griff ins Netz.

## Die Dateiliste eines Releases (app/release.json)

Beim Bauen entsteht zusätzlich `app/release.json` mit der Version und der Liste aller Dateien unter `app/`. Die Datei steht nicht im Quellcode, nur im Installer. Ein späteres Update liest sie, bevor es schreibt, und räumt danach genau das weg, was das alte Release mitgebracht hat und das neue nicht mehr. Eigene Dateien, etwa ein selbst gebautes Werkzeug unter `app/modules/`, stehen in keiner Liste und bleiben darum immer liegen. Installationen von vor 4.0 kennen die Liste noch nicht: Dort räumt die Suchmaschine beim ersten Aufruf nach dem Update einmalig die alten Sammeldateien weg (`smAfterUpdate()` in `app/lib/update.php`).

---

## English summary

Users get **one file**, `suchmaschine-install.php`. To build it yourself: `git clone …`, then `php tools/build-release.php` (PHP 8.0+, no other tools). The script checks syntax, runs `tests/run.php` and `tests/smoke.php`, packs `index.php`, `LICENSE` and everything under `app/` behind `__halt_compiler();` as one line per file (path, SHA-256, base64), reads it back, installs it for real in a temporary folder, optionally signs it (`SM_SIGN_KEY`, Ed25519, keys from `php tools/sign-key.php`) and writes a ZIP plus `SHA256SUMS`. The build is reproducible: the same source gives the same installer byte for byte, so anyone can compare their build with an official release. The GitHub release workflow runs exactly the same command. The build also adds a generated `app/release.json` (version and file list): a later update removes exactly the files an older release shipped and the new one no longer has, and never touches your own files such as a custom tool folder under `app/modules/`. Tools are modules, one folder each, see `app/modules/README.md` and `ARCHITECTURE.md`.
