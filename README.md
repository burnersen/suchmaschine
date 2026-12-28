<p align="center"><img src="app/assets/icon.svg" width="88" alt=""></p>

<h1 align="center">Suchmaschine ohne Werbung</h1>

<p align="center"><b>Deine eigene Suchmaschine. Ohne Werbung, ohne Tracking, auf deinem eigenen Webspace.</b><br>
Schnelle Ergebnisse von Brave Search oder echte Google-Ergebnisse über DataForSEO, und wenn der Dienst nicht kann, sofort die Suchmaschine deiner Wahl.<br>
Bei normaler privater Nutzung komplett in den kostenlosen Monatskontingenten, mit eingebauter Bremse vor dem Limit.</p>

<p align="center"><a href="README.en.md">English version</a> · <a href="../../releases/latest">Neueste Version herunterladen</a> · <a href="../../releases">Was sich wann geändert hat</a></p>

<p align="center"><img src="docs/de/ergebnisse.png" alt="Ergebnisseite mit Treffern, Top-Meldungen und Kurzinfo" width="820"></p>

Einfach `suchmaschine-install.php` hochladen, im Browser aufrufen, Konto anlegen, optional den Brave-Key einfügen. Das ist die ganze Installation.

Auf dem Server laufen PHP und SQLite, im Browser schlichtes JavaScript und CSS. Keine Frameworks, keine Abhängigkeiten, kein Build-Schritt, keine MySQL-Datenbank. Läuft auf ganz normalem Shared Webhosting.

<table>
  <tr>
    <td align="center"><img src="docs/de/bilder.png" width="400" alt="Bildersuche"><br><sub>Bildersuche</sub></td>
    <td align="center"><img src="docs/de/dunkel.png" width="400" alt="Dunkles Design"><br><sub>Dunkles Design</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/de/werkzeuge.png" width="400" alt="Werkzeuge"><br><sub>Werkzeuge</sub></td>
    <td align="center"><img src="docs/de/verwaltung.png" width="400" alt="Verwaltung"><br><sub>Verwaltung: Key, Name, Logo, Farbe</sub></td>
  </tr>
</table>

Alle Einzelheiten, weitere Bilder und Tipps stehen in der **[ausführlichen Anleitung](ANLEITUNG.md)**.

## Was sie kann

- **Web, Bilder, News, Videos** mit gemischten Ergebnissen wie bei den Großen: Top-Meldungen, „Ähnliche Fragen“, Kurzinfo am Rand.
- **Brave oder echte Google-Ergebnisse** (über DataForSEO, auch Yahoo und Bing) **oder Perplexity**, umschaltbar pro Suche.
- **Ersatz-Suchmaschine nach Wahl**, wenn kein Key da ist, das Limit erreicht ist oder für Gäste: Startpage, DuckDuckGo, Ecosia, Qwant, Google und mehr.
- **Wie bei bezahlten Suchmaschinen:** Domains blockieren oder hochstufen, über 10.800 **Bangs** (`!w`, `!yt` …), eigene **Linsen** für Themen.
- **Bildvorschau** in voller Auflösung mit Vollbild und Diashow, Videos und Playlists direkt abspielen.
- **Rund 50 Werkzeuge:** QR-Studio und Scanner, Passwort-Generator, Video Studio, Kurzlinks, Drop (Dateien von Gerät zu Gerät), Rechner, Wetter mit DWD-Warnungen, Netz- und Entwickler-Werkzeuge. Viele laufen als App auch offline.
- **Lesemodus**, 17 Designs mit Farbmischer, hell und dunkel, Deutsch und Englisch, für Handy und Rechner.
- **Konten** für Familie oder Freunde, jedes mit eigenen Einstellungen und Kontingent.
- **Updates per Knopfdruck**, mit Prüfsumme und Weg zurück.
- **Ohne Werbung, ohne Tracking, ohne fremde Skripte.** Brave sieht die Suchbegriffe, aber nicht, wer sucht.

## Was kostet das?

Bei normaler privater Nutzung nichts. Brave schenkt jedem Plan **5 $ pro Monat**, das reicht für rund 1.000 Suchen. Eine eingebaute **Bremse** hält vor dem Limit an, bevor Kosten entstehen. Zwischenspeicher, Bangs, Werkzeuge und Sofort-Antworten kosten gar nichts. Ganz ohne Key geht es auch, dann sucht immer die Ersatz-Suchmaschine. DataForSEO kostet etwa 0,2 Cent pro Suche, mit Guthaben, das nicht verfällt.

Wie du die Keys bekommst: [Brave einrichten](ANLEITUNG.md#brave-einrichten-api-keys-holen) und [DataForSEO](ANLEITUNG.md#google-yahoo-und-bing-über-dataforseo).

## Installation

Du brauchst Webspace mit **PHP 8.0+** (`pdo_sqlite`, `curl`, `mbstring`, `openssl`) und **HTTPS**.

1. **`suchmaschine-install.php`** aus dem [neuesten Release](../../releases/latest) in einen Ordner auf dem Webspace laden, z. B. `httpdocs/suche/`.
2. Sofort im Browser aufrufen und **„Jetzt installieren“** klicken. Die Datei packt aus und löscht sich selbst.
3. Gleich danach **Konto anlegen** (das erste wird Administrator) und optional den Brave-Key einfügen.
4. In der Verwaltung unter *Update → Schutz der Daten* prüfen, dass „Alles dicht“ steht.

Bei Plesk-Hostern (z. B. Netcup) und unter nginx ist ein kleiner Zusatzschritt nötig, siehe [Daten schützen](ANLEITUNG.md#daten-schützen).

**Aktualisieren** geht in der Verwaltung unter *Update*. **Sichern** heißt: den Ordner `data/` herunterladen, oder die Komplettsicherung unter *Verwaltung → Sicherung* nutzen.

## Für Entwickler

PHP und SQLite, keine Abhängigkeiten. Aufbau: [ARCHITECTURE.md](ARCHITECTURE.md), Bauen mit `php tools/build-release.php`: [BUILD.md](BUILD.md), Mitmachen: [CONTRIBUTING.md](CONTRIBUTING.md), Sicherheit: [SECURITY.md](SECURITY.md).

## Lizenz und Haftung

GNU AGPL v3.0, siehe [LICENSE](LICENSE). Kostenlose Hobby-Software, ohne Gewähr und auf eigene Gefahr. Keine Verbindung zu Brave Software, DataForSEO, Perplexity, Google, Yahoo oder Microsoft.
