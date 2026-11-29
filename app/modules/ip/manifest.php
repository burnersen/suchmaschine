<?php defined('SM_VERSION') || exit;
/** Werkzeug „Meine IP und was Seiten sehen“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'   => 'Meine IP und was Seiten sehen',
    'desc'   => 'IP-Adresse, Browser, Sprache, Bildschirm, WebRTC',
    'icon'   => '🌐',
    'group'  => 'Netz und Web',
    'order'  => 10,
    'kw'     => 'ip adresse browser fingerprint user agent webrtc',
    'access' => 'public',
    'advice' => 'Zeigt nur, was der Besucher selbst mitschickt. Öffentlich unbedenklich.',
    'legacy' => ['app' => ['kit/net', 'tools/net']],
];
