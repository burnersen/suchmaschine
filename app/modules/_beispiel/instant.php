<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Beispiel“: Sofort-Antwort im Suchfeld („umdrehen hallo welt“). $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen.
 * Rückgabe: null (nicht zuständig, die Suche geht weiter) oder ['type' => …, …]. Die Antwort zeichnet card.php.
 */
return function (string $raw, string $l, ?array $me): ?array {
    if (!preg_match('/^(?:umdrehen|rückwärts|reverse)\s+(.{1,200})$/isu', $raw, $m)) return null;
    return ['type' => 'beispiel', 'text' => trim($m[1]), 'reversed' => smBeispielReverse(trim($m[1]))];
};
