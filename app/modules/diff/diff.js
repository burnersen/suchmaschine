/* Suchmaschine – Werkzeug „Text vergleichen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { area, two } = CF.Dev;

function lcsDiff(a, b) {
    const n = a.length, m = b.length;
    if (n * m > 9e6) return null;
    const dp = Array.from({ length: n + 1 }, () => new Uint32Array(m + 1));
    for (let i = n - 1; i >= 0; i--) for (let j = m - 1; j >= 0; j--) dp[i][j] = a[i] === b[j] ? dp[i + 1][j + 1] + 1 : Math.max(dp[i + 1][j], dp[i][j + 1]);
    const out = [];
    let i = 0, j = 0;
    while (i < n && j < m) {
        if (a[i] === b[j]) { out.push(['=', a[i], b[j]]); i++; j++; }
        else if (dp[i + 1][j] >= dp[i][j + 1]) out.push(['-', a[i++]]);
        else out.push(['+', b[j++]]);
    }
    while (i < n) out.push(['-', a[i++]]);
    while (j < m) out.push(['+', b[j++]]);
    return out;
}
CF.views.diff = {
    mount(root) {
        const a = area(T('Ursprünglicher Text'), 12, CF.ls.get('dev.da', ''));
        const b = area(T('Geänderter Text'), 12, CF.ls.get('dev.db', ''));
        let ws = false, ic = false, mode = 'line';
        const out = el('div', { class: 'stack' });
        const norm = s => { if (ws) s = s.replace(/\s+/g, ' ').trim(); if (ic) s = s.toLowerCase(); return s; };
        function run() {
            CF.ls.set('dev.da', a.value.slice(0, 100000)); CF.ls.set('dev.db', b.value.slice(0, 100000));
            if (!a.value && !b.value) { fill(out); return; }
            const split = mode === 'line' ? s => s.split('\n') : s => s.split(/(\s+)/);
            const A = split(a.value), B = split(b.value);
            const d = lcsDiff(A.map(norm), B.map(norm));
            if (!d) { fill(out, CF.msg('warn', T('Die Texte sind zu groß für den Vergleich.'))); return; }
            // Originaltexte zurück zuordnen
            let ia = 0, ib = 0;
            const rows = d.map(([op]) => op === '=' ? ['=', A[ia++], B[ib++]] : op === '-' ? ['-', A[ia++]] : ['+', B[ib++]]);
            const add = rows.filter(r => r[0] === '+').length, del = rows.filter(r => r[0] === '-').length;
            const view = el('div', { class: 'out-box' });
            if (mode === 'line') rows.forEach(r => view.append(el('div', { class: r[0] === '+' ? 'diff-add' : r[0] === '-' ? 'diff-del' : '', text: (r[0] === '=' ? '  ' : r[0] + ' ') + (r[1] === '' ? ' ' : r[1]) })));
            else rows.forEach(r => view.append(el('span', { class: r[0] === '+' ? 'diff-add' : r[0] === '-' ? 'diff-del' : '', text: r[1] })));
            fill(out, el('div', { class: 'row' }, CF.badge(T('%s hinzugefügt', add), 'ok'), CF.badge(T('%s entfernt', del), 'danger'), add + del === 0 ? CF.badge(T('identisch'), 'info') : null), view);
        }
        [a, b].forEach(x => x.addEventListener('input', CF.debounce(run, 250)));
        fill(root, el('div', { class: 'stack lg' }, two([field(T('Vorher'), a)], [field(T('Nachher'), b)]),
            el('div', { class: 'row' }, CF.seg([['line', T('Zeilenweise')], ['word', T('Wortweise')]], mode, v => { mode = v; run(); }),
                CF.toggle(T('Leerzeichen ignorieren'), ws, v => { ws = v; run(); }), CF.toggle(T('Groß/klein ignorieren'), ic, v => { ic = v; run(); })), out));
        run();
    },
};
})();
