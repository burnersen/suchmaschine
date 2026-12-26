<?php
/* Suchmaschine – Tresor: die Datenbank liegt möglichst neben dem Webordner statt darin. Dorthin kommt von außen niemand,
   egal ob Apache (.htaccess) oder nginx (kennt keine .htaccess) davor läuft. Geht das bei einem Hoster nicht, bleibt sie in data/
   unter ihrem zufälligen Namen. In data/config.php steht dann der Weg dorthin, relativ zu data/. Den verstehen auch ältere Versionen. */
defined('SM_VERSION') || exit;

/** Webordner bei den üblichen Hostern. Der Tresor kommt über den obersten davon, sonst läge er bei Subdomains in einer anderen Website. */
const SM_WEB_DIRS = ['httpdocs', 'httpsdocs', 'public_html', 'htdocs', 'html', 'www', 'web', 'webroot', 'wwwroot', 'public'];

function smVaultOn(): bool
{
    return strpos((string)smConfig()['db'], '/') !== false;
}

/** Der Ordner über dem Webordner oder ''. $doc = Webordner, $root = Ordner der Suchmaschine (beide aufgelöst) */
function smVaultPlace(string $doc, string $root): string
{
    $doc = rtrim(str_replace('\\', '/', $doc), '/');
    $root = rtrim(str_replace('\\', '/', $root), '/');
    // Liegt die Suchmaschine gar nicht im Webordner (Alias), ist unklar, was von außen erreichbar ist
    if ($doc === '' || strpos($root . '/', $doc . '/') !== 0) return '';
    $place = dirname($doc);
    // /var/www ist selbst kein Webordner, erst darunter liegen welche
    $path = strpos($doc, '/var/www/') === 0 ? '/var/www' : '';
    foreach (explode('/', ltrim(substr($doc, strlen($path)), '/')) as $part) {
        if (in_array(strtolower($part), SM_WEB_DIRS, true)) { $place = $path; break; }
        $path .= '/' . $part;
    }
    return in_array($place, ['', '/', '.'], true) ? '' : $place;
}

/** Legt einen Ordner neben dem Webordner an. Liefert den Weg dorthin, relativ zu data/, oder '' (geht hier nicht). */
function smVaultCreate(): string
{
    $doc = @realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root = @realpath(SM_ROOT);
    $data = @realpath(SM_DATA_DIR);
    if (PHP_SAPI === 'cli' || !$doc || !$root || !$data || strpos($data . '/', $root . '/') !== 0) return '';
    $place = smVaultPlace($doc, $root);
    if ($place === '' || !@is_dir($place) || !@is_writable($place)) return '';
    // Anderes Laufwerk (z. B. nur der Webordner ist ein Docker-Volume): dort könnte die Datenbank beim nächsten Neustart weg sein
    $dev = @stat($data)['dev'] ?? null;
    if ($dev === null || (@stat($place)['dev'] ?? null) !== $dev) return '';
    $dir = $place . '/suchmaschine-daten-' . bin2hex(random_bytes(8));
    if (!@mkdir($dir, 0700)) return '';
    smDenyFile($dir, 'Datenbank der Suchmaschine, gehört zu ' . $root);
    $rel = str_repeat('../', substr_count(substr($data, strlen($place)), '/')) . basename($dir);
    if (@realpath($data . '/' . $rel) === @realpath($dir) && @file_put_contents($dir . '/probe', 'x') === 1) {
        @unlink($dir . '/probe');
        return $rel;
    }
    smVaultRemove($dir);
    return '';
}

/** Leeren Tresor wieder wegräumen (nur eigene Ordner und nur, was die Suchmaschine selbst hineingelegt hat) */
function smVaultRemove(string $dir): void
{
    if (!preg_match('~(^|/)suchmaschine-daten-[0-9a-f]{16}$~', $dir)) return;
    foreach (['/.htaccess', '/index.html', '/probe'] as $f) @unlink($dir . $f);
    @rmdir($dir);
}

/**
 * Datenbank umziehen: $out = neben den Webordner, sonst zurück nach data/. Erst entsteht eine Kopie, die wird geprüft, dann wird
 * umgeschaltet und zuletzt die alte Datei gelöscht. Bricht es vorher ab, gilt der alte Stand weiter. Liefert Fehlertext oder ''.
 */
function smVaultMove(bool $out): string
{
    if (smVaultOn() === $out) return '';
    $cfg = smConfig();
    $old = SM_DATA_DIR . '/' . $cfg['db'];
    $dir = $out ? smVaultCreate() : '';
    if ($out && $dir === '') return t('Neben dem Webordner darf PHP hier nichts anlegen. Die Datenbank bleibt in data/, geschützt durch ihren zufälligen Namen.');
    $new = ($dir !== '' ? $dir . '/' : '') . 'sm_' . bin2hex(random_bytes(12)) . '.sqlite';
    $file = SM_DATA_DIR . '/' . $new;
    try {
        $db = smDb();
        // Solange kopiert wird, darf niemand schreiben
        $lock = new PDO('sqlite:' . $old, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $lock->exec('PRAGMA busy_timeout = 5000');
        $lock->exec('BEGIN IMMEDIATE');
        $db->exec('VACUUM INTO ' . $db->quote($file));
        @chmod($file, 0600);
        $chk = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ($chk->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') throw new RuntimeException('integrity_check');
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $tb) {
            $sql = 'SELECT COUNT(*) FROM "' . str_replace('"', '""', $tb) . '"';
            if ((int)$chk->query($sql)->fetchColumn() !== (int)$db->query($sql)->fetchColumn()) throw new RuntimeException('count ' . $tb);
        }
        if ((int)$chk->query('PRAGMA user_version')->fetchColumn() !== (int)$db->query('PRAGMA user_version')->fetchColumn()) throw new RuntimeException('user_version');
        $chk->query('PRAGMA journal_mode = WAL')->fetchAll();
        $chk = null;
        if (!smConfigSave(['db' => $new] + $cfg)) throw new RuntimeException('config');
    } catch (Throwable $e) {
        error_log('Suchmaschine: Datenbank umziehen: ' . $e->getMessage());
        $chk = $lock = null;
        foreach (['', '-wal', '-shm', '-journal'] as $x) @unlink($file . $x);
        if ($dir !== '') smVaultRemove(SM_DATA_DIR . '/' . $dir);
        return t('Der Umzug der Datenbank hat nicht geklappt. Es wurde nichts verändert.');
    }
    $lock->exec('ROLLBACK');
    $lock = $db = null;
    smConfig(true);
    smDb(true);
    unset($GLOBALS['sm_settings']);
    foreach (['', '-wal', '-shm', '-journal'] as $x) @unlink($old . $x);
    if (!$out) smVaultRemove(dirname($old));
    return '';
}
