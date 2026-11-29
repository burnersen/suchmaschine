/* Suchmaschine – Werkzeug „Sprit und Rechnung teilen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { num, fmt, money, numIn, two } = CF.Calc;

CF.views.kosten = {
    mount(root) {
        let mode = CF.ls.get('cost.mode', 'fuel');
        const box = el('div', { class: 'stack' }), out = el('div', { class: 'stack' });
        const fld = (k, label, d, hint) => { const i = numIn(CF.ls.get('cost.' + k, d)); i.addEventListener('input', () => { CF.ls.set('cost.' + k, i.value); calc(); }); box.append(field(label, i, hint)); return () => num(i.value); };
        let g = {};
        function render() {
            CF.ls.set('cost.mode', mode);
            fill(box);
            if (mode === 'fuel') g = { km: fld('km', T('Strecke in km'), '350'), use: fld('use', T('Verbrauch (l/100 km oder kWh/100 km)'), '6,5'), price: fld('price', T('Preis pro Liter bzw. kWh'), '1,79'), people: fld('people', T('Personen'), '2'), back: null };
            else g = { bill: fld('bill', T('Rechnungsbetrag'), '84,50'), tip: fld('tip', T('Trinkgeld in %'), '10'), people: fld('ppl', T('Personen'), '3') };
            calc();
        }
        function calc() {
            if (mode === 'fuel') {
                const km = g.km(), use = g.use(), pr = g.price(), p = Math.max(1, g.people() || 1);
                if (![km, use, pr].every(isFinite)) { fill(out); return; }
                const l = km * use / 100, cost = l * pr;
                fill(out, el('div', { class: 'kv' }, [[T('Verbrauch'), fmt(l, 2) + ' l / kWh'], [T('Kosten'), money(cost), true], [T('Pro Person'), money(cost / p), true], [T('Hin und zurück'), money(cost * 2)], [T('Pro km'), money(cost / km)]]
                    .map(([k, v, st]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v' + (st ? ' strong' : ''), text: v }), el('div', { class: 'a' })]).flat()));
            } else {
                const b = g.bill(), t = g.tip() || 0, p = Math.max(1, g.people() || 1);
                if (!isFinite(b)) { fill(out); return; }
                const total = b * (1 + t / 100);
                const per = total / p;
                const round = Math.ceil(per * 2) / 2;
                fill(out, el('div', { class: 'kv' }, [[T('Trinkgeld'), money(total - b)], [T('Gesamt'), money(total), true], [T('Pro Person'), money(per), true], [T('Aufgerundet pro Person'), money(round) + ' (' + T('zusammen %s', money(round * p)) + ')']]
                    .map(([k, v, st]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v' + (st ? ' strong' : ''), text: v }), el('div', { class: 'a' })]).flat()),
                    el('div', { class: 'chips' }, [0, 5, 10, 15, 20].map(x => el('button', { type: 'button', class: 'chip', text: x + ' %', onclick: () => { CF.ls.set('cost.tip', String(x)); render(); } }))));
            }
        }
        fill(root, two([CF.seg([['fuel', T('Spritkosten')], ['bill', T('Rechnung teilen')]], mode, v => { mode = v; render(); }), box], [CF.card(T('Ergebnis'), 'coins', out)]));
        render();
    },
};
})();
