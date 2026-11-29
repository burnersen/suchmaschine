<?php defined('SM_VERSION') || exit;
/** Werkzeug „Cron-Erklärer“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Cron-Erklärer',
    'desc'    => 'Cron-Ausdruck in Klartext, die nächsten Läufe',
    'icon'    => '⏰',
    'group'   => 'Für Entwickler',
    'order'   => 70,
    'kw'      => 'cron crontab zeitplan erklären',
    'new'     => true,
    'bangs'   => ['cron' => 'text'],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/dev'],
    'scripts' => ['cron.js'],
];
