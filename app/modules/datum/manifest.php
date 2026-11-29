<?php defined('SM_VERSION') || exit;
/** Werkzeug „Datumsrechner und Alter“. Was die Angaben bedeuten, steht in app/modules/README.md. */
return [
    'name'    => 'Datumsrechner und Alter',
    'desc'    => 'Tage, Arbeitstage, plus und minus, Wochentag',
    'icon'    => '📅',
    'group'   => 'Zeit und Datum',
    'order'   => 30,
    'kw'      => 'datum tage zwischen arbeitstage alter wochentag',
    'access'  => 'public',
    'advice'  => 'Rechnet kurz auf dem Server, ohne fremde Dienste zu fragen. Öffentlich unbedenklich.',
    'scripts' => ['form.js'],
    'instant' => 30,
];
