/* Suchmaschine – Werkzeug „JWT-Decoder“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'Nutzdaten': 'Payload',
    'optional: Schlüssel für HS256/384/512': 'optional: key for HS256/384/512',
    'Ein JWT besteht aus drei Teilen, getrennt durch Punkte.': 'A JWT consists of three parts separated by dots.',
    'Lässt sich nicht lesen: %s': 'Cannot be read: %s',
    'Abgelaufen am %s': 'Expired on %s',
    'Gültig bis %s': 'Valid until %s',
    'Erst gültig ab %s': 'Only valid from %s',
    'Unsigniert (alg: none). Niemals so akzeptieren!': 'Unsigned (alg: none). Never accept it like this!',
    'Signatur stimmt.': 'Signature is valid.',
    'Signatur stimmt NICHT.': 'Signature is NOT valid.',
    'Kopf': 'Header',
    'Das Token wird nur in deinem Browser zerlegt, nichts wird gesendet.': 'The token is only taken apart in your browser, nothing is sent.',
    'Signatur prüfen': 'Verify signature',
});
