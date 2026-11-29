<?php defined('SM_VERSION') || exit;
/** Werkzeug „Hash“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Hash',
    'desc'    => 'SHA-256, SHA-512, SHA-1, MD5, HMAC, auch von Dateien',
    'icon'    => '#️⃣',
    'group'   => 'Für Entwickler',
    'order'   => 30,
    'kw'      => 'hash sha256 md5 prüfsumme checksumme hmac datei',
    'new'     => true,
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['hash.js'],
];
