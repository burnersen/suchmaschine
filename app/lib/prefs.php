<?php
/* Suchmaschine – Persönliche Sucheinstellungen: lesen, prüfen, sichern und wiederherstellen */
defined('SM_VERSION') || exit;

/** Sucheinstellungen: eigene des Kontos, sonst die der Installation */
function smPrefs(?array $me): array
{
    $p = $me['prefs'] ?? [];
    return [
        'country'     => isset($p['country'], smCountries()[$p['country']]) ? $p['country'] : smSetting('country'),
        'search_lang' => isset($p['search_lang'], smSearchLangs()[$p['search_lang']]) ? $p['search_lang'] : smSetting('search_lang'),
        'safesearch'  => in_array($p['safesearch'] ?? '', ['off', 'moderate', 'strict'], true) ? $p['safesearch'] : smSetting('safesearch'),
        'newtab'      => !empty($p['newtab']),
        'history'     => !isset($p['history']) || !empty($p['history']),
        'scroll'      => in_array($p['scroll'] ?? '', ['pages', 'endless'], true) ? $p['scroll'] : (smSetting('scroll') === 'endless' ? 'endless' : 'pages'),
        'sort_web'    => in_array($p['sort_web'] ?? '', ['date', 'rel'], true) ? $p['sort_web'] : (smSetting('sort_web') === 'date' ? 'date' : 'rel'),
        'sort_news'   => in_array($p['sort_news'] ?? '', ['date', 'rel'], true) ? $p['sort_news'] : (smSetting('sort_news') === 'rel' ? 'rel' : 'date'),
        'sort_videos' => in_array($p['sort_videos'] ?? '', ['date', 'rel'], true) ? $p['sort_videos'] : (smSetting('sort_videos') === 'rel' ? 'rel' : 'date'),
        'news_fresh'  => smNewsFreshOk($p['news_fresh'] ?? '') ? $p['news_fresh'] : (smNewsFreshOk(smSetting('news_fresh')) ? smSetting('news_fresh') : 'pd'),
        'news_expand' => isset($p['news_expand']) ? !empty($p['news_expand']) : smSetting('news_expand') === '1',
        // Zusatzdienste (z. B. Brave): legt nur der Administrator fest, beim Suchdienst in der Verwaltung.
        // An/aus über den Plan, die KI-Antwort aus, auf Knopfdruck oder automatisch
        'x_suggest'   => 'on',
        'x_spell'     => 'on',
        'x_answer'    => in_array(smSetting('x_answer_mode'), ['off', 'button', 'auto'], true) ? smSetting('x_answer_mode') : 'button',
        // Vorschaubilder neben den Treffern (Alle, News, Kurzinfo) und bei Videos
        'thumbs'      => isset($p['thumbs']) ? !empty($p['thumbs']) : smSetting('thumbs') === '1',
        'thumbs_v'    => isset($p['thumbs_v']) ? !empty($p['thumbs_v']) : smSetting('thumbs_v') !== '0',
        // Videos direkt auf der Ergebnisseite abspielen (YouTube über youtube-nocookie.com, Vimeo ohne Tracking). Jedes Konto selbst, ab Werk aus.
        'embed'       => !empty($p['embed']),
        // Suchdienst des Kontos: eigene Wahl (wenn freigeschaltet und erlaubt) oder der Standard, '' = keiner
        'provider'    => smProvFor($me),
        // Suchmaschine beim Dienst, falls er mehrere kann (DataForSEO: Google, Yahoo, Bing)
        'engine'      => smProvEngineFor($me),
        // Eigene Ausweich-Suchmaschine (Adresse mit {q}, '' = Standard der Installation)
        'fallback'    => isset($p['fallback']) && is_string($p['fallback']) && smFallbackValid($p['fallback']) ? $p['fallback'] : '',
    ];
}

/** Gültiger News-Zeitraum: pd, pw, pm, py oder all (beliebig) */
function smNewsFreshOk($v): bool
{
    return is_string($v) && in_array($v, ['pd', 'pw', 'pm', 'py', 'all'], true);
}

/** Nächste Zeitstufe bei „Neueste zuerst“: 24 Stunden → Woche → Monat → Jahr → älter ('' = keine mehr) */
function smNextFresh(string $f): string
{
    return ['ph' => 'pd', 'pd' => 'pw', 'pw' => 'pm', 'pm' => 'py', 'py' => 'all'][$f] ?? '';
}

/** Name einer Zeitstufe (all = alles, was älter ist als die Stufen davor) */
function smTierLabel(string $f): string
{
    return $f === 'all' ? t('Älter als ein Jahr') : (smFreshness()[$f] ?? smFreshness()['']);
}

/** Wie viele Tage eine Zeitstufe zurückreicht (für „ohne die schon gezeigten“) */
function smTierDays(string $f): int
{
    return ['ph' => 0, 'pd' => 1, 'pw' => 7, 'pm' => 31, 'py' => 365][$f] ?? 0;
}

/** Sortierung und News aus einem Formular (eigene Einstellungen oder Standard der Installation) */
function smSortPrefsFromPost(): array
{
    return [
        'sort_web'    => ($_POST['sort_web'] ?? '') === 'date' ? 'date' : 'rel',
        'sort_news'   => ($_POST['sort_news'] ?? '') === 'rel' ? 'rel' : 'date',
        'sort_videos' => ($_POST['sort_videos'] ?? '') === 'rel' ? 'rel' : 'date',
        'news_fresh'  => smNewsFreshOk($_POST['news_fresh'] ?? '') ? (string)$_POST['news_fresh'] : 'pd',
        'news_expand' => !empty($_POST['news_expand']),
    ];
}

/**
 * Ausweich-Suchmaschine aus dem Formular: [Adresse oder '' (= Standard), Fehlertext].
 * fallback_preset: eine Adresse aus der Liste, 'own' (dann fallback_own) oder '' für den Standard.
 */
function smFallbackFromPost(): array
{
    $u = (string)($_POST['fallback_preset'] ?? '');
    if ($u === 'own') $u = smFallbackNormalize((string)($_POST['fallback_own'] ?? ''));
    if ($u === '' || smFallbackValid($u)) return [$u, ''];
    return ['', t('Die eigene Suchmaschine muss mit https:// beginnen und {q} für den Suchbegriff enthalten, z. B. https://example.org/search?q={q}')];
}

/** Angeheftete Werkzeuge (☆): nur Kennungen, die es gibt, ohne Doppelte, höchstens 60 */
function smCleanToolFavs($list): array
{
    $out = [];
    foreach (is_array($list) ? $list : [] as $id) {
        if (is_string($id) && preg_match('~^[a-z0-9_-]{1,40}$~', $id) && !in_array($id, $out, true)) $out[] = $id;
        if (count($out) >= 60) break;
    }
    return $out;
}

/* ---------- Persönliche Einstellungen sichern und wiederherstellen ---------- */

/** Alle persönlichen Einstellungen geprüft und bereinigt (für Import und zum Speichern) */
function smCleanPrefs(array $p): array
{
    $out = [];
    if (isset($p['country']) && isset(smCountries()[$p['country']])) $out['country'] = $p['country'];
    if (isset($p['search_lang']) && isset(smSearchLangs()[$p['search_lang']])) $out['search_lang'] = $p['search_lang'];
    if (in_array($p['safesearch'] ?? '', ['off', 'moderate', 'strict'], true)) $out['safesearch'] = $p['safesearch'];
    if (in_array($p['scroll'] ?? '', ['pages', 'endless'], true)) $out['scroll'] = $p['scroll'];
    foreach (['sort_web', 'sort_news', 'sort_videos'] as $k) if (in_array($p[$k] ?? '', ['date', 'rel'], true)) $out[$k] = $p[$k];
    if (smNewsFreshOk($p['news_fresh'] ?? '')) $out['news_fresh'] = $p['news_fresh'];
    if (isset($p['news_expand'])) $out['news_expand'] = !empty($p['news_expand']);
    if (isset($p['fallback']) && is_string($p['fallback']) && smFallbackValid($p['fallback'])) $out['fallback'] = $p['fallback'];
    if (isset($p['provider']) && is_string($p['provider']) && isset(smProviders()[$p['provider']])) $out['provider'] = $p['provider'];
    if (isset($p['engine']) && is_string($p['engine']) && preg_match('/^[a-z]{2,12}$/', $p['engine'])) $out['engine'] = $p['engine'];
    foreach (['newtab', 'history', 'thumbs', 'thumbs_v', 'embed'] as $k) if (isset($p[$k])) $out[$k] = !empty($p[$k]);
    if (isset($p['city']) && is_string($p['city'])) $out['city'] = trim(mb_substr(smPlain($p['city']), 0, 60));
    if (isset($p['weather_src']) && isset(smWeatherSources()[$p['weather_src']])) $out['weather_src'] = $p['weather_src'];
    foreach (['block', 'raise', 'lower'] as $k) $out[$k] = smCleanDomains($p[$k] ?? []);
    $out['tool_favs'] = smCleanToolFavs($p['tool_favs'] ?? []);
    $out['bangs'] = smCleanBangs($p['bangs'] ?? []);
    $out['lenses'] = smCleanLenses($p['lenses'] ?? []);
    $out['bang_off'] = smCleanBangOff($p['bang_off'] ?? []);
    if (isset($p['look']) && is_array($p['look'])) $out['look'] = smLookClean($p['look']);
    $out['lens_off'] = array_values(array_intersect(array_keys(smBuiltinLenses()), is_array($p['lens_off'] ?? null) ? $p['lens_off'] : []));
    return $out;
}

/** Datei zum Herunterladen mit allen persönlichen Einstellungen */
function smServeExport(array $me): void
{
    $data = [
        'format'   => 'suchmaschine-prefs',
        'version'  => 1,
        'app'      => SM_VERSION,
        'exported' => date('c'),
        'account'  => $me['name'],
        'prefs'    => smCleanPrefs($me['prefs']),
    ];
    smHeaders();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Disposition: attachment; filename="suchmaschine-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $me['name']) . '-' . date('Y-m-d') . '.json"');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Hochgeladene Sicherung einlesen. Liefert [Einstellungen, Fehlertext]. */
function smReadImport(string $field, string $format): array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) return [null, t('Bitte eine Sicherungsdatei auswählen.')];
    if ((int)$f['size'] > 1048576) return [null, t('Die Datei ist zu groß.')];
    $j = json_decode((string)file_get_contents($f['tmp_name']), true);
    if (!is_array($j) || ($j['format'] ?? '') !== $format || !is_array($j['prefs'] ?? null)) {
        return [null, t('Das ist keine passende Sicherungsdatei der Suchmaschine.')];
    }
    return [$j['prefs'], ''];
}

/** Wetterquellen zur Auswahl (Einstellungen und Verwaltung). Das Wetter selbst holt das Werkzeug app/modules/wetter/ */
function smWeatherSources(): array
{
    return ['brightsky' => t('Deutscher Wetterdienst (Bright Sky)'), 'openmeteo' => t('Open-Meteo (DWD-Modell ICON)'), 'wttr' => 'wttr.in'];
}
