<?php
/* Suchmaschine – Ausweich-Suchmaschine: wohin eine Suche geht, wenn Brave nicht kann (kein Key, Limit erreicht, gestört)
   und immer für Gäste. Auswahl aus festen Vorschlägen oder eigene Adresse mit {q}, pro Installation und pro Konto. */
defined('SM_VERSION') || exit;

/**
 * Zur Auswahl stehende Suchmaschinen: Adresse der Websuche mit {q} => [Name, Bilder, News, Videos].
 * Die Reiter-Adressen sorgen dafür, dass eine Bildersuche auch bei der anderen Suchmaschine in deren Bildersuche landet.
 */
function smFallbackEngines(): array
{
    return [
        'https://www.startpage.com/do/search?q={q}' => ['Startpage', 'https://www.startpage.com/do/search?cat=images&q={q}',
            'https://www.startpage.com/do/search?cat=news&q={q}', 'https://www.startpage.com/do/search?cat=video&q={q}'],
        'https://duckduckgo.com/?q={q}' => ['DuckDuckGo', 'https://duckduckgo.com/?q={q}&iax=images&ia=images',
            'https://duckduckgo.com/?q={q}&iar=news&ia=news', 'https://duckduckgo.com/?q={q}&iax=videos&ia=videos'],
        'https://search.brave.com/search?q={q}' => ['Brave Search', 'https://search.brave.com/images?q={q}',
            'https://search.brave.com/news?q={q}', 'https://search.brave.com/videos?q={q}'],
        'https://www.ecosia.org/search?q={q}' => ['Ecosia', 'https://www.ecosia.org/images?q={q}',
            'https://www.ecosia.org/news?q={q}', 'https://www.ecosia.org/videos?q={q}'],
        'https://www.qwant.com/?q={q}' => ['Qwant', 'https://www.qwant.com/?q={q}&t=images',
            'https://www.qwant.com/?q={q}&t=news', 'https://www.qwant.com/?q={q}&t=videos'],
        'https://www.mojeek.com/search?q={q}' => ['Mojeek', 'https://www.mojeek.com/search?q={q}&fmt=images',
            'https://www.mojeek.com/search?q={q}&fmt=news', ''],
        'https://www.google.com/search?q={q}' => ['Google', 'https://www.google.com/search?q={q}&udm=2',
            'https://www.google.com/search?q={q}&tbm=nws', 'https://www.google.com/search?q={q}&udm=7'],
        'https://www.bing.com/search?q={q}' => ['Bing', 'https://www.bing.com/images/search?q={q}',
            'https://www.bing.com/news/search?q={q}', 'https://www.bing.com/videos/search?q={q}'],
    ];
}

/** Zur Auswahl stehende Suchmaschinen: Adresse mit {q} => Name */
function smFallbackPresets(): array
{
    return array_map(function ($e) { return $e[0]; }, smFallbackEngines());
}

/** Taugt die Adresse als Ziel? https://, mit {q}. Gäste dürfen nur aus der Liste wählen (oder den Standard der Installation). */
function smFallbackValid(string $u, bool $presetOnly = false): bool
{
    if (isset(smFallbackPresets()[$u])) return true;
    $ok = strpos($u, '{q}') !== false && smCleanBangUrl($u) !== '' && strpos($u, 'https://') === 0;
    if ($presetOnly) return $ok && $u === smSetting('fallback_url');
    return $ok;
}

/**
 * Eingabe für die Ausweich-Suchmaschine aufbereiten. Ein Startpage-Einstellungslink (…/do/mypage.pl?prfe=…) wird zur Suchadresse
 * mit genau diesen Einstellungen: https://www.startpage.com/sp/search?query={q}&prfe=… (ohne Cookies, für jeden Besucher gleich).
 */
function smFallbackNormalize(string $u): string
{
    $u = trim($u);
    $host = strtolower((string)parse_url($u, PHP_URL_HOST));
    if (strpos($u, '{q}') === false && preg_match('/(^|\.)startpage\.com$/', $host)) {
        parse_str((string)parse_url($u, PHP_URL_QUERY), $qs);
        $prfe = is_string($qs['prfe'] ?? null) ? $qs['prfe'] : '';
        if (preg_match('/^[a-f0-9]{16,600}$/i', $prfe)) return 'https://www.startpage.com/sp/search?query={q}&prfe=' . $prfe;
        if ($u !== '') return 'https://www.startpage.com/sp/search?query={q}';
    }
    return $u;
}

/** Standard der Installation (Verwaltung), sonst Startpage */
function smFallbackDefault(): string
{
    $u = smSetting('fallback_url');
    return smFallbackValid($u) ? $u : array_key_first(smFallbackPresets());
}

/**
 * Welche Suchmaschine gilt für diesen Besucher: eigene Wahl des Kontos, bei Gästen die Wahl im Browser (Cookie smfb),
 * sonst der Standard der Installation. Liefert die Adresse mit {q}.
 */
function smFallbackFor(?array $me): string
{
    $own = $me ? (string)($me['prefs']['fallback'] ?? '') : (string)($_COOKIE['smfb'] ?? '');
    return $own !== '' && smFallbackValid($own, !$me) ? $own : smFallbackDefault();
}

/** Fertige Adresse für eine Suche */
function smFallbackUrl(string $q, ?array $me = null, ?string $tpl = null): string
{
    $u = smCleanBangUrl($tpl ?? smFallbackFor($me));
    if ($u === '' || $q === '') return '';
    return str_replace('{q}', rawurlencode($q), $u);
}

/** Adresse passend zum Reiter (Bilder, News, Videos), soweit die Suchmaschine das kennt, sonst die Websuche */
function smFallbackTabUrl(string $q, string $tab, ?array $me): string
{
    $tpl = smFallbackFor($me);
    $i = ['images' => 1, 'news' => 2, 'videos' => 3][$tab] ?? 0;
    if ($i && ($alt = smFallbackEngines()[$tpl][$i] ?? '') !== '') $tpl = $alt;
    // Eigene Startpage-Adresse (z. B. mit Einstellungen per prfe): Bereich über cat=
    elseif ($i && preg_match('~^https://(www\.)?startpage\.com/~', $tpl) && strpos($tpl, 'cat=') === false) $tpl .= '&cat=' . ['', 'images', 'news', 'video'][$i];
    return smFallbackUrl($q, $me, $tpl);
}

/** Name der Suchmaschine zu einer Adresse mit {q} */
function smFallbackName(?array $me = null, ?string $tpl = null): string
{
    $u = $tpl ?? smFallbackFor($me);
    if (isset(smFallbackPresets()[$u])) return smFallbackPresets()[$u];
    if (preg_match('~^https://(www\.)?startpage\.com/~', $u)) return strpos($u, 'prfe=') !== false ? t('Startpage (mit festen Einstellungen)') : 'Startpage';
    return smHost((string)parse_url($u, PHP_URL_HOST));
}
