<?php defined('SM_VERSION') || exit;
/** Werkzeug „Wetter“: Haken für die Werkzeug-Seite und die Suche (alle freiwillig, siehe app/modules/README.md) */
return [
    // Felder des Formulars → Anfrage wie im Suchfeld. Unter Werkzeuge gibt es dazu Stunden, 7 Tage und Warnungen.
    'query' => function (callable $g): string {
        $GLOBALS['sm_weather_more'] = true;
        return $g('ort') !== '' ? 'wetter ' . mb_substr($g('ort'), 0, 60) : '';
    },
    // Fehler (Ort nicht gefunden, Dienste antworten nicht) als Meldung statt als Karte, außer es fehlt nur der Ort
    'error' => function (array $card): string {
        return ($card['error'] ?? '') !== '' && $card['error'] !== 'noplace' ? (string)$card['error'] : '';
    },
    // Formular in der Sofort-Antwort (?card=wetter&q=Ort) → Suche
    'search' => function (callable $g): string {
        return $g('q') !== '' ? (smLang() === 'de' ? 'wetter ' : 'weather ') . $g('q') : '';
    },
];
