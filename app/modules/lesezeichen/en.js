/* Suchmaschine – Werkzeug „Lesezeichen aufräumen“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'Lesezeichen-Datei (HTML) hierher ziehen oder klicken': 'Drag a bookmarks file (HTML) here or click',
    'Tote Links suchen': 'Find dead links',
    '%s Lesezeichen': '%s bookmarks',
    '%s doppelt': '%s duplicates',
    '%s werden entfernt': '%s will be removed',
    'Tote Links prüfen geht nach dem Anmelden.': 'Checking for dead links works after signing in.',
    'Bereinigte Datei herunterladen': 'Download cleaned file',
    'Lesezeichen': 'Bookmark',
    'Grund': 'Reason',
    'doppelt': 'duplicate',
    'tot (%s)': 'dead (%s)',
    'Nichts zum Aufräumen gefunden.': 'Nothing to clean up.',
    'Fertig. Die Datei im Browser über „Lesezeichen importieren“ einlesen.': 'Done. Load the file in your browser via “Import bookmarks”.',
    'So geht es: Im Browser die Lesezeichen als HTML-Datei exportieren (Firefox: Lesezeichen verwalten → Importieren und Sichern → Exportieren; Chrome/Edge: Lesezeichen-Manager → ⋮ → Exportieren). Hier einlesen, prüfen, bereinigte Datei herunterladen und wieder importieren.': 'How it works: export your bookmarks from the browser as an HTML file (Firefox: Manage bookmarks → Import and Backup → Export; Chrome/Edge: Bookmark manager → ⋮ → Export). Load it here, check it, download the cleaned file and import it again.',
    'Die Datei wird nur in deinem Browser gelesen. Zum Prüfen auf tote Links schickt der Browser nur die Adressen an deinen eigenen Server, gespeichert wird nichts.': 'The file is read only in your browser. To check for dead links the browser sends just the addresses to your own server, nothing is stored.',
});
