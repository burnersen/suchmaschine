<?php
/* Suchmaschine – Grundlagen der Suche, für alle Suchdienste gleich: Länder, Sprachen, Zeiträume und kleine Helfer
   zum Eindampfen der Antworten. Was ein einzelner Dienst (z. B. Brave) anders macht, steht in app/providers/. */
defined('SM_VERSION') || exit;

/** Fehler mit verständlicher Meldung für die Seite */
class SmSearchError extends RuntimeException
{
}

/** Länder, die Brave kennt (Code => Name) */
function smCountries(): array
{
    $c = [
        'ALL' => t('Alle Regionen'), 'AR' => t('Argentinien'), 'AU' => t('Australien'), 'AT' => t('Österreich'), 'BE' => t('Belgien'),
        'BR' => t('Brasilien'), 'CA' => t('Kanada'), 'CL' => t('Chile'), 'CN' => t('China'), 'DK' => t('Dänemark'), 'FI' => t('Finnland'),
        'FR' => t('Frankreich'), 'DE' => t('Deutschland'), 'HK' => t('Hongkong'), 'IN' => t('Indien'), 'ID' => t('Indonesien'),
        'IT' => t('Italien'), 'JP' => t('Japan'), 'KR' => t('Südkorea'), 'MY' => t('Malaysia'), 'MX' => t('Mexiko'),
        'NL' => t('Niederlande'), 'NZ' => t('Neuseeland'), 'NO' => t('Norwegen'), 'PH' => t('Philippinen'), 'PL' => t('Polen'),
        'PT' => t('Portugal'), 'RU' => t('Russland'), 'SA' => t('Saudi-Arabien'), 'ZA' => t('Südafrika'), 'ES' => t('Spanien'),
        'SE' => t('Schweden'), 'CH' => t('Schweiz'), 'TW' => t('Taiwan'), 'TR' => t('Türkei'), 'GB' => t('Vereinigtes Königreich'),
        'US' => t('Vereinigte Staaten'),
    ];
    $all = ['ALL' => $c['ALL']];
    unset($c['ALL']);
    $key = function (string $s): string { return strtr($s, ['Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u']); };   // SORT_LOCALE_STRING ist ab PHP 8.6 veraltet
    uasort($c, function ($a, $b) use ($key) { return strcasecmp($key($a), $key($b)); });
    return $all + $c;
}

/** Sprachen der Ergebnisse (Code => Name) */
function smSearchLangs(): array
{
    $l = [
        'ar' => 'العربية', 'bg' => 'Български', 'ca' => 'Català', 'cs' => 'Čeština', 'da' => 'Dansk', 'de' => 'Deutsch',
        'en' => 'English', 'en-gb' => 'English (UK)', 'es' => 'Español', 'et' => 'Eesti', 'eu' => 'Euskara', 'fi' => 'Suomi',
        'fr' => 'Français', 'gl' => 'Galego', 'he' => 'עברית', 'hi' => 'हिन्दी', 'hr' => 'Hrvatski', 'hu' => 'Magyar',
        'is' => 'Íslenska', 'it' => 'Italiano', 'jp' => '日本語', 'ko' => '한국어', 'lt' => 'Lietuvių', 'lv' => 'Latviešu',
        'ms' => 'Bahasa Melayu', 'nb' => 'Norsk bokmål', 'nl' => 'Nederlands', 'pl' => 'Polski', 'pt-br' => 'Português (Brasil)',
        'pt-pt' => 'Português (Portugal)', 'ro' => 'Română', 'ru' => 'Русский', 'sk' => 'Slovenčina', 'sl' => 'Slovenščina',
        'sr' => 'Српски', 'sv' => 'Svenska', 'th' => 'ไทย', 'tr' => 'Türkçe', 'uk' => 'Українська', 'vi' => 'Tiếng Việt',
        'zh-hans' => '中文 (简体)', 'zh-hant' => '中文 (繁體)',
    ];
    return $l;
}

/** Zeitraum-Filter: Wert in der Adresse => Bezeichnung (ph = letzte Stunde: Brave nimmt den letzten Tag, danach wird gefiltert) */
function smFreshness(): array
{
    return ['' => t('Beliebige Zeit'), 'ph' => t('Letzte Stunde'), 'pd' => t('Letzte 24 Stunden'), 'pw' => t('Letzte Woche'), 'pm' => t('Letzter Monat'), 'py' => t('Letztes Jahr')];
}

/** Prüft einen Key des Dienstes $id (Standard: Brave) mit einer echten Suche. Liefert Fehlertext oder ''. */
function smTestKey(string $key, string $id = 'brave'): string
{
    return smProvTest($id, $key);
}

/* ---------- Antworten auf das Nötige eindampfen ---------- */

/** Nur Bilder über Braves Bild-Proxy (keine fremden Server, die Besucher sehen könnten) */
function smImg($src): string
{
    $src = is_string($src) ? $src : '';
    return strpos($src, 'https://imgs.search.brave.com/') === 0 ? $src : '';
}

/**
 * Vorschaubild von anderen Diensten als Brave (z. B. Google über DataForSEO, YouTube): nie direkt in den Browser,
 * sondern über den Bild-Proxy des eigenen Servers (signiert, nur öffentliche Adressen, nur echte Bilder).
 * Nur bekannte Bildserver, sonst ''. Ist der Bild-Proxy aus, gibt es keine Vorschau.
 */
function smImgExt($src): string
{
    $src = is_string($src) ? $src : '';
    if ($src === '' || strlen($src) > 2000) return '';
    if (strpos($src, 'https://imgs.search.brave.com/') === 0) return $src;
    $host = strtolower((string)parse_url($src, PHP_URL_HOST));
    if (strpos($src, 'https://') !== 0 || !preg_match('/(^|\.)(gstatic\.com|ytimg\.com|ggpht\.com|googleusercontent\.com)$|^api\.dataforseo\.com$/', $host)) return '';
    return smImgProxyUrl($src);
}

/**
 * Adresse zum Einbetten eines Videos (YouTube ohne Cookies, Vimeo ohne Tracking) oder ''.
 * Nur für Konten, die das in den Einstellungen wollen. Der Player lädt erst beim Klick.
 */
function smVideoEmbed(string $url): string
{
    $p = parse_url($url);
    $host = strtolower(preg_replace('/^(www\.|m\.)/i', '', (string)($p['host'] ?? '')));
    $id = '';
    if ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
        parse_str((string)($p['query'] ?? ''), $q);
        $id = is_string($q['v'] ?? null) ? $q['v'] : '';
        if ($id === '' && preg_match('~^/(shorts|embed|live)/([A-Za-z0-9_-]{11})~', (string)($p['path'] ?? ''), $m)) $id = $m[2];
    } elseif ($host === 'youtu.be') {
        $id = substr((string)($p['path'] ?? ''), 1, 11);
    } elseif ($host === 'vimeo.com' && preg_match('~^/(\d{4,12})(/|$)~', (string)($p['path'] ?? ''), $m)) {
        return 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&autoplay=1';
    }
    return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0' : '';
}

function smLink($url): string
{
    $url = is_string($url) ? $url : '';
    return preg_match('~^https?://~i', $url) ? $url : '';
}

function smHostOf(array $r): string
{
    $h = (string)($r['meta_url']['hostname'] ?? '');
    if ($h === '') $h = (string)parse_url((string)($r['url'] ?? ''), PHP_URL_HOST);
    return smHost($h);
}
