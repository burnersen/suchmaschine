<?php defined('SM_VERSION') || exit;
/** Werkzeug „Text-Schnipsel“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Text-Schnipsel',
    'desc'    => 'Verschlüsselte Notiz per Link, auf Wunsch nach dem Lesen weg',
    'icon'    => '📝',
    'group'   => 'Sicherheit und Teilen',
    'order'   => 30,
    'kw'      => 'notiz einmal geheim verschlüsselt teilen burn after reading pastebin',
    'new'     => true,
    'bangs'   => ['notiz' => 'text', 'note' => 'text'],
    'account' => true,
    'advice'  => 'Speichert Daten im Konto und braucht darum immer eine Anmeldung. Abholen kann einen Schnipsel jeder, der den Link hat.',
    'app'     => true,
    'uses'    => ['cf/qr', 'cf/render', 'kit/share'],
    'scripts' => ['schnipsel.js'],
    'api'     => ['note_create' => ['rate' => [30, 300]], 'note_list', 'note_delete'],
];
