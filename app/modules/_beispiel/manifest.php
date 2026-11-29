<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Beispiel“: Vorlage zum Abschauen. Der Unterstrich vor dem Ordnernamen schaltet es aus.
 * Zum Ausprobieren den Ordner in „beispiel“ umbenennen, zum Bauen eines neuen Werkzeugs kopieren.
 * Alle Angaben außer 'name' sind freiwillig. Die Anleitung dazu: app/modules/README.md
 */
return [
    'name'    => 'Beispiel: Text umdrehen',                     // Name in der Übersicht (Deutsch, Englisch steht in en.php)
    'desc'    => 'Dreht einen Text um und zählt Zeichen und Wörter',
    'icon'    => '🧩',
    'group'   => 'Alltag und Zufall',                           // Gruppe der Übersicht, eine neue Gruppe entsteht von selbst
    'order'   => 900,                                           // Platz in der Gruppe, kleine Zahl zuerst
    'kw'      => 'beispiel vorlage umdrehen rückwärts',         // Suchwörter für das Feld „Werkzeug finden“
    'new'     => true,                                          // Abzeichen „neu“
    'enabled' => true,                                          // false schaltet das Werkzeug aus (wie der Unterstrich am Ordner)
    'bangs'   => ['umdrehen' => 'text'],                        // Kürzel im Suchfeld: !umdrehen hallo öffnet ?tool=beispiel&text=hallo (!beispiel gibt es von selbst)
    'access'  => 'public',                                      // Empfehlung für die Verwaltung: 'public' oder 'login'
    'account' => false,                                         // true = braucht technisch immer ein Konto (nicht öffentlich schaltbar)
    'advice'  => 'Nur ein Beispiel. Rechnet kurz auf dem Server, ohne fremde Dienste zu fragen.',
    'app'     => true,                                          // Browser-App: lädt cf/ui.js, die Bausteine aus 'uses', die eigenen Skripte, cf/boot.js
    'uses'    => [],                                            // gemeinsame Bausteine, z. B. ['kit/calc'] oder ['cf/qr', 'cf/render']
    'scripts' => ['beispiel.js'],                               // eigene Skripte in diesem Ordner
    'styles'  => ['beispiel.css'],                              // eigene Stile in diesem Ordner
    'wasm'    => false,                                         // true erlaubt WebAssembly in der CSP (Scan-Engine)
    'camera'  => false,                                         // true erlaubt die Kamera auf der Seite des Werkzeugs
    'api'     => ['count' => ['rate' => [20, 60]]],             // Aktionen aus api.php: höchstens 20 Aufrufe in 60 Sekunden, 'login' => true = nur mit Konto
    'instant' => 40,                                            // Sofort-Antwort aus instant.php, Reihenfolge: kleine Zahl zuerst (der Rechner hat 90)
    'card'    => ['scripts' => [], 'styles' => []],             // was die Sofort-Antwort (card.php) zusätzlich braucht
    'help'    => [['Beispiel: Text umdrehen', ['umdrehen hallo welt'], ['reverse hello world']]],   // Zeile in der Hilfe unter „Sofort-Antworten“
];
