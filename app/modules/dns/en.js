/* Suchmaschine – Werkzeug „DNS-Abfrage“: englische Texte der App (Deutsch steht im Code, T('…')).
   Texte, die auch gemeinsame Bausteine oder andere Werkzeuge benutzen, stehen in app/assets/cf/en.js und app/assets/kit/en.js */
window.CF = window.CF || {};
CF.EN = Object.assign(CF.EN || {}, {
    'E-Mail-Sicherheit': 'Email security',
    '%s Mailserver (MX)': '%s mail servers (MX)',
    'Kein Mailserver eingetragen.': 'No mail server listed.',
    'Kein SPF-Eintrag: Fremde können leichter E-Mails im Namen dieser Domain fälschen.': 'No SPF record: others can more easily forge emails in the name of this domain.',
    'nur beobachten (p=none)': 'monitor only (p=none)',
    'Kein DMARC-Eintrag.': 'No DMARC record.',
    'Typ': 'Type',
    'Keine Einträge gefunden.': 'No records found.',
    'WHOIS': 'WHOIS',
    'Gefragt wird der DNS-Server, den dieser Server benutzt. Auch eine IP-Adresse geht (Reverse DNS).': 'The DNS server this server uses is asked. An IP address works too (reverse DNS).',
});
