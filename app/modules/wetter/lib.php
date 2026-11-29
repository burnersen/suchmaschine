<?php defined('SM_VERSION') || exit;
/* Werkzeug „Wetter“: Wetter holen und aufbereiten. Quellen: Bright Sky (Deutscher Wetterdienst), Open-Meteo (DWD-Modell ICON), wttr.in */

/** Ort suchen (Open-Meteo Geocoding, kostenlos, ohne Key) */
function smGeocode(string $place): ?array
{
    $d = smFetchJson('https://geocoding-api.open-meteo.com/v1/search?' . http_build_query(['name' => $place, 'count' => 1, 'language' => smLang(), 'format' => 'json']), 86400 * 7);
    $r = $d['results'][0] ?? null;
    if (!is_array($r) || !isset($r['latitude'], $r['longitude'])) return null;
    return ['name' => (string)($r['name'] ?? $place), 'region' => (string)($r['admin1'] ?? ''), 'country' => (string)($r['country'] ?? ''),
            'cc' => (string)($r['country_code'] ?? ''), 'lat' => round((float)$r['latitude'], 3), 'lon' => round((float)$r['longitude'], 3)];
}

function smCardWeather(string $place, ?array $me): array
{
    $src = isset($_GET['ws']) && isset(smWeatherSources()[$_GET['ws']]) ? $_GET['ws']
        : (isset(smWeatherSources()[$me['prefs']['weather_src'] ?? '']) ? $me['prefs']['weather_src'] : smSetting('weather_src'));
    if (!isset(smWeatherSources()[$src])) $src = 'brightsky';
    if ($place === '') $place = trim((string)($me['prefs']['city'] ?? ''));
    $card = ['type' => 'weather', 'src' => $src, 'place' => $place, 'error' => '', 'now' => null, 'days' => []];
    if ($place === '') { $card['error'] = 'noplace'; return $card; }
    // Ohne Anmeldung zählt jede Wetterabfrage wie eine Suche (Bremse gegen Missbrauch des Servers)
    if (!$me && !smPublicQuota()) { $card['error'] = t('Für diese Stunde sind genug Wetter-Abfragen ohne Anmeldung gelaufen. Bitte später wieder, oder anmelden.'); return $card; }
    $geo = smGeocode($place);
    if (!$geo) { $card['error'] = t('Den Ort „%s“ habe ich nicht gefunden.', $place); return $card; }
    $card['geo'] = $geo;
    // Gewählte Quelle zuerst. Klappt es nicht (Bright Sky kennt z. B. nur Mitteleuropa), kommen die anderen dran.
    foreach (array_unique(array_merge([$src], array_keys(smWeatherSources()))) as $try) {
        $w = $try === 'brightsky' ? smWeatherBrightSky($geo) : ($try === 'openmeteo' ? smWeatherOpenMeteo($geo) : smWeatherWttr($geo));
        if ($w) {
            // Unter Werkzeuge: dazu Stunden, 7 Tage, UV, Sonne und Unwetterwarnungen des DWD
            if (!empty($GLOBALS['sm_weather_more'])) $w['more'] = smWeatherMore($geo);
            return array_merge($card, $w, ['src' => $try, 'wanted' => $src]);
        }
    }
    $card['error'] = t('Die Wetterdienste antworten gerade nicht. Bitte später noch einmal versuchen.');
    return $card;
}

/** Symbol und Text zu einer Wetterlage (eigene Kennung) */
function smWeatherLook(string $k): array
{
    $m = [
        'clear' => ['☀️', t('Klar')], 'night' => ['🌙', t('Klar')], 'partly' => ['⛅', t('Teils bewölkt')], 'cloudy' => ['☁️', t('Bewölkt')],
        'fog' => ['🌫️', t('Nebel')], 'drizzle' => ['🌦️', t('Nieselregen')], 'rain' => ['🌧️', t('Regen')], 'sleet' => ['🌨️', t('Schneeregen')],
        'snow' => ['❄️', t('Schnee')], 'hail' => ['🌨️', t('Hagel')], 'thunder' => ['⛈️', t('Gewitter')], 'wind' => ['💨', t('Windig')],
    ];
    return $m[$k] ?? ['🌡️', ''];
}

function smWeatherBrightSky(array $g): ?array
{
    $map = ['clear-day' => 'clear', 'clear-night' => 'night', 'partly-cloudy-day' => 'partly', 'partly-cloudy-night' => 'partly', 'cloudy' => 'cloudy',
            'fog' => 'fog', 'wind' => 'wind', 'rain' => 'rain', 'sleet' => 'sleet', 'snow' => 'snow', 'hail' => 'hail', 'thunderstorm' => 'thunder'];
    $ll = ['lat' => $g['lat'], 'lon' => $g['lon'], 'tz' => 'Europe/Berlin'];
    $cur = smFetchJson('https://api.brightsky.dev/current_weather?' . http_build_query($ll), 1200);
    $fc = smFetchJson('https://api.brightsky.dev/weather?' . http_build_query($ll + ['date' => date('Y-m-d'), 'last_date' => date('Y-m-d', strtotime('+4 days'))]), 1800);
    $c = $cur['weather'] ?? null;
    if (!is_array($c) || !is_array($fc['weather'] ?? null)) return null;
    $days = [];
    foreach ($fc['weather'] as $h) {
        if (!is_array($h) || !isset($h['timestamp'])) continue;
        $d = substr((string)$h['timestamp'], 0, 10);
        $days[$d]['t'][] = (float)($h['temperature'] ?? 0);
        $days[$d]['p'] = ($days[$d]['p'] ?? 0) + (float)($h['precipitation'] ?? 0);
        $days[$d]['pp'] = max($days[$d]['pp'] ?? 0, (int)($h['precipitation_probability'] ?? 0));
        $hr = (int)substr((string)$h['timestamp'], 11, 2);
        if ($hr >= 9 && $hr <= 18 && isset($h['icon'])) $days[$d]['i'][] = $map[$h['icon']] ?? 'cloudy';
    }
    $out = [];
    foreach ($days as $d => $x) {
        if (count($out) >= 4 || empty($x['t'])) continue;
        $ic = !empty($x['i']) ? array_search(max(array_count_values($x['i'])), array_count_values($x['i'])) : 'cloudy';
        $out[] = ['date' => strtotime($d), 'min' => min($x['t']), 'max' => max($x['t']), 'rain' => round($x['p'], 1), 'prob' => $x['pp'], 'look' => $ic];
    }
    return [
        'now' => ['temp' => (float)($c['temperature'] ?? 0), 'look' => $map[$c['icon'] ?? ''] ?? 'cloudy', 'wind' => (float)($c['wind_speed_10'] ?? $c['wind_speed_30'] ?? 0),
                  'hum' => isset($c['relative_humidity']) ? (int)$c['relative_humidity'] : null, 'rain' => (float)($c['precipitation_60'] ?? 0)],
        'days' => $out, 'station' => (string)($cur['sources'][0]['station_name'] ?? ''),
        'credit' => 'Deutscher Wetterdienst über Bright Sky', 'link' => 'https://brightsky.dev',
    ];
}

/** WMO-Wettercode (Open-Meteo) → eigene Kennung */
function smWmo(int $c): string
{
    if ($c === 0 || $c === 1) return 'clear';
    if ($c === 2) return 'partly';
    if ($c === 3) return 'cloudy';
    if ($c === 45 || $c === 48) return 'fog';
    if ($c >= 51 && $c <= 57) return 'drizzle';
    if (($c >= 61 && $c <= 67) || ($c >= 80 && $c <= 82)) return 'rain';
    if (($c >= 71 && $c <= 77) || $c === 85 || $c === 86) return 'snow';
    if ($c >= 95) return 'thunder';
    return 'cloudy';
}

/** Mehr Wetter für die Werkzeug-Seite: nächste 24 Stunden, 7 Tage, UV-Index, Sonnenauf- und -untergang (Open-Meteo), Warnungen (DWD über Bright Sky) */
function smWeatherMore(array $g): array
{
    $out = ['hours' => [], 'week' => [], 'alerts' => [], 'uv' => null, 'rise' => '', 'set' => ''];
    $d = smFetchJson('https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $g['lat'], 'longitude' => $g['lon'], 'timezone' => 'auto', 'forecast_days' => 7, 'models' => 'icon_seamless',
        'hourly' => 'temperature_2m,precipitation_probability,weather_code,is_day',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,uv_index_max,sunrise,sunset',
    ]), 1800);
    if (is_array($d['hourly']['time'] ?? null)) {
        $now = gmdate('Y-m-d\TH:00', time() + (int)($d['utc_offset_seconds'] ?? 0));   // Uhrzeit am Ort
        foreach ($d['hourly']['time'] as $i => $tm) {
            if ($tm < $now || count($out['hours']) >= 24) continue;
            $look = smWmo((int)($d['hourly']['weather_code'][$i] ?? 3));
            if ($look === 'clear' && empty($d['hourly']['is_day'][$i])) $look = 'night';
            $out['hours'][] = ['h' => substr((string)$tm, 11, 5), 'temp' => (float)($d['hourly']['temperature_2m'][$i] ?? 0), 'prob' => (int)($d['hourly']['precipitation_probability'][$i] ?? 0), 'look' => $look];
        }
    }
    if (is_array($d['daily']['time'] ?? null)) {
        foreach ($d['daily']['time'] as $i => $day) {
            $out['week'][] = ['date' => strtotime((string)$day), 'min' => (float)($d['daily']['temperature_2m_min'][$i] ?? 0), 'max' => (float)($d['daily']['temperature_2m_max'][$i] ?? 0),
                'rain' => (float)($d['daily']['precipitation_sum'][$i] ?? 0), 'prob' => (int)($d['daily']['precipitation_probability_max'][$i] ?? 0),
                'look' => smWmo((int)($d['daily']['weather_code'][$i] ?? 3)), 'uv' => (float)($d['daily']['uv_index_max'][$i] ?? 0)];
        }
        $out['uv'] = $d['daily']['uv_index_max'][0] ?? null;
        $out['rise'] = substr((string)($d['daily']['sunrise'][0] ?? ''), 11, 5);
        $out['set'] = substr((string)($d['daily']['sunset'][0] ?? ''), 11, 5);
    }
    if (($g['cc'] ?? '') === 'DE') {
        $a = smFetchJson('https://api.brightsky.dev/alerts?' . http_build_query(['lat' => $g['lat'], 'lon' => $g['lon']]), 900);
        $de = smLang() === 'de';
        foreach ((array)($a['alerts'] ?? []) as $x) {
            if (!is_array($x)) continue;
            $out['alerts'][] = ['level' => (string)($x['severity'] ?? 'minor'), 'event' => (string)($de ? ($x['event_de'] ?? '') : ($x['event_en'] ?? '')),
                'head' => (string)($de ? ($x['headline_de'] ?? '') : ($x['headline_en'] ?? '')), 'text' => (string)($de ? ($x['description_de'] ?? '') : ($x['description_en'] ?? '')),
                'todo' => (string)($de ? ($x['instruction_de'] ?? '') : ($x['instruction_en'] ?? '')),
                'from' => strtotime((string)($x['onset'] ?? $x['effective'] ?? '')) ?: 0, 'to' => strtotime((string)($x['expires'] ?? '')) ?: 0];
        }
    }
    return $out;
}

function smWeatherOpenMeteo(array $g): ?array
{
    $d = smFetchJson('https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $g['lat'], 'longitude' => $g['lon'], 'timezone' => 'auto', 'forecast_days' => 4, 'models' => 'icon_seamless',
        'current' => 'temperature_2m,weather_code,wind_speed_10m,relative_humidity_2m,precipitation,is_day',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
    ]), 1800);
    if (!is_array($d['current'] ?? null) || !is_array($d['daily']['time'] ?? null)) return null;
    $c = $d['current'];
    $look = smWmo((int)($c['weather_code'] ?? 3));
    if ($look === 'clear' && empty($c['is_day'])) $look = 'night';
    $days = [];
    foreach ($d['daily']['time'] as $i => $day) {
        $days[] = ['date' => strtotime((string)$day), 'min' => (float)($d['daily']['temperature_2m_min'][$i] ?? 0), 'max' => (float)($d['daily']['temperature_2m_max'][$i] ?? 0),
                   'rain' => (float)($d['daily']['precipitation_sum'][$i] ?? 0), 'prob' => (int)($d['daily']['precipitation_probability_max'][$i] ?? 0),
                   'look' => smWmo((int)($d['daily']['weather_code'][$i] ?? 3))];
    }
    return [
        'now' => ['temp' => (float)($c['temperature_2m'] ?? 0), 'look' => $look, 'wind' => (float)($c['wind_speed_10m'] ?? 0),
                  'hum' => isset($c['relative_humidity_2m']) ? (int)$c['relative_humidity_2m'] : null, 'rain' => (float)($c['precipitation'] ?? 0)],
        'days' => $days, 'station' => '', 'credit' => 'Open-Meteo.com (CC BY 4.0), Modell ICON des DWD', 'link' => 'https://open-meteo.com',
    ];
}

/** wttr.in: eigene Wettercodes (World Weather Online) → eigene Kennung */
function smWwo(int $c): string
{
    if ($c === 113) return 'clear';
    if ($c === 116) return 'partly';
    if ($c === 119 || $c === 122) return 'cloudy';
    if (in_array($c, [143, 248, 260], true)) return 'fog';
    if (in_array($c, [176, 263, 266, 281, 284, 293, 296], true)) return 'drizzle';
    if (in_array($c, [299, 302, 305, 308, 311, 314, 353, 356, 359], true)) return 'rain';
    if (in_array($c, [182, 185, 317, 320, 362, 365, 374, 377, 350], true)) return 'sleet';
    if (in_array($c, [179, 227, 230, 323, 326, 329, 332, 335, 338, 368, 371], true)) return 'snow';
    if (in_array($c, [200, 386, 389, 392, 395], true)) return 'thunder';
    return 'cloudy';
}

function smWeatherWttr(array $g): ?array
{
    $d = smFetchJson('https://wttr.in/' . $g['lat'] . ',' . $g['lon'] . '?format=j1&lang=' . smLang(), 1800, 8);
    $c = $d['current_condition'][0] ?? null;
    if (!is_array($c) || !is_array($d['weather'] ?? null)) return null;
    $days = [];
    foreach ($d['weather'] as $w) {
        if (!is_array($w)) continue;
        $codes = array_map(function ($h) { return (int)($h['weatherCode'] ?? 119); }, array_slice((array)($w['hourly'] ?? []), 3, 3));
        $prob = 0;
        $rain = 0.0;
        foreach ((array)($w['hourly'] ?? []) as $h) { $prob = max($prob, (int)($h['chanceofrain'] ?? 0)); $rain += (float)($h['precipMM'] ?? 0); }
        $days[] = ['date' => strtotime((string)($w['date'] ?? '')), 'min' => (float)($w['mintempC'] ?? 0), 'max' => (float)($w['maxtempC'] ?? 0),
                   'rain' => round($rain, 1), 'prob' => $prob, 'look' => smWwo($codes ? $codes[(int)floor(count($codes) / 2)] : 119)];
    }
    return [
        'now' => ['temp' => (float)($c['temp_C'] ?? 0), 'look' => smWwo((int)($c['weatherCode'] ?? 119)), 'wind' => (float)($c['windspeedKmph'] ?? 0),
                  'hum' => isset($c['humidity']) ? (int)$c['humidity'] : null, 'rain' => (float)($c['precipMM'] ?? 0)],
        'days' => $days, 'station' => '', 'credit' => 'wttr.in', 'link' => 'https://wttr.in',
    ];
}
