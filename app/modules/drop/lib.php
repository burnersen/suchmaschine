<?php defined('SM_VERSION') || exit;
/* Werkzeug „Drop“: Vermittlung für den Verbindungsaufbau (WebRTC). Der Server sieht nie eine Datei und nie einen Text,
   er reicht nur für ein paar Sekunden die Angebote der Browser weiter (SDP, ICE). Alles verfällt nach SM_DROP_TTL Sekunden. */

const SM_DROP_TTL = 60;          // so lange bleibt ein Gerät ohne Lebenszeichen gespeichert, so lange wartet eine Nachricht
const SM_DROP_FRESH = 25;        // nur wer sich in dieser Zeit gemeldet hat, wird anderen gezeigt (geschlossene Seiten verschwinden so schnell)
const SM_DROP_MAX_LOBBY = 24;    // Geräte hinter einer Adresse
const SM_DROP_MAX_ROOM = 12;     // Geräte in einem Raum
const SM_DROP_MAX_PEERS = 3000;  // Geräte insgesamt
const SM_DROP_MAX_QUEUE = 80;    // wartende Nachrichten pro Empfänger
const SM_DROP_MAX_BODY = 6000;   // Zeichen pro Nachricht (ein Angebot hat etwa 1000)
const SM_DROP_MAX_SEND = 24;     // Nachrichten pro Aufruf

/**
 * Lobby eines Besuchers: Prüfsumme aus Adresse, Datum und dem Geheimnis der Installation. Geräte hinter demselben Anschluss landen
 * in derselben Lobby, die Adresse selbst wird nie gespeichert und die Prüfsumme gilt nur einen Tag.
 * IPv6: Jedes Gerät hat eine eigene Adresse, gemeinsam ist nur das Netz des Anschlusses (die ersten 64 Bit).
 */
function smDropLobby(string $ip, ?int $now = null): string
{
    $bin = @inet_pton($ip);
    if ($bin === false) $net = 'x' . $ip;
    elseif (strlen($bin) === 16 && substr($bin, 0, 12) === str_repeat("\0", 10) . "\xff\xff") $net = '4' . substr($bin, 12);   // IPv4 in IPv6-Schreibweise
    elseif (strlen($bin) === 16) $net = '6' . substr($bin, 0, 8);
    else $net = '4' . $bin;
    return substr(hash('sha256', 'drop|' . $net . '|' . gmdate('Y-m-d', $now ?? time()) . '|' . smSecretKey()), 0, 32);
}

/** Schlüssel zu einer Geräte-Kennung. Der Server merkt sich nichts dazu: Er rechnet nach, ob die Kennung von ihm stammt. */
function smDropKey(string $id): string
{
    return substr(hash_hmac('sha256', 'drop-peer|' . $id, smSecretKey()), 0, 32);
}

/** Raum-Code aus der Eingabe: sechs Ziffern oder '' */
function smDropRoom(string $s): string
{
    $s = preg_replace('/\D+/', '', $s) ?? '';
    return strlen($s) === 6 ? $s : '';
}

/** Altes wegräumen (bei jedem Aufruf): Geräte ohne Lebenszeichen und liegen gebliebene Nachrichten */
function smDropCleanup(int $now): void
{
    smQ('DELETE FROM drop_peers WHERE seen < ?', [$now - SM_DROP_TTL]);
    smQ('DELETE FROM drop_signals WHERE at < ?', [$now - SM_DROP_TTL]);
}

/**
 * Ein Lebenszeichen: Gerät eintragen oder auffrischen, Nachrichten abgeben, die eigenen abholen, Liste der anderen Geräte.
 * $d: id, key (leer beim ersten Mal), name, dev, room ('' = keiner, 'new' = neuen anlegen, sonst Code), send = [[to, body], …]
 */
function smDropPoll(array $d, string $ip, ?int $now = null): array
{
    $now = $now ?? time();
    smDropCleanup($now);
    $id = smApiStr($d, 'id', 40);
    $key = smApiStr($d, 'key', 40);
    $known = preg_match('/^[a-f0-9]{20}$/', $id) && hash_equals(smDropKey($id), $key);
    if (!$known) {
        $id = bin2hex(random_bytes(10));
        $key = smDropKey($id);
    }
    $lobby = smDropLobby($ip, $now);
    $name = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', smApiStr($d, 'name', 40)) ?? '');
    $dev = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', smApiStr($d, 'dev', 40)) ?? '');
    $row = smQ('SELECT room FROM drop_peers WHERE id = ?', [$id])->fetch();
    $wish = smApiStr($d, 'room', 10);
    $room = '';
    $roomErr = '';
    if ($wish === 'new') {
        // Hat das Gerät schon einen Raum (die Antwort auf „neu“ ging verloren), bleibt es dabei
        $room = $row && $row['room'] !== '' ? $row['room'] : '';
        for ($i = 0; $room === '' && $i < 20; $i++) {
            $c = (string)random_int(100000, 999999);
            if (!smQ('SELECT 1 FROM drop_peers WHERE room = ? LIMIT 1', [$c])->fetch()) $room = $c;
        }
    } elseif ($wish !== '') {
        $room = smDropRoom($wish);
        if ($room === '') $roomErr = 'code';
        elseif ((!$row || $row['room'] !== $room) && (int)smQ('SELECT COUNT(*) FROM drop_peers WHERE room = ? AND id <> ?', [$room, $id])->fetchColumn() >= SM_DROP_MAX_ROOM) {
            $room = '';
            $roomErr = 'full';
        }
    }
    if (!$row) {
        if ((int)smQ('SELECT COUNT(*) FROM drop_peers WHERE lobby = ?', [$lobby])->fetchColumn() >= SM_DROP_MAX_LOBBY)
            throw new SmFail(t('Aus diesem Netzwerk sind gerade zu viele Geräte angemeldet. Bitte in einer Minute noch einmal versuchen.'));
        if ((int)smQ('SELECT COUNT(*) FROM drop_peers')->fetchColumn() >= SM_DROP_MAX_PEERS)
            throw new SmFail(t('Gerade ist zu viel los. Bitte in einer Minute noch einmal versuchen.'));
    }
    smQ('INSERT INTO drop_peers (id, lobby, room, name, dev, seen) VALUES (?, ?, ?, ?, ?, ?)
         ON CONFLICT(id) DO UPDATE SET lobby = excluded.lobby, room = excluded.room, name = excluded.name, dev = excluded.dev, seen = excluded.seen',
        [$id, $lobby, $room, $name, $dev, $now]);

    // Die anderen: gleiche Lobby (selbes Netzwerk) oder gleicher Raum
    $peers = [];
    $st = $room !== ''
        ? smQ('SELECT id, lobby, room, name, dev FROM drop_peers WHERE (lobby = ? OR room = ?) AND id <> ? AND seen >= ? ORDER BY id LIMIT 40', [$lobby, $room, $id, $now - SM_DROP_FRESH])
        : smQ('SELECT id, lobby, room, name, dev FROM drop_peers WHERE lobby = ? AND id <> ? AND seen >= ? ORDER BY id LIMIT 40', [$lobby, $id, $now - SM_DROP_FRESH]);
    foreach ($st->fetchAll() as $p) {
        $peers[$p['id']] = ['id' => $p['id'], 'name' => $p['name'], 'dev' => $p['dev'], 'via' => $p['lobby'] === $lobby ? 'lan' : 'room'];
    }

    // Nachrichten abgeben: nur an Geräte, die man auch sieht, und nur solange deren Postfach nicht voll ist
    $n = 0;
    foreach ((array)($d['send'] ?? []) as $m) {
        if (++$n > SM_DROP_MAX_SEND) break;
        $to = is_array($m) && is_string($m[0] ?? null) ? $m[0] : '';
        $body = is_array($m) && is_string($m[1] ?? null) ? $m[1] : '';
        if (!isset($peers[$to]) || $body === '' || strlen($body) > SM_DROP_MAX_BODY) continue;
        if ((int)smQ('SELECT COUNT(*) FROM drop_signals WHERE dst = ?', [$to])->fetchColumn() >= SM_DROP_MAX_QUEUE) continue;
        smQ('INSERT INTO drop_signals (dst, src, body, at) VALUES (?, ?, ?, ?)', [$to, $id, $body, $now]);
    }

    // Eigene Nachrichten abholen, danach sind sie weg
    $signals = [];
    $last = 0;
    foreach (smQ('SELECT id, src, body FROM drop_signals WHERE dst = ? ORDER BY id LIMIT 200', [$id])->fetchAll() as $s) {
        $signals[] = [$s['src'], $s['body']];
        $last = (int)$s['id'];
    }
    if ($last > 0) smQ('DELETE FROM drop_signals WHERE dst = ? AND id <= ?', [$id, $last]);

    return ['id' => $id, 'key' => $key, 'room' => $room, 'roomErr' => $roomErr, 'peers' => array_values($peers), 'signals' => $signals, 'ttl' => SM_DROP_TTL];
}

/** Abmelden: Gerät und alles, was für es oder von ihm noch wartet, sofort löschen */
function smDropLeave(array $d): void
{
    $id = smApiStr($d, 'id', 40);
    if (!preg_match('/^[a-f0-9]{20}$/', $id) || !hash_equals(smDropKey($id), smApiStr($d, 'key', 40))) return;
    smQ('DELETE FROM drop_peers WHERE id = ?', [$id]);
    smQ('DELETE FROM drop_signals WHERE dst = ? OR src = ?', [$id, $id]);
}
