<?php defined('SM_VERSION') || exit;
/** Werkzeug „Drop“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Drop: Dateien senden',
    'desc'    => 'Dateien und Texte direkt von Gerät zu Gerät, ohne Umweg über den Server',
    'icon'    => '📡',
    'group'   => 'Sicherheit und Teilen',
    'order'   => 40,
    'kw'      => 'drop senden p2p airdrop pairdrop snapdrop datei dateien übertragen teilen handy wlan webrtc zwischenablage',
    'new'     => true,
    'bangs'   => ['drop' => 'room', 'senden' => 'room', 'p2p' => 'room'],
    'access'  => 'public',
    'advice'  => 'Der Server vermittelt nur kurz den Verbindungsaufbau, Dateien und Texte laufen direkt zwischen den Geräten. Kann öffentlich bleiben, dann braucht das zweite Gerät kein Konto.',
    'app'     => true,
    'uses'    => ['cf/qr', 'cf/render'],
    'scripts' => ['drop.js'],
    'styles'  => ['drop.css'],
    // Tempo: Gäste werden pro Adresse gezählt, im selben WLAN teilen sich also alle Geräte einen Topf. Darum großzügig,
    // die Menge der Daten begrenzt lib.php (Geräte pro Lobby und Raum, Nachrichten pro Gerät, Größe).
    'api'     => ['poll' => ['rate' => [1800, 300]], 'leave' => ['rate' => [120, 300]]],
];
