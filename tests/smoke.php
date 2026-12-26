<?php
/**
 * Suchmaschine – Rauchtest: startet die Suchmaschine wirklich und ruft alle Seiten auf (nur Kommandozeile)
 *
 *   php tests/smoke.php                       testet den Quellcode in diesem Ordner
 *   php tests/smoke.php dist/suchmaschine-install.php   testet die fertige Installationsdatei
 *
 * Ablauf: Kopie in einen Wegwerf-Ordner, eingebauten PHP-Webserver starten, Administrator anlegen, anmelden,
 * jede Seite und jedes Werkzeug abrufen. Fehlschlag, wenn eine Seite nicht mit 200 antwortet oder PHP eine Warnung,
 * einen Hinweis oder einen Fehler meldet. Braucht kein Netz und keinen API-Key.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!function_exists('curl_init')) {
    fwrite(STDERR, "Die PHP-Erweiterung curl fehlt.\n");
    exit(1);
}

$root = dirname(__DIR__);
// Wie bei einem Hoster: der Webordner heißt httpdocs, daneben ist Platz für die Datenbank
$top = sys_get_temp_dir() . '/sm-smoke-' . bin2hex(random_bytes(4));
$work = $top . '/httpdocs';
mkdir($work, 0700, true);
$installer = $argv[1] ?? '';

if ($installer !== '') {
    // Die Installationsdatei wie ein Nutzer verwenden: hochladen (hier: kopieren) und im Browser aufrufen
    if (!is_file($installer)) { fwrite(STDERR, "Datei nicht gefunden: $installer\n"); exit(1); }
    copy($installer, $work . '/suchmaschine-install.php');
} else {
    // Quellcode kopieren: index.php, LICENSE, app/
    copy($root . '/index.php', $work . '/index.php');
    copy($root . '/LICENSE', $work . '/LICENSE');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $to = $work . '/' . substr($f->getPathname(), strlen($root) + 1);
        if (!is_dir(dirname($to))) mkdir(dirname($to), 0755, true);
        copy($f->getPathname(), $to);
    }
}

// Freien Port suchen und den eingebauten Webserver starten. Alle PHP-Meldungen landen im Protokoll.
$sock = stream_socket_server('tcp://127.0.0.1:0');
$port = (int)substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
fclose($sock);
$log = $work . '/server.log';
$cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=1 -d error_log=' . escapeshellarg($log)
     . ' -d error_reporting=' . E_ALL . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg($work);
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', $work . '/stderr.log', 'w']], $pipes);
$base = 'http://127.0.0.1:' . $port . '/';
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

$jar = $work . '/cookies.txt';
$fails = [];
$count = 0;

/** Abruf mit Cookies. Liefert [Status, Inhalt, Weiterleitung]. */
function req(string $url, ?array $post = null, array $headers = []): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => array_merge(['Accept-Language: de', 'Sec-Fetch-Site: same-origin'], $headers)]);
    if ($post !== null) curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => array_filter($post, 'is_object') ? $post : http_build_query($post)]);   // mit Datei: multipart
    $body = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return [$status, $body, $loc];
}

function check(string $name, bool $ok, string $detail = ''): void
{
    global $fails, $count;
    $count++;
    if (!$ok) $fails[] = $name . ($detail !== '' ? '  → ' . $detail : '');
}

function csrf(string $html): string
{
    return preg_match('/name="csrf" value="([0-9a-f]+)"/', $html, $m) ? $m[1] : '';
}

if ($installer !== '') {
    [$st, $html] = req($base . 'suchmaschine-install.php');
    check('Installer: Seite lädt', $st === 200 && stripos($html, '<form') !== false, 'HTTP ' . $st);
    preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $m, PREG_SET_ORDER);
    $fields = [];
    foreach ($m as $x) $fields[$x[1]] = html_entity_decode($x[2]);
    [$st] = req($base . 'suchmaschine-install.php', $fields + ['smi_go' => '1']);
    check('Installer: entpackt', is_file($work . '/index.php') && is_dir($work . '/app/lib'), 'HTTP ' . $st . ', index.php fehlt');
}

// Einrichten, dann sind wir als Administrator angemeldet
[$st, $html] = req($base);
check('Einrichtungsseite', $st === 200 && strpos($html, 'name="pass2"') !== false, 'HTTP ' . $st);
[$st, , $loc] = req($base . '?a=setup', ['name' => 'Admin', 'pass' => 'geheim-123', 'pass2' => 'geheim-123', 'key' => '']);
check('Einrichten', $st === 303 && strpos($loc, 'a=admin') !== false, 'HTTP ' . $st . ' ' . $loc);

// Datenbank: liegt neben dem Webordner, lässt sich zurückholen und wieder hinauslegen, die Anmeldung überlebt beides
$dbIn = function () use ($work): array { return (array)glob($work . '/data/*.sqlite*'); };
$dbOut = function () use ($top): array { return (array)glob($top . '/suchmaschine-daten-*/sm_*.sqlite'); };
check('Datenbank: neue Installation legt sie neben den Webordner', !$dbIn() && count($dbOut()) === 1);
foreach ([['', 'zurück nach data/'], ['1', 'wieder neben den Webordner']] as [$out, $what]) {
    [$st, $html] = req($base . '?a=admin&tab=update');
    [$st2] = req($base . '?a=admin&tab=update', ['csrf' => csrf($html), 'do' => 'vault', 'out' => $out]);
    [$st3, $html] = req($base . '?a=admin&tab=update');
    check('Datenbank: ' . $what, $st === 200 && $st2 === 303 && $st3 === 200 && strpos($html, 'value="vault"') !== false && count($out ? $dbOut() : $dbIn()) >= 1
        && !($out ? $dbIn() : $dbOut()) && count((array)glob($top . '/suchmaschine-daten-*')) === ($out ? 1 : 0), "HTTP $st $st2 $st3");
}
$dbf = $dbOut()[0] ?? '';
rename($dbf, $dbf . '.weg');
[$st, $html] = req($base);
check('Datenbank fehlt: Fehler statt offener Einrichtung', $st === 500 && strpos($html, 'pass2') === false && !is_file($dbf), 'HTTP ' . $st);
rename($dbf . '.weg', $dbf);

$pages = [
    '', '?a=help', '?a=tools', '?a=settings', '?a=admin', '?q=2%2B3*4', '?q=10+km+in+meilen', '?q=feiertage+2026', '?q=w%C3%BCrfel', '?q=passwort',
    '?q=timer+5+min', '?q=stoppuhr', '?q=kw', '?q=m%C3%BCnze', '?q=qr+hallo', '?a=asset&f=app.css', '?a=asset&f=app.js', '?a=manifest', '?a=sw', '?a=offline', '?a=opensearch', '?a=pics&u=https%3A%2F%2Fexample.invalid%2F',
    '?a=appicon&s=192', '?a=qr&d=hallo',
    '?a=watch&u=https%3A%2F%2Fwww.twitch.tv%2Fvideos%2F123456789', '?a=watch&u=https%3A%2F%2Ftube.example.org%2Fw%2Fp%2F9c9de5e8-0a1b-484a-b099-e80766180a6d', '?a=watch&titles=1&titles=', '?a=playlists', '?a=playlists&add=x',
];
foreach (array_keys(smokeSettingsTabs()) as $t) $pages[] = '?a=settings&tab=' . $t;
foreach (['users', 'providers', 'usage', 'look', 'bangs', 'tools', 'config', 'backup', 'update'] as $t) $pages[] = '?a=admin&tab=' . $t;
// Aussehen und Bangs: eigene Sicht, Sicht „für alle“ (Verwaltung), Bang-Suche, Teilliste, Vorschläge fürs Suchfeld
foreach (['?a=admin&tab=bangs&bq=wiki', '?a=admin&tab=bangs&bq=yt&frag=1', '?a=settings&tab=bangs&bq=wiki', '?a=settings&tab=bangs&bf=off',
          '?a=admin&tab=bangs&bf=dead', '?a=settings&tab=bangs&bq=yt&frag=1', '?a=settings&tab=bangs&edit=w', '?a=bangs&q=w', '?a=bangs&q=', '?a=settings&tab=bangs&bf=all&bl=xx&bp=2', '?a=settings&tab=bangs&bl=deen&frag=1', '?a=printcss&s=A6&m=0'] as $p) $pages[] = $p;
// Jedes Werkzeug aus der Übersicht, dazu jede Datei, die eine Werkzeugseite lädt (Bausteine, Apps, Stylesheet)
[, $overview] = req($base . '?a=tools');
preg_match_all('/data-tool="([a-z]+)"/', $overview, $tm);
check('Werkzeuge: Übersicht listet mehr als 40 Werkzeuge', count(array_unique($tm[1])) > 40, (string)count(array_unique($tm[1])));
$assets = [];
foreach (array_unique($tm[1]) as $t) {
    $pages[] = '?a=tools&tool=' . $t;
    [, $th] = req($base . '?a=tools&tool=' . $t);
    // Alle Dateien, die die Seite lädt: gemeinsame Bausteine (cf/…, kit/…) und die eigenen des Werkzeugs (m/<id>/…)
    if (preg_match_all('/\?a=asset&amp;f=([A-Za-z0-9\/._%-]+)&amp;v=/', $th, $am)) foreach ($am[1] as $f) $assets[rawurldecode($f)] = true;
}
foreach (array_keys($assets) as $f) $pages[] = '?a=asset&f=' . $f;
// Ohne Internet (installierte App): Paket, jede Datei darin, jede Seite ohne Persönliches
[$st, $pj] = req($base . '?a=tools&offpack=1');
$pack = json_decode($pj, true);
check('Offline-Paket: Liste kommt als JSON', $st === 200 && is_array($pack) && !empty($pack['pages']) && !empty($pack['files']), 'HTTP ' . $st);
check('Offline-Paket: mehr als 20 Werkzeuge', count($pack['pages'] ?? []) > 20, (string)count($pack['pages'] ?? []));
foreach ($pack['files'] ?? [] as $u) $pages[] = substr($u, 1);
foreach ($pack['pages'] ?? [] as $p) {
    $pages[] = substr($p['u'], 1);
    [, $oh] = req($base . substr($p['u'], 1));
    check('Offline-Seite ' . ($p['t'] ?: 'Übersicht') . ' ohne Persönliches', strpos($oh, 'data-csrf') === false && strpos($oh, 'name="csrf"') === false
        && strpos($oh, 'menu__who') === false && ($p['t'] === '' || strpos($oh, '"csrf":""') !== false));
}
[$st] = req($base . '?a=tools&tool=dns&off=1');
check('Offline-Seite eines Werkzeugs, das Netz braucht: 404', $st === 404, 'HTTP ' . $st);
$pages[] = '?a=asset&f=vendor/zxing.js';
$pages[] = '?a=tools&tool=feiertage&ics=1&y=2027&st=BY';
[$st] = req($base . '?a=tools&tool=losen');
check('Altes Werkzeug Losen leitet zur Übersicht', $st === 303, 'HTTP ' . $st);
$pages[] = '?a=tools&tool=rechner&x=(12%2C5%2B7)*3';
$pages[] = '?a=tools&tool=datum&m=diff&d1=2026-01-01&d2=2026-12-24';
$pages[] = '?a=tools&tool=datum&m=work&d1=2026-12-01&d2=2026-12-31&st=BY';
$pages[] = '?a=tools&tool=feiertage&m=bridge&y=2027&st=NW';
$pages[] = '?a=tools&tool=kalender&year=1&y=2027';
$pages[] = '?a=tools&tool=zufall&z=lotto';
$pages[] = '?a=tools&tool=zufall&z=card';
$pages[] = '?a=tools&tool=qr&qr=https%3A%2F%2Fexample.org';

function smokeSettingsTabs(): array
{
    return ['search' => 1, 'look' => 1, 'domains' => 1, 'bangs' => 1, 'lenses' => 1, 'browser' => 1, 'account' => 1];
}

$admin = '';
foreach ($pages as $p) {
    [$st, $html] = req($base . $p);
    check('Seite ' . ($p === '' ? '/' : $p), $st === 200, 'HTTP ' . $st);
    if (preg_match('/<b>(Warning|Notice|Fatal error|Deprecated)<\/b>|Uncaught /', $html)) check('Seite ' . $p . ' ohne PHP-Meldung', false, 'PHP-Meldung im HTML');
    if ($p === '?a=admin&tab=config') $admin = $html;
}

// Standard für alle gibt es seit 4.7 nur in der Verwaltung: alte Adressen leiten weiter
foreach (['?a=settings&tab=look&for=all' => 'tab=look', '?a=settings&tab=look&default=1' => 'tab=look', '?a=settings&tab=bangs&for=all&bq=wiki' => 'tab=bangs'] as $old => $want) {
    [$st, , $loc] = req($base . $old);
    check('Alte Adresse ' . $old . ' führt in die Verwaltung', $st === 303 && strpos($loc, 'a=admin') !== false && strpos($loc, $want) !== false, 'HTTP ' . $st . ' ' . $loc);
}
// Leiste in Einstellungen und Verwaltung: genau ein aktiver Punkt, jeder mit Symbol
foreach (['?a=settings&tab=lenses' => 7, '?a=admin&tab=usage' => 9, '?a=admin&tab=look' => 9] as $p => $n) {
    [, $nh] = req($base . $p);
    preg_match('~<nav class="subnav".*?</nav>~s', $nh, $nm);
    $nav = $nm[0] ?? '';
    check('Leiste auf ' . $p, substr_count($nav, '<a ') === $n && substr_count($nav, 'aria-current="page"') === 1 && !preg_match('~aria-hidden="true"></svg>~', $nav));
}
[, $sh] = req($base . '?a=settings&tab=look');
check('Einstellungen → Aussehen: nur noch das eigene', strpos($sh, 'name="scope"') === false && strpos($sh, 'Mein Aussehen') === false);
[, $ah] = req($base . '?a=admin&tab=look');
check('Verwaltung → Aussehen: Standard für alle', strpos($ah, 'name="scope" value="default"') !== false);
[, $ah] = req($base . '?a=admin&tab=bangs');
check('Verwaltung → Bangs: Liste und Erreichbarkeit', strpos($ah, 'bang_refresh') !== false && strpos($ah, 'name="a" value="admin"') !== false);
[, $ah] = req($base . '?a=admin&tab=providers');
check('Verwaltung → Suchdienste: Auswahl der Dienste', strpos($ah, 'name="prov_on[]" value="brave"') !== false);
check('Verwaltung → Suchdienste: DataForSEO wählbar', strpos($ah, 'name="prov_on[]" value="dataforseo"') !== false);
check('Verwaltung → Suchdienste: Perplexity wählbar', strpos($ah, 'name="prov_on[]" value="perplexity"') !== false);
check('Verwaltung → Suchdienste: Unterreiter Brave', strpos($ah, 'tab=providers&amp;p=brave') !== false && strpos($ah, 'name="pkey[brave]"') === false);
[, $ah] = req($base . '?a=admin&tab=providers&p=brave');
check('Verwaltung → Suchdienste → Brave: Pläne, KI-Antwort, Powered by Brave', strpos($ah, 'name="pkey[brave]"') !== false && strpos($ah, 'name="x_answer_mode"') !== false && strpos($ah, 'name="brave_badge"') !== false && strpos($ah, 'name="prov_on[]"') === false);
[, $ah] = req($base . '?a=admin&tab=config');
check('Verwaltung → Einstellungen: nichts mehr von Brave', strpos($ah, 'brave_badge') === false);
[, $ah] = req($base . '?a=admin&tab=usage&p=brave');
check('Verwaltung → Verbrauch → Brave', strpos($ah, 'tab=usage&amp;p=brave') !== false);
[, $sh] = req($base . '?a=settings');
check('Einstellungen → Suche: keine Brave-Hilfen mehr, dafür Vorschaubilder', strpos($sh, 'x_suggest') === false && strpos($sh, 'x_answer') === false && strpos($sh, 'name="thumbs"') !== false && strpos($sh, 'name="thumbs_v"') !== false);
[, $hh] = req($base);
check('Startseite: Reiter Videos', strpos($hh, 'data-tab-home="videos"') !== false);

// Bangs: Vorschläge, anlegen, löschen, Grundzustand, für alle
$j = json_decode(req($base . '?a=bangs&q=yt')[1], true);
check('Bang-Vorschlag: !yt ist YouTube', ($j['exact']['n'] ?? '') === 'YouTube', json_encode($j));
$j = json_decode(req($base . '?a=bangs&q=wikip')[1], true);
check('Bang-Vorschläge: Liste', count($j['list'] ?? []) > 0, json_encode($j));
$j = json_decode(req($base . '?a=bangs&q=qr')[1], true);
check('Bang-Vorschlag: !qr ist das Werkzeug', ($j['exact']['d'] ?? '') !== '' && strpos(json_encode($j['exact']), 'QR') !== false, json_encode($j));
[, $html] = req($base . '?a=settings&tab=bangs');
// Ziel eines Bangs: Weiterleitung (intern) oder die kleine Weiter-Seite ohne Referrer (extern)
$go = function (string $q) use ($base): string {
    [$st, $body, $loc] = req($base . '?q=' . rawurlencode($q));
    if ($st === 200 && preg_match('/http-equiv="refresh" content="\d;url=([^"]+)"/', $body, $m)) return html_entity_decode($m[1], ENT_QUOTES);
    return (string)$loc;
};
$bang = function (array $post, string $for = '') use ($base, $html) {
    return req($base . ($for === 'all' ? '?a=admin&tab=bangs' : '?a=settings&tab=bangs'), ['csrf' => csrf($html)] + $post);
};
$bang(['do' => 'bang_cfg', 'bang_auto' => '', 'bang_check' => ''], 'all');
check('Hintergrund ohne Arbeit antwortet', req($base . '?a=bangtick')[0] === 200);
[$st] = $bang(['do' => 'bang_save', 't' => 'smk', 'n' => 'Smoke', 'u' => 'https://example.org/?q={q}']);
check('Eigenes Bang anlegen', $st === 303);
$loc = $go('!smk hallo welt');
check('Eigenes Bang leitet weiter', $loc === 'https://example.org/?q=hallo%20welt', $loc);
$bang(['do' => 'bang_del', 't' => 'yt']);
$loc = $go('!yt katzen');
check('Gelöschtes Bang ist normale Suche', strpos($loc, 'youtube') === false, $loc);
$bang(['do' => 'bang_save', 'orig' => 'g', 't' => 'g', 'n' => 'Geändert', 'u' => 'https://example.com/s?x={q}']);
$loc = $go('!g test');
check('Geändertes Bang', $loc === 'https://example.com/s?x=test', (string)$loc);
$bang(['do' => 'bang_restore']);
$loc = $go('!yt katzen');
check('Grundzustand: !yt wieder da', strpos((string)$loc, 'youtube.com') !== false, (string)$loc);
$loc = $go('!g test');
check('Grundzustand: !g wieder Google', strpos((string)$loc, 'google.com') !== false, (string)$loc);
$loc = $go('!smk x');
check('Grundzustand: eigenes Bang bleibt', $loc === 'https://example.org/?q=x', (string)$loc);
$bang(['do' => 'bang_save', 't' => 'alle', 'n' => 'Reserviert', 'u' => 'https://example.org/?q={q}'], 'all');
$bang(['do' => 'bang_save', 't' => 'fuer-alle', 'n' => 'Für alle', 'u' => 'https://example.net/?q={q}'], 'all');
$loc = $go('!fuer-alle x');
check('Bang für alle', $loc === 'https://example.net/?q=x', (string)$loc);
$bang(['do' => 'bang_del', 't' => 'ddg'], 'all');
$loc = $go('!ddg x');
check('Für alle gelöscht', strpos((string)$loc, 'duckduckgo') === false, (string)$loc);
[, $list] = req($base . '?a=admin&tab=bangs&bf=off');
check('Gelöschte für alle werden angezeigt', strpos($list, '!ddg') !== false);
$bang(['do' => 'bang_restore'], 'all');
$loc = $go('!ddg x');
check('Für alle wiederhergestellt', strpos((string)$loc, 'duckduckgo') !== false, (string)$loc);

// Aussehen: für mich, als Standard, für alle erzwingen
[, $html] = req($base . '?a=settings&tab=look');
$look = ['csrf' => csrf($html), 'do' => 'look', 'mode' => 'dark', 'pl' => 'papier', 'pd' => 'schiefer', 'font' => 'inter', 'fs' => '130', 'ft' => '100', 'fd' => '100', 'lh' => '158', 'gap' => 'normal', 'width' => 'normal'];
req($base . '?a=settings&tab=look', $look);
[, $page] = req($base);
check('Eigenes Aussehen: größere Schrift im CSS', preg_match('/a=look&amp;l=([^&"]+)/', $page, $lm) && strpos((string)base64_decode(strtr($lm[1], '-_', '+/')), '"fs":130') !== false);
req($base . '?a=admin&tab=look', ['scope' => 'default', 'fs' => '90'] + $look);
[, $page] = req($base);
check('Standard für alle: Administrator sieht ihn sofort', preg_match('/a=look&amp;l=([^&"]+)/', $page, $lm) && strpos((string)base64_decode(strtr($lm[1], '-_', '+/')), '"fs":90') !== false);

// Ein Formular abschicken: Einstellungen speichern und Kurzlink anlegen
[, $html] = req($base . '?a=settings');
[$st, , $loc] = req($base . '?a=settings', ['csrf' => csrf($html), 'do' => 'prefs', 'country' => 'DE', 'search_lang' => 'de', 'safesearch' => 'moderate', 'city' => 'Berlin']);
check('Einstellungen speichern', $st === 303, 'HTTP ' . $st);
[$st, , $loc] = req($base . '?a=tools&tool=kurzlinks', ['csrf' => csrf($html), 'do' => 'short_add', 'url' => 'https://example.org/ein/langer/pfad']);
check('Kurzlink anlegen', $st === 303 && strpos($loc, 'tool=kurzlinks') !== false, 'HTTP ' . $st . ' ' . $loc);

// Eigene Playlists: Ordner, Playlist, Titel, abspielen, Link einfügen zeigt das Menü mit „Abspielen“
[, $html] = req($base . '?a=playlists');
check('Playlists: Übersicht', strpos($html, 'pl__new') !== false);
[$st, , $loc] = req($base . '?a=playlists', ['csrf' => csrf($html), 'do' => 'newfolder', 'f' => '0', 'name' => 'Arbeit']);
check('Playlists: Ordner anlegen', $st === 303 && preg_match('/[?&]f=(\d+)/', $loc, $fm), 'HTTP ' . $st . ' ' . $loc);
[$st, , $loc] = req($base . '?a=playlists', ['csrf' => csrf($html), 'do' => 'newlist', 'f' => $fm[1] ?? '0', 'name' => 'Sitztanz']);
check('Playlists: Playlist im Ordner anlegen', $st === 303 && preg_match('/[?&]id=(\d+)/', $loc, $lm), 'HTTP ' . $st . ' ' . $loc);
$plid = $lm[1] ?? '0';
foreach (['https://www.youtube.com/watch?v=6B6z9Ue8ifo', 'https://youtu.be/dQw4w9WgXcQ'] as $k => $u) {
    req($base . '?a=playlists', ['csrf' => csrf($html), 'do' => 'add', 'id' => $plid, 'u' => $u, 't' => 'Lied ' . ($k + 1), 'au' => 'Kanal']);
}
[$st, $pg] = req($base . '?a=playlists&id=' . $plid);
check('Playlists: Seite mit zwei Titeln', $st === 200 && substr_count($pg, 'class="pl__item"') === 2 && strpos($pg, 'Lied 2') !== false);
[$st, $pg] = req($base . '?a=watch&pl=' . $plid . '&i=1');
check('Playlists: nur YouTube, ein Player mit der ganzen Liste ab Titel 2', $st === 200 && strpos($pg, 'embed/6B6z9Ue8ifo?') !== false && strpos($pg, 'playlist=dQw4w9WgXcQ') !== false
    && strpos($pg, 'data-start="1"') !== false && substr_count($pg, 'class="witem"') === 2);
check('Player: Leiste mit Zeitleiste, Tempo und Menü bei YouTube', strpos($pg, 'data-wb-seek') !== false && strpos($pg, 'data-wb-rate') !== false && substr_count($pg, 'data-watch-sleep') === 1 && substr_count($pg, 'data-watch-full') === 1);
req($base . '?a=playlists', ['csrf' => csrf($html), 'do' => 'add', 'id' => $plid, 'u' => 'https://vimeo.com/76979871', 't' => 'Vimeo-Film']);
[$st, $pg] = req($base . '?a=watch&pl=' . $plid . '&i=2');
check('Playlists: gemischt, ein Titel pro Seite mit Liste daneben', $st === 200 && strpos($pg, 'data-own-step') !== false && strpos($pg, 'player.vimeo.com/video/76979871') !== false
    && substr_count($pg, '<a class="witem') === 3 && substr_count($pg, 'aria-current="true"') === 1, 'HTTP ' . $st);
check('Player: Leiste bei Vimeo, ohne das YouTube-Menü', strpos($pg, 'data-wb-seek') !== false && strpos($pg, 'data-watch-sleep') === false);
[, $pg] = req($base . '?a=watch&u=' . rawurlencode('https://www.twitch.tv/videos/123456789'));
check('Player: Twitch behält seine eigene Leiste', strpos($pg, 'data-watch-stage') !== false && strpos($pg, 'data-wb') === false);
[$st, $pg] = req($base . '?a=watch&pl=999999');
check('Playlists: fremde oder fehlende Playlist', $st === 303, 'HTTP ' . $st);
[$st, $pg] = req($base . '?q=' . rawurlencode('https://youtu.be/dQw4w9WgXcQ'));
check('Link eingefügt: Menü mit „Abspielen“ ganz oben und „Zur Playlist“', $st === 200 && strpos($pg, 'a=watch&amp;u=https%3A%2F%2Fyoutu.be%2FdQw4w9WgXcQ') !== false
    && strpos($pg, 'a=playlists&amp;add=') !== false && strpos($pg, 'a=watch') < strpos($pg, 'a=read'), 'HTTP ' . $st);
[$st, $pg] = req($base . '?a=playlists&add=' . rawurlencode('https://youtu.be/dQw4w9WgXcQ') . '&t=Hallo&back=' . rawurlencode('?a=help'));
check('Playlists: „Zu welcher Playlist?“ mit Auswahl und neuer Playlist', $st === 200 && strpos($pg, 'name="newname"') !== false && strpos($pg, 'Arbeit › Sitztanz') !== false);
req($base . '?a=playlists', ['csrf' => csrf($html), 'do' => 'delfolder', 'id' => $fm[1] ?? '0']);
[, $pg] = req($base . '?a=playlists');
check('Playlists: Ordner gelöscht, Playlist bleibt (eine Ebene höher)', strpos($pg, 'Sitztanz') !== false && strpos($pg, '>Arbeit<') === false);

// Schnittstelle der Werkzeug-Apps (ohne Netz): Kurzlinks, Schnipsel, .htpasswd, unbekannte Aktion
$api = function (string $action, array $data) use ($base, $html): array {
    // Jede Aktion gehört zu einem Werkzeug (app/modules/<id>/api.php): short_… zu kurzlinks, note_… zu schnipsel
    $tool = strncmp($action, 'short_', 6) === 0 ? 'kurzlinks' : (strncmp($action, 'note_', 5) === 0 ? 'schnipsel' : $action);
    [$st, $body] = req($base . '?a=tools&tool=' . $tool . '&api=' . $action, ['csrf' => csrf($html), 'data' => json_encode($data)]);
    $j = json_decode($body, true);
    return [$st, is_array($j) ? $j : []];
};
[$st, $j] = $api('short_create', ['url' => 'https://example.org/api?utm_source=x', 'code' => 'smoke-test', 'strip' => 1]);
check('API: Kurzlink mit Wunschname', ($j['ok'] ?? false) && ($j['link']['url'] ?? '') === 'https://example.org/api', 'HTTP ' . $st . ' ' . json_encode($j));
[$st, $loc] = [req($base . '?s=smoke-test')[0], req($base . '?s=smoke-test')[2]];
check('Kurzlink leitet weiter', $st === 302 && $loc === 'https://example.org/api', 'HTTP ' . $st . ' ' . $loc);
check('Kurzlink-Vorschau mit +', req($base . '?s=smoke-test%2B')[0] === 200);
[, $j] = $api('short_list', []);
check('API: Kurzlinks auflisten', count($j['links'] ?? []) >= 2);
[, $j] = $api('short_stats', ['code' => 'smoke-test', 'days' => 30]);
check('API: Statistik zählt die Aufrufe', array_sum($j['days'] ?? []) >= 2, json_encode($j));
[, $j] = $api('note_create', ['data' => '{"v":1,"iv":"AAAA","ct":"BBBB"}', 'hours' => 1, 'views' => 1]);
check('API: Schnipsel ohne Passwort abgelehnt', !($j['ok'] ?? true), json_encode($j));
$nauth = str_repeat('cd', 32);
[, $j] = $api('note_create', ['data' => '{"v":2,"iv":"AAAA","ct":"BBBB","salt":"CCCC"}', 'hours' => 1, 'views' => 1, 'pass' => 1, 'auth' => $nauth]);
check('API: Schnipsel anlegen (kurzer Link)', ($j['ok'] ?? false) && preg_match('/[?&]n=[A-Za-z0-9]{8}$/', $j['url'] ?? ''), json_encode($j));
$nid = substr((string)($j['url'] ?? ''), -8);
check('Schnipsel: Abholseite', req($base . '?n=' . $nid)[0] === 200);
$g0 = json_decode(req($base . '?a=noteget', ['id' => $nid, 'auth' => str_repeat('00', 32)])[1], true);
check('Schnipsel: falsches Passwort abgelehnt', !($g0['ok'] ?? true) && !empty($g0['pass']));
$g1 = json_decode(req($base . '?a=noteget', ['id' => $nid, 'auth' => $nauth])[1], true);
$g2 = json_decode(req($base . '?a=noteget', ['id' => $nid, 'auth' => $nauth])[1], true);
check('Schnipsel: einmal abholen, danach weg', ($g1['ok'] ?? false) && !($g2['ok'] ?? true));
[, $j] = $api('htpasswd', ['user' => 'anna', 'pass' => 'geheim']);
check('API: .htpasswd mit bcrypt', strpos((string)($j['line'] ?? ''), 'anna:$2y$') === 0, json_encode($j));
[$st, $j] = $api('gibtsnicht', []);
check('API: unbekannte Aktion', $st === 404 && ($j['ok'] ?? true) === false);
[$st] = req($base . '?a=tools&tool=kurzlinks&api=short_list', ['data' => '{}']);
check('API: ohne CSRF-Token abgelehnt', $st === 303, 'HTTP ' . $st);
[$st, $html] = req($base . '?a=tools&tool=kurzlinks');
check('Kurzlink in der Liste', strpos($html, 'example.org/ein/langer/pfad') !== false);
// Ohne gültiges Formular-Kennzeichen wird nichts gespeichert
[$st, , $loc] = req($base . '?a=settings', ['csrf' => 'falsch', 'do' => 'prefs']);
check('Schutz gegen fremde Formulare', $st === 303 && strpos($loc, 'a=settings') !== false);

/* ---------- Module: ein Werkzeug einhängen, benutzen, ausschalten, löschen (app/modules/) ---------- */
$modDir = $work . '/app/modules';
/** Abruf als Gast (ohne Cookies) */
$guest = function (string $url, ?array $post = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => ['Accept-Language: de', 'Sec-Fetch-Site: same-origin']]);
    if ($post !== null) curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => array_filter($post, 'is_object') ? $post : http_build_query($post)]);   // mit Datei: multipart
    $body = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, $body];
};
$toolApi = function (string $tool, string $action, array $data) use ($base): array {
    [, $page] = req($base . '?a=tools');
    [$st, $body] = req($base . '?a=tools&tool=' . $tool . '&api=' . $action, ['csrf' => csrf($page), 'data' => json_encode($data)]);
    return [$st, (array)json_decode($body, true)];
};
check('Beispiel-Modul ist ausgeschaltet (Unterstrich)', is_dir($modDir . '/_beispiel') && strpos(req($base . '?a=tools')[1], 'data-tool="beispiel"') === false);
// Ordner einhängen: taucht überall auf
rename($modDir . '/_beispiel', $modDir . '/beispiel');
check('Neues Modul: steht in der Übersicht', strpos(req($base . '?a=tools')[1], 'data-tool="beispiel"') !== false);
[$st, $pg] = req($base . '?a=tools&tool=beispiel&text=abc');
check('Neues Modul: eigene Seite mit App, Skript und Stil', $st === 200 && strpos($pg, 'data-cf-app="beispiel"') !== false && strpos($pg, 'beispiel.js') !== false && strpos($pg, 'beispiel.css') !== false, 'HTTP ' . $st);
check('Neues Modul: Formular ohne JavaScript rechnet', strpos($pg, '<output>cba</output>') !== false);
check('Neues Modul: Skript wird ausgeliefert', req($base . '?a=asset&f=m/beispiel/beispiel.js')[0] === 200);
check('Neues Modul: PHP-Dateien werden nicht ausgeliefert', req($base . '?a=asset&f=m/beispiel/api.php')[0] === 404 && req($base . '?a=asset&f=m/beispiel/manifest.php')[0] === 404);
[$st, $j] = $toolApi('beispiel', 'count', ['text' => 'hallo welt']);
check('Neues Modul: Schnittstelle antwortet', ($j['ok'] ?? false) && ($j['words'] ?? 0) === 2, 'HTTP ' . $st . ' ' . json_encode($j));
check('Neues Modul: Kürzel im Suchfeld', strpos(req($base . '?a=bangs&q=umdrehen')[1], 'Beispiel') !== false);
[$st, , $loc] = req($base . '?q=' . rawurlencode('!umdrehen hallo'));
check('Neues Modul: Bang führt zum Werkzeug', $st === 303 && strpos($loc, 'tool=beispiel') !== false, 'HTTP ' . $st . ' ' . $loc);
check('Neues Modul: Sofort-Antwort in der Suche', strpos(req($base . '?q=umdrehen+hallo')[1], '<output>ollah</output>') !== false);
check('Neues Modul: steht in der Hilfe und in der Verwaltung', strpos(req($base . '?a=help')[1], 'umdrehen hallo welt') !== false && strpos(req($base . '?a=admin&tab=tools')[1], 'access[beispiel]') !== false);
$limited = false;
// 45 Aufrufe: Die Bremse zählt je voller Minute. Springt die Uhr mittendrin um, liegen trotzdem mehr als 20 in einer der beiden Minuten.
for ($i = 0; $i < 45 && !$limited; $i++) if ($toolApi('beispiel', 'count', ['text' => 'x'])[0] === 429) $limited = true;
check('Schnittstelle: Tempo-Bremse aus dem Manifest greift', $limited);
// Ordner ausschalten: verschwindet überall, ohne Fehler
rename($modDir . '/beispiel', $modDir . '/_beispiel');
check('Ausgeschaltetes Modul: weg aus der Übersicht', strpos(req($base . '?a=tools')[1], 'data-tool="beispiel"') === false);
[$st, $pg] = req($base . '?a=tools&tool=beispiel');
check('Ausgeschaltetes Modul: Adresse zeigt die Übersicht', $st === 200 && strpos($pg, 'data-tool-page') === false && strpos($pg, 'data-tools-find') !== false, 'HTTP ' . $st);
check('Ausgeschaltetes Modul: Dateien und Schnittstelle sind weg', req($base . '?a=asset&f=m/beispiel/beispiel.js')[0] === 404 && $toolApi('beispiel', 'count', ['text' => 'x'])[0] === 404);
check('Ausgeschaltetes Modul: Kürzel, Hilfe und Verwaltung kennen es nicht mehr', strpos(req($base . '?a=bangs&q=umdrehen')[1], 'Beispiel') === false
    && strpos(req($base . '?a=help')[1], 'umdrehen hallo welt') === false && strpos(req($base . '?a=admin&tab=tools')[1], 'access[beispiel]') === false);
// Ordner eines echten Werkzeugs löschen
foreach ((array)glob($modDir . '/morse/*') as $f) unlink($f);
rmdir($modDir . '/morse');
[$st, $ov] = req($base . '?a=tools');
check('Gelöschtes Modul: Übersicht läuft ohne es weiter', $st === 200 && strpos($ov, 'data-tool="morse"') === false && strpos($ov, 'data-tool="roemisch"') !== false);
check('Gelöschtes Modul: Nachbarn in der Gruppe laufen weiter', req($base . '?a=tools&tool=roemisch')[0] === 200 && req($base . '?a=tools&tool=morse')[0] === 200);

/* ---------- Verwaltung → Werkzeuge: öffentlich, nur mit Konto, aus ---------- */
[$st, $pg] = $guest($base . '?a=tools&tool=dns');
check('Zugang (Vorgabe): Gast sieht bei DNS die Anmeldung statt der App', $st === 200 && strpos($pg, 'data-cf-app') === false && strpos($pg, 'a=login') !== false, 'HTTP ' . $st);
[, $j] = [0, (array)json_decode($guest($base . '?a=tools&tool=dns&api=dns', ['data' => '{"name":"example.org"}'])[1], true)];
check('Zugang (Vorgabe): Schnittstelle von DNS lehnt Gäste ab', ($j['ok'] ?? true) === false && !isset($j['records']), json_encode($j));
check('Zugang (Vorgabe): Gast darf den Rechner', strpos($guest($base . '?a=tools&tool=rechner')[1], 'data-cf-app="rechner"') !== false);
[, $adm] = req($base . '?a=admin&tab=tools');
check('Verwaltung → Werkzeuge: Übersicht mit Empfehlung', strpos($adm, 'access[dns]') !== false && strpos($adm, 'access[rechner]') !== false && strpos($adm, 'Empfehlung: nur mit Konto') !== false);
check('Verwaltung → Werkzeuge: Kurzlinks lassen sich nicht öffentlich schalten', preg_match('/disabled name="access\[kurzlinks\]" value="public">/', $adm) === 1);
[$st] = req($base . '?a=admin&tab=tools', ['csrf' => csrf($adm), 'do' => 'tools', 'access' => ['dns' => 'public', 'rechner' => 'off', 'kurzlinks' => 'public']]);
check('Verwaltung → Werkzeuge: speichern', $st === 303, 'HTTP ' . $st);
[, $pg] = $guest($base . '?a=tools&tool=dns');
check('Zugang geöffnet: Gast bekommt die DNS-App', strpos($pg, 'data-cf-app="dns"') !== false);
$j = (array)json_decode($guest($base . '?a=tools&tool=dns&api=dns', ['data' => '{"name":"example.org"}'])[1], true);
check('Zugang geöffnet: Schnittstelle von DNS antwortet Gästen', ($j['ok'] ?? false) === true && isset($j['records']), json_encode($j));
$j = (array)json_decode($guest($base . '?a=tools&tool=whois&api=whois', ['data' => '{"q":"example.org"}'])[1], true);
check('Zugang: die anderen Netz-Werkzeuge bleiben für Gäste zu', ($j['ok'] ?? true) === false);
$j = (array)json_decode($guest($base . '?a=tools&tool=dns&api=resolve', ['data' => '{"url":"https://example.org/"}'])[1], true);
check('Zugang: gemeinsame Aktionen des Kerns nur mit Konto', ($j['ok'] ?? true) === false && !isset($j['hops']));
$ov = $guest($base . '?a=tools')[1];
check('Werkzeug aus: fehlt in der Übersicht, auch angemeldet', strpos($ov, 'data-tool="rechner"') === false && strpos(req($base . '?a=tools')[1], 'data-tool="rechner"') === false);
check('Werkzeug aus: Adresse zeigt die Übersicht, Schnittstelle unbekannt', strpos(req($base . '?a=tools&tool=rechner')[1], 'data-tool-page') === false);
check('Werkzeug aus: Sofort-Antwort im Suchfeld ist weg, die der anderen bleiben', strpos($guest($base . '?q=2%2B3*4')[1], 'ia--calc') === false && strpos($guest($base . '?q=10+km+in+meilen')[1], 'ia--unit') !== false
    && strpos(req($base . '?a=tools&tool=prozent')[1], 'data-cf-app="prozent"') !== false);
check('Kurzlinks bleiben für Gäste zu', strpos($guest($base . '?a=tools&tool=kurzlinks')[1], 'data-cf-app') === false);
[, $adm] = req($base . '?a=admin&tab=tools');
check('Verwaltung → Werkzeuge: Änderungen sind markiert', substr_count($adm, 'is-changed') === 2, (string)substr_count($adm, 'is-changed'));
req($base . '?a=admin&tab=tools', ['csrf' => csrf($adm), 'do' => 'tools_reset']);
check('Zurück auf Empfehlung: Rechner wieder da, DNS wieder nur mit Konto', strpos($guest($base . '?a=tools')[1], 'data-tool="rechner"') !== false && strpos($guest($base . '?a=tools&tool=dns')[1], 'data-cf-app') === false);

// Aufräumen: ein Knopf schaltet die selten gebrauchten Werkzeuge aus und wieder ein
[, $adm] = req($base . '?a=admin&tab=tools');
check('Aufräumen: Knopf ist da', strpos($adm, 'value="tools_rare"') !== false && preg_match('/>\d+ selten gebrauchte ausschalten</', $adm) === 1);
[$st] = req($base . '?a=admin&tab=tools', ['csrf' => csrf($adm), 'do' => 'tools_rare', 'off' => '1']);
[, $ov] = req($base . '?a=tools');
check('Aufräumen: Entwickler-Werkzeuge weg, QR-Studio und Rechner da', $st === 303 && strpos($ov, 'data-tool="json"') === false && strpos($ov, 'data-tool="qr"') !== false && strpos($ov, 'data-tool="rechner"') !== false, 'HTTP ' . $st);
[, $adm] = req($base . '?a=admin&tab=tools');
req($base . '?a=admin&tab=tools', ['csrf' => csrf($adm), 'do' => 'tools_rare', 'off' => '0']);
check('Aufräumen rückgängig: JSON wieder da', strpos($adm, 'wieder einschalten</button>') !== false && strpos(req($base . '?a=tools')[1], 'data-tool="json"') !== false);

// Eine Sicherung für alles: nur in der Verwaltung, eine Kachel, herunterladen und wieder einspielen (verschlüsselt)
[, $bk] = req($base . '?a=admin&tab=backup');
check('Sicherung: genau eine Kachel mit beiden Wegen', substr_count($bk, 'class="panel') === 1 && strpos($bk, 'value="backup"') !== false && strpos($bk, 'value="restore"') !== false);
[, $acc] = req($base . '?a=settings&tab=account');
check('Konto: keine eigene Sicherung mehr', strpos($acc, 'a=export') === false && strpos($acc, 'type="file"') === false);
check('Alte Adresse ?a=export liefert keine Datei', strpos(req($base . '?a=export')[1], 'suchmaschine-') === false || strpos(req($base . '?a=export')[1], '<html') !== false);
[, $br] = req($base . '?a=settings&tab=browser');
req($base . '?a=settings&tab=browser', ['csrf' => csrf($br), 'do' => 'token_gen']);
[, $br] = req($base . '?a=settings&tab=browser');
check('Browser-Seite: Token sind lesbar', substr_count($br, 'class="copyfield"') >= 3 && substr_count($br, 'class="copyfield"><code>') === 3);
[$st, $file] = req($base . '?a=admin&tab=backup', ['csrf' => csrf($bk), 'do' => 'backup', 'bpass' => 'sicher-123', 'bpass2' => 'sicher-123']);
check('Sicherung herunterladen (verschlüsselt)', $st === 200 && (json_decode($file, true)['format'] ?? '') === 'suchmaschine-backup-enc', 'HTTP ' . $st);
file_put_contents($work . '/../sicherung.json', $file);
$restore = function (string $path, string $pass) use ($base): array {
    [, $html] = req($base . '?a=admin&tab=backup');
    return req($base . '?a=admin&tab=backup', ['csrf' => csrf($html), 'do' => 'restore', 'bpass' => $pass, 'file' => new CURLFile($path, 'application/json', 'sicherung.json')]);
};
[$st, , $loc] = $restore($work . '/../sicherung.json', 'falsch-123');
check('Sicherung mit falschem Passwort wird abgelehnt', strpos($loc, 'a=login') === false && req($base . '?a=admin')[0] === 200, $loc);
file_put_contents($work . '/../alt.json', json_encode(['format' => 'suchmaschine-config', 'version' => 1, 'prefs' => ['site_name' => 'Altbestand']]));
$restore($work . '/../alt.json', '');
check('Alte Datei „Einstellungen der Installation“ geht weiterhin', strpos(req($base)[1], 'Altbestand') !== false);
[$st, , $loc] = $restore($work . '/../sicherung.json', 'sicher-123');
check('Sicherung einspielen: danach neu anmelden', $st === 303 && strpos($loc, 'a=login') !== false, 'HTTP ' . $st . ' ' . $loc);
check('Sicherung einspielen: alter Name wieder da', strpos(req($base . '?a=login')[1], 'Altbestand') === false);
[, $lg] = req($base . '?a=login');
req($base . '?a=login', ['csrf' => csrf($lg), 'name' => 'Admin', 'pass' => 'geheim-123']);
[$st, $admin] = req($base . '?a=admin');
check('Sicherung einspielen: Anmeldung klappt mit dem alten Passwort', $st === 200, 'HTTP ' . $st);

// Abmelden: danach ist alles außer der Anmeldung gesperrt
[$st] = req($base . '?a=logout', ['csrf' => csrf($admin)]);
[$st, , $loc] = req($base . '?a=settings');
check('Nach dem Abmelden gesperrt', $st === 303 && strpos($loc, 'a=login') !== false, 'HTTP ' . $st . ' ' . $loc);

// Server beenden und das Protokoll prüfen
proc_terminate($proc);
proc_close($proc);
$logText = is_file($log) ? (string)file_get_contents($log) : '';
check('Keine PHP-Warnungen oder Fehler im Protokoll', !preg_match('/PHP (Warning|Notice|Fatal|Deprecated|Parse)/', $logText), mb_substr($logText, 0, 1500));

// Aufräumen
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($top, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
    $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
}
@rmdir($top);

if ($fails) {
    fwrite(STDERR, "\n" . count($fails) . ' von ' . $count . " Prüfungen fehlgeschlagen:\n  ✗ " . implode("\n  ✗ ", $fails) . "\n\n");
    exit(1);
}
echo 'Rauchtest' . ($installer !== '' ? ' (Installationsdatei)' : '') . ': alle ' . $count . " Prüfungen bestanden.\n";
