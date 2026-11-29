/* Suchmaschine – Werkzeug „.htpasswd-Generator“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'Benutzer': 'User',
    'Benutzername': 'Username',
    'Zeile erzeugen': 'Create line',
    'Geschützter Bereich': 'Protected area',
    'Den Pfad bei AuthUserFile durch den echten, absoluten Pfad auf deinem Webspace ersetzen. Die .htpasswd am besten außerhalb des öffentlichen Ordners ablegen.': 'Replace the path at AuthUserFile with the real, absolute path on your web space. Ideally keep the .htpasswd outside the public folder.',
    'Passwort erzeugen': 'Generate password',
    'bcrypt (empfohlen)': 'bcrypt (recommended)',
    'SHA-1 (alt)': 'SHA-1 (old)',
    'bcrypt rechnet dein eigener Server (password_hash), das Passwort wird nicht gespeichert.': 'Your own server computes bcrypt (password_hash), the password is not stored.',
});
