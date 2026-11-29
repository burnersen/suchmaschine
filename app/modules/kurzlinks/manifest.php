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
    'legacy'  => ['app' => ['cf/qr', 'cf/render', 'tools/share']],
];
