<?php
/* Suchmaschine – Module: jedes Werkzeug ist ein eigener Ordner app/modules/<id>/ mit einer manifest.php.
   Diese Datei findet die Ordner, merkt sich das Ergebnis und regelt zentral, was ein Modul darf:
   Zugang (öffentlich, nur mit Konto, aus), Dateien, Kürzel (!bang), Schnittstelle (?a=tools&api=…), Sofort-Antworten.
   Wie man ein Modul baut, steht in app/modules/README.md. */
defined('SM_VERSION') || exit;

/** Gruppen der Übersicht in dieser Reihenfolge. Nennt ein Modul eine andere Gruppe, steht sie dahinter. */
const SM_TOOL_GROUPS = ['QR-Codes und Scanner', 'Sicherheit und Teilen', 'Rechnen und Umrechnen', 'Zeit und Datum', 'Netz und Web', 'Für Entwickler', 'Alltag und Zufall'];
/** Erlaubte Namen: Ordner eines Moduls, Aktion der Schnittstelle, eigene Datei, gemeinsamer Baustein */
const SM_MOD_ID = '/^[a-z]{2,16}$/';
const SM_MOD_ACTION = '/^[a-z][a-z0-9_]{1,29}$/';
const SM_MOD_FILE = '/^[a-z0-9][a-z0-9_-]{0,29}\.(js|css)$/';
const SM_MOD_USES = '~^(cf|kit)/[a-z0-9]{2,20}$~';

/** Meldung, die ein Modul dem Benutzer zeigen will: throw new SmFail(t('…')) */
class SmFail extends RuntimeException {}

/* ---------- Erkennen und merken ---------- */

function smModulesDir(): string
{
    return (string)($GLOBALS['sm_modules_dir'] ?? SM_APP . '/modules');   // die Tests nehmen einen eigenen Ordner
}

/**
 * Alle eingeschalteten Module: id => Manifest (aufbereitet, sortiert nach Gruppe und Reihenfolge).
 * Ein Ordner zählt nicht, wenn sein Name mit _ beginnt oder im Manifest 'enabled' => false steht.
 * Das Ergebnis liegt in data/modules.cache.php. Pro Aufruf wird nur verglichen, ob sich Ordner oder Manifeste geändert haben.
 */
function smModules(bool $reload = false): array
{
    static $mods = null, $for = '';
    $dir = smModulesDir();
    if ($mods !== null && !$reload && $for === $dir) return $mods;
    $for = $dir;
    if ($reload) clearstatcache();
    [$ids, $fp] = smModulesFingerprint($dir);
    $c = smModulesCache('modules', $fp);
    if ($c !== null) return $mods = $c;
    $mods = smModulesScan($dir, $ids);
    smModulesCache('modules', $fp, $mods);
    return $mods;
}

/** [Ordnernamen, Fingerabdruck]: ändert sich, sobald ein Modul dazukommt, verschwindet oder bearbeitet wird */
function smModulesFingerprint(string $dir): array
{
    $ids = [];
    $fp = SM_VERSION . '|' . $dir;
    foreach (is_dir($dir) ? (array)scandir($dir) : [] as $n) {
        if (!preg_match(SM_MOD_ID, (string)$n) || !is_file($dir . '/' . $n . '/manifest.php')) continue;
        $ids[] = $n;
        $fp .= '|' . $n . ':' . filemtime($dir . '/' . $n . '/manifest.php') . ':' . filemtime($dir . '/' . $n) . ':' . (int)@filemtime($dir . '/' . $n . '/en.php');
    }
    return [$ids, sha1($fp)];
}

/** Zwischenspeicher lesen ($data = null) oder schreiben. Ohne Schreibrechte läuft es ohne, nur etwas langsamer. */
function smModulesCache(string $name, string $fp, ?array $data = null): ?array
{
    $file = SM_DATA_DIR . '/' . $name . '.cache.php';
    if ($data === null) {
        if (!is_file($file)) return null;
        try {
            $c = @include $file;
        } catch (Throwable $e) {
            return null;   // beschädigte Datei: wird gleich neu geschrieben
        }
        return is_array($c) && ($c['fp'] ?? '') === $fp && is_array($c['data'] ?? null) ? $c['data'] : null;
    }
    if (!is_dir(SM_DATA_DIR) || !is_writable(SM_DATA_DIR)) return null;
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, "<?php\n// Suchmaschine: automatisch erzeugt aus app/modules/, darf jederzeit gelöscht werden.\nreturn " . var_export(['fp' => $fp, 'data' => $data], true) . ";\n") === false) return null;
    if (!@rename($tmp, $file)) @unlink($tmp);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    return null;
}

/** Manifeste lesen und aufbereiten. Fehlerhafte Angaben fallen weg, statt die Seite zu stören. */
function smModulesScan(string $dir, array $ids): array
{
    $mods = [];
    foreach ($ids as $id) {
        $base = $dir . '/' . $id;
        try {
            $m = require $base . '/manifest.php';
        } catch (Throwable $e) {
            continue;
        }
        if (!is_array($m) || ($m['enabled'] ?? true) === false || trim((string)($m['name'] ?? '')) === '') continue;
        $str = function (string $k, string $def = '') use ($m): string { return isset($m[$k]) && is_string($m[$k]) ? trim($m[$k]) : $def; };
        // Eigene Dateien, die ausgeliefert werden dürfen: nur .js und .css direkt im Ordner
        $files = [];
        foreach ((array)scandir($base) as $f) if (preg_match(SM_MOD_FILE, (string)$f) && is_file($base . '/' . $f)) $files[] = $f;
        $own = function ($list, string $ext) use ($files): array {
            return array_values(array_filter((array)$list, function ($f) use ($files, $ext) { return is_string($f) && substr($f, -strlen($ext)) === $ext && in_array($f, $files, true); }));
        };
        $bangs = [];
        foreach ((array)($m['bangs'] ?? []) as $t => $field) {
            if (is_int($t)) { $t = $field; $field = ''; }
            if (is_string($t) && preg_match('/^[a-z0-9]{1,30}$/', $t) && is_string($field) && preg_match('/^[a-z]{0,12}$/', $field)) $bangs[$t] = $field;
        }
        if (!isset($bangs[$id])) $bangs[$id] = '';
        $api = [];
        foreach ((array)($m['api'] ?? []) as $a => $spec) {
            if (is_int($a)) { $a = $spec; $spec = []; }
            if (!is_string($a) || !preg_match(SM_MOD_ACTION, $a) || !is_array($spec)) continue;
            $rate = $spec['rate'] ?? null;
            $api[$a] = ['login' => !empty($spec['login']),
                        'rate' => is_array($rate) && count($rate) === 2 ? [max(1, (int)$rate[0]), max(1, (int)$rate[1])] : null];
        }
        $card = is_array($m['card'] ?? null) ? $m['card'] : [];
        // Zeilen für die Hilfe (Sofort-Antworten): [Beschreibung, [Beispiele], [englische Beispiele]]
        $help = [];
        foreach ((array)($m['help'] ?? []) as $row) {
            if (!is_array($row) || !is_string($row[0] ?? null) || !is_array($row[1] ?? null)) continue;
            $help[] = [$row[0], array_values(array_filter($row[1], 'is_string')), array_values(array_filter((array)($row[2] ?? []), 'is_string'))];
        }
        $mods[$id] = [
            'id' => $id, 'name' => $str('name'), 'desc' => $str('desc'), 'icon' => $str('icon', '🧩'),
            'group' => $str('group', 'Weitere Werkzeuge'), 'order' => (int)($m['order'] ?? 100), 'kw' => $str('kw'), 'new' => !empty($m['new']),
            // Zugang: Vorschlag des Moduls ('public' oder 'login'), 'account' = braucht technisch immer ein Konto
            'access' => $str('access') === 'login' || !empty($m['account']) ? 'login' : 'public', 'account' => !empty($m['account']), 'advice' => $str('advice'),
            'rare' => !empty($m['rare']),   // selten gebraucht: Verwaltung → Werkzeuge schaltet diese auf einen Schlag aus
            'bangs' => $bangs, 'app' => !empty($m['app']),
            'uses' => array_values(array_filter((array)($m['uses'] ?? []), function ($u) { return is_string($u) && preg_match(SM_MOD_USES, $u); })),
            'scripts' => $own($m['scripts'] ?? [], '.js'), 'styles' => $own($m['styles'] ?? [], '.css'),
            'wasm' => !empty($m['wasm']), 'camera' => !empty($m['camera']), 'media' => !empty($m['media']), 'api' => $api,
            'offline' => !empty($m['offline']) && !empty($m['app']),   // läuft ganz im Browser, die installierte App legt es auf dem Gerät ab
            'instant' => isset($m['instant']) && is_file($base . '/instant.php') && is_file($base . '/card.php') ? (int)$m['instant'] : null,   // nur mit Erkennung und Karte
            'card' => ['scripts' => $own($card['scripts'] ?? [], '.js'), 'styles' => $own($card['styles'] ?? [], '.css')],
            'help' => $help, 'files' => $files,
            'has' => ['view' => is_file($base . '/view.php'), 'tool' => is_file($base . '/tool.php'), 'api' => is_file($base . '/api.php'),
                      'card' => is_file($base . '/card.php'), 'lib' => is_file($base . '/lib.php'), 'en' => is_file($base . '/en.php'), 'enjs' => in_array('en.js', $files, true)],
        ];
    }
    $rank = array_flip(SM_TOOL_GROUPS);
    uasort($mods, function ($a, $b) use ($rank) {
        return [$rank[$a['group']] ?? 99, isset($rank[$a['group']]) ? '' : $a['group'], $a['order'], $a['id']] <=> [$rank[$b['group']] ?? 99, isset($rank[$b['group']]) ? '' : $b['group'], $b['order'], $b['id']];
    });
    return $mods;
}

/** Englische Texte aller Module (aus den en.php der Ordner), für t() */
function smModulesEn(): array
{
    $dir = smModulesDir();
    [, $fp] = smModulesFingerprint($dir);
    $c = smModulesCache('modules-en', $fp);
    if ($c !== null) return $c;
    $en = [];
    foreach (smModules() as $id => $m) {
        if (!$m['has']['en']) continue;
        $x = require $dir . '/' . $id . '/en.php';
        if (is_array($x)) $en += $x;
    }
    smModulesCache('modules-en', $fp, $en);
    return $en;
}

/** Pfad einer Datei im Ordner eines Moduls */
function smModulePath(string $id, string $file): string
{
    return smModulesDir() . '/' . $id . '/' . $file;
}

/**
 * Lädt einen Teil eines Moduls genau einmal und liefert, was die Datei zurückgibt:
 * 'tool' (Haken der Werkzeug-Seite), 'api' (Aktionen), 'instant' (Erkennung im Suchfeld). Vorher die lib.php des Moduls, falls es eine gibt.
 */
function smModuleLoad(string $id, string $part)
{
    static $done = [];
    $k = smModulesDir() . '|' . $id . '|' . $part;
    if (array_key_exists($k, $done)) return $done[$k];
    $m = smModules()[$id] ?? null;
    if (!$m || !in_array($part, ['tool', 'api', 'instant'], true)) return $done[$k] = null;
    smModuleLib($id);
    $file = smModulePath($id, $part . '.php');
    return $done[$k] = is_file($file) ? (require $file) : null;
}

/** Die Funktionen eines Moduls bereitstellen (lib.php), z. B. für dessen Vorlagen */
function smModuleLib(string $id): void
{
    static $done = [];
    $k = smModulesDir() . '|' . $id;
    if (isset($done[$k])) return;
    $done[$k] = true;
    if (!empty(smModules()[$id]['has']['lib'])) require_once smModulePath($id, 'lib.php');
}

/* ---------- Zugang: öffentlich, nur mit Konto, aus ---------- */

/** Was der Administrator abweichend vom Vorschlag der Module festgelegt hat: id => public | login | off */
function smToolAccessMap(): array
{
    static $map = null;
    if ($map !== null && empty($GLOBALS['sm_access_dirty'])) return $map;
    unset($GLOBALS['sm_access_dirty']);
    $j = smHasUsersSafe() ? json_decode(smSetting('tool_access'), true) : null;
    return $map = smToolAccessClean($j);
}

function smToolAccessClean($j): array
{
    $out = [];
    foreach (is_array($j) ? $j : [] as $id => $v) {
        if (is_string($id) && preg_match(SM_MOD_ID, $id) && in_array($v, ['public', 'login', 'off'], true)) $out[$id] = $v;
    }
    return $out;
}

/**
 * Verwaltung → Werkzeuge speichern: $in = id => public | login | off. Gemerkt werden nur Abweichungen vom Vorschlag des Moduls,
 * so gilt für neue Werkzeuge und geänderte Vorschläge von selbst die Empfehlung. Ein leeres $in stellt alles zurück.
 */
function smToolAccessSave(array $in): void
{
    $out = [];
    foreach (smModules() as $id => $m) {
        $v = $in[$id] ?? '';
        if (!in_array($v, ['public', 'login', 'off'], true)) continue;
        if ($m['account'] && $v === 'public') $v = 'login';
        if ($v !== $m['access']) $out[$id] = $v;
    }
    smSetSetting('tool_access', $out ? json_encode($out) : '');
    $GLOBALS['sm_access_dirty'] = true;
}

/** Selten gebrauchte Werkzeuge auf einen Schlag ausschalten oder zurück auf die Empfehlung. Alles andere bleibt, wie es eingestellt ist. Liefert die Anzahl. */
function smToolRareSet(bool $off): int
{
    $in = smToolAccessMap();
    $rare = array_keys(array_filter(smModules(), function ($m) { return !empty($m['rare']); }));
    foreach ($rare as $id) {
        if ($off) $in[$id] = 'off';
        else unset($in[$id]);
    }
    smToolAccessSave($in);
    return count($rare);
}

/** Zugang eines Werkzeugs: 'public' (jeder), 'login' (nur mit Konto) oder 'off' (ausgeschaltet oder unbekannt) */
function smToolAccess(string $id): string
{
    $m = smModules()[$id] ?? null;
    if (!$m) return 'off';
    $set = smToolAccessMap()[$id] ?? '';
    if ($set === 'off') return 'off';
    if ($m['account']) return 'login';   // braucht technisch ein Konto, das kann niemand öffnen
    return $set !== '' ? $set : $m['access'];
}

/** Darf dieser Besucher das Werkzeug benutzen? */
function smToolAllowed(string $id, ?array $me): bool
{
    $a = smToolAccess($id);
    return $a === 'public' || ($a === 'login' && $me !== null);
}

/** Alle Werkzeuge, die nicht ausgeschaltet sind: id => Manifest */
function smTools(): array
{
    $out = [];
    foreach (smModules() as $id => $m) if (smToolAccess($id) !== 'off') $out[$id] = $m;
    return $out;
}

/** Wie viele Werkzeuge dieser Besucher wirklich benutzen kann: ohne die ausgeschalteten, bei Gästen auch ohne die, die ein Konto brauchen */
function smToolCount(?array $me): int
{
    return count(array_filter(array_keys(smTools()), function ($id) use ($me) { return smToolAllowed($id, $me); }));
}

/** Werkzeuge nach Gruppen für die Übersicht: Gruppe => [id => Manifest] */
function smToolGroups(): array
{
    $out = [];
    foreach (smTools() as $id => $m) $out[$m['group']][$id] = $m;
    return $out;
}

/** Ein Werkzeug (Manifest) oder null, wenn es das nicht gibt oder es ausgeschaltet ist */
function smToolInfo(string $id): ?array
{
    return preg_match(SM_MOD_ID, $id) && smToolAccess($id) !== 'off' ? smModules()[$id] : null;
}

/** Adresse eines Werkzeugs */
function smToolUrl(string $id, array $more = []): string
{
    return smUrl(['a' => 'tools', 'tool' => $id !== '' ? $id : null] + $more);
}

/* ---------- Kürzel im Suchfeld (!qr, !pw …) ---------- */

/** Abkürzung für ein Werkzeug: [Werkzeug, Name des Feldes für den Rest der Suche] oder null. !tools führt zur Übersicht. */
function smToolBang(string $t): ?array
{
    if ($t === 'tools' || $t === 'werkzeuge') return ['', ''];
    static $map = null, $for = null;
    $tools = smTools();
    if ($map === null || $for !== array_keys($tools)) {
        $map = [];
        $for = array_keys($tools);
        foreach ($tools as $id => $m) foreach ($m['bangs'] as $trig => $field) if (!isset($map[$trig]) || $trig === $id) $map[$trig] = [$id, $field];
    }
    return $map[$t] ?? null;
}

/* ---------- Dateien eines Moduls ---------- */

/** Darf diese Datei ausgeliefert werden? Erwartet „m/<id>/<datei>“, liefert den Pfad oder '' */
function smModuleAsset(string $f): string
{
    if (!preg_match('~^m/([a-z]{2,16})/([a-z0-9][a-z0-9_-]{0,29}\.(?:js|css))$~', $f, $x)) return '';
    $m = smModules()[$x[1]] ?? null;
    return $m && in_array($x[2], $m['files'], true) ? smModulePath($x[1], $x[2]) : '';
}

/** Skripte und Stile für die Seite eines Werkzeugs: gemeinsame Bausteine, dann die eigenen Dateien */
function smToolAssets(array $m): array
{
    $own = function (array $list) use ($m): array { return array_map(function ($f) use ($m) { return 'm/' . $m['id'] . '/' . $f; }, $list); };
    $scripts = [];
    if ($m['app']) {
        if (smLang() === 'en') {
            $scripts = ['cf/en.js', 'kit/en.js'];
            if ($m['has']['enjs']) $scripts[] = 'm/' . $m['id'] . '/en.js';
        }
        $scripts[] = 'cf/ui.js';
        foreach ($m['uses'] as $u) $scripts[] = $u . '.js';
        $scripts = array_merge($scripts, $own($m['scripts']), ['cf/boot.js']);
    } else {
        foreach ($m['uses'] as $u) $scripts[] = $u . '.js';
        $scripts = array_merge($scripts, $own($m['scripts']));
    }
    return [array_values(array_unique($scripts)), array_merge(['tools.css'], $own($m['styles']))];
}

/** Skripte und Stile, die die Sofort-Antwort eines Moduls braucht */
function smCardAssets(?array $card): array
{
    $m = $card ? (smModules()[$card['module'] ?? ''] ?? null) : null;
    if (!$m) return [[], []];
    $own = function (array $list) use ($m): array { return array_map(function ($f) use ($m) { return 'm/' . $m['id'] . '/' . $f; }, $list); };
    return [$own($m['card']['scripts']), $own($m['card']['styles'])];
}

/* ---------- Sofort-Antworten ---------- */

/**
 * Erkennt eine Sofort-Antwort. Fragt der Reihe nach die Module mit 'instant' (kleine Zahl zuerst), die der Besucher benutzen darf.
 * Liefert ['type' => …, 'module' => id, …] oder null (dann wird ganz normal gesucht).
 */
function smInstant(string $q, ?array $me): ?array
{
    $raw = trim($q);
    $l = mb_strtolower((string)preg_replace('/\s+/u', ' ', $raw));
    $l = rtrim($l, '?! ');
    if ($l === '' || mb_strlen($l) > 1000) return null;
    $order = [];
    foreach (smModules() as $id => $m) if ($m['instant'] !== null) $order[$id] = $m['instant'];
    asort($order);
    foreach (array_keys($order) as $id) {
        if (!smToolAllowed($id, $me)) continue;
        $fn = smModuleLoad($id, 'instant');
        $c = is_callable($fn) ? $fn($raw, $l, $me) : null;
        if (is_array($c) && isset($c['type'])) return $c + ['module' => $id];
    }
    return null;
}

/** Anfrage im Format der Sofort-Antworten aus den Feldern eines Werkzeugs ('' = nichts zu tun) */
function smToolQuery(string $tool): string
{
    $hooks = smModuleLoad($tool, 'tool');
    if (!is_array($hooks) || !isset($hooks['query'])) return '';
    return (string)$hooks['query'](smToolFields());
}

/** Liest ein Feld aus der Adresse (gekürzt, ohne Leerzeichen am Rand): $g('ort'), $g('min', '5') */
function smToolFields(): callable
{
    return function (string $k, string $def = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim(mb_substr($_GET[$k], 0, 3000)) : $def; };
}

/* ---------- Schnittstelle der Werkzeug-Apps ---------- */

/**
 * POST …/?a=tools&tool=<id>&api=<aktion> mit csrf und data (JSON). Antwort immer JSON: {ok: true, …} oder {ok: false, message}.
 * Der Kern prüft, bevor Code eines Moduls läuft: POST und Formular-Kennzeichen (im Ablauf), Zugang des Werkzeugs, Anmeldung, Tempo.
 * Das Modul liefert in api.php nur Aktion => function (array $d, ?array $me): array und meldet Fehler mit throw new SmFail('…').
 */
function smToolsApi(?array $me, string $action): void
{
    smHeaders();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $send = function (array $d): void { echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    $fail = function (string $m) use ($send): void { $send(['ok' => false, 'message' => $m]); };
    $tool = isset($_GET['tool']) && is_string($_GET['tool']) ? $_GET['tool'] : '';
    $mod = $tool !== '' ? smToolInfo($tool) : null;
    $core = smCoreApi();
    $handler = null;
    if ($mod && isset($mod['api'][$action])) {
        $spec = $mod['api'][$action];
        $needLogin = $spec['login'] || smToolAccess($tool) !== 'public';
        $list = smModuleLoad($tool, 'api');
        $handler = is_array($list) && isset($list[$action]) && is_callable($list[$action]) ? $list[$action] : null;
    } elseif (isset($core[$action])) {
        $tool = '';
        $spec = ['rate' => $core[$action]['rate'] ?? null];
        $needLogin = true;
        $handler = $core[$action]['run'];
    }
    if ($handler === null) {
        http_response_code(404);
        $fail(t('Unbekannte Aktion.'));
    }
    if ($needLogin && !$me) $fail(t('Bitte zuerst anmelden.'));
    [$max, $sec] = $spec['rate'] ?? ($me ? [120, 300] : [30, 300]);
    if (!smRateOk('api|' . $tool . '|' . $action, $max, $sec, $me)) {
        http_response_code(429);
        $fail(t('Das waren zu viele Anfragen in kurzer Zeit. Bitte einen Moment warten.'));
    }
    $d = json_decode((string)($_POST['data'] ?? '{}'), true);
    if (!is_array($d)) $d = [];
    @set_time_limit(60);
    try {
        $r = $handler($d, $me);
    } catch (SmFail $e) {
        $fail($e->getMessage());
    } catch (Throwable $e) {
        $fail(t('Das hat nicht geklappt: %s', $e->getMessage()));
    }
    $send(['ok' => true] + (is_array($r) ? $r : []));
}

/** Text aus den Daten einer Anfrage: gekürzt, ohne Leerzeichen am Rand, '' wenn er fehlt */
function smApiStr(array $d, string $k, int $max = 2000): string
{
    return isset($d[$k]) && (is_string($d[$k]) || is_numeric($d[$k])) ? mb_substr(trim((string)$d[$k]), 0, $max) : '';
}

/** Vollständige Adresse aus den Daten einer Anfrage oder Abbruch mit Hinweis */
function smApiUrl(array $d, string $k = 'url'): string
{
    $u = smNetUrl(smApiStr($d, $k));
    if ($u === '') throw new SmFail(t('Bitte eine vollständige Adresse eingeben, z. B. https://example.org/seite.'));
    return $u;
}

/* ---------- Ohne Internet: Werkzeuge in der installierten App (app/assets/sw.js) ---------- */

/**
 * Werkzeuge, die dieser Besucher ohne Internet benutzen kann: 'offline' => true im Manifest und Zugang erlaubt.
 * Gäste bekommen nichts, wenn die Seite nur mit Anmeldung geht.
 */
function smOfflineTools(?array $me): array
{
    if (!smHasUsersSafe() || (!$me && smSetting('public') !== '1')) return [];
    $out = [];
    foreach (smTools() as $id => $m) if ($m['offline'] && smToolAllowed($id, $me)) $out[$id] = $m;
    return $out;
}

/** Kennung des Offline-Pakets: ändert sich mit Version, Sprache, Aussehen und erlaubten Werkzeugen. 'none' = nichts ablegen. */
function smOfflineKey(?array $me): string
{
    try {
        $ids = array_keys(smOfflineTools($me));
    } catch (Throwable $e) {
        return 'none';
    }
    if (!$ids) return 'none';
    return substr(sha1(SM_VERSION . '|' . smLang() . '|' . smLookUrl(smLook($me)) . '|' . implode(',', $ids)), 0, 16);
}

/**
 * Inhalt des Offline-Pakets (?a=tools&offpack=1): Seiten (Übersicht und je Werkzeug eine Fassung ohne Persönliches)
 * und alle Dateien, die sie brauchen. Der Service Worker legt das auf dem Gerät ab.
 */
function smOfflinePack(?array $me): array
{
    $tools = smOfflineTools($me);
    $pages = [];
    $files = [smAsset('app.css'), smAsset('app.js'), smAsset('tools.js'), smAsset('tools.css'), smAsset('icon.svg'), smLookUrl(smLook($me))];
    if ($tools) $pages[] = ['t' => '', 'u' => smUrl(['a' => 'tools', 'off' => 1])];
    foreach ($tools as $id => $m) {
        $pages[] = ['t' => $id, 'u' => smToolUrl($id, ['off' => 1])];
        [$scripts, $styles] = smToolAssets($m);
        foreach (array_merge($scripts, $styles) as $f) $files[] = smAsset($f);
        // Alle eigenen Dateien, auch die, die das Werkzeug erst später lädt (Worker, Selbsttest, Übersetzung)
        foreach ($m['files'] as $f) $files[] = smAsset('m/' . $id . '/' . $f);
        // Scan-Engine: Worker und WebAssembly lädt cf/engine.js erst bei Bedarf
        if (in_array('cf/engine', $m['uses'], true)) {
            foreach (['cf/worker.js', 'vendor/zxing.js', 'vendor/zxing.wasm'] as $f) $files[] = smAsset($f);
        }
        // Töne für Timer und Co.
        if (in_array('kit/time', $m['uses'], true)) {
            foreach ((array)glob(SM_APP . '/assets/sounds/*.mp3') as $snd) $files[] = smAsset('sounds/' . basename((string)$snd));
        }
    }
    return ['key' => smOfflineKey($me), 'pages' => $pages, 'files' => array_values(array_unique($files))];
}
