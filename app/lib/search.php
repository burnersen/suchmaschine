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
    asort($c, SORT_LOCALE_STRING);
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
