<?php defined('SM_VERSION') || exit;
/** Werkzeug „Bilder groß“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Bilder groß',
    'desc'    => 'Bilder jeder Seite randlos und als Diashow, Sammlungen fürs Vorführen',
    'icon'    => '🖼️',
    'group'   => 'Alltag und Zufall',
    'order'   => 10,
    'kw'      => 'bilder groß vollbild diashow slideshow sammlung galerie fotos präsentation',
    'new'     => true,
    'bangs'   => ['bilder' => 'u', 'bild' => 'u', 'pics' => 'u', 'diashow' => 'u', 'slideshow' => 'u'],
    'account' => true,
    'advice'  => 'Holt fremde Seiten über deinen Server und speichert Sammlungen im Konto. Braucht darum immer eine Anmeldung.',
    'legacy'  => [],
];
