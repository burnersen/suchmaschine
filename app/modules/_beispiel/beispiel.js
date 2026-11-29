/* Suchmaschine – Werkzeug „Beispiel“: die App im Browser. Sie hängt sich als CF.views.<id> ein, cf/boot.js startet sie.
   Bausteine aus app/assets/cf/ui.js: el (Element bauen), fill (Inhalt ersetzen), btn, input, T (Text übersetzen),
   CF.api (eigene Schnittstelle), CF.ls (merken im Browser), CF.copy, CF.toast, CF.boot.data (Startdaten aus tool.php). */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, input } = CF;

CF.views.beispiel = {
    /** root = der leere Kasten der App, params = Werte aus der Adresse (?text=…) oder von CF.go('beispiel', { text }) */
    mount(root, params) {
        const max = (CF.boot.data && CF.boot.data.max) || 200;
        const inp = input({ class: 'in big', placeholder: T('Text eingeben'), maxlength: max, value: params.text || CF.ls.get('beispiel.text', '') });
        const out = el('div', { class: 'beispiel-out' });
        const info = el('div', { class: 'small muted' });
        const show = () => { CF.ls.set('beispiel.text', inp.value); out.textContent = Array.from(inp.value).reverse().join(''); };
        inp.addEventListener('input', show);
        const count = btn(T('Auf dem Server zählen'), 'btn-second', async () => {
            try {
                const r = await CF.api('count', { text: inp.value });
                info.textContent = T('%s Zeichen, %s Wörter', r.chars, r.words);
            } catch (e) { info.textContent = e.message; }
        }, 'hash');
        fill(root, el('div', { class: 'stack lg' }, inp, out, el('div', { class: 'row' }, btn(T('Kopieren'), 'btn-primary', () => CF.copy(out.textContent), 'copy'), count), info));
        show();
        CF.focus(inp);
    },
};
})();
