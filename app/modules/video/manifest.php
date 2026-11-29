<?php defined('SM_VERSION') || exit;
/** Werkzeug „Video“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Video Studio',
    'desc'    => 'Videos ohne Qualitätsverlust schneiden, verkleinern, umwandeln und Video-Links abspielen. Alles bleibt auf deinem Gerät',
    'icon'    => '🎬',
    'group'   => 'Alltag und Zufall',
    'order'   => 12,
    'kw'      => 'video studio schneiden schnitt cut trimmen kürzen werbung entfernen komprimieren verkleinern umwandeln konvertieren mp4 mov webm mkv h264 hevc av1 whatsapp abspielen player link vollbild',
    'new'     => true,
    'bangs'   => ['video' => 'u', 'schnitt' => 'u', 'videocut' => 'u', 'studio' => 'u'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser des Besuchers: Kein Video geht an deinen Server, es kostet weder Rechenzeit noch Speicher. Video-Links ruft der Browser direkt bei der fremden Adresse ab.',
    'app'     => true,
    'offline' => true,
    'media'   => true,
    'scripts' => ['mediabunny.js', 'video.js'],
    'styles'  => ['video.css'],
    'help'    => [['Video schneiden, verkleinern oder einen Video-Link abspielen', ['!video', '!video https://example.org/film.mp4'], ['!video', '!video https://example.org/movie.mp4']]],
];
