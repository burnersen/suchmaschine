<?php
/* Suchmaschine – Suchdienst DataForSEO (https://app.dataforseo.com): echte Google-Ergebnisse über die SERP API (Live-Modus),
   Videos über die YouTube-Suche, Suchvorschläge über Google Autocomplete. Abgerechnet wird vom Guthaben (verfällt nicht),
   jede Antwort nennt ihren echten Preis, das Restguthaben kommt kostenlos von /v3/appendix/user_data.
   Zugang: API-Login und API-Passwort (Basic Auth), im Key-Feld als „login:passwort“ oder schon fertig in Base64.
   Aufbau eines Suchdienstes: siehe app/providers/README.md */
defined('SM_VERSION') || exit;

const SM_DFS_API = 'https://api.dataforseo.com/v3/';
const SM_DFS_PRICE = 0.002;   // Dollar pro Live-Anfrage (Web: 10 Treffer, Bilder: 100, News: 10, YouTube: 20, Autocomplete)

/** Beschreibung des Dienstes (Felder: siehe app/providers/README.md) */
function smProvider_dataforseo(): array
{
    return [
        'name' => 'DataForSEO (Google)', 'badge' => 'DataForSEO', 'limit' => 0, 'cost' => 1, 'unit' => t('Suchen'),
        'kinds' => ['web', 'images', 'news', 'videos'],
        'site' => 'https://app.dataforseo.com/api-access', 'key_hint' => 'login:passwort',
        'key_help' => t('Im Dashboard von DataForSEO unter „API Access“: API-Login und API-Passwort als „login:passwort“ eintragen, oder die Zeile „Base64 format“ kopieren. Beides geht, der Zugang wird vor dem Speichern mit einer Suche geprüft (0,2 Cent).'),
        'request' => 'smDfsRequest', 'normalize' => 'smDfsNormalize',
        'no_fresh' => ['videos'],   // YouTube kennt über DataForSEO keinen Zeitraum: einmal fragen, hier filtern
        'timeout' => 6,    // Standard-Wartegrenze: Google live braucht meist 2 bis 5 Sekunden, manchmal über 10 (Verwaltung: wait)
        // Suchmaschine für „Alle“: jedes Konto wählt selbst unter Einstellungen, den Standard legt die Verwaltung fest
        'engines' => ['google' => 'Google', 'yahoo' => 'Yahoo', 'bing' => t('Bing (experimentell)')],
        'admin' => 'smDfsAdmin', 'admin_save' => 'smDfsAdminSave',
        // Google-Umleitungen: beim Anzeigen schon aufgelöste einsetzen, die übrigen über ?a=go (Hintergrund und Klick)
        'links' => 'smDfsLinks', 'go' => 'smDfsGo',
        'ex_request' => 'smDfsExRequest', 'ex_parse' => 'smDfsExParse',
        'plans' => [
            'dataforseo' => ['plan' => 'SERP API', 'name' => t('Suche'), 'price' => SM_DFS_PRICE, 'limit' => 0, 'credit' => 0.0, 'real' => true, 'balance' => 'smDfsBalance',
                             'desc' => t('Google-Ergebnisse live: Web, Bilder, News und Videos (YouTube). Eine Suche kostet meist 0,2 Cent, gezählt wird der echte Preis aus jeder Antwort. Das Guthaben verfällt nicht, der Stand kommt direkt von DataForSEO.')],
            'dfs_suggest' => ['plan' => 'Autocomplete', 'name' => t('Suchvorschläge'), 'price' => SM_DFS_PRICE, 'limit' => 1000, 'credit' => 0.0, 'real' => true,
                              'desc' => t('Google-Vorschläge beim Tippen, nur für angemeldete Konten. Jede Anfrage kostet 0,2 Cent, darum ab Werk aus. Jeder Vorschlag bleibt eine Stunde im Zwischenspeicher.')],
        ],
        'extras' => [
            'dfs_suggest' => ['use' => 'suggest', 'name' => t('Suchvorschläge'), 'plan' => 'Autocomplete', 'limit' => 1000, 'shared_key' => true, 'default_off' => true,
                              'desc' => t('Google-Vorschläge beim Tippen, mit dem Zugang der Suche.')],
        ],
    ];
}

/** Verwaltung → Suchdienste → DataForSEO: Standard-Suchmaschine für alle Konten */
function smDfsAdmin(array $me): void
{
    $cur = smProvEngineFor(null, 'dataforseo');
    ?>
        <section class="panel">
            <h2><?= h(t('Suchmaschine bei DataForSEO')) ?></h2>
            <fieldset class="field"><legend><?= h(t('Standard für „Alle“')) ?></legend>
                <div class="seg">
<?php foreach (smProvEngines('dataforseo') as $k => $v): ?>
                    <label><input type="radio" name="dfs_engine" value="<?= h($k) ?>"<?= $k === $cur ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
                <small class="muted"><?= h(t('Jedes Konto kann unter Einstellungen und beim Suchen in der Filterleiste selbst wählen. Google hat die besten Treffer, die Adressen löst die Suchmaschine selbst auf (Google liefert sie nur noch als Umleitung). Yahoo liefert echte Adressen. Bing antwortet über DataForSEO bei deutschen Suchen oft unpassend. Bilder, News und Videos kommen immer von Google und YouTube. Alle kosten gleich viel.')) ?></small>
            </fieldset>
            <label class="field field--short"><span><?= h(t('Höchstens warten (Sekunden)')) ?></span>
                <input type="number" name="dfs_wait" min="2" max="40" value="<?= (int)smProvTimeout('dataforseo') ?>">
                <small class="muted"><?= h(t('DataForSEO fragt Google in dem Moment selbst ab, das dauert meist 2 bis 5 Sekunden, manchmal länger. Dauert es länger als hier eingestellt, nimmt die Suche für dieses eine Mal einen anderen freigeschalteten Dienst (z. B. Brave), sonst die Ausweich-Suchmaschine. Was zu lange dauert, kostet bei DataForSEO trotzdem.')) ?></small></label>
        </section>
    <?php
}

function smDfsAdminSave(): string
{
    $e = (string)($_POST['dfs_engine'] ?? '');
    if (isset(smProvEngines('dataforseo')[$e])) smProvSet('dataforseo', 'engine', $e);
    if (isset($_POST['dfs_wait']) && is_numeric($_POST['dfs_wait'])) smProvSet('dataforseo', 'wait', (string)max(2, min(40, (int)$_POST['dfs_wait'])));
    return '';
}

/** Kopfzeile für Basic Auth: „login:passwort“ oder schon fertig in Base64 */
function smDfsAuth(string $key): string
{
    $key = trim($key);
    if (strpos($key, ':') === false) {
        $dec = base64_decode($key, true);
        if (is_string($dec) && strpos($dec, ':') !== false) return 'Authorization: Basic ' . $key;
    }
    return 'Authorization: Basic ' . base64_encode($key);
}

/** Land → location_code von Google (2000 + ISO-Nummer). Fehlt das Land, entscheidet die Sprache. */
function smDfsLocation(string $country, string $lang): int
{
    $num = ['AR' => 32, 'AU' => 36, 'AT' => 40, 'BE' => 56, 'BR' => 76, 'CA' => 124, 'CL' => 152, 'CN' => 156, 'DK' => 208, 'FI' => 246,
            'FR' => 250, 'DE' => 276, 'IN' => 356, 'ID' => 360, 'IT' => 380, 'JP' => 392, 'KR' => 410, 'MY' => 458, 'MX' => 484, 'NL' => 528,
            'NZ' => 554, 'NO' => 578, 'PH' => 608, 'PL' => 616, 'PT' => 620, 'SA' => 682, 'ZA' => 710, 'ES' => 724, 'SE' => 752, 'CH' => 756,
            'TR' => 792, 'GB' => 826, 'US' => 840];
    if (isset($num[$country])) return 2000 + $num[$country];
    $byLang = ['de' => 276, 'fr' => 250, 'it' => 380, 'es' => 724, 'nl' => 528, 'pl' => 616, 'pt-PT' => 620, 'pt-BR' => 76, 'ja' => 392,
               'ko' => 410, 'sv' => 752, 'da' => 208, 'fi' => 246, 'no' => 578, 'tr' => 792, 'en-gb' => 826];
    return 2000 + ($byLang[$lang] ?? 840);
}

/** Sprache der Suchmaschine → language_code von DataForSEO */
function smDfsLang(string $lang): string
{
    $map = ['en-gb' => 'en', 'jp' => 'ja', 'nb' => 'no', 'pt-br' => 'pt-BR', 'pt-pt' => 'pt-PT', 'zh-hans' => 'zh-CN', 'zh-hant' => 'zh-TW'];
    return $map[$lang] ?? ($lang !== '' ? $lang : 'en');
}

/** Google-Filter als search_param: Seite, SafeSearch, Zeitraum, Wortgenau */
function smDfsParams(array $p, bool $paging): string
{
    $sp = [];
    if ($paging && $p['page'] > 1) $sp[] = 'start=' . (($p['page'] - 1) * 10);
    if ($p['safe'] === 'strict') $sp[] = 'safe=active';
    elseif ($p['safe'] === 'off') $sp[] = 'safe=off';
    $tbs = [];
    if (($p['from'] ?? '') !== '' || ($p['to'] ?? '') !== '') {
        $f = $p['from'] !== '' ? strtotime($p['from']) : false;
        $t = $p['to'] !== '' ? strtotime($p['to']) : false;
        $tbs[] = 'cdr:1,cd_min:' . ($f ? date('n/j/Y', $f) : '') . ',cd_max:' . ($t ? date('n/j/Y', $t) : '');
    } elseif (isset(['ph' => 1, 'pd' => 1, 'pw' => 1, 'pm' => 1, 'py' => 1][$p['fresh']])) {
        $tbs[] = 'qdr:' . substr($p['fresh'], 1);
    }
    if ($p['exact'] || !empty($p['verb'])) $tbs[] = 'li:1';
    if ($tbs) $sp[] = 'tbs=' . implode(',', $tbs);
    return implode('&', $sp);
}

/** Baut die Anfrage. $p: siehe smSearchParams() */
function smDfsRequest(array $p, string $key): array
{
    $lang = smDfsLang(($p['lr'] ?? '') !== '' && isset(smSearchLangs()[$p['lr']]) ? $p['lr'] : $p['lang']);
    $task = ['keyword' => mb_substr($p['q'], 0, 700), 'location_code' => smDfsLocation($p['country'], $p['lr'] !== '' ? $p['lr'] : $p['lang']), 'language_code' => $lang];
    switch ($p['kind']) {
        case 'images':
            $path = 'serp/google/images/live/advanced';
            $task['depth'] = 100;   // kostet so viel wie weniger, Blättern kann die Bildersuche nicht
            $sp = smDfsParams($p, false);
            break;
        case 'news':
            $path = 'serp/google/news/live/advanced';
            $sp = smDfsParams($p, true);
            break;
        case 'videos':
            // YouTube: 20 Videos pro Block, jede weitere Seite holt einen Block mehr (kostet wie eine Suche mehr)
            $path = 'serp/youtube/organic/live/advanced';
            $task['block_depth'] = 20 * min(3, $p['page']);
            $sp = '';
            break;
        default:
            $eng = in_array($p['engine'] ?? '', ['yahoo', 'bing'], true) ? $p['engine'] : 'google';
            $path = 'serp/' . $eng . '/organic/live/advanced';
            if ($eng === 'google') {
                $sp = smDfsParams($p, true);
            } else {
                // Yahoo und Bing: nur Blättern (die Google-Filter verstehen sie nicht)
                $sp = $p['page'] > 1 ? ($eng === 'yahoo' ? 'b=' : 'first=') . (($p['page'] - 1) * 10 + 1) : '';
            }
    }
    if ($sp !== '') $task['search_param'] = $sp;
    return ['url' => smProvBase('dataforseo', SM_DFS_API) . $path, 'method' => 'POST',
            'headers' => ['Content-Type: application/json', 'Accept: application/json', smDfsAuth($key)],
            'body' => json_encode([$task], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
}

/** Ergebnis der einen Aufgabe in der Antwort. Fehler der Aufgabe (z. B. 40501) werden zur Fehlermeldung. */
function smDfsTask(array $d): array
{
    $t = $d['tasks'][0] ?? null;
    if (!is_array($t)) throw new SmSearchError(t('%s hat unverständlich geantwortet.', 'DataForSEO'));
    $code = (int)($t['status_code'] ?? 0);
    if ($code !== 20000) {
        $msg = smPlain((string)($t['status_message'] ?? ''));
        if ($code === 40200 || $code === 40210) throw new SmSearchError(t('Das Guthaben bei %s ist aufgebraucht.', 'DataForSEO'));
        throw new SmSearchError(t('%s hat die Anfrage abgelehnt.', 'DataForSEO') . ($msg !== '' ? ' (' . mb_substr($msg, 0, 160) . ')' : ''));
    }
    return (array)($t['result'][0] ?? []);
}

/** Antwort vereinheitlichen. Den echten Preis der Anfrage merken (für die Karte unter Suchdienste/Verbrauch). */
function smDfsNormalize(array $p, array $d): array
{
    $r = smDfsTask($d);
    if (isset($d['tasks'][0]['cost']) && is_numeric($d['tasks'][0]['cost'])) smPlanAddCost('dataforseo', (float)$d['tasks'][0]['cost']);
    $items = array_values(array_filter((array)($r['items'] ?? []), 'is_array'));
    switch ($p['kind']) {
        case 'images': return smDfsImages($items);
        case 'news':   return smDfsNews($items, $p);
        case 'videos': return smDfsVideos($items, $p);
    }
    return smDfsWeb($items, $p, $r);
}

/** Hostname aus der Brotkrume (z. B. „https://www.wwf.de › Themen“), falls die Adresse nur eine Google-Umleitung ist */
function smDfsCrumbHost(string $crumb): string
{
    $first = trim(explode('›', $crumb)[0]);
    $first = trim(explode(' ', $first)[0]);
    $h = (string)parse_url(preg_match('~^https?://~i', $first) ? $first : 'https://' . $first, PHP_URL_HOST);
    return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $h) ? smHost(strtolower($h)) : '';
}

/** Ist das eine Umleitung von Google (google.com/goto?url=…)? */
function smDfsIsGoto(string $u): bool
{
    return (bool)preg_match('~^https://(www\.)?google\.[a-z.]{2,8}/goto\?url=~i', $u);
}

const SM_DFS_GOTO_TTL = 7 * 86400;   // aufgelöste Google-Umleitung merken (Sekunden)

/**
 * Seit Ende August 2026 liefert Google statt der Zieladresse oft eine Umleitung (google.com/goto?url=…).
 * DataForSEO kann sie selbst auflösen, das dauert aber 40 Sekunden und mehr. Google gibt das Ziel direkt als Location zurück:
 * alle auf einmal fragen (nur google.*, keine Weiterleitung folgen, höchstens $ms Millisekunden). Seit Ende Oktober 2026 bremst Google
 * pro Trefferseite: die ersten fünf, sechs kommen sofort, danach antwortet Google mit einer Warteseite („Anfrage wird verifiziert“).
 * Was nicht klappt, fehlt in der Antwort, der Rest kommt später über ?a=go (smDfsGo). Geklapptes bleibt im Zwischenspeicher.
 * Liefert [Umleitung => Ziel].
 */
function smDfsResolve(array $urls, int $ms = 1000): array
{
    $urls = array_values(array_unique(array_filter($urls, 'smDfsIsGoto')));
    $out = [];
    foreach ($urls as $k => $u) {
        $to = (string)(smCacheGet('dfsgoto|' . $u)['to'] ?? '');
        if ($to !== '') {
            $out[$u] = $to;
            unset($urls[$k]);
        }
    }
    $urls = array_values($urls);
    if (!$urls || getenv('SM_DFS_NORESOLVE') || !function_exists('curl_multi_init')) return $out;
    $mh = curl_multi_init();
    $hs = [];
    foreach ($urls as $i => $u) {
        $ch = curl_init(preg_replace('~^https://google\.~i', 'https://www.google.', $u));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_NOSIGNAL => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT_MS => min(800, $ms), CURLOPT_TIMEOUT_MS => $ms,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Suchmaschine/' . SM_VERSION . ')']);
        curl_multi_add_handle($mh, $ch);
        $hs[$i] = $ch;
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.3);
    } while ($running && $st === CURLM_OK);
    foreach ($hs as $i => $ch) {
        $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        // Ein Sprung von google.com zu www.google.com: dort steht das Ziel
        if ($loc !== '' && !smDfsIsGoto($loc) && preg_match('~^https?://~i', $loc) && !preg_match('~^https?://([a-z0-9-]+\.)*google\.[a-z.]+/(sorry|url)~i', $loc)) {
            $out[$urls[$i]] = $loc;
            smCacheSet('dfsgoto|' . $urls[$i], ['to' => $loc], SM_DFS_GOTO_TTL);
        }
        curl_multi_remove_handle($mh, $ch);
        if (PHP_VERSION_ID < 80000) curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

/** Startseite der Domain eines Treffers (aus der Brotkrume, sonst aus dem Host), als letzter Ausweg beim Klick */
function smDfsHome(array $it): string
{
    $first = trim(explode(' ', trim(explode('›', (string)($it['shown'] ?? ''))[0]))[0]);
    if (preg_match('~^(https?://[a-z0-9.-]+\.[a-z]{2,})/?$~i', $first, $m)) return strtolower($m[1]) . '/';
    $h = (string)($it['host'] ?? '');
    return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $h) ? 'https://' . strtolower($h) . '/' : '';
}

/**
 * Beim Anzeigen (auch aus dem Zwischenspeicher): Umleitungen, die inzwischen aufgelöst sind, durch das Ziel ersetzen.
 * Die übrigen zeigen auf ?a=go. Dort löst die Suchmaschine sie nach und nach im Hintergrund auf (app.js), ein Klick vorher
 * versucht es selbst noch einmal und landet notfalls auf der Startseite der Domain statt auf Googles Warteseite.
 */
function smDfsLinks(array $res, string $home = ''): array
{
    if (($res['host'] ?? '') !== '' || ($res['shown'] ?? '') !== '') $home = smDfsHome($res) ?: $home;
    foreach ($res as $k => $v) if (is_array($v)) $res[$k] = smDfsLinks($v, $home);
    $u = $res['url'] ?? null;
    if (!is_string($u) || !smDfsIsGoto($u)) return $res;
    $c = smCacheGet('dfsgoto|' . $u);
    if (($c['to'] ?? '') !== '') {
        $res['url'] = $c['to'];
        if (($res['host'] ?? null) === '') $res['host'] = smHost((string)parse_url($c['to'], PHP_URL_HOST));
        return $res;
    }
    if (!$c && $home !== '') smCacheSet('dfsgoto|' . $u, ['to' => '', 'home' => $home], 2 * 86400);
    $res['url'] = smUrl(['a' => 'go', 'p' => 'dataforseo', 'u' => $u]);
    return $res;
}

/**
 * ?a=go für eine Umleitung von Google. $bg (Hintergrund): ein Versuch, liefert das Ziel oder ''.
 * Klick: zwei Versuche mit kurzer Pause, dann die Startseite der Domain, ganz zuletzt die Umleitung selbst.
 */
function smDfsGo(string $u, bool $bg): string
{
    if (!smDfsIsGoto($u)) return '';
    for ($i = 0; $i < ($bg ? 1 : 2); $i++) {
        if ($i) usleep(1500000);
        $to = smDfsResolve([$u], 2500)[$u] ?? '';
        if ($to !== '') return $to;
        if (getenv('SM_DFS_NORESOLVE')) break;
    }
    if ($bg) return '';
    $home = (string)(smCacheGet('dfsgoto|' . $u)['home'] ?? '');
    return $home !== '' ? $home : $u;
}

function smDfsWeb(array $items, array $p, array $r): array
{
    $gotos = [];
    foreach ($items as $it) {
        if (in_array($it['type'] ?? '', ['organic', 'top_stories', 'video'], true)) {
            $gotos[] = (string)($it['url'] ?? '');
            foreach ((array)($it['items'] ?? []) as $s) if (is_array($s)) $gotos[] = (string)($s['url'] ?? '');
        }
    }
    $real = smDfsResolve($gotos);
    $link = function ($u) use ($real) { $u = is_string($u) ? $u : ''; return smLink($real[$u] ?? $u); };
    $hostOf = function (string $u, string $crumb = '') {
        if (!smDfsIsGoto($u)) return smHost((string)parse_url($u, PHP_URL_HOST));
        return $crumb !== '' ? smDfsCrumbHost($crumb) : '';
    };

    // Keine Werbung: Anzeigen (paid, shopping …) haben eigene Typen und werden nie übernommen, bezahlte Orte auch nicht
    $web = $news = $videos = $related = $places = [];
    $info = null;
    $order = [];
    foreach ($items as $it) {
        $type = (string)($it['type'] ?? '');
        if ($type === 'organic') {
            $url = $link($it['url'] ?? '');
            if ($url === '') continue;
            $links = [];
            foreach ((array)($it['links'] ?? []) as $c) {
                if (!is_array($c) || ($u = $link($c['url'] ?? '')) === '' || $u === $url) continue;
                $links[$u] = ['title' => smPlain((string)($c['title'] ?? $u)), 'url' => $u];
                if (count($links) >= 4) break;
            }
            $order[] = ['web', count($web)];
            $web[] = [
                'title'   => smPlain((string)($it['title'] ?? $url)),
                'url'     => $url,
                'desc'    => smPlain((string)($it['description'] ?? '')),
                'host'    => $hostOf($url, (string)($it['breadcrumb'] ?? '')),
                'site'    => smPlain((string)($it['website_name'] ?? '')),
                'path'    => '',
                'favicon' => '',
                'age'     => '',
                'ts'      => smParseTime($it['timestamp'] ?? ''),
                'thumb'   => '',
                'links'   => array_values($links),
                // Adresse zum Anzeigen: bei einer Google-Umleitung die Brotkrume (z. B. „https://www.wwf.de › Themen“)
                'shown'   => smDfsIsGoto($url) ? mb_substr(smPlain((string)($it['breadcrumb'] ?? '')), 0, 120) : '',
            ];
        } elseif ($type === 'top_stories' && !$news) {
            foreach ((array)($it['items'] ?? []) as $s) {
                if (!is_array($s) || ($u = $link($s['url'] ?? '')) === '') continue;
                $news[] = ['title' => smPlain((string)($s['title'] ?? $u)), 'url' => $u, 'desc' => '', 'host' => $hostOf($u),
                           'source' => smPlain((string)($s['source'] ?? '')), 'favicon' => '', 'age' => smPlain((string)($s['date'] ?? '')),
                           'ts' => smParseTime($s['timestamp'] ?? ''), 'thumb' => smImgExt($s['image_url'] ?? ''), 'breaking' => false];
            }
            if ($news) $order[] = ['news'];
        } elseif ($type === 'video' && !$videos) {
            foreach ((array)($it['items'] ?? []) as $s) {
                if (!is_array($s) || ($u = $link($s['url'] ?? '')) === '') continue;
                $videos[] = ['title' => smPlain((string)($s['title'] ?? $u)), 'url' => $u, 'desc' => '', 'host' => $hostOf($u),
                             'favicon' => '', 'age' => '', 'ts' => smParseTime($s['timestamp'] ?? ''),
                             'thumb' => smImgExt($s['image_url'] ?? ''), 'duration' => smPlain((string)($s['duration'] ?? '')),
                             'creator' => smPlain((string)($s['source'] ?? '')), 'views' => 0];
            }
            if ($videos) $order[] = ['videos'];
        } elseif ($type === 'local_pack' && count($places) < 5 && !empty($it['title']) && empty($it['is_paid'])) {
            // Orte (z. B. Arzt in der Stadt): Name, Bewertung, Art und Adresse, geöffnet/geschlossen. Kommt mit der Suche, kostet nichts extra.
            if (!$places) $order[] = ['places'];
            $bits = array_values(array_filter(array_map('trim', explode('·', smPlain((string)($it['description'] ?? '')))), 'strlen'));
            $rt = (array)($it['rating'] ?? []);
            $places[] = ['title' => smPlain((string)$it['title']), 'info' => $bits[0] ?? '', 'hours' => implode(' · ', array_slice($bits, 1)),
                         'rating' => is_numeric($rt['value'] ?? null) ? (float)$rt['value'] : 0.0, 'votes' => (int)($rt['votes_count'] ?? 0),
                         'phone' => preg_match('/^\+?[0-9 ()\/-]{5,30}$/', (string)($it['phone'] ?? '')) ? (string)$it['phone'] : ''];
        } elseif ($type === 'related_searches') {
            foreach ((array)($it['items'] ?? []) as $s) if (is_string($s) && trim($s) !== '') $related[] = smPlain($s);
        } elseif ($type === 'knowledge_graph' && !$info && !empty($it['title'])) {
            $attrs = [];
            foreach ((array)($it['items'] ?? []) as $k) {
                if (!is_array($k) || ($k['type'] ?? '') !== 'knowledge_graph_row_item') continue;
                $a = smPlain((string)($k['title'] ?? ''));
                $b = smPlain((string)($k['text'] ?? ''));
                if ($a !== '' && $b !== '') $attrs[] = [$a, $b];
                if (count($attrs) >= 8) break;
            }
            $info = ['title' => smPlain((string)$it['title']), 'subtitle' => smPlain((string)($it['sub_title'] ?? '')),
                     'desc' => smPlain((string)($it['description'] ?? '')), 'url' => smLink($it['url'] ?? ''), 'website' => '',
                     'thumb' => smImgExt($it['image_url'] ?? ''), 'attrs' => $attrs, 'profiles' => [], 'source' => 'Google'];
        }
    }
    $spell = $r['spell'] ?? null;
    return [
        'results'     => $web,
        'news'        => $news,
        'videos'      => $videos,
        'faq'         => [],
        'places'      => $places,
        'discussions' => [],
        'infobox'     => $info,
        'order'       => $order,
        'related'     => array_slice(array_values(array_unique($related)), 0, 8),
        'more'        => $p['page'] < 10 && count($web) >= 5,
        'altered'     => is_array($spell) && is_string($spell['keyword'] ?? null) ? smPlain($spell['keyword']) : null,
    ];
}

function smDfsImages(array $items): array
{
    $out = [];
    foreach ($items as $it) {
        if (($it['type'] ?? '') !== 'images_search') continue;
        $thumb = smImgExt($it['encoded_url'] ?? '');
        $page = smLink($it['url'] ?? '');
        if ($thumb === '' || $page === '') continue;
        $out[] = [
            'title'   => smPlain((string)($it['title'] ?? $it['alt'] ?? '')),
            'page'    => $page,
            'src'     => smLink($it['source_url'] ?? ''),
            'thumb'   => $thumb,
            'host'    => smHost((string)parse_url($page, PHP_URL_HOST)),
            'w' => 0, 'h' => 0, 'tw' => 0, 'th' => 0,
            'favicon' => '',
        ];
    }
    return ['results' => $out, 'more' => false, 'altered' => null];
}

function smDfsNews(array $items, array $p): array
{
    $list = array_values(array_filter($items, function ($it) { return ($it['type'] ?? '') === 'news_search'; }));
    $real = smDfsResolve(array_map(function ($it) { return (string)($it['url'] ?? ''); }, $list));
    $out = [];
    foreach ($list as $it) {
        $raw = (string)($it['url'] ?? '');
        $u = smLink($real[$raw] ?? $raw);
        if ($u === '') continue;
        $out[] = [
            'title'    => smPlain((string)($it['title'] ?? $u)),
            'url'      => $u,
            'desc'     => smPlain((string)($it['snippet'] ?? '')),
            'host'     => smDfsIsGoto($u) ? '' : smHost((string)parse_url($u, PHP_URL_HOST)),
            'source'   => smPlain((string)($it['source'] ?? '')),
            'favicon'  => '',
            'age'      => smPlain((string)($it['time_published'] ?? '')),
            'ts'       => smParseTime($it['timestamp'] ?? '') ?: smDfsAgo((string)($it['time_published'] ?? '')),
            'thumb'    => smImgExt($it['image_url'] ?? ''),
            'breaking' => false,
        ];
    }
    return ['results' => $out, 'more' => $p['page'] < 10 && count($out) >= 8, 'altered' => null];
}

function smDfsVideos(array $items, array $p): array
{
    $out = [];
    foreach ($items as $it) {
        if (($it['type'] ?? '') !== 'youtube_video') continue;
        $u = smLink($it['url'] ?? '');
        if ($u === '') continue;
        $id = (string)($it['video_id'] ?? '');
        // Saubere Adresse ohne Verfolgungs-Anhang (&pp=…)
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) $u = 'https://www.youtube.com/watch?v=' . $id;
        $out[] = [
            'title'    => smPlain((string)($it['title'] ?? $u)),
            'url'      => $u,
            'desc'     => smPlain((string)($it['description'] ?? '')),
            'host'     => 'youtube.com',
            'favicon'  => '',
            'age'      => smPlain((string)($it['publication_date'] ?? '')),
            'ts'       => smParseTime($it['timestamp'] ?? '') ?: smDfsAgo((string)($it['publication_date'] ?? '')),
            'thumb'    => smImgExt($it['thumbnail_url'] ?? ''),
            'duration' => smPlain((string)($it['duration_time'] ?? '')),
            'creator'  => smPlain((string)($it['channel_name'] ?? '')),
            'views'    => (int)($it['views_count'] ?? 0),
        ];
    }
    // Jede Seite holt einen Block mehr: nur die neuen 20 zeigen
    $page = min(3, $p['page']);
    $out = array_slice($out, ($page - 1) * 20, 20);
    return ['results' => $out, 'more' => $page < 3 && count($out) >= 15, 'altered' => null];
}

/** Ungefähre Zeit aus „vor 9 Monaten“, „vor einer Stunde“, „3 days ago“ (0 = unbekannt) */
function smDfsAgo(string $s): int
{
    $s = mb_strtolower($s);
    $units = ['sekunde' => 1, 'second' => 1, 'minute' => 60, 'stunde' => 3600, 'hour' => 3600, 'tag' => 86400, 'day' => 86400,
              'woche' => 604800, 'week' => 604800, 'monat' => 2629800, 'month' => 2629800, 'jahr' => 31557600, 'year' => 31557600];
    $re = '(sekunde|second|minute|stunde|hour|tag|day|woche|week|monat|month|jahr|year)';
    if (preg_match('/vor\s+(\d+|einer|einem|eine)\s+' . $re . '/u', $s, $m) || preg_match('/(\d+|an?)\s+' . $re . 's?\s+ago/u', $s, $m)) {
        $n = ctype_digit($m[1]) ? (int)$m[1] : 1;
        return time() - $n * $units[$m[2]];
    }
    return 0;
}

/* ---------- Guthaben ---------- */

/**
 * Restguthaben direkt von DataForSEO (kostenlos, /v3/appendix/user_data), höchstens einmal pro Minute gefragt.
 * Liefert ['balance' => Dollar, 'today' => heute ausgegeben, 'at' => Zeit] oder null. Merkt sich den Rest als Anzahl Suchen,
 * damit die Suchmaschine anhält, bevor das Guthaben nicht mehr reicht.
 */
function smDfsBalance(bool $fresh = false): ?array
{
    $key = trim(smProvGet('dataforseo', 'key'));
    if ($key === '') return null;
    $ck = 'dfs_balance|' . substr(hash('sha256', $key), 0, 16);
    if (!$fresh && ($hit = smCacheGet($ck))) return $hit;
    $r = smHttpMulti(['x' => ['url' => smProvBase('dataforseo', SM_DFS_API) . 'appendix/user_data', 'method' => 'GET',
                             'headers' => ['Accept: application/json', smDfsAuth($key)]]], 8)['x'];
    $d = json_decode((string)$r['body'], true);
    $m = $d['tasks'][0]['result'][0]['money'] ?? null;
    if ($r['status'] !== 200 || !is_array($m) || !is_numeric($m['balance'] ?? null)) return null;
    $out = ['balance' => (float)$m['balance'], 'today' => (float)($m['statistics']['day']['total'] ?? 0), 'at' => time()];
    smCacheSet($ck, $out, 60);
    $c = smProvCycle('dataforseo');
    smProvApiSave('dataforseo', ['left' => floor($out['balance'] / SM_DFS_PRICE), 'from' => $c['from'], 'base' => smUsageSum('dataforseo', $c['from'])]);
    return $out;
}

/* ---------- Suchvorschläge (Google Autocomplete) ---------- */

function smDfsExRequest(string $id, string $q, string $key, array $prefs): array
{
    $lang = (string)($prefs['search_lang'] ?? 'en');
    $task = ['keyword' => mb_substr($q, 0, 700), 'location_code' => smDfsLocation((string)($prefs['country'] ?? 'ALL'), $lang), 'language_code' => smDfsLang($lang)];
    return ['url' => smProvBase('extras', SM_DFS_API) . 'serp/google/autocomplete/live/advanced', 'method' => 'POST',
            'headers' => ['Content-Type: application/json', 'Accept: application/json', smDfsAuth($key)],
            'body' => json_encode([$task], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
}

function smDfsExParse(string $id, array $d)
{
    if (isset($d['tasks'][0]['cost']) && is_numeric($d['tasks'][0]['cost'])) smPlanAddCost($id, (float)$d['tasks'][0]['cost']);
    $out = [];
    foreach ((array)($d['tasks'][0]['result'][0]['items'] ?? []) as $s) {
        if (is_array($s) && is_string($s['suggestion'] ?? null)) $out[] = $s['suggestion'];
    }
    return $id === 'dfs_suggest' ? $out : '';
}
