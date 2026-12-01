<?php
/* Suchmaschine – Suchdienst Brave Search (https://api-dashboard.search.brave.com)
   Alles, was nur Brave betrifft: Beschreibung des Dienstes und seiner Pläne, die Anfrage, das Kontingent aus den Kopfzeilen,
   die Zusatzdienste (Vorschläge, Rechtschreibhilfe, KI-Antwort) und das Eindampfen der Antworten.
   Aufbau eines Suchdienstes: siehe app/providers/README.md */
defined('SM_VERSION') || exit;

const SM_API = 'https://api.search.brave.com/res/v1/';

/** Beschreibung des Dienstes (Felder: siehe app/providers/README.md) */
function smProvider_brave(): array
{
    return [
        'name' => 'Brave Search', 'badge' => 'Brave', 'free' => 1000, 'limit' => 950, 'cost' => 1, 'unit' => t('Suchen'),
        'kinds' => ['web', 'images', 'news', 'videos'],
        'site' => 'https://api-dashboard.search.brave.com', 'key_hint' => 'BSA…',
        'cache_minutes' => 60,          // Brave erlaubt nur kurzes Speichern (höchstens 60 Minuten)
        // Einstellungsnamen aus der Zeit, als es nur Brave gab
        'legacy' => ['key' => 'api_key', 'limit' => 'monthly_limit', 'cache' => 'cache_min'],
        'request' => 'smBraveRequest', 'normalize' => 'smBraveNormalize', 'headers' => 'smBraveHeaders',
        'ex_request' => 'smBraveExRequest', 'ex_parse' => 'smBraveExParse',
        // Eigene Einstellungen im Bereich Verwaltung → Suchdienste → Brave (unter den Plan-Karten)
        'admin' => 'smBraveAdmin', 'admin_save' => 'smBraveAdminSave',
        // Pläne wie im Brave-Dashboard: jeder mit eigenem Key und 5 $ Guthaben im Monat. Der erste trägt die Id des Dienstes.
        'plans' => [
            'brave'   => ['plan' => 'Search', 'name' => t('Suche'), 'price' => 0.005, 'limit' => 950, 'credit' => 5.0,
                          'desc' => t('Die Suche selbst: Web, Bilder, News und Videos aus Braves eigenem Index. 5 $ reichen für 1.000 Requests.')],
            'suggest' => ['plan' => 'Autosuggest', 'name' => t('Suchvorschläge'), 'price' => 0.0005, 'limit' => 9950, 'credit' => 5.0,
                          'desc' => t('Vorschläge beim Tippen, nur für angemeldete Konten. 5 $ reichen für 10.000 Requests.')],
            'spell'   => ['plan' => 'Spellcheck', 'name' => t('Rechtschreibhilfe'), 'price' => 0.0005, 'limit' => 9950, 'credit' => 5.0,
                          'desc' => t('„Meintest du …?“, nur wenn Brave nicht schon selbst korrigiert hat. 5 $ reichen für 10.000 Requests.')],
            'answer'  => ['plan' => 'Answers', 'name' => t('KI-Antwort'), 'price' => 0.06, 'limit' => 70, 'credit' => 5.0,
                          'desc' => t('Kurze Antwort über den Treffern, auf Knopfdruck oder automatisch. Brave rechnet hier auch nach Textmenge ab, eine Antwort kostet etwa 6 Cent. 5 $ reichen für etwa 80 Requests.')],
        ],
        // Zusatzdienste mit eigenem Plan und Key (limit = Standardlimit pro Kalendermonat)
        'extras' => [
            'suggest' => ['name' => t('Suchvorschläge'), 'plan' => 'Autosuggest', 'limit' => 9950,
                          'desc' => t('Vorschläge beim Tippen. Das Monatsguthaben reicht für etwa 10.000 Anfragen, jeder Vorschlag bleibt eine Stunde im Zwischenspeicher.')],
            'spell'   => ['name' => t('Rechtschreibhilfe'), 'plan' => 'Spellcheck', 'limit' => 9950,
                          'desc' => t('„Meintest du …?“ über den Treffern. Brave korrigiert Tippfehler meist schon selbst, darum fragt die Suchmaschine nur, wenn nicht: bei „Wortgenau“ und wenn kaum etwas gefunden wurde. Etwa 10.000 Anfragen im Monat.')],
            'answer'  => ['name' => t('KI-Antwort'), 'plan' => 'Answers', 'limit' => 70,
                          'desc' => t('Kurze Antwort über den Treffern, auf Knopfdruck oder automatisch.')],
        ],
    ];
}

/** Verwaltung → Suchdienste → Brave: was nur Brave betrifft und für alle Konten gilt (die Pläne stehen darüber) */
function smBraveAdmin(array $me): void
{
    $mode = smSetting('x_answer_mode');
    ?>
        <section class="panel">
            <h2><?= h(t('Hilfen von Brave für alle')) ?></h2>
            <p class="muted small"><?= h(t('Suchvorschläge und Rechtschreibhilfe laufen für alle angemeldeten Konten, sobald ihr Plan oben einen Key hat und eingeschaltet ist. Die Konten können das nicht selbst ändern.')) ?></p>
            <fieldset class="field"><legend><?= h(t('KI-Antwort von Brave')) ?></legend>
                <div class="seg">
<?php foreach (['off' => t('Aus'), 'button' => t('Auf Knopfdruck'), 'auto' => t('Automatisch')] as $k => $v): ?>
                    <label><input type="radio" name="x_answer_mode" value="<?= $k ?>"<?= $k === $mode ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
                <small class="muted"><?= h(t('Gilt für alle Konten und braucht den Plan „Answers“. „Auf Knopfdruck“ spart Guthaben, „Automatisch“ holt die Antwort bei jeder neuen Suche auf „Alle“, die Treffer warten nicht darauf.')) ?></small>
            </fieldset>
            <label class="switch"><input type="checkbox" name="brave_badge" value="1"<?= smSetting('brave_badge') === '1' ? ' checked' : '' ?>><span class="switch__ui"></span>
                <span><?= h(t('„Powered by Brave“ auf der Startseite zeigen')) ?><br><small class="muted"><?= h(t('Hinweis mit Brave-Logo unter dem Namen der Suchmaschine, in der Form, die Brave für die Namensnennung vorgibt. Nur für angemeldete Konten, Gäste sehen ihn nie.')) ?></small></span></label>
        </section>
    <?php
}

/** Speichert die Einstellungen aus smBraveAdmin(). Liefert Fehlertext oder ''. */
function smBraveAdminSave(): string
{
    $m = (string)($_POST['x_answer_mode'] ?? '');
    if (in_array($m, ['off', 'button', 'auto'], true)) smSetSetting('x_answer_mode', $m);
    smSetSetting('brave_badge', empty($_POST['brave_badge']) ? '0' : '1');
    return '';
}

/** Baut die Anfrage. $p: siehe smSearchParams() */
function smBraveRequest(array $p, string $key): array
{
    $country = $p['country'] !== 'ALL' && $p['country'] !== '' ? $p['country'] : '';
    $lang = ($p['lr'] ?? '') !== '' && isset(smSearchLangs()[$p['lr']]) ? $p['lr'] : $p['lang'];
    $q = ['q' => $p['q'], 'country' => $country ?: 'ALL', 'search_lang' => $lang, 'ui_lang' => $p['ui'] === 'de' ? 'de-DE' : 'en-US', 'safesearch' => $p['safe']];
    switch ($p['kind']) {
        case 'images':
            $path = 'images/search';
            $q['count'] = 200;   // mehr gibt Brave nicht, Blättern kann die Bildersuche nicht
            $q['safesearch'] = $p['safe'] === 'off' ? 'off' : 'strict';   // Bilder kennen nur off/strict
            unset($q['ui_lang']);
            break;
        case 'news':
        case 'videos':
            $path = $p['kind'] . '/search';
            // News: 50 auf einmal, das ist meist alles vom Tag in einer einzigen Anfrage
            $q['count'] = $p['kind'] === 'news' ? 50 : 20;
            $q['offset'] = $p['page'] - 1;
            break;
        default:
            $path = 'web/search';
            $q['count'] = $p['count'];
            $q['offset'] = $p['page'] - 1;
            if ($p['exact'] || !empty($p['verb'])) $q['spellcheck'] = '0';
    }
    if ($p['kind'] !== 'images') {
        // Eigener Zeitraum: Brave versteht 2026-01-01to2026-03-31. Die letzte Stunde gibt es nicht, dann der letzte Tag (wird danach gefiltert).
        if (($p['from'] ?? '') !== '' || ($p['to'] ?? '') !== '') {
            $q['freshness'] = ($p['from'] !== '' ? $p['from'] : '1990-01-01') . 'to' . ($p['to'] !== '' ? $p['to'] : date('Y-m-d'));
        } elseif ($p['fresh'] !== '') {
            $q['freshness'] = $p['fresh'] === 'ph' ? 'pd' : $p['fresh'];
        }
    }
    $base = getenv('SM_API_BASE_BRAVE') ?: (getenv('SM_API_BASE') ?: SM_API);   // umlenkbar nur für die Tests
    return ['url' => $base . $path . '?' . http_build_query($q), 'method' => 'GET',
            'headers' => ['Accept: application/json', 'X-Subscription-Token: ' . $key]];
}

/** Antwort vereinheitlichen */
function smBraveNormalize(array $p, array $d): array
{
    switch ($p['kind']) {
        case 'images': return smNormImages($d);
        case 'news':   return smNormNews($d);
        case 'videos': return smNormVideos($d);
    }
    return smNormWeb($d);
}

/** Brave schickt in jeder Antwort mit, wann das Monatskontingent neu startet (X-RateLimit-Reset, Sekunden) */
function smBraveHeaders(array $h): void
{
    $reset = array_map('trim', explode(',', (string)($h['x-ratelimit-reset'] ?? '')));
    $policy = array_map('trim', explode(',', (string)($h['x-ratelimit-policy'] ?? '')));
    $limit = array_map('trim', explode(',', (string)($h['x-ratelimit-limit'] ?? '')));
    $remain = array_map('trim', explode(',', (string)($h['x-ratelimit-remaining'] ?? '')));
    // Das Fenster mit der längsten Laufzeit ist das Monatskontingent (das erste ist das pro Sekunde)
    $best = -1;
    $win = 0;
    foreach ($policy as $i => $p) {
        if (preg_match('/w=(\d+)/', $p, $m) && (int)$m[1] > $win) { $win = (int)$m[1]; $best = $i; }
    }
    if ($best < 0 && count($reset) > 1) $best = count($reset) - 1;
    if ($best < 0 || $win < 86400 && $win !== 0 || !isset($reset[$best]) || !ctype_digit($reset[$best])) return;
    $secs = (int)$reset[$best];
    if ($secs <= 0 || $secs > 32 * 86400) return;
    $a = ['end' => time() + $secs];
    // Monatliches Limit nur, wenn es eins gibt (0 = ohne Grenze, z. B. beim Guthaben-Plan)
    if (isset($limit[$best], $remain[$best]) && ctype_digit($limit[$best]) && (int)$limit[$best] > 0 && ctype_digit($remain[$best])) {
        $a['left'] = (float)$remain[$best];
    }
    $old = smProvApi('brave');
    // Nicht bei jeder Suche schreiben: nur wenn sich etwas ändert oder die letzte Bestätigung über eine Stunde her ist
    if ($old && abs((int)($old['end'] ?? 0) - $a['end']) < 600 && !isset($a['left']) && !isset($old['left']) && (int)$old['at'] > time() - 3600) return;
    $cyc = smProvCycleFor($a['end']);
    $a['from'] = $cyc;
    $a['base'] = smUsageSum('brave', $cyc);
    smProvApiSave('brave', $a);
}

/** Anfrage an einen Zusatzdienst (suggest, spell, answer) */
function smBraveExRequest(string $id, string $q, string $key, array $prefs): array
{
    $c = (string)($prefs['country'] ?? 'ALL');
    $base = smProvBase('extras', SM_API);
    $loc = ['country' => $c !== '' ? $c : 'ALL', 'lang' => (string)($prefs['search_lang'] ?? 'en')];
    if ($id === 'answer') {
        return ['url' => $base . 'chat/completions', 'method' => 'POST',
                'headers' => ['Content-Type: application/json', 'Accept: application/json', 'X-Subscription-Token: ' . $key],
                'body' => json_encode(['model' => 'brave', 'stream' => false, 'country' => strtolower($loc['country'] !== 'ALL' ? $loc['country'] : 'us'),
                    'language' => $loc['lang'], 'messages' => [['role' => 'user', 'content' => $q]]], JSON_UNESCAPED_UNICODE)];
    }
    $path = $id === 'suggest' ? 'suggest/search' : 'spellcheck/search';
    return ['url' => $base . $path . '?' . http_build_query(['q' => $q, 'count' => 8] + $loc), 'method' => 'GET',
            'headers' => ['Accept: application/json', 'X-Subscription-Token: ' . $key]];
}

/** Antwort eines Zusatzdienstes auslesen: suggest => [Vorschläge], spell => korrigierte Suche, answer => Text oder null */
function smBraveExParse(string $id, array $d)
{
    if ($id === 'suggest') {
        $out = [];
        foreach ((array)($d['results'] ?? []) as $s) if (is_array($s) && is_string($s['query'] ?? null)) $out[] = $s['query'];
        return $out;
    }
    if ($id === 'spell') return (string)($d['results'][0]['query'] ?? '');
    $t = $d['choices'][0]['message']['content'] ?? null;
    return is_string($t) ? $t : '';
}

/* ---------- Antworten auf das Nötige eindampfen ---------- */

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
