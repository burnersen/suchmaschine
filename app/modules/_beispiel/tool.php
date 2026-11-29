<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Beispiel“: Haken für die Werkzeug-Seite, alle freiwillig.
 *   query($g)   Felder des Formulars → Anfrage wie im Suchfeld, das Ergebnis zeigt $result('beispiel') in view.php
 *   boot($me)   Startdaten für die App (im Skript: CF.boot.data)
 *   open($me)   eigene Ausgabe vor der Seite (Datei zum Herunterladen, Weiterleitung)
 *   post($me)   Formular ohne JavaScript speichern (nur angemeldet, das Formular-Kennzeichen prüft der Kern)
 *   error($card)  Fehlertext statt der Karte zeigen
 *   search($g)  Formular in der Sofort-Antwort (?card=beispiel&…) → Suche
 */
return [
    'query' => function (callable $g): string {
        return $g('text') !== '' ? 'umdrehen ' . mb_substr($g('text'), 0, 200) : '';
    },
    'boot' => function (?array $me): array {
        return ['max' => 200];
    },
];
