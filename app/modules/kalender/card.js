/* Suchmaschine – Werkzeug „Kalenderwoche und Jahreskalender“: die Uhr in der Sofort-Antwort „Datum und Uhrzeit“ läuft mit */
(function () {
'use strict';
var $$ = window.SM.$$;

function pad(n) { return (n < 10 ? '0' : '') + n; }
$$('[data-clock]').forEach(function (c) {
    setInterval(function () { var d = new Date(); c.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }, 1000);
});
})();
