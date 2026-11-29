/* Suchmaschine – Werkzeug „Countdown“: der Countdown in der Sofort-Antwort zählt jede Sekunde herunter */
(function () {
'use strict';
var $$ = window.SM.$$;

function pad(n) { return (n < 10 ? '0' : '') + n; }
$$('[data-countdown]').forEach(function (c) {
    var ts = parseInt(c.getAttribute('data-ts'), 10) * 1000;
    function tick() {
        var s = Math.max(0, Math.floor((ts - Date.now()) / 1000));
        if (!s) { c.textContent = c.getAttribute('data-l-done'); return; }
        c.textContent = Math.floor(s / 86400) + ' ' + c.getAttribute('data-l-days') + ' ' + pad(Math.floor(s % 86400 / 3600)) + ':' + pad(Math.floor(s % 3600 / 60)) + ':' + pad(s % 60);
    }
    tick(); setInterval(tick, 1000);
});
})();
