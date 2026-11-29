<?php defined('SM_VERSION') || exit;
/** Werkzeug „Timer und Stoppuhr“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Timer und Stoppuhr',
    'desc'    => 'Mehrere Timer, Pomodoro, Intervalle, Runden, Wecker',
    'icon'    => '⏱️',
    'group'   => 'Zeit und Datum',
    'order'   => 10,
    'kw'      => 'timer stoppuhr wecker pomodoro intervall countdown',
    'bangs'   => ['timer' => 'min', 'stoppuhr' => ''],
    'access'  => 'public',
    'advice'  => 'Läuft ganz im Browser, der Server hat damit keine Arbeit. Kann öffentlich bleiben.',
    'app'     => true,
    'offline' => true,
    'uses'    => ['kit/time'],
    'scripts' => ['timer.js'],
    'instant' => 22,
    'card'    => ['scripts' => ['card.js']],
    'help'    => [
        ['Timer und Stoppuhr (mit Ton am Ende)', ['timer 5 min', 'timer 90 s', 'stoppuhr'], ['timer 5 min', 'timer 90 s', 'stopwatch']],
    ],
];
