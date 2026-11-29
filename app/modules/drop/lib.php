<?php defined('SM_VERSION') || exit;
/* Werkzeug „Drop“: Vermittlung für den Verbindungsaufbau (WebRTC). Der Server sieht nie eine Datei und nie einen Text,
   er reicht nur für ein paar Sekunden die Angebote der Browser weiter (SDP, ICE). Alles verfällt nach SM_DROP_TTL Sekunden. */

const SM_DROP_TTL = 60;          // so lange bleibt ein Gerät ohne Lebenszeichen gespeichert, so lange wartet eine Nachricht
const SM_DROP_FRESH = 25;        // nur wer sich in dieser Zeit gemeldet hat, wird anderen gezeigt (geschlossene Seiten verschwinden so schnell)
const SM_DROP_MAX_LOBBY = 24;    // Geräte hinter einer Adresse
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

/**
 * Kennung eines Geräts: Der Browser würfelt einmal ein geheimes Token und merkt es sich, der Server rechnet daraus die Kennung aus.
 * Dasselbe Gerät hat so immer dieselbe Kennung (kein Doppelgänger nach dem Neuladen), und der Server muss sich dazu nichts merken.
 * Andere Geräte sehen nur die Kennung, nie das Token. Ohne Token kann sich niemand als ein anderes Gerät ausgeben. '' = ungültiges Token.
 */
function smDropId(string $tok): string
{
    if (!preg_match('/^[a-f0-9]{32,64}$/', $tok)) return '';
    return substr(hash_hmac('sha256', 'drop-peer|' . $tok, smSecretKey()), 0, 20);
}

/** Kennzeichen eines Seitenaufrufs aus der Eingabe: Kleinbuchstaben und Ziffern oder '' */
function smDropEp(string $s): string
{
    return preg_match('/^[a-z0-9]{4,24}$/', $s) ? $s : '';
}

/** Altes wegräumen (bei jedem Aufruf): Geräte ohne Lebenszeichen und liegen gebliebene Nachrichten */
function smDropCleanup(int $now): void
{
    smQ('DELETE FROM drop_peers WHERE seen < ?', [$now - SM_DROP_TTL]);
    smQ('DELETE FROM drop_signals WHERE at < ?', [$now - SM_DROP_TTL]);
}

/**
 * Ein Lebenszeichen: Gerät eintragen oder auffrischen, Nachrichten abgeben, die eigenen abholen, Liste der anderen Geräte im selben Netzwerk.
 * $d: tok (geheimes Token des Geräts), ep (Kennzeichen des Seitenaufrufs), name, dev, send = [[to, body], …]
 */
function smDropPoll(array $d, string $ip, ?int $now = null): array
{
    $now = $now ?? time();
    smDropCleanup($now);
    $id = smDropId(smApiStr($d, 'tok', 80));
    if ($id === '') throw new SmFail(t('Diese Seite ist veraltet. Bitte neu laden.'));
    $ep = smDropEp(smApiStr($d, 'ep', 30));
    $lobby = smDropLobby($ip, $now);
    $name = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', smApiStr($d, 'name', 40)) ?? '');
    $dev = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', smApiStr($d, 'dev', 40)) ?? '');
    if (!smQ('SELECT 1 FROM drop_peers WHERE id = ?', [$id])->fetch()) {
        if ((int)smQ('SELECT COUNT(*) FROM drop_peers WHERE lobby = ?', [$lobby])->fetchColumn() >= SM_DROP_MAX_LOBBY)
            throw new SmFail(t('Aus diesem Netzwerk sind gerade zu viele Geräte angemeldet. Bitte in einer Minute noch einmal versuchen.'));
        if ((int)smQ('SELECT COUNT(*) FROM drop_peers')->fetchColumn() >= SM_DROP_MAX_PEERS)
            throw new SmFail(t('Gerade ist zu viel los. Bitte in einer Minute noch einmal versuchen.'));
    }
    smQ('INSERT INTO drop_peers (id, lobby, name, dev, ep, seen) VALUES (?, ?, ?, ?, ?, ?)
           ON CONFLICT(id) DO UPDATE SET lobby = excluded.lobby, name = excluded.name, dev = excluded.dev, ep = excluded.ep, seen = excluded.seen',
        [$id, $lobby, $name, $dev, $ep, $now]);

    // Die anderen: gleiche Lobby (selbes Netzwerk), und nur wer sich vor Kurzem gemeldet hat
    $peers = [];
    foreach (smQ('SELECT id, name, dev, ep FROM drop_peers WHERE lobby = ? AND id <> ? AND seen >= ? ORDER BY id LIMIT 40', [$lobby, $id, $now - SM_DROP_FRESH])->fetchAll() as $p) {
        $peers[$p['id']] = ['id' => $p['id'], 'name' => $p['name'], 'dev' => $p['dev'], 'ep' => $p['ep']];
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

    return ['id' => $id, 'peers' => array_values($peers), 'signals' => $signals, 'ttl' => SM_DROP_TTL];
}

/**
 * Abmelden: Gerät und alles, was für es oder von ihm noch wartet, sofort löschen. Geht nur mit dem Token des Geräts.
 * Mit ep gilt die Abmeldung nur für diesen Seitenaufruf: Beim Neuladen kommt sie manchmal erst nach dem ersten Lebenszeichen
 * der neuen Seite an und darf die dann nicht wieder austragen.
 */
function smDropLeave(array $d): void
{
    $id = smDropId(smApiStr($d, 'tok', 80));
    if ($id === '') return;
    $ep = smDropEp(smApiStr($d, 'ep', 30));
    if (smQ("DELETE FROM drop_peers WHERE id = ? AND (ep = ? OR ? = '')", [$id, $ep, $ep])->rowCount() < 1) return;
    smQ('DELETE FROM drop_signals WHERE dst = ? OR src = ?', [$id, $id]);
}
