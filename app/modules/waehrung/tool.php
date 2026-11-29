<?php defined('SM_VERSION') || exit;
/** Werkzeug „Währungen“: Haken für die Werkzeug-Seite und die Suche (siehe app/modules/README.md) */
return [
    // Knopf „Kurse jetzt abrufen“
    'open' => function (?array $me): void { if (($_GET['fx_refresh'] ?? '') === '1') smFxRates(true); },
    // Ohne JavaScript: Betrag, von, in → Anfrage wie im Suchfeld
    'query' => function (callable $g): string {
        $n = preg_replace('/[^\d.,\-]/', '', $g('n'));
        return $n !== '' && $g('from') !== '' && $g('to') !== '' ? $n . ' ' . mb_strtolower($g('from')) . ' in ' . mb_strtolower($g('to')) : '';
    },
    // Startdaten für die App (waehrung.js liest sie aus CF.boot.data): die Kurse, damit ohne Server gerechnet wird
    'boot' => function (?array $me): array {
        $fx = smFxRates();
        return ['rates' => $fx['rates'] + ['EUR' => 1.0], 'date' => $fx['date'] ?? '', 'fetched' => $fx['fetched'] ?? 0];
    },
    // Formular in der Sofort-Antwort (?card=waehrung&fx_a=…&fx_f=…&fx_t=…) → Suche
    'search' => function (callable $g): string {
        return $g('fx_a') !== '' && $g('fx_f') !== '' && $g('fx_t') !== '' ? mb_substr($g('fx_a') . ' ' . $g('fx_f') . ' in ' . $g('fx_t'), 0, 80) : '';
    },
];
