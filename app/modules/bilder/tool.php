<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Bilder groß“: nur der Einstieg in der Übersicht und das Kürzel !bilder https://seite.
 * Die Seite selbst (Bilder einer Adresse, Sammlungen, Diashow) gehört zum Kern: ?a=pics, smPagePics() in app/lib/page_read.php.
 */
return [
    'open' => function (?array $me): void { smPagePics($me, false); exit; },
];
