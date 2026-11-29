<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Kurzlinks“: Aktionen der Schnittstelle (Aufruf aus kurzlinks.js, das QR-Studio legt damit dynamische Codes an).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi). Das Werkzeug braucht immer ein Konto, $me ist hier also nie null.
 */
$save = function (array $d, array $me, bool $new): array {
    if (smSetting('shortener') !== '1') throw new SmFail(t('Kurzlinks sind ausgeschaltet.'));
    $o = [];
    foreach (['url', 'code', 'note', 'pass'] as $k) if (array_key_exists($k, $d)) $o[$k] = is_string($d[$k]) ? $d[$k] : '';
    foreach (['max_hits', 'active', 'strip', 'title'] as $k) if (array_key_exists($k, $d)) $o[$k] = (int)$d[$k];
    if (array_key_exists('expires', $d)) {
        $e = is_string($d['expires']) ? trim($d['expires']) : '';
        $o['expires'] = $e === '' ? 0 : (preg_match('/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', $e) ? (int)strtotime(str_replace('T', ' ', $e) . (strlen($e) === 10 ? ' 23:59:59' : '')) : 0);
    }
    if ($new) {
        [$code, $err] = smShortCreate($me['id'], (string)($o['url'] ?? ''), $o + ['title' => 1]);
        if ($err !== '') throw new SmFail($err);
    } else {
        $code = smApiStr($d, 'old', 40);
        $err = smShortUpdate($me['id'], $code, $o);
        if ($err !== '') throw new SmFail($err);
        if (!empty($o['code'])) $code = (string)$o['code'];
    }
    $row = smQ('SELECT * FROM shortlinks WHERE code = ? AND user_id = ?', [$code, $me['id']])->fetch();
    return ['link' => $row ? smShortPublic($row) : null];
};
return [
    'short_list' => function (array $d, ?array $me): array {
        return ['links' => smShortList($me['id']), 'on' => smSetting('shortener') === '1'];
    },
    'short_create' => function (array $d, ?array $me) use ($save): array { return $save($d, $me, true); },
    'short_update' => function (array $d, ?array $me) use ($save): array { return $save($d, $me, false); },
    'short_delete' => function (array $d, ?array $me): array {
        smShortDelete($me['id'], smApiStr($d, 'code', 40));
        return [];
    },
    'short_stats' => function (array $d, ?array $me): array {
        return ['days' => smShortStats($me['id'], smApiStr($d, 'code', 40), (int)smApiStr($d, 'days', 4) ?: 30)];
    },
    // Alle Ziele prüfen: tot, umgeleitet, ok
    'short_check' => function (array $d, ?array $me): array {
        return smShortCheck($me['id']) + ['links' => smShortList($me['id'])];
    },
];
