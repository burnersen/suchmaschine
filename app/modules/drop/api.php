<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Drop“: Vermittlung für den Verbindungsaufbau. Zugang, Formular-Kennzeichen und Tempo hat der Kern schon geprüft.
 * Hier kommen nie Dateien oder Texte an, nur die kurzen Nachrichten, mit denen sich zwei Browser finden (siehe lib.php).
 */
return [
    'poll' => function (array $d, ?array $me): array {
        // Mit Konto zählt der Kontoname (den kann sich niemand ausdenken), ohne Konto der Name, den sich der Browser gemerkt hat
        if ($me) $d['name'] = (string)$me['name'];
        return smDropPoll($d, smClientIp()) + ['name' => $me ? (string)$me['name'] : ''];
    },
    'leave' => function (array $d, ?array $me): array {
        smDropLeave($d);
        return [];
    },
];
