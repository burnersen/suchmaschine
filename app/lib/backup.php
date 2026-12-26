<?php
/* Suchmaschine – Komplettsicherung: alle Einstellungen, API-Keys, Konten (mit Passwort-Prüfsummen), Login-Tokens,
   persönliche Einstellungen, Kontingente, Kurzlinks, Schnipsel, Bilder-Sammlungen, Playlists, Verbrauch und Logo in einer Datei. Auf Wunsch mit Passwort
   verschlüsselt (AES-256-GCM, Schlüssel per PBKDF2-SHA256 aus dem Passwort). */
defined('SM_VERSION') || exit;

const SM_BACKUP_ITER = 300000;
const SM_BACKUP_MAX = 25 * 1048576;

/** Einstellungen, die nur den Augenblick betreffen und nicht in die Sicherung gehören */
function smBackupSkipKeys(): array
{
    return ['upd_info', 'upd_last_try', 'protect', 'prev_version', 'code_version'];
}

/** Alle Daten als Array */
function smBackupData(): array
{
    $settings = [];
    foreach (smQ('SELECT k, v FROM settings ORDER BY k')->fetchAll() as $r) {
        if (!in_array($r['k'], smBackupSkipKeys(), true)) $settings[$r['k']] = $r['v'];
    }
    $users = [];
    foreach (smQ('SELECT id, name, pass, is_admin, prefs, created_at, quota, token_enc FROM users ORDER BY id')->fetchAll() as $u) {
        $users[] = [
            'id' => (int)$u['id'], 'name' => $u['name'], 'pass' => $u['pass'], 'is_admin' => (int)$u['is_admin'],
            'prefs' => json_decode((string)$u['prefs'], true) ?: [], 'created_at' => (int)$u['created_at'],
            'quota' => json_decode((string)$u['quota'], true) ?: [],
            'token' => $u['token_enc'] !== '' ? smUnseal((string)$u['token_enc']) : '',
        ];
    }
    $files = [];
    foreach (['logo.bin', 'appicon.png'] as $f) {
        if (is_file(SM_DATA_DIR . '/' . $f)) $files[$f] = base64_encode((string)file_get_contents(SM_DATA_DIR . '/' . $f));
    }
    return [
        'settings'   => $settings,
        'users'      => $users,
        'shortlinks' => smQ('SELECT code, url, user_id, created, hits, title, expires, max_hits, pass, active, updated, note, last_hit FROM shortlinks ORDER BY created')->fetchAll(),
        'short_days' => smQ('SELECT code, day, n FROM short_days ORDER BY day')->fetchAll(),
        'usage'      => smQ('SELECT day, provider, kind, user_id, credits, req FROM usage_log ORDER BY day')->fetchAll(),
        // Eigene Playlists (ab 4.10): Ordner, Playlists, Titel
        'playlists'  => [
            'folders' => smQ('SELECT id, user_id, parent, name, created FROM pl_folders ORDER BY id')->fetchAll(),
            'lists'   => smQ('SELECT id, user_id, folder, name, created, updated FROM pl_lists ORDER BY id')->fetchAll(),
            'items'   => smQ('SELECT list_id, pos, url, title, author, added FROM pl_items ORDER BY list_id, pos, id')->fetchAll(),
        ],
        // Text-Schnipsel und Bilder-Sammlungen (ab 4.18)
        'notes'      => smQ('SELECT id, user_id, data, created, expires, views_left, has_pass, label, auth FROM notes WHERE expires > ? ORDER BY created, id', [time()])->fetchAll(),
        'picsets'    => smQ('SELECT id, user_id, title, src, created, data FROM picsets ORDER BY created, id')->fetchAll(),
        'files'      => $files,
    ];
}

/** Sicherung herunterladen. Mit Passwort verschlüsselt, ohne als lesbares JSON. Liefert Fehlertext oder beendet. */
function smServeBackup(string $pass, string $pass2): string
{
    if ($pass !== $pass2) return t('Die beiden Passwörter stimmen nicht überein.');
    if ($pass !== '' && strlen($pass) < 8) return t('Das Passwort für die Sicherung muss mindestens 8 Zeichen lang sein.');
    $json = json_encode(['format' => 'suchmaschine-backup', 'version' => 1, 'app' => SM_VERSION, 'exported' => date('c'), 'data' => smBackupData()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return t('Die Sicherung konnte nicht erstellt werden.');
    $name = 'suchmaschine-komplett-' . date('Y-m-d');
    if ($pass !== '') {
        if (!function_exists('openssl_encrypt') || !function_exists('openssl_pbkdf2')) return t('Zum Verschlüsseln braucht PHP die Erweiterung OpenSSL.');
        $salt = random_bytes(16);
        $iv = random_bytes(12);
        $key = openssl_pbkdf2($pass, $salt, 32, SM_BACKUP_ITER, 'sha256');
        $tag = '';
        $ct = openssl_encrypt((string)gzcompress($json, 6), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'suchmaschine-backup-v1');
        $json = json_encode(['format' => 'suchmaschine-backup-enc', 'version' => 1, 'app' => SM_VERSION, 'exported' => date('c'),
            'kdf' => 'pbkdf2-sha256', 'iter' => SM_BACKUP_ITER, 'salt' => base64_encode($salt), 'iv' => base64_encode($iv),
            'tag' => base64_encode($tag), 'data' => base64_encode((string)$ct)], JSON_UNESCAPED_SLASHES);
        $name .= '-verschluesselt';
    }
    smHeaders();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Disposition: attachment; filename="' . $name . '.json"');
    echo $json;
    exit;
}

/**
 * Hochgeladene Sicherung lesen (und entschlüsseln). Liefert [Daten, Fehlertext].
 * Eine alte Datei „Einstellungen der Installation“ (bis 4.17) kommt als ['config' => Werte] zurück.
 */
function smBackupRead(string $field, string $pass): array
{
    $f = $_FILES[$field] ?? null;
    if (is_array($f) && in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [null, t('Die Datei ist zu groß für diesen Server (PHP-Einstellung upload_max_filesize: %s).', (string)ini_get('upload_max_filesize'))];
    if (!is_array($f) || empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) return [null, t('Bitte eine Sicherungsdatei auswählen.')];
    if ((int)$f['size'] > SM_BACKUP_MAX) return [null, t('Die Datei ist zu groß.')];
    $j = json_decode((string)file_get_contents($f['tmp_name']), true);
    if (!is_array($j)) return [null, t('Das ist keine passende Sicherungsdatei der Suchmaschine.')];
    if (($j['format'] ?? '') === 'suchmaschine-config' && is_array($j['prefs'] ?? null)) return [['config' => $j['prefs']], ''];
    if (($j['format'] ?? '') === 'suchmaschine-backup-enc') {
        if ($pass === '') return [null, t('Diese Sicherung ist verschlüsselt. Bitte das Passwort eingeben.')];
        if (!function_exists('openssl_decrypt') || !function_exists('openssl_pbkdf2')) return [null, t('Zum Entschlüsseln braucht PHP die Erweiterung OpenSSL.')];
        $iter = (int)($j['iter'] ?? 0);
        $salt = base64_decode((string)($j['salt'] ?? ''), true);
        $iv = base64_decode((string)($j['iv'] ?? ''), true);
        $tag = base64_decode((string)($j['tag'] ?? ''), true);
        $ct = base64_decode((string)($j['data'] ?? ''), true);
        if ($iter < 10000 || $iter > 5000000 || !$salt || !$iv || !$tag || $ct === false) return [null, t('Die Sicherungsdatei ist beschädigt.')];
        $key = openssl_pbkdf2($pass, $salt, 32, $iter, 'sha256');
        $plain = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'suchmaschine-backup-v1');
        if (!is_string($plain)) return [null, t('Das Passwort stimmt nicht, oder die Datei wurde verändert.')];
        $plain = @gzuncompress($plain, 100 * 1048576);
        $j = is_string($plain) ? json_decode($plain, true) : null;
        if (!is_array($j)) return [null, t('Die Sicherungsdatei ist beschädigt.')];
    }
    if (($j['format'] ?? '') !== 'suchmaschine-backup' || !is_array($j['data'] ?? null)) return [null, t('Das ist keine passende Sicherungsdatei der Suchmaschine.')];
    return [$j['data'], ''];
}

/** Spielt eine Komplettsicherung ein. Alles wird geprüft und ersetzt. Liefert Fehlertext oder ''. */
function smBackupRestore(array $d): string
{
    $users = [];
    foreach ((array)($d['users'] ?? []) as $u) {
        if (!is_array($u)) continue;
        $name = trim((string)($u['name'] ?? ''));
        $pass = (string)($u['pass'] ?? '');
        $id = (int)($u['id'] ?? 0);
        if ($id < 1 || smCheckName($name) !== '' || !preg_match('/^\$(2y|argon2i|argon2id)\$[\x21-\x7e]{20,200}$/', $pass)) continue;
        $users[$id] = $u + ['name' => $name];
        if (count($users) >= SM_MAX_USERS) break;
    }
    if (!$users) return t('Die Sicherung enthält keine gültigen Konten.');
    if (!array_filter($users, function ($u) { return (int)($u['is_admin'] ?? 0) === 1; })) return t('Die Sicherung enthält keinen Administrator.');

    $db = smDb();
    $db->exec('BEGIN IMMEDIATE');
    try {
        // Einstellungen
        $db->exec('DELETE FROM settings');
        foreach ((array)($d['settings'] ?? []) as $k => $v) {
            if (!is_string($k) || !preg_match('/^[a-z0-9_]{1,60}$/', $k) || !is_scalar($v) || strlen((string)$v) > 200000) continue;
            if (in_array($k, smBackupSkipKeys(), true)) continue;
            smQ('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, (string)$v]);
        }
        // Konten
        $db->exec('DELETE FROM sessions');
        $db->exec('DELETE FROM users');
        $names = [];
        $hashes = [];
        foreach ($users as $id => $u) {
            if (isset($names[mb_strtolower($u['name'])])) continue;
            $names[mb_strtolower($u['name'])] = true;
            $tok = (string)($u['token'] ?? '');
            $th = null;
            $te = '';
            if ($tok !== '' && smTokenCheck($tok) === '' && !isset($hashes[hash('sha256', $tok)])) {
                $th = hash('sha256', $tok);
                $hashes[$th] = true;
                $te = smSeal($tok);
            }
            smQ('INSERT INTO users (id, name, pass, is_admin, prefs, created_at, quota, token_hash, token_enc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $id, $u['name'], $u['pass'], (int)($u['is_admin'] ?? 0) === 1 ? 1 : 0,
                json_encode(smCleanPrefs(is_array($u['prefs'] ?? null) ? $u['prefs'] : []), JSON_UNESCAPED_UNICODE),
                max(0, (int)($u['created_at'] ?? time())), json_encode(smCleanQuota($u['quota'] ?? [])), $th, $te,
            ]);
        }
        // Kurzlinks
        $db->exec('DELETE FROM shortlinks');
        foreach ((array)($d['shortlinks'] ?? []) as $s) {
            if (!is_array($s)) continue;
            $code = (string)($s['code'] ?? '');
            $url = smCleanShortTarget((string)($s['url'] ?? ''));
            $uid = (int)($s['user_id'] ?? 0);
            if (!preg_match('/^[A-Za-z0-9_-]{3,40}$/', $code) || $url === '' || !isset($users[$uid])) continue;
            $pass = (string)($s['pass'] ?? '');
            smQ('INSERT OR IGNORE INTO shortlinks (code, url, user_id, created, hits, title, expires, max_hits, pass, active, updated, note, last_hit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $url, $uid, max(0, (int)($s['created'] ?? 0)), max(0, (int)($s['hits'] ?? 0)), mb_substr((string)($s['title'] ?? ''), 0, 200),
                 max(0, (int)($s['expires'] ?? 0)), max(0, (int)($s['max_hits'] ?? 0)), preg_match('/^\$2[aby]?\$|^\$argon2/', $pass) ? $pass : '',
                 (int)($s['active'] ?? 1) === 0 ? 0 : 1, max(0, (int)($s['updated'] ?? 0)), mb_substr((string)($s['note'] ?? ''), 0, 200), max(0, (int)($s['last_hit'] ?? 0))]);
        }
        $db->exec('DELETE FROM short_days');
        foreach ((array)($d['short_days'] ?? []) as $s) {
            if (!is_array($s) || !preg_match('/^[A-Za-z0-9_-]{3,40}$/', (string)($s['code'] ?? '')) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($s['day'] ?? ''))) continue;
            smQ('INSERT OR IGNORE INTO short_days (code, day, n) VALUES (?, ?, ?)', [$s['code'], $s['day'], max(0, (int)($s['n'] ?? 0))]);
        }
        // Verbrauch
        $db->exec('DELETE FROM usage_log');
        $ids = array_keys(smProviders());
        foreach ((array)($d['usage'] ?? []) as $r) {
            if (!is_array($r) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($r['day'] ?? '')) || !in_array($r['provider'] ?? '', $ids, true)) continue;
            if (!preg_match('/^[a-z]{1,10}$/', (string)($r['kind'] ?? ''))) continue;
            smQ('INSERT OR IGNORE INTO usage_log (day, provider, kind, user_id, credits, req) VALUES (?, ?, ?, ?, ?, ?)',
                [$r['day'], $r['provider'], $r['kind'], max(-1, (int)($r['user_id'] ?? 0)), max(0.0, (float)($r['credits'] ?? 0)), max(0, (int)($r['req'] ?? 0))]);
        }
        // Playlists: nur, wenn die Sicherung welche kennt (ältere Sicherungen lassen die vorhandenen stehen)
        if (is_array($d['playlists'] ?? null)) {
            $pl = $d['playlists'];
            foreach (['pl_items', 'pl_lists', 'pl_folders'] as $tb) $db->exec('DELETE FROM ' . $tb);
            $fids = [];
            foreach ((array)($pl['folders'] ?? []) as $r) {
                if (!is_array($r) || (int)($r['id'] ?? 0) < 1 || !isset($users[(int)($r['user_id'] ?? 0)]) || smPlName($r['name'] ?? '') === '') continue;
                $fids[(int)$r['id']] = (int)$r['user_id'];
            }
            foreach ((array)($pl['folders'] ?? []) as $r) {
                if (!isset($fids[(int)($r['id'] ?? 0)])) continue;
                $parent = (int)($r['parent'] ?? 0);
                if (($fids[$parent] ?? 0) !== (int)$r['user_id']) $parent = 0;
                smQ('INSERT OR IGNORE INTO pl_folders (id, user_id, parent, name, created) VALUES (?, ?, ?, ?, ?)', [(int)$r['id'], (int)$r['user_id'], $parent, smPlName($r['name']), max(0, (int)($r['created'] ?? 0))]);
            }
            $lids = [];
            foreach ((array)($pl['lists'] ?? []) as $r) {
                if (!is_array($r) || (int)($r['id'] ?? 0) < 1 || !isset($users[(int)($r['user_id'] ?? 0)]) || smPlName($r['name'] ?? '') === '') continue;
                $folder = (int)($r['folder'] ?? 0);
                if (($fids[$folder] ?? 0) !== (int)$r['user_id']) $folder = 0;
                $lids[(int)$r['id']] = true;
                smQ('INSERT OR IGNORE INTO pl_lists (id, user_id, folder, name, created, updated) VALUES (?, ?, ?, ?, ?, ?)',
                    [(int)$r['id'], (int)$r['user_id'], $folder, smPlName($r['name']), max(0, (int)($r['created'] ?? 0)), max(0, (int)($r['updated'] ?? 0))]);
            }
            foreach ((array)($pl['items'] ?? []) as $r) {
                if (!is_array($r) || !isset($lids[(int)($r['list_id'] ?? 0)]) || !smWatchParse((string)($r['url'] ?? ''))) continue;
                smQ('INSERT INTO pl_items (list_id, pos, url, title, author, added) VALUES (?, ?, ?, ?, ?, ?)', [(int)$r['list_id'], (int)($r['pos'] ?? 0), (string)$r['url'],
                    mb_substr(smPlain((string)($r['title'] ?? '')), 0, 200), mb_substr(smPlain((string)($r['author'] ?? '')), 0, 120), max(0, (int)($r['added'] ?? 0))]);
            }
        }
        // Schnipsel und Sammlungen: wie bei den Playlists nur, wenn die Sicherung sie kennt
        if (is_array($d['notes'] ?? null)) {
            $db->exec('DELETE FROM notes');
            foreach ($d['notes'] as $r) {
                if (!is_array($r) || !isset($users[(int)($r['user_id'] ?? 0)]) || !preg_match(SM_NOTE_ID, (string)($r['id'] ?? '')) || (int)($r['expires'] ?? 0) <= time()) continue;
                $data = (string)($r['data'] ?? '');
                if ($data === '' || strlen($data) > SM_NOTE_MAX_BYTES * 2) continue;
                smQ('INSERT OR IGNORE INTO notes (id, user_id, data, created, expires, views_left, has_pass, label, auth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [(string)$r['id'], (int)$r['user_id'], $data, max(0, (int)($r['created'] ?? 0)), min((int)$r['expires'], time() + SM_NOTE_MAX_DAYS * 86400), (int)($r['views_left'] ?? 1),
                     (int)($r['has_pass'] ?? 0) === 1 ? 1 : 0, mb_substr((string)($r['label'] ?? ''), 0, 200), mb_substr((string)($r['auth'] ?? ''), 0, 300)]);
            }
        }
        if (is_array($d['picsets'] ?? null)) {
            $db->exec('DELETE FROM picsets');
            foreach ($d['picsets'] as $r) {
                if (!is_array($r) || !isset($users[(int)($r['user_id'] ?? 0)]) || !preg_match('/^[a-f0-9]{16}$/', (string)($r['id'] ?? ''))) continue;
                $list = smPicsetClean(json_decode((string)($r['data'] ?? ''), true));
                if (!$list) continue;
                smQ('INSERT OR IGNORE INTO picsets (id, user_id, title, src, created, n, data) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [(string)$r['id'], (int)$r['user_id'], mb_substr(smPlain((string)($r['title'] ?? '')), 0, 120), mb_substr(smLink((string)($r['src'] ?? '')), 0, 2000), max(0, (int)($r['created'] ?? 0)),
                     count($list), json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }
        $db->exec('DELETE FROM cache');
        $db->exec('DELETE FROM pstat');
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        error_log('Suchmaschine: Wiederherstellung: ' . $e);
        return t('Die Sicherung konnte nicht eingespielt werden. Es wurde nichts verändert.');
    }
    unset($GLOBALS['sm_settings']);

    // Logo und App-Symbol: nur echte Bilder
    @unlink(SM_DATA_DIR . '/logo.bin');
    smAppIconClear();
    $files = (array)($d['files'] ?? []);
    $logo = isset($files['logo.bin']) ? base64_decode((string)$files['logo.bin'], true) : false;
    if (is_string($logo) && $logo !== '' && strlen($logo) <= 1048576) {
        $tmp = SM_DATA_DIR . '/restore-' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($tmp, $logo) !== false) {
            if (smSaveLogo($tmp, strlen($logo)) !== '') smSetSetting('logo_type', '');
            @unlink($tmp);
        }
    } else {
        smSetSetting('logo_type', '');
    }
    $icon = isset($files['appicon.png']) ? base64_decode((string)$files['appicon.png'], true) : false;
    if (is_string($icon) && $icon !== '' && smLogoUrl() !== '') smSaveAppIconPng(base64_encode($icon));
    return '';
}

/* ---------- Alte Dateien „Einstellungen der Installation“ (bis 4.17) lassen sich weiter einspielen ---------- */

/** Welche Einstellungen aus so einer Datei übernommen werden, und wie sie geprüft werden */
function smConfigKeys(): array
{
    $int = function (int $min, int $max) { return function ($v) use ($min, $max) { return is_numeric($v) ? (string)max($min, min($max, (int)$v)) : null; }; };
    $in = function (array $ok) { return function ($v) use ($ok) { return in_array((string)$v, $ok, true) ? (string)$v : null; }; };
    $key = function ($v) { return is_string($v) && ($v === '' || preg_match('/^[\x21-\x7e]{8,300}$/', trim($v))) ? trim($v) : null; };
    return [
        'site_name'     => function ($v) { return is_string($v) ? trim(mb_substr($v, 0, 40)) : null; },
        'accent'        => $in(array_keys(smAccents())),
        'scroll'        => $in(['pages', 'endless']),
        'monthly_limit' => $int(0, 1000000),
        'cache_min'     => $int(0, 60),
        'per_page'      => $int(5, 20),
        'country'       => $in(array_keys(smCountries())),
        'search_lang'   => $in(array_keys(smSearchLangs())),
        'safesearch'    => $in(['off', 'moderate', 'strict']),
        'public'        => $in(['0', '1']),
        'auto_update'   => $in(['0', '1']),
        'img_proxy'     => $in(['0', '1']),
        'shortener'     => $in(['0', '1']),
        'brave_badge'   => $in(['0', '1']),
        'ipv4_host'     => function ($v) { return is_string($v) ? smCleanHostname($v) : null; },
        'sort_videos'   => $in(['date', 'rel']),
        'fallback_url'  => function ($v) { return is_string($v) && smFallbackValid($v) ? $v : null; },
        'warn_pct'      => $int(10, 100),
        'prov_on'       => function ($v) { if (!is_string($v)) return null; $ids = array_intersect(array_keys(smProviders()), explode(',', $v)); return $ids ? implode(',', $ids) : '-'; },
        'x_answer_mode' => $in(['off', 'button', 'auto']),
        'thumbs'        => $in(['0', '1']),
        'thumbs_v'      => $in(['0', '1']),
        'prov_default'  => function ($v) { return is_string($v) && ($v === '' || isset(smProviders()[$v])) ? $v : null; },
        'weather_src'   => $in(array_keys(smWeatherSources())),
        'tool_access'   => function ($v) { $a = smToolAccessClean(is_string($v) ? json_decode($v, true) : $v); return $a ? json_encode($a) : ''; },   // Verwaltung → Werkzeuge
        'look'          => function ($v) { $a = is_string($v) ? json_decode($v, true) : null; return is_array($a) ? json_encode(smLookClean($a)) : null; },
        'api_key'       => $key,
    ] + smProvConfigKeys($int, $key) + smExConfigKeys($key);
}

/** Prüfregeln für die Einstellungen des Suchdienstes (p_brave_start …) */
function smProvConfigKeys(callable $int, callable $key): array
{
    $out = [];
    foreach (smProvSettingKeys() as $k) {
        $f = substr($k, strrpos($k, '_') + 1);
        if ($f === 'key') $out[$k] = $key;
        elseif ($f === 'start') $out[$k] = function ($v) { return is_string($v) && ($v === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null; };
        elseif ($f === 'cost') $out[$k] = function ($v) { return is_numeric($v) ? (string)max(0.01, min(1000, (float)$v)) : null; };
        elseif ($f === 'on') $out[$k] = function ($v) { return in_array((string)$v, ['0', '1'], true) ? (string)$v : null; };
        elseif ($f === 'engine') $out[$k] = function ($v) { return is_string($v) && preg_match('/^[a-z]{0,12}$/', $v) ? $v : null; };
        else $out[$k] = $int(0, 10000000);
    }
    return $out;
}

/** Prüfregeln für die Zusatzdienste (x_suggest_key …) */
function smExConfigKeys(callable $key): array
{
    $out = [];
    foreach (smExSettingKeys() as $k) {
        $f = substr($k, strrpos($k, '_') + 1);
        if ($f === 'key') $out[$k] = $key;
        elseif ($f === 'on') $out[$k] = function ($v) { return in_array((string)$v, ['0', '1'], true) ? (string)$v : null; };
        else $out[$k] = function ($v) { return is_numeric($v) ? (string)max(0, min(10000000, (float)$v)) : null; };
    }
    return $out;
}

/** Übernimmt eine Sicherung der Installation. Unbekanntes und Ungültiges wird übergangen. Liefert die Zahl der Werte. */
function smConfigImport(array $in): int
{
    $n = 0;
    foreach (smConfigKeys() as $k => $check) {
        if (!array_key_exists($k, $in)) continue;
        $v = $check($in[$k]);
        if ($v === null) continue;
        smSetSetting($k, $v);
        $n++;
    }
    return $n;
}
