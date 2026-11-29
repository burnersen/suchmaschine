<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „passwort“, „passwort 32“, „passphrase“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (!preg_match('/^(passwort|password|passwort-?generator|password generator|pw|passphrase|kennwort)(\s+(\d{1,3}))?$/u', $l, $m)) return null;
    return ['type' => 'password', 'len' => isset($m[3]) ? max(6, min(128, (int)$m[3])) : 20, 'phrase' => $m[1] === 'passphrase'];
};
