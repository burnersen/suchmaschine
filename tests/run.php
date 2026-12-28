<?php
/**
 * Suchmaschine – automatische Tests (nur Kommandozeile, ohne Abhängigkeiten)
 *
 *   php tests/run.php
 *
 * Lädt das Programm wie index.php, aber ohne eine Seite auszugeben, und prüft Funktionen, die ohne Netz und
 * ohne Suchdienst auskommen: Rechner, Einheiten, Datum, Feiertage, Zufall, Sicherheitsprüfungen, Übersetzungen,
 * das Format der Installationsdatei, dazu die Module (Werkzeuge in app/modules/): Aufbau, Ein- und Aushängen, Zugang. Die Datenbank liegt dabei in einem Wegwerf-Ordner.
 * Endet mit Code 0, wenn alles stimmt, sonst mit 1 und einer Liste der Fehler.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$tmp = sys_get_temp_dir() . '/sm-test-' . bin2hex(random_bytes(4));
define('SM_DATA_DIR', $tmp);
define('SM_NO_RUN', true);
$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/index.php';

$fails = [];
$count = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $fails, $count;
    $count++;
    if (!$ok) $fails[] = $name . ($detail !== '' ? '  → ' . $detail : '');
}

function same(string $name, $want, $got): void
{
    check($name, $want === $got, 'erwartet ' . var_export($want, true) . ', bekommen ' . var_export($got, true));
}

function card(string $q): array
{
    return smInstant($q, null) ?? [];
}

/* ---------- Rechner ---------- */
same('Rechner: Punkt vor Strich', '14', card('2+3*4')['result'] ?? null);
same('Rechner: Klammern', '58,5', card('(12,5 + 7) * 3')['result'] ?? null);
same('Rechner: Prozent aufschlagen', '238', card('200 + 19%')['result'] ?? null);
same('Rechner: Prozent von', '12', card('15% von 80')['result'] ?? null);
same('Rechner: Wurzel', '4', card('sqrt 16')['result'] ?? null);
same('Rechner: Potenz (mit Tausenderpunkt)', '1.024', card('2^10')['result'] ?? null);
check('Rechner: Division durch null gibt keine Zahl', !isset(card('1/0')['result']) || card('1/0')['result'] !== '0');
same('Rechner: normaler Suchbegriff ist keine Rechnung', null, smInstant('katzen videos', null));

/* ---------- Einheiten ---------- */
$u = card('10 km in meilen');
same('Einheiten: Ziel', 'mi', $u['to'] ?? null);
check('Einheiten: 10 km ≈ 6,214 mi', abs(($u['result'] ?? 0) - 6.2137) < 0.001);
same('Einheiten: 20 °C = 68 °F', 68, (int)round(card('20 °c in f')['result'] ?? 0));

/* ---------- Datum, Kalenderwoche, Feiertage ---------- */
$d = card('tage zwischen 2026-01-01 und 2026-12-31');
same('Datum: Tage zwischen', 364, $d['days'] ?? null);
same('Kalenderwoche: 2026 hat 53 Wochen', 53, card('kw 1 2026')['weeks'] ?? null);
same('Ostern 2026', '2026-04-05', date('Y-m-d', smEaster(2026)));
same('Ostern 2027', '2027-03-28', date('Y-m-d', smEaster(2027)));
$names = array_map(function ($h) { return date('m-d', $h[0]) . ' ' . $h[1]; }, smHolidays(2026));
check('Feiertage 2026: Karfreitag am 3. April', in_array('04-03 Karfreitag', $names, true), implode(', ', $names));
check('Feiertage 2026: Buß- und Bettag am 18. November', in_array('11-18 Buß- und Bettag', $names, true));

/* ---------- Zufall ---------- */
for ($i = 0; $i < 50; $i++) {
    $w = card('würfel 3w6');
    if (count($w['rolls'] ?? []) !== 3 || min($w['rolls']) < 1 || max($w['rolls']) > 6 || array_sum($w['rolls']) !== $w['sum']) {
        check('Würfel: 3 Würfe zwischen 1 und 6', false, json_encode($w));
        break;
    }
}

/* ---------- Sicherheit: Ausgabe, Domains, Bangs, Tokens ---------- */
same('Escapen: nur <strong> bleibt', 'a <strong>b</strong> &lt;script&gt;', smHl('a <strong>b</strong> <script>'));
same('Escapen: Anführungszeichen', '&quot;&#039;&lt;&gt;&amp;', h('"\'<>&'));
same('Domain säubern', 'example.org', smCleanDomain('https://www.Example.org/pfad?x=1'));
same('Domain: Unsinn wird leer', '', smCleanDomain('javascript:alert(1)'));
same('Bang-Adresse: nur http(s)', '', smCleanBangUrl('javascript:alert({q})'));
check('Bang-Adresse: https mit {q} geht', smCleanBangUrl('https://example.org/?q={q}') !== '');
check('Token: zu kurz', smTokenCheck('abc') !== '');
check('Token: Muster wird abgelehnt', smTokenCheck('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa') !== '');
same('Token: erzeugter Token ist gültig', '', smTokenCheck(smTokenGenerate()));
same('Weiterleitung nach dem Login: fremde Seite', smBase(), smSafeNext('//evil.example/'));
same('Weiterleitung nach dem Login: eigene Seite', smBase() . '?a=tools', smSafeNext(smBase() . '?a=tools'));
check('IP: privat ist nicht öffentlich', !smPublicIp('192.168.1.1') && !smPublicIp('127.0.0.1') && !smPublicIp('10.0.0.1') && !smPublicIp('100.64.1.1'));
check('IP: öffentlich', smPublicIp('1.1.1.1'));

/* ---------- Verschlüsseln (Login-Token in der Datenbank) ---------- */
same('Verschlüsseln und zurück', 'geheim-123', smUnseal(smSeal('geheim-123')));

/* ---------- QR-Code ---------- */
$svg = SmQr::encode('https://example.org/')->svg();
check('QR: liefert SVG', strpos($svg, '<svg') === 0 && strpos($svg, '</svg>') !== false);

/* ---------- Werkzeuge: jedes Werkzeug hat eine Anfrage oder ein eigenes Formular ---------- */
foreach (smToolGroups() as $items) {
    foreach (array_keys($items) as $id) {
        check('Werkzeug „' . $id . '“: Name nur aus Kleinbuchstaben', (bool)preg_match('/^[a-z]{2,12}$/', $id));
    }
}
$_GET = ['n' => '100', 'from' => 'EUR', 'to' => 'USD'];
same('Werkzeug Währungen: Anfrage', '100 eur in usd', smToolQuery('waehrung'));
$_GET = ['m' => 'add', 'd1' => '2026-01-31', 'k' => '1', 'u' => 'monate'];
same('Werkzeug Datum: Anfrage', '2026-01-31 + 1 monate', smToolQuery('datum'));
$_GET = [];

/* ---------- 2.0: neue Sofort-Antworten ---------- */
for ($i = 0; $i < 30; $i++) {
    $l = card('lotto');
    if (count($l['main'] ?? []) !== 6 || count(array_unique($l['main'])) !== 6 || min($l['main']) < 1 || max($l['main']) > 49 || $l['extra'][0] < 0 || $l['extra'][0] > 9) {
        check('Lotto: 6 verschiedene Zahlen von 1 bis 49 und Superzahl', false, json_encode($l));
        break;
    }
}
$ej = card('eurojackpot');
check('Eurojackpot: 5 + 2 Zahlen', count($ej['main'] ?? []) === 5 && count($ej['extra'] ?? []) === 2 && max($ej['extra']) <= 12);
same('Wochentag: 24.12.2027 ist ein Freitag', '5', date('N', card('wochentag 24.12.2027')['a'] ?? 0));
same('Arbeitstage Dezember 2026 in Bayern', 22, card('arbeitstage zwischen 1.12.2026 und 31.12.2026 bayern')['work'] ?? null);
same('Arbeitstage addieren: Freitag 18.12.2026 + 1 → Montag 21.12.', '2026-12-21', date('Y-m-d', card('18.12.2026 + 1 arbeitstage')['b'] ?? 0));
same('Arbeitstage addieren überspringt Weihnachten', '2026-12-28', date('Y-m-d', card('24.12.2026 + 1 arbeitstage')['b'] ?? 0));
$br = card('brückentage 2027 nrw');
check('Brückentage 2027: Vorschläge da, höchstens 5 Urlaubstage', !empty($br['list']) && max(array_column($br['list'], 'vacation')) <= 5 && min(array_column($br['list'], 'total')) >= 4);
same('Jahreskalender: 2027 Neujahr ist Feiertag', 'Neujahr', card('jahreskalender 2027')['hol']['2027-01-01'] ?? null);
same('„kalender“ allein ist eine normale Suche', null, smInstant('kalender', null));

/* ---------- 2.0: Kurzlinks und Schnipsel ---------- */
same('Tracking-Parameter entfernen', 'https://example.org/a?x=1#top', smStripTracking('https://example.org/a?utm_source=nl&x=1&fbclid=abc#top'));
check('Wunschname: zu kurz', !smShortCodeOk('ab') && smShortCodeOk('urlaub-2027') && !smShortCodeOk('-x1'));
smQ("INSERT OR IGNORE INTO users (id, name, pass, is_admin, created_at) VALUES (77, 'Test77', 'x', 0, 0)");
[$c1, $e1] = smShortCreate(77, 'https://example.org/eins', ['code' => 'Urlaub']);
same('Kurzlink mit Wunschname', 'Urlaub', $c1);
[, $e2] = smShortCreate(77, 'https://example.org/zwei', ['code' => 'urlaub']);
check('Wunschname doppelt (ohne Groß/klein)', $e2 !== '');
same('Kurzlink finden ohne Groß/klein', 'Urlaub', smShortFind('URLAUB')['code'] ?? null);
same('Kurzlink: Ziel ändern', '', smShortUpdate(77, 'Urlaub', ['url' => 'https://example.org/neu']));
same('Kurzlink: neues Ziel', 'https://example.org/neu', smShortFind('Urlaub')['url'] ?? null);
smShortCount('Urlaub');
$st30 = smShortStats(77, 'Urlaub', 30);
same('Kurzlink: Statistik zählt den Tag', 1, end($st30) ?: 0);
same('Kurzlink: Statistik hat 30 Tage', 30, count(smShortStats(77, 'Urlaub', 30)));
[$c3] = smShortCreate(77, 'https://example.org/limit', ['max_hits' => 1]);
smQ('UPDATE shortlinks SET hits = 1 WHERE code = ?', [$c3]);
same('Kurzlink: Grenze erreicht', 'used', smShortPublic(smShortFind($c3))['state']);
check('Kurzlink auf Kurzlink wird abgelehnt', smCleanShortTarget(smOrigin() . '?s=abc') === '');
smShortDelete(77, 'Urlaub');
same('Kurzlink gelöscht', null, smShortFind('Urlaub'));
[, $ne] = smNoteCreate(77, '{"iv":"<x>","ct":"a"}', 24, 1, false, '');
check('Schnipsel: kaputter Inhalt wird abgelehnt', $ne !== '');
$auth = str_repeat('ab', 32);
[, $ne] = smNoteCreate(77, '{"v":1,"iv":"AAAA","ct":"BBBB"}', 24, 2, false, 'Test');
check('Schnipsel: ohne Passwort wird abgelehnt (Pflicht)', $ne !== '');
[$nid, $ne] = smNoteCreate(77, '{"v":2,"iv":"AAAA","ct":"BBBB","salt":"CCCC"}', 24, 2, true, 'Test', $auth);
check('Schnipsel: kurze Kennung (8 Zeichen)', (bool)preg_match('/^[A-Za-z0-9]{8}$/', $nid), $nid . ' ' . $ne);
same('Schnipsel: erster Abruf, noch 1 übrig', 1, smNoteFetch($nid, $auth)['left'] ?? null);
same('Schnipsel: zweiter Abruf, danach weg', 0, smNoteFetch($nid, $auth)['left'] ?? null);
same('Schnipsel: ist gelöscht', null, smNoteFetch($nid, $auth));
same('Schnipsel: Version für die Abholseite', 2, (smNoteExists(smNoteCreate(77, '{"v":2,"iv":"AAAA","ct":"BBBB","salt":"CCCC"}', 24, 1, true, '', $auth)[0])['v'] ?? 0));
check('Kurzlink auf Schnipsel: verständliche Meldung', smShortCreate(77, smOrigin() . '?n=Ab3xK9pQ')[1] !== '' && strpos(smShortCreate(77, smOrigin() . '?n=Ab3xK9pQ')[1], 'Schnipsel') !== false);
[$pid] = smNoteCreate(77, '{"v":2,"iv":"AAAA","ct":"BBBB","salt":"CCCC"}', 24, 1, true, '', $auth);
same('Schnipsel mit Passwort: falscher Prüfwert verbraucht nichts', 'pass', smNoteFetch($pid, str_repeat('00', 32)));
check('Schnipsel mit Passwort: richtiger Prüfwert', is_array(smNoteFetch($pid, $auth)));

/* ---------- 3.4: Bangs ---------- */
same('Bang-Sprache: .de ist Deutsch', 'de', smBangLang(['d' => 'www.heise.de', 'u' => 'https://www.heise.de/suche/?q={q}', 'n' => 'heise']));
same('Bang-Sprache: de.wikipedia ist Deutsch', 'de', smBangLang(['d' => 'de.wikipedia.org', 'u' => 'https://de.wikipedia.org/w/index.php?search={q}', 'n' => 'Wikipedia']));
same('Bang-Sprache: .com ist Englisch', 'en', smBangLang(['d' => 'github.com', 'u' => 'https://github.com/search?q={q}', 'n' => 'GitHub']));
same('Bang-Sprache: .fr ist andere', 'xx', smBangLang(['d' => 'www.leboncoin.fr', 'u' => 'https://www.leboncoin.fr/recherche?text={q}', 'n' => 'leboncoin']));
same('Bang-Sprache: fr.wikipedia ist andere', 'xx', smBangLang(['d' => 'fr.wikipedia.org', 'u' => 'https://fr.wikipedia.org/w/index.php?search={q}', 'n' => 'Wikipedia FR']));
same('Bang-Sprache: uk.example.com ist Englisch', 'en', smBangLang(['d' => 'uk.farnell.com', 'u' => 'https://uk.farnell.com/search?st={q}', 'n' => 'Farnell']));
same('Bangs: nur https', '', smCleanBangUrl('http://example.org/?q={q}'));
same('Bangs: Zahlen-Kürzel bleiben beim Löschen erhalten', ['1337x'], smCleanBangOff(array_keys(array_flip(['1337x']))));
same('Bangs: rein numerisches Kürzel', ['1337'], smCleanBangOff(array_keys(array_flip(['1337']))));
$bl0 = ['own' => [['t' => 'meins', 'n' => 'Meins', 'u' => 'https://example.org/?q={q}']], 'off' => ['alt']];
[$bl1] = smBangEdit($bl0, 'bang_bulkdel', ['ts' => ['meins', 'w']], function ($t) { return $t === 'w'; });
same('Bangs: mehrere auf einmal löschen', [[], ['alt', 'w']], [$bl1['own'], $bl1['off']]);
$bl2 = smBangUndoApply($bl1, smBangDiff($bl0, $bl1));
same('Bangs: Rückgängig stellt alles wieder her', [$bl0['own'], $bl0['off']], [$bl2['own'], $bl2['off']]);
same('Startpage-Einstellungslink wird zur Suche', 'https://www.startpage.com/sp/search?query={q}&prfe=abcdef0123456789abcd', smFallbackNormalize('https://www.startpage.com/do/mypage.pl?prfe=abcdef0123456789abcd'));

/* ---------- 2.0: Netz und Werkzeuge ---------- */
check('IPv6: privat, lokal und versteckte IPv4 sind nicht öffentlich', !smNetIpPublic('::1') && !smNetIpPublic('fd00::1') && !smNetIpPublic('fe80::1') && !smNetIpPublic('::ffff:192.168.1.1') && !smNetIpPublic('64:ff9b::a00:1') && !smNetIpPublic('2002:c0a8:0101::1'));
check('IPv6: öffentlich', smNetIpPublic('2606:4700:4700::1111') && smNetIpPublic('1.1.1.1'));
same('Adresse ergänzen', 'https://example.org/', smNetUrl('example.org'));
same('Adresse: Zugangsdaten werden abgelehnt', '', smNetUrl('https://user:pw@example.org/'));
same('Adresse zusammensetzen', 'https://example.org/a/c', smNetAbs('https://example.org/a/b', 'c'));
same('Werkzeug-Abkürzung !qr', ['qr', 'text'], smToolBang('qr'));
same('Werkzeug-Abkürzung !json', ['json', 'text'], smToolBang('json'));
same('Unbekannte Abkürzung', null, smToolBang('gibtsnicht'));
smModuleLib('header');   // Funktionen eines Werkzeugs liegen in app/modules/<id>/lib.php
$sec = smSecurityHeaders([['Strict-Transport-Security', 'max-age=31536000'], ['X-Content-Type-Options', 'nosniff']], 'https://example.org/');
same('Sicherheits-Kopfzeilen: HSTS gut', 'ok', $sec[0][1]);
same('Sicherheits-Kopfzeilen: CSP fehlt', 'bad', $sec[1][1]);
require_once dirname(__DIR__) . '/tools/js-strings.php';
$jsMiss = smJsMissing(SM_APP . '/assets');
check('Werkzeug-Apps: alle Texte haben eine englische Fassung', !$jsMiss, count($jsMiss) . ' fehlen, z. B. „' . implode('“, „', array_slice(array_keys($jsMiss), 0, 5)) . '“');

/* ---------- Bangs: große Liste, Schichten, Formatierung ---------- */
check('Bangs: Liste aus der Datei geladen', smBangSysCount() > 10000, (string)smBangSysCount());
same('Bang !w (Extra) geht zu Wikipedia', 'https://de.wikipedia.org/w/index.php?search=Berlin%20Mitte', smBangTarget('!w Berlin Mitte', null)['to'] ?? null);
same('Bang hinten', 'https://de.wikipedia.org/w/index.php?search=Berlin', smBangTarget('Berlin !w', null)['to'] ?? null);
same('Bang aus Kagi: Leerzeichen als +', 'https://caniuse.com/?search=css%20grid', smBangTarget('!caniuse css grid', null)['to'] ?? null);
same('Bang aus Kagi: ohne Suchbegriff zur Startseite', 'https://github.com/', smBangTarget('!gh', null)['to'] ?? null);
check('Bang aus Kagi mit Zweitkürzel', strpos(smBangTarget('!bom avatar', null)['to'] ?? '', 'boxofficemojo.com') !== false);
check('Bang mit Muster ($1, $2)', (smBangTarget('!rsr php hello world', null)['to'] ?? '') === 'https://reddit.com/r/php/search?q=hello+world&restrict_sr=on');
$int = smBangTarget('!4chan test', null);
check('Bang mit site: sucht hier', ($int['internal'] ?? false) && strpos($int['to'], 'site%3A4chan.org') !== false, json_encode($int));
check('Werkzeug geht der Kagi-Liste vor (!qr)', strpos(smBangTarget('!qr hallo', null)['to'] ?? '', 'tool=qr') !== false);
same('Unbekanntes Kürzel bleibt Suchtext', null, smBangTarget('!gibtsganzsichernicht x', null));
same('Kürzel mit Umlaut erlaubt', 'tåg', smCleanBangTrigger('!TÅG'));
same('Kürzel mit Schrägstrich abgelehnt', '', smCleanBangTrigger('/.j'));
$me = ['prefs' => ['bangs' => [['t' => 'qr', 'n' => 'Mein QR', 'u' => 'https://example.org/qr?d={q}']], 'bang_off' => ['yt']]];
same('Eigenes Bang geht dem Werkzeug vor', 'https://example.org/qr?d=hallo', smBangTarget('!qr hallo', $me)['to'] ?? null);
same('Gelöschtes Bang ist aus', null, smBangTarget('!yt katzen', $me));
$lower = function (string $t): bool { return smBangSys($t) !== null; };
[$l] = smBangEdit(['own' => [], 'off' => []], 'bang_save', ['orig' => 'gh', 't' => 'gh', 'n' => 'GH', 'u' => 'https://example.org/{q}'], $lower);
check('Bearbeitetes Mitgeliefertes ist „geändert“', !empty($l['own'][0]['e']));
[$l] = smBangEdit($l, 'bang_save', ['t' => 'neu', 'n' => 'Neu', 'u' => 'https://example.org/{q}'], $lower);
[$l] = smBangEdit($l, 'bang_del', ['t' => 'yt'], $lower);
[$l] = smBangEdit($l, 'bang_save', ['orig' => 'w', 't' => 'wiki2', 'n' => 'W', 'u' => 'https://example.org/{q}'], $lower);
check('Kürzel umbenannt: altes ausgeblendet', in_array('w', $l['off'], true) && in_array('yt', $l['off'], true));
[$l] = smBangEdit($l, 'bang_restore', [], $lower);
same('Grundzustand: nur selbst angelegte bleiben', ['neu', 'wiki2'], array_column($l['own'], 't'));
same('Grundzustand: nichts mehr gelöscht', [], $l['off']);
$r = smBangSearch('youtube', null, 'mine', '', 5);
check('Bang-Suche nach Name findet YouTube', in_array('yt', array_column($r['rows'], 't'), true));
check('Bang-Suche ohne Begriff zeigt die Extras', count(smBangSearch('', null)['rows']) >= 20);
smQ("INSERT OR REPLACE INTO bang_check (d, checked, fails) VALUES ('www.youtube.com', 1, 5), ('www.google.com', 1, 1)");
$dead = array_column(smBangSearch('', null, 'mine', 'dead', 300)['rows'], 't');
check('Nicht erreichbar: nur wirklich ausgefallene', in_array('yt', $dead, true) && !in_array('g', $dead, true) && !in_array('a', $dead, true), implode(',', $dead));
smQ("DELETE FROM bang_check");
same('Nicht erreichbar: leer, wenn alles antwortet', [], smBangSearch('', null, 'mine', 'dead', 300)['rows']);

/* ---------- Brave: aktiv, Limit, Gäste ---------- */
same('Ohne Key ist Brave nicht aktiv', [], smProvOrder());
smProvSet('brave', 'key', 'BSAtest');
same('Mit Key ist Brave aktiv', ['brave'], smProvOrder());
same('Gäste dürfen Brave nie nutzen', 'denied', smProvBlock('brave', 'web', 0));
same('Konto ohne Kontingent darf Brave nutzen', '', smProvBlock('brave', 'web', 1));
smProvSet('brave', 'limit', '5');
smUsageAdd('brave', 'web', 1, 5);
same('Limit erreicht: Brave bremst sich selbst, bevor es Geld kostet', 'limit', smProvBlock('brave', 'web', 1));
$thrown = '';
try { smSearch('web', 'test', ['page' => 1], 1); } catch (SmSearchExhausted $e) { $thrown = 'exhausted'; }
same('Limit erreicht: Suche geht zur Ausweich-Suchmaschine (statt zu Brave)', 'exhausted', $thrown);
smProvSet('brave', 'limit', '950');
smProvSet('brave', 'key', '');
$thrown = '';
try { smSearch('web', 'test2', ['page' => 1], 1); } catch (SmSearchExhausted $e) { $thrown = $e->getMessage(); }
check('Ohne Key: Ausweich-Suchmaschine', strpos($thrown, 'kein Suchdienst eingerichtet') !== false, $thrown);

/* ---------- Suchdienste als Module: freischalten, Standard, Wahl des Kontos, Reiter ---------- */
check('Brave kommt als Modul aus app/providers/', isset(smProviders()['brave']) && is_callable(smProviders()['brave']['request']));
same('Ohne Eintrag ist Brave freigeschaltet (alte Installationen)', ['brave'], smProvEnabled());
same('Standard ist Brave', 'brave', smProvDefault());
same('Brave-Pläne werden angezeigt', ['brave', 'suggest', 'spell', 'answer'], array_keys(smPlansShown()));
smProvSet('brave', 'key', 'BSAtest');
$meT = ['id' => 1, 'is_admin' => 0, 'prefs' => []];
same('Konto sucht bei Brave', 'brave', smProvFor($meT));
same('Reiter wie Brave: alle vier', ['web', 'images', 'news', 'videos'], array_keys(smTabsFor($meT)));
smProvSetEnabled([]);
same('Alles abgeschaltet: kein Dienst', [], smProvEnabled());
same('Alles abgeschaltet: kein Standard', '', smProvDefault());
same('Alles abgeschaltet: Brave nicht aktiv, auch mit Key', [], smProvOrder());
same('Alles abgeschaltet: keine Pläne mehr angezeigt', [], smPlansShown());
same('Alles abgeschaltet: keine Zusatzdienste', false, smExAvailable('answer'));
same('Alles abgeschaltet: Reiter für die Ausweich-Suchmaschine', ['web', 'images', 'news', 'videos'], array_keys(smTabsFor($meT)));
$thrown = '';
try { smSearch('web', 'test3', smPrefs($meT), 1); } catch (SmSearchExhausted $e) { $thrown = 'exhausted'; }
same('Alles abgeschaltet: Suche geht zur Ausweich-Suchmaschine', 'exhausted', $thrown);
same('Unbekannter Dienst wird beim Freischalten ignoriert', [], (function () { smProvSetEnabled(['gibtsnicht']); return smProvEnabled(); })());
smProvSetEnabled(['brave']);
same('Wieder freigeschaltet: Brave ist Standard', 'brave', smProvDefault());
same('Eigene Wahl eines unbekannten Dienstes zählt nicht', 'brave', smProvFor(['id' => 1, 'is_admin' => 0, 'prefs' => ['provider' => 'gibtsnicht']]));
same('Gäste haben keinen Suchdienst', '', smProvFor(null));
same('Zählername: Suche und Zusatzdienst', ['brave', 'x_answer'], [smPlanCol('brave'), smPlanCol('answer')]);
smProvSet('brave', 'key', '');

/* ---------- DataForSEO (Google über die SERP API) ---------- */
putenv('SM_DFS_NORESOLVE=1');   // keine echten Anfragen an Google beim Testen
check('DataForSEO kommt als Modul', isset(smProviders()['dataforseo']) && smProviders()['dataforseo']['kinds'] === ['web', 'images', 'news', 'videos']);
same('Zugang als login:passwort wird zu Basic Auth', 'Authorization: Basic ' . base64_encode('ich:geheim'), smDfsAuth('ich:geheim'));
same('Zugang schon in Base64 bleibt, wie er ist', 'Authorization: Basic ' . base64_encode('ich:geheim'), smDfsAuth(base64_encode('ich:geheim')));
same('Land → location_code (Deutschland, Schweiz, USA)', [2276, 2756, 2840], [smDfsLocation('DE', 'de'), smDfsLocation('CH', 'de'), smDfsLocation('US', 'en')]);
same('Alle Länder: die Sprache entscheidet', [2276, 2840, 2250], [smDfsLocation('ALL', 'de'), smDfsLocation('ALL', 'en'), smDfsLocation('ALL', 'fr')]);
same('Sprachen, die DataForSEO anders schreibt', ['ja', 'no', 'pt-BR', 'zh-CN', 'en', 'de'], [smDfsLang('jp'), smDfsLang('nb'), smDfsLang('pt-br'), smDfsLang('zh-hans'), smDfsLang('en-gb'), smDfsLang('de')]);
$dp = smSearchParams('web', 'klimawandel', ['page' => 2, 'country' => 'DE', 'search_lang' => 'de', 'safesearch' => 'strict', 'freshness' => 'pw']);
$dr = smDfsRequest($dp, 'ich:geheim');
$db = json_decode($dr['body'], true)[0];
same('Web: Live-Endpunkt per POST', ['POST', true], [$dr['method'], $dr['url'] === 'https://api.dataforseo.com/v3/serp/google/organic/live/advanced']);
same('Web: Seite 2, SafeSearch streng, letzte Woche', 'start=10&safe=active&tbs=qdr:w', $db['search_param']);
same('Web: Region und Sprache', [2276, 'de', 'klimawandel'], [$db['location_code'], $db['language_code'], $db['keyword']]);
$db = json_decode(smDfsRequest(smSearchParams('web', 'x', ['from' => '2026-01-05', 'to' => '2026-02-01', 'exact' => 1, 'safesearch' => 'moderate']), 'a:b')['body'], true)[0];
same('Web: eigener Zeitraum und Wortgenau', 'tbs=cdr:1,cd_min:1/5/2026,cd_max:2/1/2026,li:1', $db['search_param']);
$db = json_decode(smDfsRequest(smSearchParams('images', 'katze', ['safesearch' => 'off']), 'a:b')['body'], true)[0];
same('Bilder: 100 auf einmal, SafeSearch aus', [100, 'safe=off'], [$db['depth'], $db['search_param']]);
$dr = smDfsRequest(smSearchParams('videos', 'katzen', ['page' => 2]), 'a:b');
same('Videos über YouTube, Seite 2 = zwei Blöcke', [true, 40], [strpos($dr['url'], 'serp/youtube/organic/live/advanced') !== false, json_decode($dr['body'], true)[0]['block_depth']]);
$dres = function (array $items, float $cost = 0.002) { return ['status_code' => 20000, 'tasks' => [['status_code' => 20000, 'cost' => $cost, 'result' => [['items' => $items, 'spell' => null]]]]]; };
$dw = smDfsNormalize(smSearchParams('web', 'klima', []), $dres([
    ['type' => 'organic', 'title' => 'Klima <b>WWF</b>', 'url' => 'https://www.wwf.de/klima', 'description' => 'Text', 'website_name' => 'WWF', 'breadcrumb' => 'https://www.wwf.de › klima'],
    ['type' => 'organic', 'title' => 'Umleitung', 'url' => 'https://google.com/goto?url=CAES123', 'description' => '', 'breadcrumb' => 'https://www.zeit.de › Thema'],
    ['type' => 'organic', 'title' => 'Böse', 'url' => 'javascript:alert(1)'],
    ['type' => 'related_searches', 'items' => ['klima fakten', 'klima folgen']],
    ['type' => 'top_stories', 'items' => [['title' => 'News', 'url' => 'https://www.tagesschau.de/a', 'source' => 'tagesschau', 'image_url' => 'https://api.dataforseo.com/cdn/i/abc:0', 'date' => 'vor 1 Std.']]],
]));
same('Web: Treffer, Titel ohne HTML, böse Adressen fallen weg', [2, 'Klima WWF', 'wwf.de'], [count($dw['results']), $dw['results'][0]['title'], $dw['results'][0]['host']]);
same('Web: Google-Umleitung bleibt Link, Host und Anzeige aus der Brotkrume', ['https://google.com/goto?url=CAES123', 'zeit.de', 'https://www.zeit.de › Thema', ''], [$dw['results'][1]['url'], $dw['results'][1]['host'], $dw['results'][1]['shown'], $dw['results'][0]['shown']]);
same('Web: ähnliche Suchen und Schlagzeilen', [['klima fakten', 'klima folgen'], 'tagesschau.de', 'tagesschau'], [$dw['related'], $dw['news'][0]['host'], $dw['news'][0]['source']]);
check('Web: Vorschaubild der Schlagzeile über den eigenen Bild-Proxy', strpos($dw['news'][0]['thumb'], 'a=img') !== false && strpos($dw['news'][0]['thumb'], 'dataforseo') !== false);
same('Echter Preis der Anfrage wird gezählt', 0.002, round(smPlanRealUsd('dataforseo'), 4));
$dw = smDfsNormalize(smSearchParams('web', 'zahnarzt', []), $dres([['type' => 'local_pack', 'title' => 'Torhaus Zahnärzte', 'description' => '· Zahnarzt Robert-Koch-Platz 11 · Geöffnet · Schließt um 20:00',
    'rating' => ['value' => 4.9, 'votes_count' => 231], 'phone' => '+49 30 123456'], ['type' => 'local_pack', 'title' => 'Böse', 'phone' => '<script>'], ['type' => 'local_pack', 'title' => 'Anzeige', 'is_paid' => true],
    ['type' => 'paid', 'title' => 'Werbung', 'url' => 'https://ads.example/'], ['type' => 'shopping', 'items' => []]]));
same('Keine Werbung: Anzeigen und bezahlte Orte fallen weg', [2, 0], [count($dw['places']), count($dw['results'])]);
same('Orte: Name, Adresse, Öffnungszeiten, Bewertung, Telefon', ['Torhaus Zahnärzte', 'Zahnarzt Robert-Koch-Platz 11', 'Geöffnet · Schließt um 20:00', 4.9, 231, '+49 30 123456', ''],
    [$dw['places'][0]['title'], $dw['places'][0]['info'], $dw['places'][0]['hours'], $dw['places'][0]['rating'], $dw['places'][0]['votes'], $dw['places'][0]['phone'], $dw['places'][1]['phone']]);
same('Orte stehen in der Reihenfolge', [['places']], $dw['order']);
same('Wartegrenze: DataForSEO ab Werk 6 Sekunden, Brave 15', [6, 15], [smProvTimeout('dataforseo'), smProvTimeout('brave')]);
smProvSet('dataforseo', 'wait', '12');
same('Wartegrenze aus der Verwaltung', 12, smProvTimeout('dataforseo'));
// Platz für die Datenbank neben dem Webordner
foreach ([['/var/www/vhosts/example.org/httpdocs', '/suche', '/var/www/vhosts/example.org'], ['/var/www/html', '', '/var/www'], ['/home/u/public_html/sub', '', '/home/u'],
          ['/srv/seite', '/x', '/srv'], ['/www', '', '']] as [$doc, $sub, $want]) same('Tresor: Platz über ' . $doc, $want, smVaultPlace($doc, $doc . $sub));
same('Tresor: außerhalb des Webordners (Alias) nichts anlegen', '', smVaultPlace('/srv/http', '/opt/suche'));
// Offene Verbindung zum Suchdienst: ab PHP 8.5, darunter unverändert ohne
same('Verbindung behalten: nur, wenn PHP es kann', function_exists('curl_share_init_persistent'), smCurlShare() !== null);
smProvSet('dataforseo', 'wait', '');
$di = smDfsNormalize(smSearchParams('images', 'katze', []), $dres([
    ['type' => 'images_search', 'title' => 'Katze', 'url' => 'https://www.vier-pfoten.de/katze', 'source_url' => 'https://media.4-paws.org/k.jpg', 'encoded_url' => 'https://encrypted-tbn0.gstatic.com/images?q=1'],
    ['type' => 'images_search', 'title' => 'Fremd', 'url' => 'https://x.example/', 'encoded_url' => 'https://evil.example/t.jpg'],
    ['type' => 'carousel', 'items' => []],
]));
same('Bilder: nur mit Vorschau von Google, Host der Seite', [1, 'vier-pfoten.de', 'https://media.4-paws.org/k.jpg'], [count($di['results']), $di['results'][0]['host'], $di['results'][0]['src']]);
$dn = smDfsNormalize(smSearchParams('news', 'x', []), $dres([['type' => 'news_search', 'title' => 'A', 'url' => 'https://www.spiegel.de/a', 'snippet' => 'S', 'time_published' => 'vor 2 Stunden', 'timestamp' => '2026-12-01 15:07:31 +00:00']]));
same('News: Quelle, Alter, Zeit', ['spiegel.de', 'vor 2 Stunden', true], [$dn['results'][0]['host'], $dn['results'][0]['age'], $dn['results'][0]['ts'] > 0]);
$dv = smDfsNormalize(smSearchParams('videos', 'x', []), $dres([['type' => 'youtube_video', 'title' => 'V', 'url' => 'https://www.youtube.com/watch?v=6B6z9Ue8ifo&pp=abc', 'video_id' => '6B6z9Ue8ifo',
    'thumbnail_url' => 'https://i.ytimg.com/vi/6B6z9Ue8ifo/hq720.jpg', 'channel_name' => 'Kanal', 'views_count' => 270591, 'duration_time' => '18:12', 'publication_date' => 'vor 9 Tagen']]));
same('Videos: saubere Adresse, Kanal, Länge, Aufrufe', ['https://www.youtube.com/watch?v=6B6z9Ue8ifo', 'Kanal', '18:12', 270591], [$dv['results'][0]['url'], $dv['results'][0]['creator'], $dv['results'][0]['duration'], $dv['results'][0]['views']]);
same('Alter aus Text: vor 9 Monaten, vor einer Stunde, 3 days ago, Unsinn', [true, true, true, 0], [abs(smDfsAgo('vor 9 Monaten') - (time() - 9 * 2629800)) < 5, abs(smDfsAgo('Gestreamt vor einer Stunde') - (time() - 3600)) < 5, abs(smDfsAgo('3 days ago') - (time() - 259200)) < 5, smDfsAgo('gestern')]);
$fc = smFreshCut(['results' => [['ts' => time() - 3600], ['ts' => time() - 40 * 86400], ['ts' => 0]]], ['fresh' => 'pw', 'from' => '', 'to' => ''], ['fresh' => '', 'from' => '', 'to' => '']);
same('Zeitraum nachträglich: Woche behält neu und ohne Datum', 2, count($fc['results']));
$derr = '';
try { smDfsNormalize(smSearchParams('web', 'x', []), ['tasks' => [['status_code' => 40501, 'status_message' => 'Invalid Field']]]); } catch (SmSearchError $e) { $derr = $e->getMessage(); }
check('Fehler der Aufgabe wird zur Meldung', strpos($derr, 'Invalid Field') !== false);
$derr = '';
try { smDfsNormalize(smSearchParams('web', 'x', []), ['tasks' => [['status_code' => 40200, 'status_message' => 'Payment Required']]]); } catch (SmSearchError $e) { $derr = $e->getMessage(); }
check('Guthaben leer: klare Meldung', strpos($derr, 'aufgebraucht') !== false || strpos($derr, 'used up') !== false);
same('Google-Umleitung erkannt', [true, true, false], [smDfsIsGoto('https://google.com/goto?url=x'), smDfsIsGoto('https://www.google.de/goto?url=x'), smDfsIsGoto('https://evil.example/google.com/goto?url=x')]);
$g1 = 'https://google.com/goto?url=CAESfertig';
$g2 = 'https://google.com/goto?url=CAESwartet';
smCacheSet('dfsgoto|' . $g1, ['to' => 'https://www.zeit.de/thema/klima'], 3600);
$dl = smDfsLinks(['results' => [
    ['url' => $g1, 'host' => '', 'shown' => ''],
    ['url' => $g2, 'host' => 'spiegel.de', 'shown' => 'https://www.spiegel.de › wissen', 'links' => [['title' => 'Unterseite', 'url' => 'https://google.com/goto?url=CAESunter']]],
    ['url' => 'https://www.wwf.de/', 'host' => 'wwf.de'],
]]);
same('Umleitung: schon aufgelöst wird zum Ziel, Host dazu', ['https://www.zeit.de/thema/klima', 'zeit.de'], [$dl['results'][0]['url'], $dl['results'][0]['host']]);
same('Umleitung: noch offen läuft über ?a=go, echte Adressen bleiben', [smUrl(['a' => 'go', 'p' => 'dataforseo', 'u' => $g2]), 'https://www.wwf.de/'], [$dl['results'][1]['url'], $dl['results'][2]['url']]);
same('Startseite der Domain gemerkt, auch für Unterseiten', ['https://www.spiegel.de/', 'https://www.spiegel.de/'], [smCacheGet('dfsgoto|' . $g2)['home'] ?? '', smCacheGet('dfsgoto|https://google.com/goto?url=CAESunter')['home'] ?? '']);
same('Klick: aufgelöst → Ziel, sonst Startseite, sonst Google; Hintergrund nur echtes Ziel', ['https://www.zeit.de/thema/klima', 'https://www.spiegel.de/', 'https://google.com/goto?url=CAESunbekannt', '', ''],
    [smDfsGo($g1, false), smDfsGo($g2, false), smDfsGo('https://google.com/goto?url=CAESunbekannt', false), smDfsGo($g2, true), smDfsGo('https://evil.example/', false)]);
same('Startseite aus Brotkrume oder Host', ['http://klima.bayern.de/', 'https://zeit.de/', ''], [smDfsHome(['shown' => 'http://klima.bayern.de › wissen']), smDfsHome(['host' => 'zeit.de', 'shown' => 'Zeit Online']), smDfsHome(['host' => ''])]);
same('Andere Dienste (Brave) werden nicht angefasst', ['x' => ['url' => $g2]], smProvLinks('brave', ['x' => ['url' => $g2]]));
same('Host aus der Brotkrume', ['zeit.de', 'klimainformationssystem.bayern.de', ''], [smDfsCrumbHost('https://www.zeit.de › ... › Umwelt'), smDfsCrumbHost('http://klimainformationssystem.bayern.de › klimawissen'), smDfsCrumbHost('Kein Host')]);
same('Fremde Vorschaubilder nur von bekannten Bildservern', ['', 'https://imgs.search.brave.com/x'], [smImgExt('https://evil.example/a.jpg'), smImgExt('https://imgs.search.brave.com/x')]);
check('YouTube-Vorschau über den Bild-Proxy', strpos(smImgExt('https://i.ytimg.com/vi/x/hq.jpg'), 'a=img') !== false);
same('Video einbetten: YouTube ohne Cookies, Vimeo, Shorts, sonst nichts', [
    'https://www.youtube-nocookie.com/embed/6B6z9Ue8ifo?autoplay=1&rel=0', 'https://www.youtube-nocookie.com/embed/6B6z9Ue8ifo?autoplay=1&rel=0',
    'https://www.youtube-nocookie.com/embed/6B6z9Ue8ifo?autoplay=1&rel=0', 'https://player.vimeo.com/video/123456?dnt=1&autoplay=1', '', ''],
    [smVideoEmbed('https://www.youtube.com/watch?v=6B6z9Ue8ifo'), smVideoEmbed('https://youtu.be/6B6z9Ue8ifo'), smVideoEmbed('https://m.youtube.com/shorts/6B6z9Ue8ifo'),
     smVideoEmbed('https://vimeo.com/123456'), smVideoEmbed('https://www.youtube.com/watch?v=<script>'), smVideoEmbed('https://example.org/video')]);
$dr = smDfsRequest(smSearchParams('web', 'klima', ['engine' => 'yahoo', 'page' => 3, 'safesearch' => 'strict']), 'a:b');
same('Yahoo: eigener Endpunkt, Blättern ab Treffer 21, keine Google-Filter', [true, 'b=21'], [strpos($dr['url'], 'serp/yahoo/organic/live/advanced') !== false, json_decode($dr['body'], true)[0]['search_param']]);
$dr = smDfsRequest(smSearchParams('web', 'klima', ['engine' => 'bing']), 'a:b');
same('Bing: eigener Endpunkt, Seite 1 ohne Zusatz', [true, false], [strpos($dr['url'], 'serp/bing/organic/live/advanced') !== false, isset(json_decode($dr['body'], true)[0]['search_param'])]);
same('Unbekannte Suchmaschine: Google', true, strpos(smDfsRequest(smSearchParams('web', 'x', ['engine' => 'evil/../x']), 'a:b')['url'], 'serp/google/organic') !== false);
same('Suchmaschine zählt nur bei „Alle“', ['', 'yahoo'], [smSearchParams('images', 'x', ['engine' => 'yahoo'])['engine'], smSearchParams('web', 'x', ['engine' => 'yahoo'])['engine']]);
// Vorschläge: Jeder Dienst bringt seine eigenen mit, DataForSEO nutzt den Zugang der Suche und ist ab Werk aus
smProvSetEnabled(['brave', 'dataforseo']);
smProvSet('dataforseo', 'key', 'ich:geheim');
$dme = ['id' => 1, 'is_admin' => 0, 'prefs' => ['provider' => 'dataforseo']];
same('DataForSEO-Konto: Vorschläge ab Werk aus', '', smExId('suggest', $dme));
same('Zusatzdienst nutzt den Zugang der Suche', 'ich:geheim', smExKey('dfs_suggest'));
smExSet('dfs_suggest', 'on', '1');
same('Eingeschaltet: Vorschläge von DataForSEO', 'dfs_suggest', smExId('suggest', $dme));
same('Suchmaschine: ab Werk Google, eigene Wahl zählt, Unsinn nicht', ['google', 'yahoo', 'google'], [smProvEngineFor($dme), smProvEngineFor(['prefs' => ['engine' => 'yahoo', 'provider' => 'dataforseo']] + $dme), smProvEngineFor(['prefs' => ['engine' => 'altavista', 'provider' => 'dataforseo']] + $dme)]);
smProvSet('dataforseo', 'engine', 'bing');
same('Standard aus der Verwaltung', 'bing', smProvEngineFor($dme));
smProvSet('dataforseo', 'engine', '');
same('Quellen zum Umschalten: Brave und jede Suchmaschine von DataForSEO', ['brave', 'dataforseo.google', 'dataforseo.yahoo', 'dataforseo.bing'], array_keys(smSrcChoices($dme)));
same('Aktuelle Quelle', 'dataforseo.google', smSrcOf($dme));
same('Umschalten für diese Suche: Yahoo', ['dataforseo', 'yahoo'], [smProvFor(smSrcApply($dme, 'dataforseo.yahoo')), smProvEngineFor(smSrcApply($dme, 'dataforseo.yahoo'))]);
same('Umschalten auf Brave', ['brave', ''], [smProvFor(smSrcApply($dme, 'brave')), smProvEngineFor(smSrcApply($dme, 'brave'))]);
same('Nicht freigeschaltetes lässt sich nicht erzwingen', 'dataforseo', smProvFor(smSrcApply($dme, 'gibtsnicht.google')));
same('Gäste können nicht umschalten', [], smSrcChoices(null));
same('Brave kennt keine Wahl der Suchmaschine', '', smProvEngineFor(['id' => 1, 'is_admin' => 0, 'prefs' => ['provider' => 'brave']]));
same('Brave-Konto bekommt nicht die von DataForSEO', '', smExId('suggest', ['id' => 1, 'is_admin' => 0, 'prefs' => ['provider' => 'brave']]));
same('Pläne von DataForSEO werden angezeigt', ['dataforseo', 'dfs_suggest'], array_values(array_filter(array_keys(smPlansShown()), function ($k) { return smPlans()[$k]['provider'] === 'dataforseo'; })));
same('Vorschläge auslesen', ['klimawandel', 'klimawandel folgen'], smDfsExParse('dfs_suggest', $dres([['type' => 'autocomplete', 'suggestion' => 'klimawandel'], ['type' => 'autocomplete', 'suggestion' => 'klimawandel folgen']])));
$dx = json_decode(smDfsExRequest('dfs_suggest', 'klimaw', 'a:b', ['country' => 'AT', 'search_lang' => 'de'])['body'], true)[0];
same('Vorschläge: Region und Sprache', [2040, 'de', 'klimaw'], [$dx['location_code'], $dx['language_code'], $dx['keyword']]);
smExSet('dfs_suggest', 'on', '');
smProvSet('dataforseo', 'key', '');
smProvSetEnabled(['brave']);
putenv('SM_DFS_NORESOLVE');

/* ---------- Perplexity (Search API) ---------- */
check('Perplexity kommt als Modul, nur Web', isset(smProviders()['perplexity']) && smProvKinds('perplexity') === ['web']);
$pb = function (string $q, array $o = []) { return json_decode(smPplxRequest(smSearchParams('web', $q, $o), 'pplx-x')['body'], true); };
$pr = smPplxRequest(smSearchParams('web', 'klima', ['country' => 'DE', 'search_lang' => 'de']), 'pplx-x');
same('Perplexity: POST mit Key im Kopf', ['https://api.perplexity.ai/search', 'POST', true], [$pr['url'], $pr['method'], in_array('Authorization: Bearer pplx-x', $pr['headers'], true)]);
same('Perplexity: schnell ab Werk, Region dabei, Sprache nicht hart gefiltert', ['klima', 'fast', 'DE', false], [$pb('klima', ['country' => 'DE'])['query'], $pb('klima')['search_type'], $pb('klima', ['country' => 'DE'])['country'], isset($pb('klima', ['search_lang' => 'de'])['search_language_filter'])]);
same('Perplexity: gründlich, alle Regionen, Sprache gewählt', ['web', false, ['pt'], ['ja']], [$pb('x', ['engine' => 'deep'])['search_type'], isset($pb('x', ['country' => 'ALL'])['country']), $pb('x', ['lr' => 'pt-br'])['search_language_filter'], $pb('x', ['lr' => 'jp'])['search_language_filter']]);
same('Perplexity: Zeitraum', ['week', '01/05/2026', '02/01/2026', false], [$pb('x', ['freshness' => 'pw'])['search_recency_filter'], $pb('x', ['from' => '2026-01-05', 'to' => '2026-02-01'])['search_after_date_filter'],
    $pb('x', ['from' => '2026-01-05', 'to' => '2026-02-01'])['search_before_date_filter'], isset($pb('x', ['from' => '2026-01-05', 'freshness' => 'pw'])['search_recency_filter'])]);
same('Perplexity: site: wird zur Domainliste', [['klima', ['zeit.de', 'spiegel.de']], ['klima', ['-pinterest.de']], ['a filetype:pdf', ['x.de']], ['klima', []], ['wwf.de', ['wwf.de']], ['x', ['.de']], ['mysite:a.de OR b', []]],
    array_map('smPplxSites', ['klima (site:zeit.de OR site:spiegel.de)', 'klima -site:pinterest.de', 'a site:https://x.de/pfad filetype:pdf', 'klima', 'site:wwf.de', 'x site:de', 'mysite:a.de OR b']));
smProvSet('perplexity', 'credit', '');
$pd1 = smPplxNormalize(smSearchParams('web', 'x', []), ['id' => '1', 'results' => [
    ['title' => 'Klima & <b>Co</b>', 'url' => 'https://www.wwf.de/a', 'snippet' => "## Titel\n**Fett** und [Link](https://x.example/) | --- | Ende", 'date' => '2026-12-01'],
    ['title' => 'Doppelt', 'url' => 'https://www.wwf.de/a', 'snippet' => ''], ['title' => 'Böse', 'url' => 'javascript:alert(1)', 'snippet' => ''],
    ['title' => '', 'url' => 'https://zeit.de/b', 'snippet' => str_repeat('Wort ', 200), 'date' => null, 'last_updated' => null]]]);
same('Perplexity: Treffer ohne Doppelte und böse Adressen', [2, 'Klima & Co', 'wwf.de', 'https://zeit.de/b', 0], [count($pd1['results']), $pd1['results'][0]['title'], $pd1['results'][0]['host'], $pd1['results'][1]['title'], $pd1['results'][1]['ts']]);
same('Perplexity: Auszug ohne Markdown, gekürzt', ['Titel Fett und Link Ende', true], [$pd1['results'][0]['desc'], mb_strlen($pd1['results'][1]['desc']) <= 302]);
same('Perplexity: Titel ohne Brotkrume', ['Klimawandel: News', 'www.x.de · a', 'Normal · Titel'], [smPplxTitle('www.zeit.de · thema · klimawandelKlimawandel: News', 'https://www.zeit.de/thema/klimawandel'), smPplxTitle('www.x.de · a', 'https://www.x.de/b'), smPplxTitle('Normal · Titel', 'https://x.de/')]);
same('Perplexity: Auszug wiederholt den Titel nicht', 'Erster Satz. … Zweiter Satz.', smPplxText("Klimafolgen in Deutschland | Umweltbundesamt\n...\n# Klimafolgen in Deutschland\n...\nErster Satz.\n...\n…\nZweiter Satz.\n...", 'Klimafolgen in Deutschland'));
same('Perplexity: letzter Besuch zählt nicht als Datum', 0, smPplxNormalize(smSearchParams('web', 'x', []), ['results' => [['title' => 'a', 'url' => 'https://a.de/', 'snippet' => '', 'last_updated' => '2026-12-20']]])['results'][0]['ts']);
same('Perplexity: Kosten gezählt, kein Guthaben ohne Eintrag', [0.002, null], [round(smPlanRealUsd('perplexity'), 4), smPplxBalance()]);
$_POST = ['pplx_engine' => 'deep', 'pplx_credit' => '9,50 $'];
same('Perplexity: Guthaben und Standard gespeichert', ['', 'deep', 9.5], [smPplxAdminSave(), smProvEngineFor(null, 'perplexity'), smPplxBalance()['balance']]);
$pe = smPplxNormalize(smSearchParams('web', 'x', ['engine' => 'deep', 'page' => 2]), ['results' => [['title' => 'a', 'url' => 'https://a.de/', 'snippet' => '']]]);
same('Perplexity: Suche vom Guthaben abgezogen, Seite 2 gibt es nicht', [9.495, 0.005, []], [smPplxBalance()['balance'], smPplxBalance()['today'], $pe['results']]);
$_POST = ['pplx_credit' => 'viel'];
check('Perplexity: Unsinn beim Guthaben wird abgelehnt', smPplxAdminSave() !== '' && smPplxBalance()['balance'] === 9.495);
$_POST = [];
$derr = '';
try { smPplxNormalize(smSearchParams('web', 'x', []), ['error' => 'x']); } catch (SmSearchError $e) { $derr = $e->getMessage(); }
check('Perplexity: unverständliche Antwort wird zur Meldung', $derr !== '');
smProvSet('perplexity', 'engine', '');
smProvSet('perplexity', 'credit', '');
smProvSetEnabled(['brave', 'perplexity']);
$pme = ['id' => 1, 'is_admin' => 0, 'prefs' => ['provider' => 'perplexity', 'engine' => 'deep']];
same('Perplexity allein eingerichtet: nur „Alle“', ['web'], array_keys(smTabsFor($pme)));
smProvSet('brave', 'key', 'BSAtest');
same('Perplexity mit Brave: alle Reiter bleiben', ['web', 'images', 'news', 'videos'], array_keys(smTabsFor($pme)));
same('Bilder holt Brave, „Alle“ bleibt bei Perplexity', ['brave', '', 'perplexity', 'deep'], [smProvFor(smProvForKind($pme, 'images')), smProvEngineFor(smProvForKind($pme, 'images')), smProvFor(smProvForKind($pme, 'web')), smProvEngineFor(smProvForKind($pme, 'web'))]);
same('Brave-Konto und Gäste: unverändert', ['brave', null], [smProvFor(smProvForKind(['prefs' => ['provider' => 'brave']] + $pme, 'images')), smProvForKind(null, 'images')]);
same('Quellen: Brave und beide Stufen von Perplexity', ['brave', 'perplexity.fast', 'perplexity.deep'], array_keys(smSrcChoices($pme)));
smProvSet('brave', 'key', '');
smProvSetEnabled(['brave']);

/* ---------- Videos und Musik hier abspielen (?a=watch) ---------- */
$wp = function (string $u) { $w = smWatchParse($u); return $w ? [$w['svc'], $w['id'], $w['list'], $w['embed']] : null; };
same('YouTube: Video aus Playlist, startet dort und spielt die Liste weiter', ['youtube', 'iXupmtWXNsY', 'PLS5trNoLrShc', 'https://www.youtube-nocookie.com/embed/iXupmtWXNsY?autoplay=1&rel=0&playsinline=1&enablejsapi=1&list=PLS5trNoLrShc'],
    $wp('https://www.youtube.com/watch?v=iXupmtWXNsY&list=PLS5trNoLrShc&index=2'));
same('YouTube: nur Playlist', ['youtube', '', 'PLS5trNoLrShc', 'https://www.youtube-nocookie.com/embed/videoseries?autoplay=1&rel=0&playsinline=1&enablejsapi=1&list=PLS5trNoLrShc'],
    $wp('https://www.youtube.com/playlist?list=PLS5trNoLrShc'));
same('YouTube Music mit Mix', ['ytmusic', 'fcnDmrtj6Sk', 'RDCLAK5uy_ne5edDvuwxh-mYfP7Yn0psRzFOvDd_Igw'], array_slice($wp('https://music.youtube.com/watch?v=fcnDmrtj6Sk&list=RDCLAK5uy_ne5edDvuwxh-mYfP7Yn0psRzFOvDd_Igw') ?? [], 0, 3));
same('YouTube: Kurzlink mit Zeit, Shorts, Startzeit 1m30s', [90, 'abcdefghijk', 90],
    [smWatchParse('https://youtu.be/abcdefghijk?t=90')['start'], smWatchParse('https://m.youtube.com/shorts/abcdefghijk')['id'], smWatchParse('https://youtu.be/abcdefghijk?t=1m30s')['start']]);
same('YouTube Music: Seite beim Anbieter bleibt Music', 'https://music.youtube.com/watch?v=fcnDmrtj6Sk', smWatchParse('https://music.youtube.com/watch?v=fcnDmrtj6Sk')['page']);
same('Vimeo, Dailymotion, Spotify, SoundCloud, Arte, PeerTube', [
    'https://player.vimeo.com/video/76979871?dnt=1&autoplay=1', 'https://player.vimeo.com/video/123456?h=abcdef12&dnt=1&autoplay=1',
    'https://geo.dailymotion.com/player.html?video=x8j5d1k', 'https://geo.dailymotion.com/player.html?playlist=x6hynp',
    'https://open.spotify.com/embed/playlist/37i9dQZF1DXcBWIGoYBM5M', 'https://w.soundcloud.com/player/?url=https%3A%2F%2Fsoundcloud.com%2Fforss%2Fsets%2Fsoulhack&auto_play=true&visual=true&show_comments=false',
    'https://www.arte.tv/embeds/de/110342-000-A?autoplay=true', 'https://tube.example.org/videos/embed/9c9de5e8-0a1b-484a-b099-e80766180a6d?autoplay=1'],
    [smWatchParse('https://vimeo.com/76979871')['embed'], smWatchParse('https://vimeo.com/123456/abcdef12')['embed'],
     smWatchParse('https://www.dailymotion.com/video/x8j5d1k')['embed'], smWatchParse('https://www.dailymotion.com/playlist/x6hynp')['embed'],
     smWatchParse('https://open.spotify.com/intl-de/playlist/37i9dQZF1DXcBWIGoYBM5M?si=abc')['embed'], smWatchParse('https://soundcloud.com/forss/sets/soulhack')['embed'],
     smWatchParse('https://www.arte.tv/de/videos/110342-000-A/die-doku/')['embed'], smWatchParse('https://tube.example.org/w/9c9de5e8-0a1b-484a-b099-e80766180a6d')['embed']]);
check('Twitch: Kanal und Video mit eigener Seite als parent', strpos(smWatchParse('https://www.twitch.tv/somechannel')['embed'], 'channel=somechannel&parent=localhost') !== false
    && strpos(smWatchParse('https://www.twitch.tv/videos/123456789')['embed'], 'video=v123456789') !== false);
same('Kein Video: normale Seiten, YouTube ohne Video, Twitch-Menüs, Wikipedia, Unsinn', [null, null, null, null, null],
    [smWatchParse('https://www.chefkoch.de/rezepte/123/kuchen.html'), smWatchParse('https://www.youtube.com/feed/subscriptions'), smWatchParse('https://www.twitch.tv/directory'),
     smWatchParse('https://de.wikipedia.org/w/index.php'), smWatchParse('https://www.youtube.com/watch?v=<script>')]);
/* ---------- Eigene Playlists (Ordner beliebig tief) ---------- */
[$fA] = smPlFolderCreate(77, 0, '  Arbeit ');
[$fL] = smPlFolderCreate(77, $fA, 'Lieder');
[$fS] = smPlFolderCreate(77, $fA, 'Sitztanz');
same('Playlists: Ordner anlegen, Name sauber, Weg als Text', ['Arbeit', 'Arbeit / Lieder'], [smPlFolders(77)[$fA]['name'], smPlFolderLabel(smPlFolders(77), $fL)]);
same('Playlists: leerer Name und fremder Ordner gehen nicht', [0, 0, 0], [smPlFolderCreate(77, 0, ' <b></b> ')[0], smPlFolderCreate(77, 999999, 'x')[0], smPlListCreate(77, 999999, 'x')[0]]);
[$lS] = smPlListCreate(77, $fS, 'Sitztanz Arbeit');
same('Playlists: Link mit Titel hinzufügen, auch ohne https://', ['', '', 2],
    [smPlAdd(77, $lS, 'https://www.youtube.com/watch?v=6B6z9Ue8ifo', 'Erstes <b>Lied</b>', 'Kanal'), smPlAdd(77, $lS, 'youtu.be/abcdefghijk', 'Zweites'), count(smPlItems($lS))]);
same('Playlists: Titel ohne HTML', 'Erstes Lied', smPlItems($lS)[0]['title']);
check('Playlists: Link, den der Player nicht kann, wird abgelehnt', smPlAdd(77, $lS, 'https://www.chefkoch.de/rezepte/1/x.html', 'x') !== '' && count(smPlItems($lS)) === 2);
check('Playlists: fremdes Konto sieht und füllt die Playlist nicht', smPlList(78, $lS) === null && smPlAdd(78, $lS, 'https://youtu.be/abcdefghijk', 'x') !== '');
$it = smPlItems($lS);
smPlItemMove($lS, $it[1]['id'], -1);
same('Playlists: Titel nach oben schieben', ['Zweites', 'Erstes Lied'], array_column(smPlItems($lS), 'title'));
smPlItemMove($lS, $it[1]['id'], -1);
same('Playlists: ganz oben bleibt oben', 'Zweites', smPlItems($lS)[0]['title']);
same('Playlists: Ordner nicht in sich selbst oder einen Unterordner', [true, true, ''], [smPlFolderMove(77, $fA, $fL) !== '', smPlFolderMove(77, $fA, $fA) !== '', smPlFolderMove(77, $fS, $fL)]);
same('Playlists: Auswahl zeigt Ordnerweg, zuletzt benutzte vorgewählt', [['Arbeit / Lieder / Sitztanz › Sitztanz Arbeit'], $lS], [array_values(smPlPicker(77)['lists']), smPlPicker(77)['last']]);
check('Playlists: beim Verschieben fehlt der Ordner selbst und alles darunter', !isset(smPlFolderOptions(smPlFolders(77), $fL)[$fS]) && !isset(smPlFolderOptions(smPlFolders(77), $fL)[$fL]) && isset(smPlFolderOptions(smPlFolders(77), $fL)[$fA]));
$chain = $fS;
for ($d = 0; $d < 12; $d++) { [$nx] = smPlFolderCreate(77, $chain, 'Tief ' . $d); if (!$nx) break; $chain = $nx; }
same('Playlists: höchstens ' . SM_PL_DEPTH . ' Ebenen', SM_PL_DEPTH, count(smPlPath(smPlFolders(77), $chain)));
check('Playlists: Verschieben über die Tiefe hinaus geht nicht', smPlFolderMove(77, $fS, $chain) !== '' || isset(smPlSubtree(smPlFolders(77), $fS)[$chain]));
smPlFolderDelete(77, $fL);
same('Playlists: Ordner löschen, Inhalt rutscht eine Ebene höher', [$fA, $fA, 1], [smPlFolders(77)[$fS]['parent'], smPlFolders(77)[$fS]['parent'], count(smPlItems($lS)) > 0 ? 1 : 0]);
check('Playlists: Weg hält bei kaputtem Verweis an', smPlPath([5 => ['id' => 5, 'parent' => 6, 'name' => 'a'], 6 => ['id' => 6, 'parent' => 5, 'name' => 'b']], 5) !== []);
smPlDeleteUser(77);
same('Playlists: Konto weg, alles weg', [0, 0, 0], [count(smPlFolders(77)), count(smPlLists(77)), (int)smQ('SELECT COUNT(*) FROM pl_items WHERE list_id = ?', [$lS])->fetchColumn()]);

check('Spotify und SoundCloud-Titel: niedriger Player für Ton', smWatchParse('https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC')['audio'] && smWatchParse('https://soundcloud.com/forss/flickermood')['audio']);
same('Zeitangaben', [0, 75, 3723, 42], [smWatchTime('x'), smWatchTime('1m15s'), smWatchTime('1h2m3s'), smWatchTime('42')]);

/* ---------- Adresse im Suchfeld ---------- */
same('Adresse mit https: Lesemodus', ['https://www.chefkoch.de/rezepte/123/kuchen.html', true], smQueryUrl('https://www.chefkoch.de/rezepte/123/kuchen.html'));
same('Adresse ohne https, mit Pfad', ['https://chefkoch.de/rezepte/123', true], smQueryUrl('chefkoch.de/rezepte/123'));
same('Bloße Domain mit https: Seite öffnen', ['https://www.ostsee-zeitung.de', false], smQueryUrl('https://www.ostsee-zeitung.de'));
same('www-Domain ohne Pfad: Seite öffnen', ['https://www.spiegel.de', false], smQueryUrl('www.spiegel.de'));
same('„node.js“ bleibt eine Suche', null, smQueryUrl('node.js'));
same('Suche mit Leerzeichen bleibt eine Suche', null, smQueryUrl('chefkoch.de rezepte'));
same('Rechnung bleibt eine Suche', null, smQueryUrl('2.5/3'));
check('Lesezeichen „Lesen & Drucken“ zeigt auf den Lesemodus', strpos(rawurldecode(smReadBookmarklet()), '?a=read&u=') !== false);

/* ---------- Ausweich-Suchmaschine ---------- */
same('Standard ist Startpage', 'Startpage', smFallbackName(null));
same('Gast ohne Wahl: Standard', 'https://www.startpage.com/do/search?q=a%20b', smFallbackUrl('a b', null));
$_COOKIE['smfb'] = 'https://duckduckgo.com/?q={q}';
same('Gast mit eigener Wahl (Cookie)', 'https://duckduckgo.com/?q=katze', smFallbackUrl('katze', null));
same('Bildersuche landet in der Bildersuche', 'https://duckduckgo.com/?q=katze&iax=images&ia=images', smFallbackTabUrl('katze', 'images', null));
$_COOKIE['smfb'] = 'https://evil.example/?q={q}';
same('Gäste können keine fremde Adresse unterschieben', 'Startpage', smFallbackName(null));
unset($_COOKIE['smfb']);
$fbMe = ['prefs' => ['fallback' => 'https://example.org/suche?q={q}']];
same('Konto mit eigener Adresse', 'https://example.org/suche?q=x', smFallbackUrl('x', $fbMe));
same('Eigene Adresse: bei Bildern die Websuche', 'https://example.org/suche?q=x', smFallbackTabUrl('x', 'images', $fbMe));
same('Eigene Adresse ohne https wird abgelehnt', false, smFallbackValid('http://example.org/?q={q}'));
same('Eigene Adresse ohne {q} wird abgelehnt', false, smFallbackValid('https://example.org/'));
smSetSetting('fallback_url', 'https://www.bing.com/search?q={q}');
same('Standard der Installation geändert', 'https://www.bing.com/images/search?q=x', smFallbackTabUrl('x', 'images', null));
smSetSetting('fallback_url', 'https://www.startpage.com/do/search?q={q}');
same('Brave-Bang ist wieder eine normale Bang-Seite', false, smBangReserved('brave'));

/* ---------- Zusatzdienste von Brave: Vorschläge, Rechtschreibhilfe, KI-Antwort ---------- */
$xme = ['id' => 1, 'prefs' => []];
same('Vorschläge ohne Key aus', false, smExCan('suggest', $xme));
smExSet('suggest', 'key', 'BSAtest');
same('Vorschläge mit Key an', true, smExCan('suggest', $xme));
same('Gäste bekommen keine Vorschläge', false, smExCan('suggest', null));
same('Vorschläge legt nur der Administrator fest (alte Wahl des Kontos zählt nicht)', true, smExCan('suggest', ['id' => 1, 'prefs' => ['x_suggest' => 'off']]));
smExSet('suggest', 'on', '0');
same('Administrator hat Vorschläge abgeschaltet', false, smExCan('suggest', $xme));
smExSet('suggest', 'on', '1');
same('KI-Antwort: Standard auf Knopfdruck', 'button', smPrefs($xme)['x_answer']);
smSetSetting('x_answer_mode', 'auto');
same('KI-Antwort: Administrator stellt automatisch ein', 'auto', smPrefs(['id' => 1, 'prefs' => ['x_answer' => 'off']])['x_answer']);
smSetSetting('x_answer_mode', 'button');
same('Vorschaubilder: Standard aus, bei Videos an', [false, true], [smPrefs($xme)['thumbs'], smPrefs($xme)['thumbs_v']]);
same('Vorschaubilder: eigene Wahl des Kontos', [true, false], (function () { $p = smPrefs(['id' => 1, 'prefs' => ['thumbs' => true, 'thumbs_v' => false]]); return [$p['thumbs'], $p['thumbs_v']]; })());
smExSet('suggest', 'limit', '3');
smExBook('suggest', 1, 3);
same('Vorschläge: Limit erreicht, die Bremse greift', false, smExCan('suggest', $xme));
smExSet('suggest', 'limit', '');
same('Vorschläge: Standardlimit mit Puffer', 9950, smPlanLimit('suggest'));
check('Vorschläge: Anfrage mit Land und Sprache', strpos(smExRequest('suggest', 'berlin', 'k', ['country' => 'DE', 'search_lang' => 'de'])['url'], 'country=DE&lang=de') !== false);
smExSet('suggest', 'key', '');
smExSet('answer', 'key', 'BSAtest');
same('KI-Antwort: Standardlimit 70 Requests', 70, smPlanLimit('answer'));
smExSet('answer', 'limit', '2');
smExBook('answer', 1, 1);
same('KI-Antwort: unter dem Limit erlaubt', true, smExCan('answer', $xme));
smExBook('answer', 1, 1);
same('KI-Antwort: Limit in Requests erreicht, die Bremse greift', false, smExCan('answer', $xme));
same('KI-Antwort: echter Preis aus der Kopfzeile', 0.0617, smExCost('answer', ['headers' => ['x-request-total-cost' => '0.0617']]));
smPlanAddCost('answer', 0.06); smPlanAddCost('answer', 0.06); smPlanAddCost('answer', 0.06);
smPlanSetRequests('answer', 3);
$st = smPlanStats('answer');
same('KI-Antwort: wie im Dashboard (3 Requests, $0,18 used, $4,82 remaining)', [3.0, 0.18, 4.82], [$st['requests'], $st['used'], $st['remaining']]);
smProvSet('brave', 'key', 'BSAtest');
smPlanSetRequests('brave', 361);
$st = smPlanStats('brave');
same('Search: wie im Dashboard (361 Requests, $1,80 used, $3,19 remaining, 36 %)', [361.0, 1.8, 3.19, 36], [$st['requests'], $st['used'], $st['remaining'], $st['pct']]);
smExSet('suggest', 'key', 'BSAtest');
smPlanSetRequests('suggest', 53);
$st = smPlanStats('suggest');
same('Autosuggest: wie im Dashboard (53 Requests, $0,02 used, $4,97 remaining)', [53.0, 0.02, 4.97], [$st['requests'], $st['used'], $st['remaining']]);
same('Warnhinweis, wenn die Bremse greift', true, (bool)array_filter(smPlanWarnings(), function ($w) { return strpos($w, 'Answers') === 0; }));
smExSet('suggest', 'key', '');
smProvSet('brave', 'key', '');
same('Zahl aus dem Feld: 1.234', 1234.0, smParseAmount('1.234'));
same('Zahl aus dem Feld: keine Zahl', null, smParseAmount('viel'));
smExSet('answer', 'key', '');
smExSet('answer', 'limit', '');
same('Markdown der Antwort: fett und Liste, HTML bleibt Text', '<p>Ist <strong>330 m</strong> &lt;b&gt;</p><ul><li>eins</li><li>zwei</li></ul>', smMiniMarkdown("Ist **330 m** <b>\n\n*   eins\n- zwei"));
smCacheSet('spell|spell|' . smPrefs($xme)['country'] . '|' . smPrefs($xme)['search_lang'] . '|wetter berln', ['s' => 'wetter berlin'], 60);
same('Rechtschreibhilfe: Vorschlag (aus dem Zwischenspeicher)', 'wetter berlin', smSpellcheck('wetter berln', $xme));
same('Rechtschreibhilfe: ohne Key und ohne Zwischenspeicher nichts', '', smSpellcheck('katzn', $xme));
same('Rechtschreibhilfe: Gäste nie', '', smSpellcheck('wetter berln', null));

/* ---------- Neueste zuerst mit Zeitstufen ---------- */
same('Zeitstufen: nach dem Jahr kommt alles Ältere', ['pw', 'all', ''], [smNextFresh('pd'), smNextFresh('py'), smNextFresh('all')]);
$tp = ['news_fresh' => 'pd', 'news_expand' => true, 'sort_web' => 'date', 'sort_news' => 'date', 'sort_videos' => 'date'] + smPrefs(null);
$_GET = [];
$tf = smSearchFilters('web', $tp);
same('Alle: Neueste zuerst startet mit 24 Stunden und erweitert', ['pd', true, true], [$tf['fresh'], $tf['auto'], $tf['casc']]);
$_GET = ['sort' => 'rel'];
$tf = smSearchFilters('videos', $tp);
same('Videos nach Relevanz: kein Zeitraum', ['', false], [$tf['fresh'], $tf['casc']]);
$_GET = ['f' => 'all', 'xf' => 'py'];
$tf = smSearchFilters('web', $tp);
same('Letzte Stufe: älter als ein Jahr', ['', 'all', 'py'], [$tf['fresh'], $tf['f_q'], $tf['xf']]);
same('Nächste Stufe: Woche nach 24 Stunden', ['f' => 'pw', 'xf' => 'pd', 'p' => null], smNextTier('news', ['casc' => true, 'auto' => true], 'pd', null)[0] ?? null);
$_GET = [];
same('Bilder: keine Zeitstufen', null, smNextTier('images', ['casc' => true, 'auto' => true], 'pd', null));

/* ---------- Aussehen ---------- */
$lk = smLookClean(['fs' => 999, 'mode' => 'x', 'pl' => 'gibtsnicht']);
same('Aussehen: Größe begrenzt', 150, $lk['fs']);
same('Aussehen: unbekanntes Design → Standard', 'standard', $lk['pl']);
check('Aussehen: CSS enthält zoom', strpos(smLookCss(smLookClean(['fs' => 120])), '--zoom:1.2') !== false);
same('Import behält das Aussehen', 'dark', smCleanPrefs(['look' => ['mode' => 'dark']])['look']['mode'] ?? null);

/* ---------- Übersetzungen ---------- */
$en = require SM_APP . '/lang/en.php';
foreach ($en as $de => $tr) {
    foreach (['%s', '%d'] as $ph) {
        if (substr_count($de, $ph) !== substr_count($tr, $ph)) {
            check('Übersetzung: Platzhalter ' . $ph . ' passen', false, $de);
        }
    }
}
check('Übersetzung: es gibt englische Texte', count($en) > 500);
// Jeder t('…')-Text im Code sollte eine englische Fassung haben (sonst sehen englische Besucher Deutsch)
$missing = [];
$code = '';
foreach (array_merge(glob(SM_APP . '/lib/*.php'), glob(SM_APP . '/views/*.php'), glob(SM_APP . '/providers/*.php')) as $f) $code .= file_get_contents($f);
preg_match_all("~\\bt\\('((?:[^'\\\\]|\\\\.)*)'~", $code, $m);
foreach (array_unique($m[1]) as $s) {
    $s = stripslashes($s);
    if (!isset($en[$s]) && preg_match('/[a-zäöüß]/i', $s)) $missing[] = $s;
}
check('Übersetzung: alle Texte haben eine englische Fassung', !$missing, count($missing) . ' fehlen, z. B. „' . implode('“, „', array_slice($missing, 0, 5)) . '“');

/* ---------- Installationsdatei: Format, das auch der Updater versteht ---------- */
$payload = "<?php exit; ?>\nTest\n__halt_compiler();\n";
foreach (['index.php' => "<?php echo 1;\n", 'app/lib/x.php' => "<?php\n", 'app/lang/en.php' => "<?php return [];\n"] as $p => $bin) {
    $payload .= $p . "\t" . hash('sha256', $bin) . "\t" . base64_encode($bin) . "\n";
}
$parsed = smPayloadParse($payload);
same('Installer-Format: drei Dateien gelesen', 3, is_array($parsed) ? count($parsed) : 0);
same('Installer-Format: falsche Prüfsumme wird abgelehnt', null, smPayloadParse(str_replace(hash('sha256', "<?php\n"), str_repeat('0', 64), $payload)));
same('Installer-Format: Pfad außerhalb von app/ wird abgelehnt', null, smPayloadParse($payload . "../x.php\t" . hash('sha256', 'x') . "\t" . base64_encode('x') . "\n"));

// Aufräumen beim Update: nur was das alte Release mitgebracht hat und das neue nicht mehr. Eigene Werkzeuge bleiben liegen.
$up = $tmp . '/update-test';
foreach (['app/lib/alt.php', 'app/lib/bleibt.php', 'app/modules/weg/manifest.php', 'app/modules/weg/weg.js', 'app/modules/eigenes/manifest.php', 'app/assets/alt/tief/x.js'] as $p) {
    @mkdir(dirname($up . '/' . $p), 0755, true);
    file_put_contents($up . '/' . $p, 'x');
}
same('Update: ohne Dateiliste (vor 4.0) ist nichts bekannt', null, smReleaseFiles($up));
file_put_contents($up . '/app/release.json', json_encode(['version' => '4.0.0', 'files' => ['app/lib/alt.php', 'app/lib/bleibt.php', 'app/modules/weg/manifest.php', 'app/modules/weg/weg.js',
    'app/assets/alt/tief/x.js', 'app/release.json', '../ausbruch.php', 'index.php']]));
same('Update: Dateiliste nimmt nur Pfade unter app/', 6, count((array)smReleaseFiles($up)));
same('Update: räumt genau die entfallenen Dateien weg', 4, smPayloadSweep($up, smReleaseFiles($up), ['app/lib/bleibt.php' => 'x', 'app/release.json' => 'x', 'index.php' => 'x']));
check('Update: entfallenes Werkzeug samt Ordner ist weg', !is_dir($up . '/app/modules/weg') && !is_dir($up . '/app/assets/alt') && !is_file($up . '/app/lib/alt.php'));
check('Update: eigenes Werkzeug und Bleibendes sind noch da', is_file($up . '/app/modules/eigenes/manifest.php') && is_file($up . '/app/lib/bleibt.php'));
file_put_contents($up . '/app/lib/alt.php', 'x');
same('Update von vor 4.0: nur die oberste Ebene der festen Ordner', 1, smPayloadSweep($up, null, ['app/lib/bleibt.php' => 'x']));
check('Update von vor 4.0: Module bleiben unangetastet', is_file($up . '/app/modules/eigenes/manifest.php'));

/* ---------- Zähler auf den Stand laut Dashboard setzen ---------- */
$from = smProvCycle('brave')['from'];
smQ("DELETE FROM usage_log WHERE provider = 'brave'");
smUsageAdd('brave', 'web', 1, 10);
smProvSetUsed('brave', 4);
same('Dashboard-Stand: niedriger als gezählt', 4.0, round(smUsageSum('brave', $from), 3));
smUsageAdd('brave', 'web', 1, 1.5);
same('Dashboard-Stand: zählt danach weiter', 5.5, round(smUsageSum('brave', $from), 3));
smProvSetUsed('brave', 250);
same('Dashboard-Stand: höher als gezählt', 250.0, round(smUsageSum('brave', $from), 3));
same('Dashboard-Stand: eigener Verbrauch des Kontos bleibt', 11.5, round(smUsageSum('brave', $from, 1), 3));

/* ---------- Unterschrift der Updates (Ed25519) ---------- */
if (function_exists('sodium_crypto_sign_keypair')) {
    $kp = sodium_crypto_sign_keypair();
    $pub = base64_encode(sodium_crypto_sign_publickey($kp));
    $sig = base64_encode(sodium_crypto_sign_detached('Inhalt', sodium_crypto_sign_secretkey($kp)));
    same('Update-Unterschrift: passt', '', smUpdVerify('Inhalt', $sig, $pub));
    check('Update-Unterschrift: veränderter Inhalt fällt auf', smUpdVerify('Inhalt!', $sig, $pub) !== '');
    check('Update-Unterschrift: fehlende Unterschrift fällt auf', smUpdVerify('Inhalt', '', $pub) !== '');
}
same('Update-Unterschrift: ohne Schlüssel keine Prüfung', '', smUpdVerify('egal', '', ''));
$cfg = smConfig();
smConfigWrite($cfg + ['update_pubkey' => 'eigener']);
smConfig(true);
same('Eigener Update-Schlüssel aus data/config.php', 'eigener', smUpdPubkey());
smConfigWrite($cfg);
smConfig(true);
same('Ohne Eintrag gilt der Schlüssel des Projekts', SM_UPDATE_PUBKEY, smUpdPubkey());
check('Update-Schlüssel im Code ist leer oder gültig', SM_UPDATE_PUBKEY === '' || strlen((string)base64_decode(SM_UPDATE_PUBKEY, true)) === 32);

/* ---------- Aufräumen ---------- */
/* ---------- Bilder groß: freie Bildquellen, Sammlungen, Bilder einer Seite ---------- */
$cq = http_build_query(['action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => 'brot', 'gsrnamespace' => 6, 'gsrlimit' => 50,
    'gsroffset' => 0, 'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiextmetadatafilter' => 'LicenseShortName|Artist', 'iiurlwidth' => 480, 'uselang' => smLang()]);
smCacheSet('fetch|https://commons.wikimedia.org/w/api.php?' . $cq, ['continue' => ['gsroffset' => 50], 'query' => ['pages' => [
    '7' => ['title' => 'File:Zweites_Brot.png', 'index' => 2, 'imageinfo' => [['url' => 'https://upload.wikimedia.org/b.png', 'thumburl' => 'https://upload.wikimedia.org/thumb/b.png', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:B.png', 'width' => 800, 'height' => 600, 'thumbwidth' => 480, 'thumbheight' => 360, 'mime' => 'image/png']]],
    '5' => ['title' => 'File:Erstes Brot.jpg', 'index' => 1, 'imageinfo' => [['url' => 'https://upload.wikimedia.org/a.jpg', 'thumburl' => 'https://upload.wikimedia.org/thumb/a.jpg', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:A.jpg', 'width' => 3000, 'height' => 2000, 'mime' => 'image/jpeg',
        'extmetadata' => ['Artist' => ['value' => '<a href="x">Anna</a>'], 'LicenseShortName' => ['value' => 'CC BY-SA 4.0']]]]],
    '9' => ['title' => 'File:Vortrag.pdf', 'index' => 3, 'imageinfo' => [['url' => 'https://upload.wikimedia.org/c.pdf', 'mime' => 'application/pdf']]],
]]], 60);
$ir = smImgSourceSearch('commons', 'brot', 1);
same('Wikimedia Commons: Reihenfolge der Quelle, nur Bilder, Urheber und Lizenz im Titel', ['Erstes Brot · Anna (CC BY-SA 4.0)', 'Zweites Brot'], array_column($ir['results'], 'title'));
same('Wikimedia Commons: Maße, Seite, es gibt mehr', [3000, 'https://commons.wikimedia.org/wiki/File:A.jpg', true], [$ir['results'][0]['w'], $ir['results'][0]['page'], $ir['more']]);
check('Wikimedia Commons: Vorschaubild läuft über den eigenen Server', strpos($ir['results'][0]['thumb'], 'a=img') !== false && strpos($ir['results'][0]['thumb'], 'thumb%2Fa.jpg') !== false, $ir['results'][0]['thumb']);
smCacheSet('fetch|https://api.openverse.org/v1/images/?' . http_build_query(['q' => 'brot', 'page_size' => 20, 'page' => 1]), ['page_count' => 3, 'results' => [
    ['title' => 'Bread', 'url' => 'https://live.staticflickr.com/1.jpg', 'thumbnail' => 'https://api.openverse.org/v1/images/1/thumb/', 'foreign_landing_url' => 'https://www.flickr.com/photos/x/1', 'width' => 1024, 'height' => 768, 'creator' => 'Bob', 'license' => 'by'],
    ['title' => 'ohne Adresse'],
]], 60);
$ir = smImgSourceSearch('openverse', 'brot', 1);
same('Openverse: Treffer mit Urheber, Lizenz, Herkunft', [['Bread · Bob (BY)'], 'flickr.com', true], [array_column($ir['results'], 'title'), $ir['results'][0]['host'], $ir['more']]);
$_GET = ['isrc' => 'commons'];
same('Bildersuche: Quelle aus der Adresse, nur im Reiter Bilder', ['commons', ''], [smSearchFilters('images')['isrc'], smSearchFilters('web')['isrc']]);
$_GET = [];
$pl = smPicsetClean([['u' => 'https://example.org/a.jpg', 't' => '<b>Eins</b>', 'th' => 'javascript:alert(1)'], ['u' => 'https://example.org/a.jpg'], ['u' => 'ftp://x/y.jpg'], 'quatsch', ['u' => 'https://example.org/b.png', 'th' => 'https://example.org/t.png']]);
same('Sammlung: nur http(s), doppelte weg, Titel ohne HTML, Vorschau geprüft', [['https://example.org/a.jpg', 'Eins', ''], ['https://example.org/b.png', '', 'https://example.org/t.png']], array_map(function ($x) { return [$x['u'], $x['t'], $x['th']]; }, $pl));
$sid = smPicsetCreate(1, 'Katzen - Bing', 'https://www.bing.com/images/search?q=katzen', $pl);
$ps = smPicsetGet(1, $sid);
same('Sammlung: anlegen und lesen', ['Katzen - Bing', 2, 2], [$ps['title'] ?? '', (int)($ps['n'] ?? 0), count($ps['list'] ?? [])]);
same('Sammlung: fremdes Konto sieht sie nicht, leere Liste legt nichts an', [null, ''], [smPicsetGet(2, $sid), smPicsetCreate(1, 'leer', '', [])]);
[$pe] = smPicsExtract('<html><head><title>Galerie</title><meta property="og:image" content="/og.jpg"></head><body>'
    . '<img src="/klein.png" width="40" height="40"><img src="data:image/gif;base64,AAAA" data-src="/faul.jpg" alt="Faul">'
    . '<picture><source srcset="/p-400.webp 400w, /p-1600.webp 1600w"><img src="/p.jpg" alt="Bild"></picture>'
    . '<a href="/voll.jpg"><img src="/vorschau.jpg"></a><a href="/wiki/Datei:Foto.jpg"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/0/0a/Foto.jpg/500px-Foto.jpg"></a>'
    . '<img src="/logo-firma.png"></body></html>', 'https://example.org/seite/');
same('Bilder einer Seite: größte Fassung, nachgeladene, verlinktes Original, Wikimedia-Original, keine Symbole',
    ['https://example.org/og.jpg', 'https://example.org/faul.jpg', 'https://example.org/p-1600.webp', 'https://example.org/voll.jpg', 'https://upload.wikimedia.org/wikipedia/commons/0/0a/Foto.jpg'], array_column($pe, 'src'));
same('Bang: !bilder mit Adresse öffnet „Bilder groß“', true, strpos((string)(smBangTarget('!bilder https://example.org/galerie', null)['to'] ?? ''), 'tool=bilder&u=https') !== false);

/* ---------- Module (Werkzeuge in app/modules/): Aufbau, Sicherheit, Übersetzungen ---------- */
$mods = smModules(true);
check('Module: Werkzeuge gefunden', count($mods) >= 40, (string)count($mods));
check('Module: das ausgeschaltete Beispiel (_beispiel) zählt nicht', !isset($mods['beispiel']) && is_file(SM_APP . '/modules/_beispiel/manifest.php'));
$bangOwner = [];
$enCore = require SM_APP . '/lang/en.php';
foreach ((array)glob(SM_APP . '/modules/*', GLOB_ONLYDIR) as $dir) {
    $id = ltrim(basename($dir), '_');
    $m = require $dir . '/manifest.php';
    $where = 'Modul „' . basename($dir) . '“: ';
    check($where . 'Ordnername nur aus Kleinbuchstaben', (bool)preg_match(SM_MOD_ID, $id));
    foreach (['name', 'desc', 'icon', 'group', 'advice'] as $k) check($where . 'Angabe ' . $k, is_string($m[$k] ?? null) && trim($m[$k]) !== '');
    check($where . 'Zugang ist public oder login', in_array($m['access'] ?? 'public', ['public', 'login'], true));
    foreach (array_merge((array)($m['scripts'] ?? []), (array)($m['styles'] ?? []), (array)($m['card']['scripts'] ?? []), (array)($m['card']['styles'] ?? [])) as $f) {
        check($where . 'Datei ' . $f . ' ist da', (bool)preg_match(SM_MOD_FILE, $f) && is_file($dir . '/' . $f));
    }
    foreach ((array)($m['uses'] ?? []) as $u) check($where . 'Baustein ' . $u . ' ist da', (bool)preg_match(SM_MOD_USES, $u) && is_file(SM_APP . '/assets/' . $u . '.js'));
    if (!empty($m['scripts']) && !empty($m['app'])) check($where . 'App meldet sich als CF.views.' . $id . ' an', strpos(implode('', array_map(function ($f) use ($dir) { return (string)file_get_contents($dir . '/' . $f); }, $m['scripts'])), 'CF.views.' . $id . ' = ') !== false);
    if (isset($m['api'])) check($where . 'api.php ist da', is_file($dir . '/api.php'));
    // Ohne Internet: nur Browser-Apps ohne eigene Schnittstelle und ohne Formular, das zum Server geht
    if (!empty($m['offline'])) check($where . 'offline nur für Browser-Apps ohne Server', !empty($m['app']) && !isset($m['api']) && !is_file($dir . '/api.php'));
    if (isset($m['instant'])) check($where . 'instant.php und card.php sind da', is_file($dir . '/instant.php') && is_file($dir . '/card.php'));
    foreach ((array)($m['bangs'] ?? []) as $t => $field) {
        if (is_int($t)) $t = $field;
        check($where . 'Kürzel !' . $t . ' gibt es nur einmal', !isset($bangOwner[$t]), 'auch in ' . ($bangOwner[$t] ?? ''));
        $bangOwner[$t] = $id;
    }
    // Sicherheit: jede PHP-Datei nur über den Kern, kein eigener Griff ins Netz (dafür gibt es smNet…() und smFetchJson())
    $php = '';
    foreach ((array)glob($dir . '/*.php') as $f) {
        $src = (string)file_get_contents($f);
        check($where . basename($f) . ' lässt sich nicht direkt aufrufen', strncmp($src, "<?php defined('SM_VERSION') || exit;", 36) === 0);
        check($where . basename($f) . ' greift nicht selbst ins Netz', !preg_match('/\b(curl_\w+|fsockopen|pfsockopen|stream_socket_client|socket_create|ftp_connect)\s*\(|\b(file_get_contents|fopen|readfile|copy)\s*\(\s*[\'"](https?|ftp):/i', $src));
        if (basename($f) !== 'en.php') $php .= $src;
    }
    // Übersetzungen: Texte des Moduls stehen in dessen en.php oder im Kern
    $enMod = is_file($dir . '/en.php') ? (array)(require $dir . '/en.php') : [];
    foreach ($enMod as $de => $tr) {
        foreach (['%s', '%d'] as $ph) if (substr_count($de, $ph) !== substr_count($tr, $ph)) check($where . 'Übersetzung: Platzhalter ' . $ph . ' passen', false, $de);
    }
    preg_match_all("~\\bt\\('((?:[^'\\\\]|\\\\.)*)'~", $php, $tm);
    $texts = array_map('stripslashes', $tm[1]);
    foreach (['name', 'desc', 'group', 'advice'] as $k) $texts[] = (string)($m[$k] ?? '');
    foreach ((array)($m['help'] ?? []) as $row) $texts[] = (string)($row[0] ?? '');
    $miss = [];
    foreach (array_unique($texts) as $s) if ($s !== '' && !isset($enMod[$s]) && !isset($enCore[$s]) && preg_match('/[a-zäöüß]/i', $s)) $miss[] = $s;
    check($where . 'alle Texte haben eine englische Fassung', !$miss, count($miss) . ' fehlen, z. B. „' . implode('“, „', array_slice($miss, 0, 3)) . '“');
}
foreach ($mods as $id => $m) {
    if ($m['api']) {
        $list = smModuleLoad($id, 'api');
        foreach (array_keys($m['api']) as $a) check('Modul „' . $id . '“: Aktion ' . $a . ' steht in api.php', is_array($list) && isset($list[$a]) && is_callable($list[$a]));
        check('Modul „' . $id . '“: api.php hat keine Aktion, die im Manifest fehlt', is_array($list) && !array_diff(array_keys($list), array_keys($m['api'])));
    }
    if ($m['instant'] !== null) check('Modul „' . $id . '“: instant.php liefert eine Funktion', is_callable(smModuleLoad($id, 'instant')));
    if ($m['has']['tool']) check('Modul „' . $id . '“: tool.php liefert Haken', is_array(smModuleLoad($id, 'tool')));
}
check('Module: Gruppen sind bekannt', !array_diff(array_unique(array_column($mods, 'group')), SM_TOOL_GROUPS), implode(', ', array_diff(array_unique(array_column($mods, 'group')), SM_TOOL_GROUPS)));

/* ---------- Module: einhängen, ausschalten, löschen ---------- */
$copy = function (string $from, string $to) use (&$copy): void {
    mkdir($to, 0755, true);
    foreach ((array)scandir($from) as $f) {
        if ($f === '.' || $f === '..') continue;
        is_dir($from . '/' . $f) ? $copy($from . '/' . $f, $to . '/' . $f) : copy($from . '/' . $f, $to . '/' . $f);
    }
};
$rm = function (string $dir) use (&$rm): void {
    if (is_link($dir)) { unlink($dir); return; }   // Verknüpfung: nur sie selbst entfernen, nie das Ziel
    foreach ((array)scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        is_dir($dir . '/' . $f) ? $rm($dir . '/' . $f) : unlink($dir . '/' . $f);
    }
    rmdir($dir);
};
// Eigener Modul-Ordner für den Test: die echten Werkzeuge als Verknüpfung, das Beispiel als Kopie zum Umbenennen und Löschen
$sandbox = $tmp . '/modules-test';
mkdir($sandbox, 0755, true);
foreach ((array)glob(SM_APP . '/modules/*', GLOB_ONLYDIR) as $dir) {
    basename($dir) === '_beispiel' ? $copy($dir, $sandbox . '/_beispiel') : symlink($dir, $sandbox . '/' . basename($dir));
}
$GLOBALS['sm_modules_dir'] = $sandbox;
$before = array_keys(smModules(true));
// 1. Neuer Ordner: taucht überall auf
rename($sandbox . '/_beispiel', $sandbox . '/beispiel');
touch($sandbox);
$mods = smModules(true);
check('Neues Modul: steht in der Liste', isset($mods['beispiel']) && count($mods) === count($before) + 1);
check('Neues Modul: steht in der Übersicht in seiner Gruppe', isset(smToolGroups()['Alltag und Zufall']['beispiel']));
same('Neues Modul: Kürzel !beispiel', ['beispiel', ''], smToolBang('beispiel'));
same('Neues Modul: Kürzel aus dem Manifest (!umdrehen)', ['beispiel', 'text'], smToolBang('umdrehen'));
check('Neues Modul: Bang führt zum Werkzeug', strpos((string)(smBangTarget('!umdrehen hallo', null)['to'] ?? ''), 'tool=beispiel&text=hallo') !== false);
same('Neues Modul: Sofort-Antwort', ['beispiel', 'tlew ollah'], [card('umdrehen hallo welt')['module'] ?? null, card('umdrehen hallo welt')['reversed'] ?? null]);
check('Neues Modul: eigene Dateien werden ausgeliefert', smModuleAsset('m/beispiel/beispiel.js') !== '' && smModuleAsset('m/beispiel/beispiel.css') !== '');
same('Neues Modul: PHP-Dateien werden nie ausgeliefert', '', smModuleAsset('m/beispiel/api.php'));
same('Neues Modul: kein Ausbruch aus dem Ordner', '', smModuleAsset('m/beispiel/../dns/dns.js'));
$api = smModuleLoad('beispiel', 'api');
same('Neues Modul: Aktion der Schnittstelle', ['chars' => 11, 'words' => 2], $api['count'](['text' => 'hallo welt!'], null));
$_GET = ['text' => 'abc'];
same('Neues Modul: Formular → Anfrage', 'umdrehen abc', smToolQuery('beispiel'));
$_GET = [];
[$js, $css] = smToolAssets($mods['beispiel']);
same('Neues Modul: Skripte in der richtigen Reihenfolge', ['cf/ui.js', 'm/beispiel/beispiel.js', 'cf/boot.js'], $js);
same('Neues Modul: Stile', ['tools.css', 'm/beispiel/beispiel.css'], $css);
check('Neues Modul: englische Texte kommen aus seinem Ordner', (smModulesEn()['Text umgedreht'] ?? '') === 'Text reversed');
// 2. Unterstrich am Ordner: verschwindet überall, nichts geht kaputt
$gone = function (string $how) {
    $mods = smModules(true);
    check($how . ': nicht mehr in der Liste', !isset($mods['beispiel']));
    same($how . ': Werkzeug unbekannt', null, smToolInfo('beispiel'));
    same($how . ': Kürzel weg', [null, null], [smToolBang('beispiel'), smToolBang('umdrehen')]);
    same($how . ': keine Sofort-Antwort mehr', null, smInstant('umdrehen hallo welt', null));
    same($how . ': Dateien werden nicht mehr ausgeliefert', '', smModuleAsset('m/beispiel/beispiel.js'));
    same($how . ': keine Anfrage aus dem Formular', '', smToolQuery('beispiel'));
    check($how . ': englische Texte sind weg', !isset(smModulesEn()['Text umgedreht']));
    check($how . ': die anderen Werkzeuge laufen weiter', (card('2+3*4')['result'] ?? '') === '14' && smToolBang('qr') === ['qr', 'text']);
};
rename($sandbox . '/beispiel', $sandbox . '/_beispiel');
touch($sandbox);
$gone('Ausgeschaltet mit Unterstrich');
// 3. Schalter im Manifest
rename($sandbox . '/_beispiel', $sandbox . '/beispiel');
file_put_contents($sandbox . '/beispiel/manifest.php', str_replace("'enabled' => true,", "'enabled' => false,", (string)file_get_contents($sandbox . '/beispiel/manifest.php')));
touch($sandbox . '/beispiel/manifest.php', time() + 5);
$gone('Ausgeschaltet im Manifest');
// 4. Ordner gelöscht, dazu ein echtes Werkzeug mit Sofort-Antwort
$rm($sandbox . '/beispiel');
$rm($sandbox . '/wetter');
touch($sandbox);
$gone('Ordner gelöscht');
check('Gelöschtes Werkzeug (Wetter): weg aus Übersicht, Kürzeln und Suche', smToolInfo('wetter') === null && smToolBang('wetter') === null && smInstant('wetter berlin', null) === null);
// 5. Kaputtes Manifest stört die anderen nicht
mkdir($sandbox . '/kaputt');
file_put_contents($sandbox . '/kaputt/manifest.php', "<?php return 'kein Feld';");
mkdir($sandbox . '/GROSS');
file_put_contents($sandbox . '/GROSS/manifest.php', "<?php return ['name' => 'x'];");
touch($sandbox);
$mods = smModules(true);
check('Kaputtes Manifest und ungültiger Ordnername werden übergangen', !isset($mods['kaputt']) && !isset($mods['GROSS']) && isset($mods['rechner']));
// Zwischenspeicher: liegt in data/, wird bei Änderungen neu geschrieben
check('Module: Zwischenspeicher in data/ geschrieben', is_file(SM_DATA_DIR . '/modules.cache.php'));
unset($GLOBALS['sm_modules_dir']);
smModules(true);
$rm($sandbox . '/kaputt');
$rm($sandbox . '/GROSS');
foreach ((array)glob($sandbox . '/*') as $l) if (is_link($l)) unlink($l);
@rmdir($sandbox);

/* ---------- Werkzeug „Drop“: Vermittlung für Direktverbindungen (nur Verbindungsaufbau, alles verfällt nach 60 Sekunden) ---------- */
smModuleLib('drop');
$t0 = 1800000000;
check('Drop: gleiche IPv4-Adresse, gleiche Lobby, andere Adresse, andere Lobby', smDropLobby('203.0.113.7', $t0) === smDropLobby('203.0.113.7', $t0) && smDropLobby('203.0.113.7', $t0) !== smDropLobby('203.0.113.8', $t0));
check('Drop: IPv6 zählt das Netz des Anschlusses (/64), nicht das einzelne Gerät', smDropLobby('2001:db8:1:2:aaaa::1', $t0) === smDropLobby('2001:db8:1:2:ffff:1:2:3', $t0) && smDropLobby('2001:db8:1:2::1', $t0) !== smDropLobby('2001:db8:1:3::1', $t0));
check('Drop: IPv4 in IPv6-Schreibweise ist dieselbe Lobby', smDropLobby('::ffff:203.0.113.7', $t0) === smDropLobby('203.0.113.7', $t0));
check('Drop: Lobby wechselt jeden Tag und enthält die Adresse nicht', smDropLobby('203.0.113.7', $t0) !== smDropLobby('203.0.113.7', $t0 + 86400) && strpos(smDropLobby('203.0.113.7', $t0), '203') !== 0 && strlen(smDropLobby('203.0.113.7', $t0)) === 32);
// In einer eigenen Funktion, damit die kurzen Namen ($a, $b …) nichts aus anderen Abschnitten überschreiben
(function () use ($t0): void {
    $tA = str_repeat('a1', 16);
    $tB = str_repeat('b2', 16);
    $tC = str_repeat('c3', 16);
    $A = ['tok' => $tA, 'ep' => 'epa1', 'name' => "Anna\x07", 'dev' => 'iPhone / Safari'];
    $B = ['tok' => $tB, 'ep' => 'epb1', 'name' => 'Ben', 'dev' => 'Windows PC / Chrome'];
    $C = ['tok' => $tC, 'ep' => 'epc1', 'name' => 'Cem'];
    $a = smDropPoll($A, '203.0.113.7', $t0);
    check('Drop: erstes Lebenszeichen gibt die Kennung, errechnet aus dem Token, ohne Schlüssel und ohne Raum', (bool)preg_match('/^[a-f0-9]{20}$/', $a['id']) && $a['id'] === smDropId($tA)
        && strpos($a['id'], substr($tA, 0, 8)) === false && $a['peers'] === [] && !isset($a['key']) && !isset($a['room']));
    $b = smDropPoll($B, '203.0.113.7', $t0 + 1);
    same('Drop: zweites Gerät hinter derselben Adresse sieht das erste sofort, ohne Code (ohne Steuerzeichen im Namen)', [['id' => $a['id'], 'name' => 'Anna', 'dev' => 'iPhone / Safari', 'ep' => 'epa1']], $b['peers']);
    $c = smDropPoll($C, '198.51.100.9', $t0 + 1);
    check('Drop: fremde Adresse sieht niemanden', $c['peers'] === []);
    check('Drop: Räume gibt es nicht mehr, ein Raum-Code öffnet nichts', smDropPoll($C + ['room' => '123456'], '198.51.100.9', $t0 + 1)['peers'] === []
        && array_column(smDropPoll($A + ['room' => '123456'], '203.0.113.7', $t0 + 1)['peers'], 'id') === [$b['id']]);
    $A['ep'] = 'epa2';
    $a = smDropPoll($A, '203.0.113.7', $t0 + 2);
    same('Drop: neu laden: gleiches Token, gleiche Kennung, nur das Kennzeichen des Seitenaufrufs ist neu', [smDropId($tA) => 'epa2'], array_column(smDropPoll($B, '203.0.113.7', $t0 + 2)['peers'], 'ep', 'id'));
    same('Drop: neu laden hinterlässt keinen Doppelgänger', 2, (int)smQ('SELECT COUNT(*) FROM drop_peers WHERE lobby = ?', [smDropLobby('203.0.113.7', $t0)])->fetchColumn());
    smDropLeave(['tok' => $tA, 'ep' => 'epa1']);
    check('Drop: verspätete Abmeldung der alten Seite trägt die neu geladene nicht aus', (bool)smQ('SELECT 1 FROM drop_peers WHERE id = ?', [$a['id']])->fetch());
    $refused = 0;
    foreach ([[], ['tok' => 'kurz'], ['tok' => str_repeat('g', 32)], ['id' => $a['id'], 'key' => str_repeat('0', 32)]] as $bad) {
        try { smDropPoll($bad, '192.0.2.99', $t0 + 2); } catch (SmFail $e) { $refused++; }
    }
    same('Drop: ohne gültiges Token gibt es keine Kennung', 4, $refused);
    check('Drop: wer nur die Kennung eines Geräts kennt, kann sich nicht als dieses Gerät ausgeben', smDropPoll(['tok' => $a['id'] . str_repeat('0', 12)], '203.0.113.7', $t0 + 2)['id'] !== $a['id']);
    smDropLeave(['tok' => $a['id'] . str_repeat('0', 12)]);
    smDropPoll($B + ['send' => [[$a['id'], '{"t":"offer"}'], [$c['id'], 'nicht sichtbar'], [$a['id'], str_repeat('x', SM_DROP_MAX_BODY + 1)]]], '203.0.113.7', $t0 + 3);
    $a2 = smDropPoll($A, '203.0.113.7', $t0 + 4);
    same('Drop: Nachricht kommt an, aber nur bei sichtbaren Geräten und nicht zu groß', [[$b['id'], '{"t":"offer"}']], $a2['signals']);
    check('Drop: Gerät in einem anderen Netz bekommt nichts', smDropPoll($C, '198.51.100.9', $t0 + 4)['signals'] === []);
    check('Drop: abgeholt ist gelöscht', smDropPoll($A, '203.0.113.7', $t0 + 5)['signals'] === [] && (int)smQ('SELECT COUNT(*) FROM drop_signals')->fetchColumn() === 0);
    for ($i = 0; $i < SM_DROP_MAX_QUEUE + 20; $i++) smDropPoll($B + ['send' => [[$a['id'], 'x']]], '203.0.113.7', $t0 + 6);
    same('Drop: Postfach eines Geräts läuft nicht über', SM_DROP_MAX_QUEUE, (int)smQ('SELECT COUNT(*) FROM drop_signals WHERE dst = ?', [$a['id']])->fetchColumn());
    $full = '';
    try { for ($i = 0; $i < SM_DROP_MAX_LOBBY + 5; $i++) smDropPoll(['tok' => bin2hex(random_bytes(16))], '192.0.2.50', $t0 + 6); } catch (SmFail $e) { $full = $e->getMessage(); }
    check('Drop: eine Adresse kann die Lobby nicht fluten', $full !== '' && (int)smQ('SELECT COUNT(*) FROM drop_peers WHERE lobby = ?', [smDropLobby('192.0.2.50', $t0)])->fetchColumn() === SM_DROP_MAX_LOBBY);
    check('Drop: wer sich 25 Sekunden nicht meldet (Seite zu), wird nicht mehr gezeigt', smDropPoll($B, '203.0.113.7', $t0 + 5 + SM_DROP_FRESH)['peers'] !== []
        && smDropPoll($B, '203.0.113.7', $t0 + 7 + SM_DROP_FRESH)['peers'] === []);
    smDropLeave(['tok' => 'falsch']);
    smDropLeave(['tok' => $b['id'] . str_repeat('0', 12)]);
    check('Drop: abmelden nur mit dem Token des Geräts', (bool)smQ('SELECT 1 FROM drop_peers WHERE id = ?', [$b['id']])->fetch());
    smDropLeave(['tok' => $tB, 'ep' => 'epb1']);
    check('Drop: abmelden löscht Gerät und seine Nachrichten', !smQ('SELECT 1 FROM drop_peers WHERE id = ?', [$b['id']])->fetch() && !smQ('SELECT 1 FROM drop_signals WHERE src = ?', [$b['id']])->fetch());
})();
smDropCleanup($t0 + 40 + SM_DROP_FRESH + SM_DROP_TTL);
check('Drop: nach 60 Sekunden ohne Lebenszeichen ist alles weg', (int)smQ('SELECT COUNT(*) FROM drop_peers')->fetchColumn() === 0 && (int)smQ('SELECT COUNT(*) FROM drop_signals')->fetchColumn() === 0);
check('Drop: Kürzel !drop, !senden und !p2p führen zum Werkzeug, ohne Raum in der Adresse', smToolBang('drop') === ['drop', ''] && smToolBang('senden') === ['drop', ''] && strpos((string)(smBangTarget('!p2p 123456', null)['to'] ?? ''), 'tool=drop') !== false
    && strpos((string)(smBangTarget('!p2p 123456', null)['to'] ?? ''), 'room') === false);
$dropAll = '';
foreach ((array)glob(dirname(__DIR__) . '/app/modules/drop/*') as $f) $dropAll .= (string)file_get_contents($f);
check('Drop: reiner WLAN-Fokus, keine Räume, Einladungslinks oder QR-Codes mehr im Code', strlen($dropAll) > 50000 && !preg_match('~room|Raum|invite|Einladung|\\bqr\\b|QR-Code~i', $dropAll) && substr_count((string)file_get_contents(dirname(__DIR__) . '/app/modules/drop/drop.js'), 'innerHTML') === 0);
$enBroken = [];
foreach ($enFiles = (array)glob(dirname(__DIR__) . '/app/modules/*/en.js') as $f) foreach (explode("\n", (string)file_get_contents($f)) as $i => $line) {
    // Ein Apostroph ohne Schrägstrich davor, und die ganze Datei fällt aus: Dann bleibt das Werkzeug auf Englisch deutsch
    if (strncmp($line, "    '", 5) === 0 && !preg_match("~^    (?:'(?:[^'\\\\]|\\\\.)*': '(?:[^'\\\\]|\\\\.)*',? *)+$~", $line)) $enBroken[] = basename(dirname($f)) . ' Zeile ' . ($i + 1);
}
check('Werkzeuge: englische Texte sind gültiges JavaScript', count($enFiles) > 30 && !$enBroken, implode(', ', array_slice($enBroken, 0, 8)));

/* ---------- Aussehen: kleiner grauer Text ist in jedem Design auf jeder Fläche lesbar (WCAG 2.2 AA, 4,5:1) ---------- */
foreach (['light', 'dark'] as $side) foreach (array_keys(smPalettes()[$side]) as $id) {
    $v = smLookVars(smLookSide(['pl' => $id, 'pd' => $id, 'cl' => null, 'cd' => null], $side));
    $low = min(array_map(function ($k) use ($v) { return smContrast($v['--text-3'], $v[$k]); }, ['--bg', '--bg-2', '--surface', '--surface-2']));
    check('Lesbarkeit: grauer Text im Design „' . $id . '“ (' . $side . ')', $low >= 4.5, sprintf('Kontrast %.2f', $low));
}

/* ---------- Zugang der Werkzeuge: öffentlich, nur mit Konto, aus (Verwaltung → Werkzeuge) ---------- */
smSetup('Tester', 'geheim-12345', 'geheim-12345', '');
$acct = ['id' => 1];
same('Zugang: Vorgabe aus dem Manifest (Rechner öffentlich, DNS nur mit Konto)', ['public', 'login'], [smToolAccess('rechner'), smToolAccess('dns')]);
check('Zugang: Gast darf den Rechner, aber nicht DNS', smToolAllowed('rechner', null) && !smToolAllowed('dns', null) && smToolAllowed('dns', $acct));
smToolAccessSave(['rechner' => 'off', 'dns' => 'public', 'wetter' => 'login', 'kurzlinks' => 'public', 'json' => 'public']);
same('Zugang: gespeichert werden nur Abweichungen von der Empfehlung', ['dns' => 'public', 'rechner' => 'off', 'wetter' => 'login'], (function () { $m = smToolAccessMap(); ksort($m); return $m; })());
same('Zugang: aus, öffentlich, nur mit Konto', ['off', 'public', 'login'], [smToolAccess('rechner'), smToolAccess('dns'), smToolAccess('wetter')]);
same('Zugang: was ein Konto braucht, lässt sich nicht öffnen', 'login', smToolAccess('kurzlinks'));
check('Zugang „aus“: weg aus Übersicht und Kürzeln', smToolInfo('rechner') === null && !isset(smTools()['rechner']) && smToolBang('calc') === null);
same('Zugang „aus“: keine Sofort-Antwort mehr', null, smInstant('2+3*4', $acct));
check('Zugang „nur mit Konto“: Sofort-Antwort nur angemeldet', smInstant('wetter', null) === null && (smInstant('wetter', $acct)['type'] ?? '') === 'weather');
check('Zugang „öffentlich“: Gast darf DNS', smToolAllowed('dns', null));
same('Werkzeugzahl: ausgeschaltete zählen nicht mit', count(smModules()) - 1, smToolCount($acct));
$needAcc = count(array_filter(array_keys(smTools()), function ($id) { return smToolAccess($id) === 'login'; }));
check('Werkzeugzahl: Gäste sehen nur die Zahl, die sie ohne Konto benutzen können', $needAcc > 0 && smToolCount(null) === smToolCount($acct) - $needAcc);
smToolAccessSave([]);
same('Zugang: zurück auf Empfehlung', [[], 'public', 'login'], [smToolAccessMap(), smToolAccess('rechner'), smToolAccess('dns')]);
// Aufräumen: selten gebrauchte Werkzeuge auf einen Schlag aus, eigene Einstellungen bleiben, Sofort-Antworten bleiben
$rare = array_keys(array_filter(smModules(), function ($m) { return !empty($m['rare']); }));
same('Aufräumen: 30 Werkzeuge gelten als selten gebraucht', 30, count($rare));
same('Aufräumen: kein Werkzeug mit Sofort-Antwort dabei', [], array_values(array_filter($rare, function ($id) { return smModules()[$id]['instant'] !== null; })));
smToolAccessSave(['wetter' => 'login', 'zufall' => 'off']);
smToolRareSet(true);
same('Aufräumen: selten gebrauchte aus, der Rest wie eingestellt', [['off'], 'login', 'off', 'public'], [array_values(array_unique(array_map('smToolAccess', $rare))), smToolAccess('wetter'), smToolAccess('zufall'), smToolAccess('qr')]);
smToolRareSet(false);
same('Aufräumen rückgängig: Empfehlung zurück, eigene Einstellungen bleiben', ['public', 'login', 'login', 'off'], [smToolAccess('json'), smToolAccess('dns'), smToolAccess('wetter'), smToolAccess('zufall')]);
smToolAccessSave([]);
check('Tempo-Bremse: nach der erlaubten Zahl ist Schluss', smRateOk('test', 2, 60, null) && smRateOk('test', 2, 60, null) && !smRateOk('test', 2, 60, null) && smRateOk('test', 2, 60, $acct));
same('Netz: Verbindungen nur zu erlaubten Ports und öffentlichen Rechnern', ['blocked', 'blocked'], [smNetSocket('example.org', 22)[2], smNetSocket('127.0.0.1', 443)[2]]);

/* ---------- Bang-Prüfung (4.19): welche Suchadressen aussagekräftig sind, privates bleibt zu, kaputte werden markiert ---------- */
$pb = function (string $u, string $x = ''): array { $r = smBangProbe(['u' => $u, 'x' => $x, 'd' => 'example.org']) ?? []; return [$r['u'] ?? '', $r['judge'] ?? null]; };
same('Bang-Prüfung: Suchadresse mit ?q=', ['https://example.org/s?q=test', true], $pb('https://example.org/s?q={q}#x'));
same('Bang-Prüfung: /search/… im Pfad zählt', ['https://example.org/search/test', true], $pb('https://example.org/search/{q}'));
same('Bang-Prüfung: Begriff als Seitenname sagt nichts aus', ['https://example.org/test', false], $pb('https://example.org/{q}'));
same('Bang-Prüfung: Nummern sagen nichts aus', ['https://example.org/p?id=test', false], $pb('https://example.org/p?id={q}'));
same('Bang-Prüfung: Bang mit Muster nimmt die Startseite', ['https://example.org/', false], $pb('https://example.org/$1/$2', '(a) (b)'));
same('Bang-Prüfung: interne Suche wird nicht abgerufen', ['', null], $pb('/search?q={q}'));
$jobs = [['u' => 'https://127.0.0.1/'], ['u' => 'https://192.168.1.1/x'], ['u' => 'https://nas.local/'], ['u' => 'ftp://example.org/'], ['u' => 'https://example.org:22/'], ['u' => 'https://[::1]/']];
$seen = [];
smNetProbe(function () use (&$jobs) { return array_shift($jobs); }, function (array $j, int $st, string $err) use (&$seen) { $seen[] = $st . $err; }, ['budget' => 5]);
same('Bang-Prüfung: private Ziele, fremde Ports und Protokolle bleiben zu', ['0blocked', '0blocked', '0blocked', '0scheme', '0port', '0blocked'], $seen);
$bt = (string)smQ("SELECT t FROM bang_list WHERE t = main AND u LIKE 'https://%?%={q}%' AND x = '' ORDER BY t LIMIT 1 OFFSET 40")->fetchColumn();
smQ('INSERT OR REPLACE INTO bang_broken (t, status, at) VALUES (?, 404, 1)', [$bt]);
same('Bang-Prüfung: Filter „Suche nicht gefunden“ zeigt genau die markierten', [[$bt, 404]], array_map(function ($r) { return [$r['t'], $r['broken']]; }, smBangSearch('', $acct, 'mine', 'broken')['rows']));
check('Bang-Prüfung: markiert heißt nicht gelöscht', smBangFind($bt, $acct) !== null);
smQ('DELETE FROM bang_broken');

/* ---------- Komplettsicherung: Schnipsel und Bilder-Sammlungen (ab 4.18) sind dabei ---------- */
foreach (['users', 'notes', 'picsets'] as $tab) smQ('DELETE FROM ' . $tab);
smQ('INSERT INTO users (id, name, pass, is_admin, created_at) VALUES (1, ?, ?, 1, ?)', ['Admin', password_hash('geheim-123', PASSWORD_BCRYPT), time()]);
[$nid, $nerr] = smNoteCreate(1, json_encode(['v' => 2, 'iv' => 'AAAA', 'ct' => 'BBBB', 'salt' => 'CCCC']), 24, 3, true, 'Einkauf', str_repeat('a', 64));
$pid = smPicsetCreate(1, 'Urlaub', 'https://example.org/', [['u' => 'https://example.org/1.jpg', 't' => 'Strand'], ['u' => 'https://example.org/2.jpg']]);
$noteRow = smQ('SELECT * FROM notes WHERE id = ?', [$nid])->fetch();
$picRow = smQ('SELECT * FROM picsets WHERE id = ?', [$pid])->fetch();
$bak = json_decode((string)json_encode(smBackupData()), true);
check('Sicherung: Schnipsel und Sammlungen sind drin', $nerr === '' && count($bak['notes'] ?? []) === 1 && count($bak['picsets'] ?? []) === 1, $nerr);
smQ('DELETE FROM notes');
smQ('DELETE FROM picsets');
same('Sicherung: Einspielen klappt', '', smBackupRestore($bak));
same('Sicherung: Schnipsel kommt unverändert zurück', $noteRow, smQ('SELECT * FROM notes WHERE id = ?', [$nid])->fetch());
same('Sicherung: Bilder-Sammlung kommt unverändert zurück', $picRow, smQ('SELECT * FROM picsets WHERE id = ?', [$pid])->fetch());
$old = $bak;
unset($old['notes'], $old['picsets']);
smBackupRestore($old);
same('Sicherung bis 4.17 ohne Schnipsel: vorhandene bleiben stehen', [1, 1], [(int)smQ('SELECT COUNT(*) FROM notes')->fetchColumn(), (int)smQ('SELECT COUNT(*) FROM picsets')->fetchColumn()]);
$bad = $bak;
$bad['notes'][0]['user_id'] = 99;
$bad['picsets'][0]['id'] = '../x';
smBackupRestore($bad);
same('Sicherung: fremde Konten und kaputte Kennungen fallen weg', [0, 0], [(int)smQ('SELECT COUNT(*) FROM notes')->fetchColumn(), (int)smQ('SELECT COUNT(*) FROM picsets')->fetchColumn()]);

/* ---------- Abrechnung und Key-Test (4.21.1): nachgebauter Dienst auf diesem Rechner, nie eine echte Anfrage ---------- */
$port = function (): array { $s = stream_socket_server('tcp://127.0.0.1:0'); return [$s, (int)substr((string)strrchr((string)stream_socket_get_name($s, false), ':'), 1)]; };
[$s, $okPort] = $port();
[$mute, $mutePort] = $port();      // nimmt Verbindungen an, antwortet aber nie
[$s2, $deadPort] = $port();        // hier läuft gleich nichts mehr
fclose($s);
fclose($s2);
file_put_contents($tmp . '/dienst.php', <<<'PHP'
<?php
$t = function (int $code, string $msg, float $cost, $result) { return ['status_code' => 20000, 'tasks' => [['status_code' => $code, 'status_message' => $msg, 'cost' => $cost, 'result' => $result]]]; };
$a = [
    'dfs' => $t(20000, 'Ok.', 0.002, [['items' => [['type' => 'organic', 'title' => 'A', 'url' => 'https://example.org/']]]]),
    'dfs-geld' => $t(40200, 'Payment Required.', 0, null), 'dfs-konto' => $t(40104, 'Please verify your account.', 0, null), 'leer' => [],
    'pplx' => ['results' => [['title' => 'A', 'url' => 'https://example.org/', 'snippet' => 'B']]],
    'brave' => ['type' => 'search', 'web' => ['results' => [['title' => 'A', 'url' => 'https://example.org/']]]],
    'http500' => ['error' => 'kaputt'],
][explode('/', $_SERVER['REQUEST_URI'])[1]] ?? null;
if (isset($a['error'])) http_response_code(500);
header('Content-Type: application/json');
echo json_encode($a ?: new stdClass());
PHP
);
$srv = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $okPort, $tmp . '/dienst.php'], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $srvPipes);
for ($i = 0; $i < 50 && !($c = @fsockopen('127.0.0.1', $okPort)); $i++) usleep(100000);
if ($c) fclose($c);
$logOld = ini_set('error_log', $tmp . '/fehler.log');   // die absichtlichen Fehler nicht in die Ausgabe schreiben
$to = function (string $id, string $mode) use ($okPort, $mutePort, $deadPort): void {
    putenv('SM_API_BASE_' . strtoupper($id) . '=http://127.0.0.1:' . (['stumm' => $mutePort, 'weg' => $deadPort][$mode] ?? $okPort) . '/' . $mode . '/');
    smQ('DELETE FROM usage_log');
    smQ('DELETE FROM pstat');
    smExSet($id, 'usd', '');
};
$try = function (string $id, string $mode) use ($to): array {
    $to($id, $mode);
    $err = smProvTest($id, 'login:passwort');
    return [$err === '', round(smUsageSum($id, '2000-01-01'), 3), smPlanRealUsd($id)];
};
same('Key-Test DataForSEO: gültig, zählt eine Suche und den echten Preis', [true, 1.0, 0.002], $try('dataforseo', 'dfs'));
same('Key-Test DataForSEO: Guthaben leer trotz HTTP 200 fällt durch, kostet nichts', [false, 0.0, 0.0], $try('dataforseo', 'dfs-geld'));
same('Key-Test DataForSEO: Konto nicht bestätigt fällt durch', [false, 0.0, 0.0], $try('dataforseo', 'dfs-konto'));
check('Key-Test DataForSEO: Meldung nennt den Grund', strpos(smProvTest('dataforseo', 'login:passwort'), 'verify your account') !== false);
foreach (['dataforseo', 'perplexity', 'brave'] as $id) same('Key-Test ' . $id . ': leeres JSON ist keine Suche', false, $try($id, 'leer')[0]);
same('Key-Test Brave: gültig, zählt eine Suche', [true, 1.0], array_slice($try('brave', 'brave'), 0, 2));
smProvSet('perplexity', 'credit', json_encode(['b' => 5.0, 'at' => time(), 'd' => date('Y-m-d'), 't' => 0.0]));
same('Key-Test Perplexity: gültig, zählt Suche und Preis', [true, 1.0, 0.001], $try('perplexity', 'pplx'));
same('Key-Test Perplexity: geht vom eingetragenen Guthaben ab', 4.999, smPplxBalance()['balance']);

smProvSet('dataforseo', 'wait', '2');
$ask = function (string $id, string $mode) use ($to): array {
    $to($id, $mode);
    $err = '';
    try { smProvRun($id, smSearchParams('web', 'x', []), 1); } catch (SmSearchError $e) { $err = $e->getMessage(); }
    $wait = (int)smProvStat($id)['pause_until'] - time();
    return [$err, round(smUsageSum($id, '2000-01-01'), 3), $wait > 60 ? 'lang' : ($wait > 0 ? 'kurz' : 'keine')];
};
same('Suche: Antwort zählt eine Suche', ['', 1.0, 'keine'], $ask('dataforseo', 'dfs'));
same('Suche: zu langsam wird erkannt, bleibt gezählt, nur kurze Pause', [t('%s hat zu lange gebraucht.', 'DataForSEO (Google)'), 1.0, 'kurz'], $ask('dataforseo', 'stumm'));
same('Suche: Verbindung kam nicht zustande, wird gutgeschrieben', [t('%s ist gerade nicht erreichbar.', 'DataForSEO (Google)'), 0.0, 'lang'], $ask('dataforseo', 'weg'));
same('Suche: Fehler vom Dienst (HTTP 500) wird gutgeschrieben', 0.0, $ask('dataforseo', 'http500')[1]);
same('Suche: Fehler der Aufgabe trotz HTTP 200 wird gutgeschrieben', 0.0, $ask('dataforseo', 'dfs-geld')[1]);
smProvSet('dataforseo', 'wait', '');
smProvSet('perplexity', 'credit', '');
foreach (['DATAFORSEO', 'PERPLEXITY', 'BRAVE'] as $x) putenv('SM_API_BASE_' . $x);
smQ('DELETE FROM usage_log');
smQ('DELETE FROM pstat');
ini_set('error_log', (string)$logOld);
fclose($mute);
proc_terminate($srv);
proc_close($srv);

/* ---------- Installer: fehlende PHP-Erweiterungen ---------- */
$smi = function (string $missing) use ($tmp): string {
    @mkdir($tmp . '/smi');
    $f = $tmp . '/smi/installer.php';
    $src = (string)file_get_contents(dirname(__DIR__) . '/tools/installer-template.php');
    // Die Prüfung auf Erweiterungen durch eine eigene ersetzen, sonst läuft der Installer unverändert
    $src = str_replace("error_reporting(E_ALL);\n", "namespace SmTest;\nfunction extension_loaded(\$e) { return \$e !== '" . $missing . "'; }\nerror_reporting(E_ALL);\n", $src);
    file_put_contents($f, rtrim($src) . "\nindex.php\t" . hash('sha256', 'x') . "\t" . base64_encode('x') . "\n");
    return (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($f));
};
$ih = $smi('');
check('Installer: alles da, keine Warnung', strpos($ih, 'name="smi_go"') !== false && strpos($ih, 'openssl') === false && strpos($ih, 'mbstring') === false);
$ih = $smi('mbstring');
check('Installer: ohne mbstring geht es nicht weiter, mit Meldung', strpos($ih, 'name="smi_go"') === false && strpos($ih, 'mbstring') !== false);
$ih = $smi('openssl');
check('Installer: ohne openssl nur ein Hinweis, Installieren bleibt möglich', strpos($ih, 'name="smi_go"') !== false && strpos($ih, 'openssl') !== false);

if (is_dir($tmp)) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($tmp);
}

if ($fails) {
    fwrite(STDERR, "\n" . count($fails) . ' von ' . $count . " Prüfungen fehlgeschlagen:\n  ✗ " . implode("\n  ✗ ", $fails) . "\n\n");
    exit(1);
}
echo 'Alle ' . $count . " Prüfungen bestanden.\n";
