<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Beispiel“: Aktionen der Schnittstelle. Aufruf aus beispiel.js mit CF.api('count', { text }).
 * Bevor diese Funktionen laufen, hat der Kern geprüft: POST mit Formular-Kennzeichen, Zugang des Werkzeugs, Anmeldung, Tempo.
 * Rückgabe = Daten für die App ({ok: true} kommt von selbst dazu). Fehler für den Benutzer: throw new SmFail(t('…')).
 * Abrufe ins Netz nur über den Kern: smNetChain(), smNetOnce(), smNetSocket() für Adressen von Besuchern, smFetchJson() für feste Adressen.
 */
return [
    'count' => function (array $d, ?array $me): array {
        $text = smApiStr($d, 'text', 200);
        if ($text === '') throw new SmFail(t('Bitte einen Text eingeben.'));
        return ['chars' => mb_strlen($text), 'words' => count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [])];
    },
];
