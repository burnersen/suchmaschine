/* Suchmaschine – Werkzeug „JSON“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field, input, select } = CF;
const { area, outBox, copyBtn, two } = CF.Dev;

function jsonToCsv(v) {
    const rows = Array.isArray(v) ? v : [v];
    const cols = [];
    rows.forEach(r => { if (r && typeof r === 'object') Object.keys(r).forEach(k => { if (cols.indexOf(k) < 0) cols.push(k); }); });
    if (!cols.length) throw new Error(T('Für CSV braucht es eine Liste von Objekten.'));
    return [cols].concat(rows.map(r => cols.map(c => { const x = r ? r[c] : ''; return x && typeof x === 'object' ? JSON.stringify(x) : x; })));
}
CF.views.json = {
    mount(root, params) {
        const inp = area('{"name": "Beispiel", "werte": [1, 2, 3]}', 14, params.text || CF.ls.get('dev.json', ''));
        const out = outBox();
        const status = el('div');
        let indent = '  ', sortKeys = false, lastOut = '';
        const sortDeep = v => Array.isArray(v) ? v.map(sortDeep) : v && typeof v === 'object' ? Object.keys(v).sort().reduce((o, k) => { o[k] = sortDeep(v[k]); return o; }, {}) : v;
        function parse() {
            const s = inp.value.trim();
            if (!s) { fill(status); out.textContent = ''; return null; }
            try {
                const v = JSON.parse(s);
                fill(status, CF.msg('ok', T('Gültiges JSON · %s', Array.isArray(v) ? T('Liste mit %s Einträgen', v.length) : v && typeof v === 'object' ? T('Objekt mit %s Schlüsseln', Object.keys(v).length) : typeof v)));
                return v;
            } catch (e) {
                const m = /position (\d+)/.exec(e.message);
                let where = '';
                if (m) { const pos = +m[1]; const before = s.slice(0, pos); where = ' · ' + T('Zeile %s, Spalte %s', before.split('\n').length, pos - before.lastIndexOf('\n')); }
                fill(status, CF.msg('danger', T('Kein gültiges JSON: %s', e.message) + where));
                return undefined;
            }
        }
        function run(mode) {
            CF.ls.set('dev.json', inp.value.slice(0, 200000));
            let v = parse();
            if (v === undefined || v === null && !inp.value.trim()) return;
            if (sortKeys) v = sortDeep(v);
            if (mode === 'min') lastOut = JSON.stringify(v);
            else if (mode === 'csv') { try { lastOut = CF.csv(jsonToCsv(v)).replace(/^﻿/, ''); } catch (e) { fill(status, CF.msg('warn', e.message)); return; } }
            else lastOut = JSON.stringify(v, null, indent);
            out.textContent = lastOut;
        }
        inp.addEventListener('input', CF.debounce(() => run('fmt'), 300));
        fill(root, two(
            [field(T('Eingabe'), inp), el('div', { class: 'row' },
                btn(T('Formatieren'), 'btn-primary', () => run('fmt'), 'wand'), btn(T('Verkleinern'), 'btn-second', () => run('min'), 'zoom'),
                btn('CSV', 'btn-second', () => run('csv'), 'grid'),
                select([['  ', T('2 Leerzeichen')], ['    ', T('4 Leerzeichen')], ['\t', 'Tab']], indent, v => { indent = v; run('fmt'); }, { style: { width: 'auto' } }),
                CF.toggle(T('Schlüssel sortieren'), false, v => { sortKeys = v; run('fmt'); })), status],
            [field(T('Ergebnis'), out), el('div', { class: 'row' }, copyBtn(() => lastOut), btn(T('Herunterladen'), 'btn-ghost btn-sm', () => CF.download('daten.' + (lastOut.trim()[0] === '{' || lastOut.trim()[0] === '[' ? 'json' : 'csv'), new Blob([lastOut], { type: 'text/plain' })), 'download'))]));
        run('fmt');
    },
};
})();
