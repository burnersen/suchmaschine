<?php defined('SM_VERSION') || exit;
/** Werkzeug „Passwort-Generator“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'   => 'Passwort-Generator',
    'desc'   => 'Passwörter, Passphrasen, PINs und Tokens, mit Stärke-Check',
    'icon'   => '🔑',
    'group'  => 'Sicherheit und Teilen',
    'order'  => 10,
    'kw'     => 'passwort password passphrase pin sicher generator stärke entropie',
    'bangs'  => ['pw' => '', 'password' => ''],
    'access' => 'public',
    'advice' => 'Läuft ganz im Browser, kein Passwort verlässt das Gerät. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'scripts' => ['words.js', 'passwort.js'],
    'instant' => 14,
    'card'    => ['scripts' => ['card.js']],
    'help'    => [
        ['Passwort-Generator (läuft nur im Browser)', ['passwort', 'passwort 32', 'passphrase'], ['password', 'password 32', 'passphrase']],
    ],
];
