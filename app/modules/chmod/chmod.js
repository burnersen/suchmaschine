/* Suchmaschine – Werkzeug „chmod-Rechner“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, input } = CF;
const { kv, two } = CF.Dev;

CF.views.chmod = {
    mount(root) {
        let mode = parseInt(CF.ls.get('dev.chmod', '755'), 8);
        const num = input({ class: 'in big mono', value: mode.toString(8).padStart(3, '0'), maxlength: 4, style: { width: '7rem' } });
        const grid = el('div');
        const out = el('div', { class: 'stack' });
        function render() {
            CF.ls.set('dev.chmod', mode.toString(8));
            const who = [[T('Besitzer'), 6], [T('Gruppe'), 3], [T('Andere'), 0]], what = [[T('Lesen'), 4], [T('Schreiben'), 2], [T('Ausführen'), 1]];
            fill(grid, el('table', { class: 'tbl' }, el('tr', {}, el('th'), what.map(w => el('th', { text: w[0] }))),
                who.map(([n, sh]) => el('tr', {}, el('td', { text: n }), what.map(([, bit]) => el('td', {}, el('input', { type: 'checkbox', checked: !!(mode & (bit << sh)), onchange: e => { mode = e.target.checked ? mode | (bit << sh) : mode & ~(bit << sh); num.value = mode.toString(8).padStart(3, '0'); render(); } })))))),
                el('div', { class: 'row' }, [['SUID', 0o4000], ['SGID', 0o2000], ['Sticky', 0o1000]].map(([n, bit]) => CF.toggle(n, !!(mode & bit), v => { mode = v ? mode | bit : mode & ~bit; num.value = mode.toString(8).padStart(mode > 0o777 ? 4 : 3, '0'); render(); }))));
            const sym = ['r', 'w', 'x', 'r', 'w', 'x', 'r', 'w', 'x'].map((c, i) => (mode & (1 << (8 - i))) ? c : '-');
            if (mode & 0o4000) sym[2] = sym[2] === 'x' ? 's' : 'S';
            if (mode & 0o2000) sym[5] = sym[5] === 'x' ? 's' : 'S';
            if (mode & 0o1000) sym[8] = sym[8] === 'x' ? 't' : 'T';
            const oct = mode.toString(8).padStart(mode > 0o777 ? 4 : 3, '0');
            fill(out, el('div', { class: 'kv' }, [[T('Zahl'), oct], [T('Symbolisch'), '-' + sym.join('')], [T('Befehl'), 'chmod ' + oct + ' datei'], [T('Rekursiv nur Ordner'), 'find . -type d -exec chmod ' + oct + ' {} +']].map(([k, v]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v mono', text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))]).flat()),
                (mode & 0o002) ? CF.msg('warn', T('Für alle schreibbar: auf Webservern fast nie eine gute Idee.')) : null);
        }
        num.addEventListener('input', () => { if (/^[0-7]{3,4}$/.test(num.value)) { mode = parseInt(num.value, 8); render(); } });
        fill(root, two([el('div', { class: 'row' }, num, el('div', { class: 'chips' }, [['644', T('Dateien')], ['755', T('Ordner, Skripte')], ['600', T('privat')], ['700', T('privater Ordner')], ['775', T('Gruppe schreibt')]].map(([v, n]) => el('button', { type: 'button', class: 'chip', text: v + ' · ' + n, onclick: () => { mode = parseInt(v, 8); num.value = v; render(); } })))), grid], [out]));
        render();
    },
};
})();
