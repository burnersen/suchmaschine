<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Drop“: Vermittlung für den Verbindungsaufbau. Zugang, Formular-Kennzeichen und Tempo hat der Kern schon geprüft.
 * Hier kommen nie Dateien oder Texte an, nur die kurzen Nachrichten, mit denen sich zwei Browser finden (siehe lib.php).
 */
return [
    'poll' => function (array $d, ?array $me): array {
        return smDropPoll($d, smClientIp());
    },
    'leave' => function (array $d, ?array $me): array {
        smDropLeave($d);
        return [];
    },
];
