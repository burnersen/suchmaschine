<?php
/* Suchmaschine – Brave Search API: Länder, Sprachen, Zeiträume und das Eindampfen der Antworten (Web, Bilder, News, Videos).
   Die Anfrage selbst baut providers.php, zusammen mit den anderen Suchdiensten. */
defined('SM_VERSION') || exit;

const SM_API = 'https://api.search.brave.com/res/v1/';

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

/** Prüft einen Brave-Key mit einer echten Suche. Liefert Fehlertext oder ''. */
function smTestKey(string $key): string
{
    return smProvTest('brave', $key);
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

function smNormWeb(array $d): array
{
    $web = [];
    foreach ($d['web']['results'] ?? [] as $r) {
        $url = smLink($r['url'] ?? '');
        if ($url === '') continue;
        $links = [];
        foreach (array_merge((array)($r['cluster'] ?? []), (array)($r['deep_results']['buttons'] ?? [])) as $c) {
            if (!is_array($c) || ($u = smLink($c['url'] ?? '')) === '' || $u === $url) continue;
            $links[$u] = ['title' => smPlain((string)($c['title'] ?? $u)), 'url' => $u];
            if (count($links) >= 4) break;
        }
        $web[] = [
            'title'   => (string)($r['title'] ?? $url),
            'url'     => $url,
            'desc'    => (string)($r['description'] ?? ''),
            'host'    => smHostOf($r),
            'site'    => smPlain((string)($r['profile']['name'] ?? '')),
            'path'    => (string)($r['meta_url']['path'] ?? ''),
            'favicon' => smImg($r['meta_url']['favicon'] ?? ''),
            'age'     => (string)($r['age'] ?? ''),
            'ts'      => smParseTime($r['page_age'] ?? ''),
            'thumb'   => smImg($r['thumbnail']['src'] ?? ''),
            'links'   => array_values($links),
        ];
    }

    $news = smNormNews(['results' => $d['news']['results'] ?? []])['results'];
    $videos = smNormVideos(['results' => $d['videos']['results'] ?? []])['results'];

    $faq = [];
    foreach ($d['faq']['results'] ?? [] as $f) {
        $u = smLink($f['url'] ?? '');
        if (empty($f['question']) || empty($f['answer'])) continue;
        $faq[] = ['q' => smPlain((string)$f['question']), 'a' => (string)$f['answer'], 'title' => smPlain((string)($f['title'] ?? '')), 'url' => $u, 'host' => smHostOf($f)];
        if (count($faq) >= 5) break;
    }

    $disc = [];
    foreach ($d['discussions']['results'] ?? [] as $r) {
        $u = smLink($r['url'] ?? '');
        if ($u === '') continue;
        $data = (array)($r['data'] ?? []);
        $disc[] = [
            'title' => smPlain((string)($data['title'] ?? $r['title'] ?? $u)), 'url' => $u, 'host' => smHostOf($r),
            'forum' => smPlain((string)($data['forum_name'] ?? '')), 'answers' => (int)($data['num_answers'] ?? 0),
            'desc'  => (string)($data['question'] ?? $r['description'] ?? ''), 'age' => (string)($r['age'] ?? ''),
            'favicon' => smImg($r['meta_url']['favicon'] ?? ''),
        ];
        if (count($disc) >= 4) break;
    }

    $info = null;
    $ib = $d['infobox']['results'][0] ?? null;
    if (is_array($ib) && !empty($ib['title'])) {
        $attrs = [];
        foreach ((array)($ib['attributes'] ?? []) as $a) {
            if (is_array($a) && count($a) >= 2 && is_scalar($a[0]) && is_scalar($a[1]) && $a[1] !== '') $attrs[] = [smPlain((string)$a[0]), smPlain((string)$a[1])];
            if (count($attrs) >= 8) break;
        }
        $profiles = [];
        foreach ((array)($ib['profiles'] ?? []) as $p) {
            if (is_array($p) && ($u = smLink($p['url'] ?? '')) !== '') $profiles[] = ['name' => smPlain((string)($p['long_name'] ?? $p['name'] ?? smHost((string)parse_url($u, PHP_URL_HOST)))), 'url' => $u];
            if (count($profiles) >= 6) break;
        }
        $src = '';
        foreach ((array)($ib['providers'] ?? []) as $p) {
            if (is_array($p) && !empty($p['name'])) { $src = smPlain((string)$p['name']); break; }
        }
        $info = [
            'title'    => smPlain((string)$ib['title']),
            'subtitle' => smPlain((string)($ib['description'] ?? $ib['label'] ?? '')),
            'desc'     => smPlain((string)($ib['long_desc'] ?? '')),
            'url'      => smLink($ib['url'] ?? ''),
            'website'  => smLink($ib['website_url'] ?? ''),
            'thumb'    => smImg($ib['thumbnail']['src'] ?? ''),
            'attrs'    => $attrs,
            'profiles' => $profiles,
            'source'   => $src,
        ];
    }

    // Reihenfolge wie bei Brave: Webtreffer, dazwischen News, Videos, Fragen, Diskussionen
    $order = [];
    $seen = [];
    foreach ($d['mixed']['main'] ?? [] as $m) {
        $type = (string)($m['type'] ?? '');
        if ($type === 'web' && isset($m['index'], $web[(int)$m['index']])) {
            $order[] = ['web', (int)$m['index']];
            $seen[(int)$m['index']] = true;
        } elseif (in_array($type, ['news', 'videos', 'faq', 'discussions'], true) && !isset($seen[$type])) {
            $order[] = [$type];
            $seen[$type] = true;
        }
    }
    foreach ($web as $i => $_) if (!isset($seen[$i])) $order[] = ['web', $i];
    foreach (['news', 'videos', 'faq', 'discussions'] as $t) {
        if (!isset($seen[$t])) $order[] = [$t];
    }

    return [
        'results'     => $web,
        'news'        => $news,
        'videos'      => $videos,
        'faq'         => $faq,
        'discussions' => $disc,
        'infobox'     => $info,
        'order'       => $order,
        'more'        => (bool)($d['query']['more_results_available'] ?? false),
        'altered'     => isset($d['query']['altered']) ? (string)$d['query']['altered'] : null,
    ];
}

function smNormImages(array $d): array
{
    $out = [];
    foreach ($d['results'] ?? [] as $r) {
        $thumb = smImg($r['thumbnail']['src'] ?? '');
        $page = smLink($r['url'] ?? '');
        if ($thumb === '' || $page === '') continue;
        $out[] = [
            'title'  => smPlain((string)($r['title'] ?? '')),
            'page'   => $page,
            'src'    => smLink($r['properties']['url'] ?? ''),
            'thumb'  => $thumb,
            'host'   => smHost((string)($r['source'] ?? smHostOf($r))),
            'w'      => (int)($r['properties']['width'] ?? $r['thumbnail']['width'] ?? 0),
            'h'      => (int)($r['properties']['height'] ?? $r['thumbnail']['height'] ?? 0),
            'tw'     => (int)($r['thumbnail']['width'] ?? 0),
            'th'     => (int)($r['thumbnail']['height'] ?? 0),
            'favicon' => smImg($r['meta_url']['favicon'] ?? ''),
        ];
    }
    return ['results' => $out, 'more' => false, 'altered' => isset($d['query']['altered']) ? (string)$d['query']['altered'] : null];
}

function smNormNews(array $d): array
{
    $out = [];
    foreach ($d['results'] ?? [] as $r) {
        $u = smLink($r['url'] ?? '');
        if ($u === '') continue;
        $out[] = [
            'title'   => (string)($r['title'] ?? $u),
            'url'     => $u,
            'desc'    => (string)($r['description'] ?? ''),
            'host'    => smHostOf($r),
            'source'  => smPlain((string)($r['profile']['name'] ?? $r['source']['name'] ?? '')),
            'favicon' => smImg($r['meta_url']['favicon'] ?? ''),
            'age'     => (string)($r['age'] ?? ''),
            'ts'      => smParseTime($r['page_age'] ?? ''),
            'thumb'   => smImg($r['thumbnail']['src'] ?? ''),
            'breaking' => !empty($r['breaking']),
        ];
    }
    return ['results' => $out, 'more' => (bool)($d['query']['more_results_available'] ?? count($out) >= 20),
            'altered' => isset($d['query']['altered']) ? (string)$d['query']['altered'] : null];
}

function smNormVideos(array $d): array
{
    $out = [];
    foreach ($d['results'] ?? [] as $r) {
        $u = smLink($r['url'] ?? '');
        if ($u === '') continue;
        $v = (array)($r['video'] ?? []);
        $out[] = [
            'title'    => (string)($r['title'] ?? $u),
            'url'      => $u,
            'desc'     => (string)($r['description'] ?? ''),
            'host'     => smHostOf($r),
            'favicon'  => smImg($r['meta_url']['favicon'] ?? ''),
            'age'      => (string)($r['age'] ?? ''),
            'ts'       => smParseTime($r['page_age'] ?? ''),
            'thumb'    => smImg($r['thumbnail']['src'] ?? $v['thumbnail']['src'] ?? ''),
            'duration' => smPlain((string)($v['duration'] ?? '')),
            'creator'  => smPlain((string)($v['creator'] ?? $v['publisher'] ?? '')),
            'views'    => (int)($v['views'] ?? 0),
        ];
    }
    return ['results' => $out, 'more' => (bool)($d['query']['more_results_available'] ?? count($out) >= 20),
            'altered' => isset($d['query']['altered']) ? (string)$d['query']['altered'] : null];
}

/* ---------- „Powered by Brave“: Hinweis auf Brave, wie es die Nutzungsbedingungen der Search API (4 d) vorsehen ----------
   Freiwillig, aber wenn, dann gut sichtbar mit dem Wortlaut „POWERED BY BRAVE“ und Braves Logo.
   Das Logo gehört Brave und liegt darum nicht im Quellcode. Der eigene Server holt die offizielle Datei
   einmal bei brave.com und liefert sie danach selbst aus: Besucher laden nichts von fremden Servern. */

const SM_BRAVE_LOGO_SRC = 'https://brave.com/static-assets/images/brave-logo-sans-text.svg';
const SM_BRAVE_API_PAGE = 'https://brave.com/search/api/';

function smBraveLogoFile(): string
{
    return SM_DATA_DIR . '/brave-logo.svg';
}

/** Zeigt diese Installation den Hinweis? Nur wenn Brave wirklich eingerichtet ist. */
function smBraveCredit(): bool
{
    if (!smHasUsersSafe()) return false;
    try {
        return smProvActive('brave');
    } catch (Throwable $e) {
        return false;
    }
}

/** Nur ein schlichtes SVG ohne Ausführbares annehmen */
function smBraveLogoOk(string $svg): bool
{
    return strlen($svg) > 100 && strlen($svg) < 100000
        && preg_match('/^\s*(<\?xml[^>]*>\s*)?<svg[\s>]/i', $svg)
        && !preg_match('/<script|<foreignObject|<image|\son[a-z]+\s*=|javascript:|xlink:href\s*=\s*["\']?(?!#)|href\s*=\s*["\']?(?!#)/i', $svg);
}

/** Offizielles Logo holen, falls es noch nicht da ist. Klappt das nicht, frühestens nach einem Tag wieder versuchen. */
function smBraveLogoFetch(): bool
{
    $file = smBraveLogoFile();
    if (is_file($file)) return true;
    $miss = SM_DATA_DIR . '/brave-logo.miss';
    if (is_file($miss) && time() - (int)@filemtime($miss) < 86400) return false;
    if (!function_exists('curl_init') || !is_dir(SM_DATA_DIR)) return false;
    $ch = curl_init(SM_BRAVE_LOGO_SRC);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_USERAGENT => 'Suchmaschine/' . SM_VERSION,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $svg = curl_exec($ch);
    $ok = is_string($svg) && (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200 && smBraveLogoOk($svg);
    curl_close($ch);
    if ($ok && @file_put_contents($file, $svg, LOCK_EX) !== false) {
        @unlink($miss);
        return true;
    }
    @touch($miss);
    return false;
}

/** Adresse des Logos auf dem eigenen Server oder '' (dann steht nur der Schriftzug da) */
function smBraveLogoUrl(): string
{
    static $u = null;
    if ($u === null) $u = smBraveLogoFetch() ? smUrl(['a' => 'bravelogo', 'v' => (string)@filemtime(smBraveLogoFile())]) : '';
    return $u;
}

/** Das Abzeichen. $big: groß für die Startseite, sonst klein für die Fußzeile. */
function smBraveBadge(bool $big = false): string
{
    $logo = smBraveLogoUrl();
    return '<a class="bravebadge' . ($big ? ' bravebadge--big' : '') . ($logo === '' ? ' bravebadge--text' : '') . '" href="' . h(SM_BRAVE_API_PAGE)
        . '" rel="noopener noreferrer" target="_blank" title="' . h(t('Die Suchergebnisse kommen von der Brave Search API')) . '">'
        . ($logo !== '' ? '<img class="bravebadge__logo" src="' . h($logo) . '" alt="Brave" width="' . ($big ? 21 : 14) . '" height="' . ($big ? 24 : 16) . '">' : '')
        . '<span class="bravebadge__text"><span class="bravebadge__pre">POWERED BY</span> <span class="bravebadge__name">BRAVE</span></span></a>';
}
