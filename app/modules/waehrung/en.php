<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Währungen“: englische Texte. Im Code stehen alle Texte auf Deutsch, zum Beispiel t('…').
 * Links der deutsche Text genau wie im Code, rechts die Übersetzung. Platzhalter wie %s und %d bleiben in derselben Reihenfolge.
 * Texte, die auch der Kern oder andere Werkzeuge benutzen, stehen in app/lang/en.php.
 */
return [
    'Währungen' => 'Currencies',
    'Währungen (Kurse der EZB, einmal am Tag aktualisiert)' => 'Currencies (ECB rates, updated once a day)',
    'Währungsrechner' => 'Currency converter',
    'Betrag' => 'Amount',
    'Nach' => 'To',
    'Die Wechselkurse sind gerade nicht abrufbar.' => 'Exchange rates cannot be fetched right now.',
    'Referenzkurs der EZB vom %s, abgerufen %s. Wird einmal am Tag nach der Veröffentlichung der EZB (gegen 16 Uhr) neu geholt.' => 'ECB reference rate of %s, retrieved %s. Fetched again once a day after the ECB publishes (around 4 pm CET).',
    'Holt sofort den neuesten Stand der EZB' => 'Fetches the latest ECB rates right now',
    'Kurse jetzt abrufen' => 'Fetch rates now',
    'Tageskurse der EZB, mehrere Währungen, Kursverlauf' => 'Daily ECB rates, several currencies, rate history',
    'Bitte eine Währung außer Euro wählen.' => 'Please choose a currency other than euro.',
    'Die EZB hat gerade keinen Kursverlauf geliefert.' => 'The ECB did not deliver a rate history just now.',
    'Die Kurse holt der Server einmal am Tag von der EZB, mehr Last entsteht nicht. Der Kursverlauf bleibt Konten vorbehalten. Öffentlich unbedenklich.' => 'The server fetches the rates from the ECB once a day, there is no further load. The rate history is reserved for accounts. Safe to make public.',
];
