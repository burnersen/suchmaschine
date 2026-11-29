/* Suchmaschine – Werkzeug „Zinsen, Sparplan, Kredit“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { num, fmt, money, numIn, two } = CF.Calc;

CF.views.finanzen = {
    mount(root) {
        let mode = CF.ls.get('fin.mode', 'save');
        const box = el('div', { class: 'stack' }), out = el('div', { class: 'stack' });
        const get = (k, d) => CF.ls.get('fin.' + k, d);
        function f(k, label, d, hint) { const i = numIn(get(k, d)); i.addEventListener('input', () => { CF.ls.set('fin.' + k, i.value); calc(); }); return [field(label, i, hint), () => num(i.value)]; }
        let inputs = {};
        function render() {
            CF.ls.set('fin.mode', mode);
            const defs = {
                save: [['start', T('Startkapital'), '1000'], ['rate', T('Monatliche Sparrate'), '100'], ['p', T('Zinssatz pro Jahr in %'), '5'], ['years', T('Laufzeit in Jahren'), '20'], ['dyn', T('Jährliche Erhöhung der Rate in %'), '0', T('Dynamik')]],
                loan: [['amount', T('Kreditsumme'), '20000'], ['p', T('Sollzins pro Jahr in %'), '6,5'], ['years', T('Laufzeit in Jahren'), '5']],
                double: [['p', T('Zinssatz pro Jahr in %'), '7']],
            }[mode];
            inputs = {};
            fill(box, defs.map(([k, l, d, h]) => { const [fd, g] = f(mode + k, l, d, h); inputs[k] = g; return fd; }));
            calc();
        }
        function calc() {
            const v = k => inputs[k] ? inputs[k]() : NaN;
            if (mode === 'save') {
                const s = v('start') || 0, r = v('rate') || 0, p = (v('p') || 0) / 100, n = Math.round(v('years') || 0), dyn = (v('dyn') || 0) / 100;
                if (n <= 0 || n > 100) { fill(out); return; }
                let bal = s, paid = s, rate = r;
                const rows = [];
                for (let y = 1; y <= n; y++) {
                    for (let m = 0; m < 12; m++) { bal += rate; paid += rate; bal *= Math.pow(1 + p, 1 / 12); }
                    rows.push([y, paid, bal]);
                    rate *= 1 + dyn;
                }
                fill(out, el('div', { class: 'kv' }, [[T('Endkapital'), money(bal), true], [T('Eingezahlt'), money(paid)], [T('Zinsen'), money(bal - paid)]].map(([k, val, st]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v' + (st ? ' strong' : ''), text: val }), el('div', { class: 'a' })]).flat()),
                    finBars(rows), el('div', { class: 'tbl-wrap', style: { maxHeight: '20rem', overflow: 'auto' } }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: T('Jahr') }), el('th', { class: 'num', text: T('Eingezahlt') }), el('th', { class: 'num', text: T('Kapital') })),
                        rows.map(r => el('tr', {}, el('td', { text: r[0] }), el('td', { class: 'num', text: money(r[1]) }), el('td', { class: 'num', text: money(r[2]) }))))),
                    el('p', { class: 'tiny faint', text: T('Monatliche Einzahlung, monatliche Verzinsung (konformer Zins), ohne Steuern und Kosten.') }));
            } else if (mode === 'loan') {
                const a = v('amount'), p = (v('p') || 0) / 100 / 12, n = Math.round((v('years') || 0) * 12);
                if (!(a > 0) || n <= 0 || n > 600) { fill(out); return; }
                const rate = p ? a * p / (1 - Math.pow(1 + p, -n)) : a / n;
                let rest = a;
                const rows = [];
                let yInt = 0, yTil = 0;
                for (let m = 1; m <= n; m++) { const z = rest * p, t = rate - z; rest -= t; yInt += z; yTil += t; if (m % 12 === 0 || m === n) { rows.push([Math.ceil(m / 12), yInt, yTil, Math.max(0, rest)]); yInt = 0; yTil = 0; } }
                fill(out, el('div', { class: 'kv' }, [[T('Monatliche Rate'), money(rate), true], [T('Zinsen gesamt'), money(rate * n - a)], [T('Zurückgezahlt gesamt'), money(rate * n)]].map(([k, val, st]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v' + (st ? ' strong' : ''), text: val }), el('div', { class: 'a' })]).flat()),
                    el('div', { class: 'tbl-wrap', style: { maxHeight: '20rem', overflow: 'auto' } }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: T('Jahr') }), el('th', { class: 'num', text: T('Zinsen') }), el('th', { class: 'num', text: T('Tilgung') }), el('th', { class: 'num', text: T('Restschuld') })),
                        rows.map(r => el('tr', {}, el('td', { text: r[0] }), el('td', { class: 'num', text: money(r[1]) }), el('td', { class: 'num', text: money(r[2]) }), el('td', { class: 'num', text: money(r[3]) }))))),
                    el('p', { class: 'tiny faint', text: T('Annuitätendarlehen mit gleichbleibender Monatsrate. Ohne Gebühren, ohne Sondertilgung.') }));
            } else {
                const p = v('p');
                if (!(p > 0)) { fill(out); return; }
                fill(out, el('div', { class: 'big-num', text: T('%s Jahre', fmt(Math.log(2) / Math.log(1 + p / 100), 1)) }), el('p', { class: 'small muted', text: T('So lange dauert es, bis sich Geld bei %s % Zinsen pro Jahr verdoppelt. Faustregel: 72 geteilt durch den Zinssatz = %s.', fmt(p), fmt(72 / p, 1)) }));
            }
        }
        fill(root, two([CF.seg([['save', T('Sparplan')], ['loan', T('Kredit')], ['double', T('Verdoppeln')]], mode, v => { mode = v; render(); }), box], [CF.card(T('Ergebnis'), 'chart', out)]));
        render();
    },
};
function finBars(rows) {
    const max = Math.max(...rows.map(r => r[2]), 1);
    return el('div', { class: 'fin-bars' }, rows.map(r => el('div', { class: 'fin-bar', title: r[0] + ': ' + money(r[2]) }, el('span', { class: 'z', style: { height: ((r[2] - r[1]) / max * 100) + '%' } }), el('span', { class: 'e', style: { height: (r[1] / max * 100) + '%' } }))));
}
})();
