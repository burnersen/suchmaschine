<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Header und Weiterleitungen“: englische Texte. Im Code stehen alle Texte auf Deutsch, zum Beispiel t('…').
 * Links der deutsche Text genau wie im Code, rechts die Übersetzung. Platzhalter wie %s und %d bleiben in derselben Reihenfolge.
 * Texte, die auch der Kern oder andere Werkzeuge benutzen, stehen in app/lang/en.php.
 */
return [
    'Header und Weiterleitungen' => 'Headers and redirects',
    'HTTP-Kopfzeilen, Weiterleitungskette, Sicherheits-Check' => 'HTTP headers, redirect chain, security check',
    'Fehlt: Browser könnten auch unverschlüsselt verbinden.' => 'Missing: browsers might also connect unencrypted.',
    'Fehlt: schützt gegen eingeschleuste Skripte (XSS).' => 'Missing: protects against injected scripts (XSS).',
    'Fehlt: sollte „nosniff“ sein.' => 'Missing: should be “nosniff”.',
    'über CSP frame-ancestors geregelt' => 'handled via CSP frame-ancestors',
    'Fehlt: Seite kann in fremde Rahmen eingebettet werden (Clickjacking).' => 'Missing: the page can be embedded in foreign frames (clickjacking).',
    'Fehlt: der Browser nimmt dann meist strict-origin-when-cross-origin.' => 'Missing: browsers then usually use strict-origin-when-cross-origin.',
    'Fehlt: regelt Kamera, Mikrofon, Standort und Co.' => 'Missing: controls camera, microphone, location and so on.',
    'Fehlt (optional).' => 'Missing (optional).',
    'Verrät Software und Version: %s' => 'Reveals software and version: %s',
];
