/* Suchmaschine – Werkzeug „Hash“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'Text, dessen Prüfsumme du brauchst': 'Text you need the checksum of',
    'optional: Schlüssel für HMAC': 'optional: key for HMAC',
    'optional: erwartete Prüfsumme zum Vergleichen': 'optional: expected checksum to compare',
    'Prüfsummen gehen nur über HTTPS.': 'Checksums only work over HTTPS.',
    'Passt! Stimmt mit %s überein.': 'Match! Same as %s.',
    'Passt nicht zu den berechneten Prüfsummen.': 'Does not match the computed checksums.',
    'Datei wählen oder hierher ziehen (bleibt im Browser)': 'Choose a file or drag it here (stays in the browser)',
    'Höchstens 1 GB.': 'At most 1 GB.',
    'Lese %s …': 'Reading %s …',
    'Vergleichen': 'Compare',
    'Prüfsummen': 'Checksums',
});
