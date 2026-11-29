<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kurzlinks“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Kurzlinks',
    'desc'    => 'Lange Adressen kurz machen, mit Wunschname, Ablauf und Statistik',
    'icon'    => '🔗',
    'group'   => 'Sicherheit und Teilen',
    'order'   => 20,
    'kw'      => 'kurzlink shortener url kürzen link qr dynamisch',
    'bangs'   => ['kurz' => 'url', 'short' => 'url'],
    'account' => true,
    'advice'  => 'Speichert Daten im Konto und braucht darum immer eine Anmeldung.',
    'app'     => true,
    'uses'    => ['cf/qr', 'cf/render', 'kit/share'],
    'scripts' => ['kurzlinks.js'],
    'api'     => ['short_list', 'short_create' => ['rate' => [60, 300]], 'short_update', 'short_delete', 'short_stats', 'short_check' => ['rate' => [6, 300]]],
    'instant' => 18,
    'help'    => [
        ['Kurzlink anlegen (mit Konto)', ['kurz https://example.org/ein/langer/pfad'], ['short https://example.org/a/long/path']],
    ],
];
