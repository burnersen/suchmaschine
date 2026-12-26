<?php
/* Suchmaschine – Updates per Knopfdruck: neuestes Release von GitHub holen, prüfen, einspielen, zurück zur vorigen Version */
defined('SM_VERSION') || exit;

/**
 * Öffentlicher Schlüssel (Ed25519, Base64) für die Unterschrift der Releases. Ist er gesetzt, spielt die Suchmaschine nur
 * Updates ein, deren Datei suchmaschine-install.php.sig dazu passt. So hilft es nichts, ein Release auf GitHub
 * auszutauschen: ohne den geheimen Schlüssel gibt es keine gültige Unterschrift.
 * Leer = keine Unterschrift nötig, nur die Prüfsummen in der Datei. Wie man das einrichtet, steht in BUILD.md.
 */
const SM_UPDATE_PUBKEY = '';

/** Woher die Updates kommen. In data/config.php schaltet 'update_url' => '' sie ab. */
/**
 * Öffentlicher Schlüssel, mit dem Updates geprüft werden. Normal der des Projekts (oben).
 * Wer eigene Releases baut (Fork), trägt in data/config.php seinen eigenen ein: 'update_pubkey' => '…',
 * zusammen mit 'update_url' => 'https://api.github.com/repos/NAME/REPO/releases/latest'.
 * 'update_pubkey' => '' heißt: keine Unterschrift verlangen, nur Prüfsummen (nicht empfohlen).
 * Absichtlich nur in der Datei und nicht in der Verwaltung: Wer nur ein Admin-Passwort erbeutet, kann so keine fremden Updates einschleusen.
 */
function smUpdPubkey(): string
{
    $cfg = smConfig();
    return array_key_exists('update_pubkey', $cfg) ? trim((string)$cfg['update_pubkey']) : SM_UPDATE_PUBKEY;
}

function smUpdUrl(): string
{
    $cfg = smConfig();
    return array_key_exists('update_url', $cfg) ? (string)$cfg['update_url'] : 'https://api.github.com/repos/' . SM_REPO . '/releases/latest';
}

function smHttpGet(string $url, int $max): string
{
    $ua = 'Suchmaschine/' . SM_VERSION;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => $ua,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json, application/octet-stream;q=0.9, */*;q=0.5'],
        CURLOPT_NOPROGRESS => false,
        CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dl) use ($max) { return $dl > $max ? 1 : 0; },
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (PHP_VERSION_ID < 80000) curl_close($ch);
    if ($body === false || $status !== 200) throw new RuntimeException(t('GitHub ist gerade nicht erreichbar (HTTP %d).', $status));
    return (string)$body;
}

/** Fragt GitHub nach dem neuesten Release und merkt sich das Ergebnis. Liefert ['v', 'url', 'notes', 'at'] oder wirft. */
function smUpdCheck(): array
{
    $url = smUpdUrl();
    if ($url === '') throw new RuntimeException(t('Die Update-Suche ist in data/config.php abgeschaltet.'));
    $j = json_decode(smHttpGet($url, 2000000), true);
    if (!is_array($j) || empty($j['tag_name'])) throw new RuntimeException(t('Die Antwort von GitHub war unverständlich.'));
    $dl = '';
    $sig = '';
    foreach ((array)($j['assets'] ?? []) as $a) {
        if (($a['name'] ?? '') === 'suchmaschine-install.php') $dl = (string)($a['browser_download_url'] ?? '');
        if (($a['name'] ?? '') === 'suchmaschine-install.php.sig') $sig = (string)($a['browser_download_url'] ?? '');
    }
    if ($dl === '') throw new RuntimeException(t('Im neuesten Release fehlt die Datei suchmaschine-install.php.'));
    $info = [
        'v'     => preg_replace('/^[^0-9]*/', '', (string)$j['tag_name']),
        'url'   => $dl,
        'sig'   => $sig,
        'page'  => (string)($j['html_url'] ?? ''),
        'notes' => mb_substr((string)($j['body'] ?? ''), 0, 4000),
        'at'    => time(),
    ];
    smSetSetting('upd_info', json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $info;
}

function smUpdInfo(): ?array
{
    $i = json_decode(smSetting('upd_info'), true);
    return is_array($i) && !empty($i['v']) ? $i : null;
}

function smUpdNewer(?array $i): bool
{
    return $i !== null && version_compare($i['v'], SM_VERSION, '>');
}

/** Prüft die Unterschrift einer heruntergeladenen Installationsdatei. '' = in Ordnung (oder keine nötig), sonst Grund. */
function smUpdVerify(string $bin, string $sigB64, ?string $pubB64 = null): string
{
    $pubB64 = $pubB64 ?? smUpdPubkey();
    if ($pubB64 === '') return '';
    if (!function_exists('sodium_crypto_sign_verify_detached')) return t('Die PHP-Erweiterung sodium fehlt, darum lässt sich die Unterschrift des Updates nicht prüfen.');
    $pub = base64_decode($pubB64, true);
    $sig = base64_decode(trim($sigB64), true);
    if ($pub === false || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES
        || !sodium_crypto_sign_verify_detached($sig, $bin, $pub)) {
        return t('Die Unterschrift des Updates stimmt nicht. Es wurde nichts verändert.');
    }
    return '';
}

/** Liest die eingepackten Dateien eines Installers (oder einer Sicherung). Liefert [Pfad => Inhalt] oder null. */
function smPayloadParse(string $raw): ?array
{
    $pos = strpos($raw, "\n__halt_compiler();");
    if ($pos === false) return null;
    $raw = substr($raw, $pos + strlen("\n__halt_compiler();"));
    $files = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $p = explode("\t", $line);
        if (count($p) !== 3) return null;
        if (!preg_match('~^[A-Za-z0-9._\-]+(/[A-Za-z0-9._\-]+)*$~', $p[0]) || strpos($p[0], '..') !== false) return null;
        if ($p[0] !== 'index.php' && $p[0] !== 'LICENSE' && strpos($p[0], 'app/') !== 0) return null;
        $bin = base64_decode($p[2], true);
        if ($bin === false || !hash_equals($p[1], hash('sha256', $bin))) return null;
        $files[$p[0]] = $bin;
    }
    return isset($files['index.php']) ? $files : null;
}

/** Die laufenden Programmdateien als Sicherung (gleiches Format wie der Installer) */
function smPayloadOfCurrent(): string
{
    $files = ['index.php', 'LICENSE'];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SM_APP, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile()) $files[] = str_replace('\\', '/', substr($f->getPathname(), strlen(SM_ROOT) + 1));
    }
    $out = "<?php exit; ?>\nSuchmaschine " . SM_VERSION . "\n__halt_compiler();\n";
    foreach ($files as $path) {
        if (!is_file(SM_ROOT . '/' . $path)) continue;
        $bin = (string)file_get_contents(SM_ROOT . '/' . $path);
        $out .= $path . "\t" . hash('sha256', $bin) . "\t" . base64_encode($bin) . "\n";
    }
    return $out;
}

/** Schreibt alles erst unter Zwischennamen und tauscht dann um. Wirft bei Fehlern, dann ist nichts verändert. */
function smPayloadInstall(array $files): void
{
    $old = smReleaseFiles();   // vor dem Schreiben lesen: die Liste wird gleich durch die neue ersetzt
    $tmp = [];
    try {
        foreach ($files as $path => $bin) {
            $target = SM_ROOT . '/' . $path;
            $dir = dirname($target);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException($path);
            $t = $target . '.tmp';
            if (@file_put_contents($t, $bin) !== strlen($bin)) throw new RuntimeException($path);
            $tmp[$t] = $target;
        }
    } catch (RuntimeException $e) {
        foreach ($tmp as $t => $_) @unlink($t);
        throw new RuntimeException(t('Diese Datei ließ sich nicht schreiben: %s. Es wurde nichts verändert.', $e->getMessage()));
    }
    foreach ($tmp as $t => $target) {
        @rename($t, $target);
        @chmod($target, 0644);
        if (function_exists('opcache_invalidate')) @opcache_invalidate($target, true);
    }
    smPayloadSweep(SM_ROOT, $old, $files);
    foreach (['modules', 'modules-en'] as $c) @unlink(SM_DATA_DIR . '/' . $c . '.cache.php');
}

/**
 * Dateien unter app/, die das laufende Release mitgebracht hat (app/release.json, entsteht beim Bauen), oder null,
 * wenn das nicht bekannt ist (Quellcode ohne Bau, Versionen vor 4.0).
 */
function smReleaseFiles(string $root = SM_ROOT): ?array
{
    $j = json_decode((string)@file_get_contents($root . '/app/release.json'), true);
    if (!is_array($j) || !is_array($j['files'] ?? null)) return null;
    return array_values(array_filter($j['files'], function ($p) {
        return is_string($p) && strncmp($p, 'app/', 4) === 0 && strpos($p, '..') === false && preg_match('~^[A-Za-z0-9._\-]+(/[A-Za-z0-9._\-]+)*$~', $p);
    }));
}

/**
 * Räumt Programmteile weg, die es in der neuen Version nicht mehr gibt (nur unter app/). $old = was das alte Release mitgebracht hat,
 * $files = was das neue mitbringt. Gelöscht wird nur, was in $old steht und in $files fehlt: eigene Dateien, etwa ein selbst
 * gebautes Werkzeug unter app/modules/, bleiben also immer liegen. Liefert die Zahl der entfernten Dateien.
 */
function smPayloadSweep(string $root, ?array $old, array $files): int
{
    $n = 0;
    if ($old === null) {
        // Unbekannt, was vorher mitkam (Version vor 4.0): wie bisher nur die oberste Ebene der festen Ordner
        foreach (['lib', 'views', 'assets', 'lang'] as $sub) {
            foreach ((array)glob($root . '/app/' . $sub . '/*') as $f) {
                if (is_file($f) && !isset($files['app/' . $sub . '/' . basename($f)]) && @unlink($f)) $n++;
            }
        }
        return $n;
    }
    $dirs = [];
    foreach ($old as $p) {
        if (isset($files[$p]) || !is_file($root . '/' . $p)) continue;
        if (@unlink($root . '/' . $p)) $n++;
        $dirs[dirname($p)] = true;
    }
    // Ordner, die dadurch leer geworden sind (rmdir entfernt nur leere)
    foreach (array_keys($dirs) as $d) {
        while (strncmp($d, 'app/', 4) === 0 && @rmdir($root . '/' . $d)) $d = dirname($d);
    }
    return $n;
}

/** Programmteile von 3.x, die es seit 4.0 nicht mehr gibt (die Werkzeuge liegen jetzt in app/modules/) */
const SM_LEGACY_FILES = ['app/assets/cf/convert.js', 'app/assets/cf/scan.js', 'app/assets/tools/calc.js', 'app/assets/tools/dev.js', 'app/assets/tools/en.js',
    'app/assets/tools/net.js', 'app/assets/tools/noteopen.js', 'app/assets/tools/pw.js', 'app/assets/tools/share.js', 'app/assets/tools/time.js',
    'app/assets/tools/weiter.js', 'app/assets/tools/words.js', 'app/lib/instant.php', 'app/lib/instant_more.php', 'app/views/_pwgen.php'];

/**
 * Einmal nach jedem Versionswechsel, egal ob per Update, Installationsdatei oder Hochladen von Hand: Altlasten wegräumen,
 * Zwischenspeicher der Module verwerfen. Die Einstellung code_version merkt sich, für welche Version das schon geschehen ist
 * (leer = Installation von vor 4.0, deren Updater nur die oberste Ebene der Ordner aufräumt).
 */
function smAfterUpdate(): void
{
    $from = smSetting('code_version');
    if ($from === SM_VERSION) return;
    if ($from === '' || version_compare($from, '4.0.0', '<')) {
        $now = array_flip(smReleaseFiles() ?? []);
        foreach (SM_LEGACY_FILES as $p) if (!isset($now[$p]) && is_file(SM_ROOT . '/' . $p)) @unlink(SM_ROOT . '/' . $p);
        @rmdir(SM_APP . '/assets/tools');
    }
    foreach (['modules', 'modules-en'] as $c) @unlink(SM_DATA_DIR . '/' . $c . '.cache.php');
    smSetSetting('code_version', SM_VERSION);
}

/** Prüft, ob PHP die Programmdateien überschreiben darf. '' = ja, sonst Grund. */
function smUpdWritable(): string
{
    foreach ([SM_ROOT, SM_APP, SM_APP . '/lib', SM_APP . '/views', SM_APP . '/assets', SM_APP . '/lang', SM_ROOT . '/index.php'] as $p) {
        if (file_exists($p) && !is_writable($p)) return t('PHP darf %s nicht überschreiben.', substr($p, strlen(SM_ROOT) + 1) ?: '/');
    }
    return '';
}

/** Spielt das neueste Release ein. Die laufende Version wird vorher gesichert. Liefert Fehlertext oder ''. */
function smUpdInstall(): string
{
    try {
        if (($w = smUpdWritable()) !== '') return $w;
        $info = smUpdCheck();
        if (!smUpdNewer($info)) return t('Es ist schon die neueste Version installiert.');
        $bin = smHttpGet($info['url'], 20000000);
        if (smUpdPubkey() !== '') {
            if (($info['sig'] ?? '') === '') return t('Im neuesten Release fehlt die Unterschrift (suchmaschine-install.php.sig). Es wurde nichts verändert.');
            if (($e = smUpdVerify($bin, smHttpGet($info['sig'], 10000))) !== '') return $e;
        }
        $files = smPayloadParse($bin);
        if ($files === null) return t('Die heruntergeladene Datei ist beschädigt. Es wurde nichts verändert.');
        if (@file_put_contents(SM_DATA_DIR . '/prev.php', smPayloadOfCurrent(), LOCK_EX) === false) {
            return t('Die laufende Version konnte nicht gesichert werden. Es wurde nichts verändert.');
        }
        smSetSetting('prev_version', SM_VERSION);
        smPayloadInstall($files);
        return '';
    } catch (Throwable $e) {
        return $e->getMessage();
    }
}

/** Version, zu der man zurück kann, oder '' */
function smUpdPrev(): string
{
    return is_file(SM_DATA_DIR . '/prev.php') ? smSetting('prev_version') : '';
}

function smUpdRollback(): string
{
    $files = smPayloadParse((string)@file_get_contents(SM_DATA_DIR . '/prev.php'));
    if ($files === null) return t('Es gibt keine gesicherte Version zum Zurückholen.');
    try {
        smPayloadInstall($files);
    } catch (Throwable $e) {
        return $e->getMessage();
    }
    @unlink(SM_DATA_DIR . '/prev.php');
    smSetSetting('prev_version', '');
    smSetSetting('code_version', '');   // die zurückgeholte Version räumt beim nächsten Update wieder selbst auf (siehe smAfterUpdate)
    return '';
}

/** Automatische Updates (wenn eingeschaltet): höchstens einmal am Tag, nachdem die Seite ausgeliefert ist */
function smAutoUpdate(): void
{
    if (smSetting('auto_update') !== '1' || smUpdUrl() === '') return;
    if ((int)smSetting('upd_last_try') > time() - 86400) return;
    smSetSetting('upd_last_try', (string)time());
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    smUpdInstall();
}

/**
 * Selbsttest: Sind data/ und app/ von außen wirklich gesperrt? Ruft die eigene Seite übers Netz auf.
 * Liefert ['ok' => bool|null, 'at' => Zeit, 'leak' => welche Datei]. null = Test nicht möglich.
 */
function smProtectionCheck(bool $force = false): array
{
    $last = json_decode(smSetting('protect'), true);
    if (!$force && is_array($last) && (int)$last['at'] > time() - 86400) return $last;
    $base = smOrigin();
    $cfg = smConfig();
    $res = ['ok' => true, 'at' => time(), 'leak' => ''];
    // Die Datenbank nur, wenn sie im Webordner liegt. PHP-Dateien dürfen antworten, aber leer: dann hat der Server sie ausgeführt (nginx)
    foreach (array_merge(smVaultOn() ? [] : ['data/' . $cfg['db']], ['data/config.php', 'app/lib/db.php']) as $f) {
        $php = substr($f, -4) === '.php';
        $ch = curl_init($base . $f);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => !$php, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'Suchmaschine-Selbsttest']);
        $body = trim((string)curl_exec($ch));
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (PHP_VERSION_ID < 80000) curl_close($ch);
        if ($status === 0) { $res['ok'] = null; break; }
        if ($status === 200 && (!$php || $body !== '')) { $res = ['ok' => false, 'at' => time(), 'leak' => $f === 'app/lib/db.php' ? 'app/' : 'data/']; break; }
    }
    smSetSetting('protect', json_encode($res));
    return $res;
}
