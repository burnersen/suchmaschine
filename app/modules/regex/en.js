/* Suchmaschine – Werkzeug „Regex-Tester“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'Datum TT.MM.JJJJ': 'Date DD.MM.YYYY',
    'Text zum Testen': 'Text to test',
    'Ersetzen durch ($1, $2 …)': 'Replace with ($1, $2 …)',
    '%s Treffer': '%s matches',
    'Treffer': 'Match',
    'Gruppen': 'Groups',
    'Position': 'Position',
    'Ersetzen': 'Replace',
    'Ergebnis nach dem Ersetzen': 'Result after replacing',
    'Treffer im Text': 'Matches in the text',
    'Flags: g = alle Treffer, i = Groß/klein egal, m = ^ und $ je Zeile, s = Punkt passt auch auf Zeilenumbruch, u = Unicode. Läuft mit der Regex-Maschine deines Browsers (JavaScript).': 'Flags: g = all matches, i = ignore case, m = ^ and $ per line, s = dot also matches line breaks, u = Unicode. Uses your browser’s regex engine (JavaScript).',
});
