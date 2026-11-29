/* Suchmaschine – Werkzeug „Link-Checker“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'tot': 'dead',
    'umgeleitet': 'redirected',
    'im Internet Archive': 'in the Internet Archive',
    'Links prüfen': 'Check links',
    '%s geprüft': '%s checked',
    '%s umgeleitet': '%s redirected',
    'Adressen, eine pro Zeile (oder einfach Text mit Links hineinkopieren)': 'Addresses, one per line (or just paste text containing links)',
    'bis zu 200 Links, je 50 parallel': 'up to 200 links, 50 at a time',
    'Als tot gelten 404, 410, nicht vorhandene Domains und Verbindungsfehler. Manche Seiten sperren automatische Abrufe (403, 429), die sind deshalb nicht automatisch kaputt.': 'Dead means 404, 410, non-existent domains and connection errors. Some sites block automated requests (403, 429), so those are not necessarily broken.',
});
