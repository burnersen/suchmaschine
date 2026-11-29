<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „qr https://example.org“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(qr|qr-?code)\s+(.+)$/isu', $raw, $m)) {
        $text = trim($m[2]);
        if ($text !== '' && strlen($text) <= SM_QR_MAX) return ['type' => 'qr', 'text' => $text];
    }
    return null;
};
