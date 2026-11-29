/* Suchmaschine – Werkzeug „Datumsrechner und Alter“: zeigt im Formular nur die Felder, die zur gewählten Rechnung gehören */
(function () {
'use strict';
var SM = window.SM, $ = SM.$, $$ = SM.$$;

$$('[data-datemode]').forEach(function (f) {
    function sync() {
        var m = (f.querySelector('input[name=m]:checked') || {}).value || 'diff';
        $$('[data-dm]', f).forEach(function (el) { el.hidden = el.getAttribute('data-dm').split(' ').indexOf(m) < 0; });
        var l = $('[data-dm-label]', f);
        if (l) l.textContent = l.getAttribute(m === 'age' ? 'data-l-age' : 'data-l-other');
    }
    f.addEventListener('change', sync);
    sync();
});
})();
