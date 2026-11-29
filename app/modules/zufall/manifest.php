<?php defined('SM_VERSION') || exit;
/** Werkzeug „Würfel, Münze, Lotto“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Würfel, Münze, Lotto',
    'desc'    => 'Echter Zufall vom Server, Lottozahlen, Karte ziehen, Ja/Nein',
    'icon'    => '🎲',
    'group'   => 'Alltag und Zufall',
    'order'   => 20,
    'kw'      => 'würfel münze zufall zufallszahl lotto eurojackpot karte',
    'access'  => 'public',
    'advice'  => 'Würfelt auf dem Server, ohne fremde Dienste. Öffentlich unbedenklich.',
    'instant' => 20,
    'card'    => ['scripts' => ['card.js']],
];
