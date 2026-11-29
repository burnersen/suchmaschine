<?php
/* Suchmaschine – Sofort-Antworten: werden vor jedem Suchdienst erkannt und kosten darum kein Guthaben.
   Rechner (eigener Parser, kein eval), Währungen (EZB-Kurse über Frankfurter, einmal am Tag), Einheiten, eigene IP,
   Kalenderwoche, Datum und Uhrzeit, Wetter (Bright Sky/DWD, Open-Meteo, wttr.in), Würfel, Münze, Zufallszahl,
   Timer, Countdown, Passwort-Generator, QR-Code, Kurzlinks. Dazu die Wikipedia-Kurzinfo für Suchdienste ohne Infobox. */
defined('SM_VERSION') || exit;

/** Noch nicht umgezogene Sofort-Antworten (nur während des Umbaus) */
function smLegacyInstant(string $raw, string $l, ?array $me): ?array
{
    // Feste Kurzbefehle
    if (preg_match('/^(qr|qr-?code)\s+(.+)$/isu', $raw, $m)) {
        $text = trim($m[2]);
        if ($text !== '' && strlen($text) <= SM_QR_MAX) return ['type' => 'qr', 'text' => $text];
    }
    if (preg_match('/^(kurz|kürzen|kurzlink|short|shorten|shortlink)\s+(\S+)$/iu', $raw, $m)) {
        return ['type' => 'short', 'url' => smCleanShortTarget($m[2]), 'raw' => $m[2]];
    }

    return null;
}

/* ---------- Rechner: eigener kleiner Parser, kein eval ---------- */

/* ---------- Währungen: Kurse der EZB über Frankfurter, einmal am Tag geholt und gespeichert ---------- */

/* ---------- Einheiten ---------- */

/* ---------- Kalenderwoche ---------- */

/* ---------- Countdown ---------- */

/* ---------- Abrufen von kostenlosen Diensten (fest eingebaute Adressen, mit Zwischenspeicher) ---------- */

/* ---------- Wetter: Bright Sky (Deutscher Wetterdienst), Open-Meteo (DWD-Modell ICON), wttr.in ---------- */

/* ---------- Wikipedia-Kurzinfo (wenn der Suchdienst keine Infobox liefert) ---------- */

function smWikiCard(string $q): ?array
{
    $q = trim(preg_replace('/\b(site|filetype|ext|intitle|inbody|inpage|lang|loc):\S+/i', '', $q));
    $q = trim(str_replace(['"', '+'], ' ', $q));
    if (mb_strlen($q) < 3 || mb_strlen($q) > 80 || str_word_count($q) > 6) return null;
    $lang = smLang();
    $d = smFetchJson('https://' . $lang . '.wikipedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'generator' => 'search', 'gsrsearch' => $q, 'gsrlimit' => 1,
        'prop' => 'extracts|pageimages|info', 'exintro' => 1, 'explaintext' => 1, 'exsentences' => 4, 'inprop' => 'url',
        'piprop' => 'thumbnail', 'pithumbsize' => 320, 'redirects' => 1,
    ]), 86400, 4);
    $p = $d['query']['pages'][0] ?? null;
    if (!is_array($p) || empty($p['title']) || empty($p['extract'])) return null;
    // Nur zeigen, wenn der Artikel wirklich zur Suche passt
    $norm = function (string $s) { return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($s)); };
    $t = $norm((string)$p['title']);
    $n = $norm($q);
    if ($t === '' || (mb_strpos($n, $t) === false && mb_strpos($t, $n) === false)) {
        similar_text($t, $n, $pct);
        if ($pct < 70) return null;
    }
    if (preg_match('/(steht für|may refer to|ist der Name folgender|bezeichnet:)/u', (string)$p['extract'])) return null;
    $url = smLink($p['fullurl'] ?? '');
    $thumb = (string)($p['thumbnail']['source'] ?? '');
    return [
        'title' => smPlain((string)$p['title']), 'subtitle' => '', 'desc' => mb_substr(smPlain((string)$p['extract']), 0, 700), 'url' => $url,
        'website' => '', 'thumb' => $thumb !== '' && strpos($thumb, 'https://upload.wikimedia.org/') === 0 ? smImgProxyUrl($thumb) : '',
        'attrs' => [], 'profiles' => [], 'source' => 'Wikipedia', 'license' => 'CC BY-SA 4.0',
    ];
}

/* ---------- Datumsrechner, Alter, Feiertage (seit 1.4.1) ---------- */

