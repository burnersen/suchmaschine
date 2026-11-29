/* Suchmaschine – Werkzeug „Prozent und MwSt“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { num, fmt, money, numIn, kvBig, two } = CF.Calc;

CF.views.prozent = {
    mount(root) {
        let mode = CF.ls.get('pct.mode', 'vat');
        const box = el('div', { class: 'stack' });
        const out = el('div');
        function render() {
            CF.ls.set('pct.mode', mode);
            const forms = {
                vat: () => {
                    const amt = numIn(CF.ls.get('pct.amt', '100'));
                    let rate = CF.ls.get('pct.rate', 19), dir = CF.ls.get('pct.dir', 'net');
                    const rateIn = numIn(rate, '', { style: { width: '6rem' } });
                    const calc = () => {
                        const a = num(amt.value), r = num(rateIn.value);
                        CF.ls.set('pct.amt', amt.value); CF.ls.set('pct.rate', r);
                        if (!isFinite(a) || !isFinite(r)) { fill(out); return; }
                        const net = dir === 'net' ? a : a / (1 + r / 100), gross = dir === 'net' ? a * (1 + r / 100) : a;
                        fill(out, kvBig([[T('Netto'), money(net)], [T('MwSt (%s %)', fmt(r)), money(gross - net)], [T('Brutto'), money(gross), true]]));
                    };
                    [amt, rateIn].forEach(x => x.addEventListener('input', calc));
                    setTimeout(calc, 0);
                    return [field(T('Betrag'), amt), field(T('Der Betrag ist'), CF.seg([['net', T('netto')], ['gross', T('brutto')]], dir, v => { dir = v; CF.ls.set('pct.dir', v); calc(); })),
                        field(T('Steuersatz'), el('div', { class: 'row' }, rateIn, el('div', { class: 'chips' }, [19, 7, 0, 20, 8.1, 21].map(x => el('button', { type: 'button', class: 'chip', text: fmt(x) + ' %', onclick: () => { rateIn.value = fmt(x); calc(); } })))))];
                },
                discount: () => {
                    const price = numIn(CF.ls.get('pct.price', '79,90')), off = numIn(CF.ls.get('pct.off', '25'));
                    const calc = () => { const p = num(price.value), o = num(off.value); CF.ls.set('pct.price', price.value); CF.ls.set('pct.off', off.value); if (!isFinite(p) || !isFinite(o)) { fill(out); return; } fill(out, kvBig([[T('Ersparnis'), money(p * o / 100)], [T('Neuer Preis'), money(p * (1 - o / 100)), true]])); };
                    [price, off].forEach(x => x.addEventListener('input', calc)); setTimeout(calc, 0);
                    return [field(T('Preis'), price), field(T('Rabatt in %'), off)];
                },
                change: () => {
                    const a = numIn(CF.ls.get('pct.a', '80')), b = numIn(CF.ls.get('pct.b', '100'));
                    const calc = () => { const x = num(a.value), y = num(b.value); CF.ls.set('pct.a', a.value); CF.ls.set('pct.b', b.value); if (!isFinite(x) || !isFinite(y) || !x) { fill(out); return; }
                        fill(out, kvBig([[T('Veränderung'), (y >= x ? '+' : '') + fmt((y - x) / x * 100, 2) + ' %', true], [T('Unterschied'), fmt(y - x)], [T('%s ist von %s', fmt(x), fmt(y)), fmt(x / y * 100, 2) + ' %']])); };
                    [a, b].forEach(x => x.addEventListener('input', calc)); setTimeout(calc, 0);
                    return [field(T('Alter Wert'), a), field(T('Neuer Wert'), b)];
                },
                part: () => {
                    const p = numIn(CF.ls.get('pct.p', '15')), g = numIn(CF.ls.get('pct.g', '80'));
                    const calc = () => { const x = num(p.value), y = num(g.value); CF.ls.set('pct.p', p.value); CF.ls.set('pct.g', g.value); if (!isFinite(x) || !isFinite(y)) { fill(out); return; }
                        fill(out, kvBig([[T('%s % von %s', fmt(x), fmt(y)), fmt(x * y / 100), true], [T('%s ist wie viel % von %s?', fmt(x), fmt(y)), y ? fmt(x / y * 100, 4) + ' %' : '–'], [T('%s sind %s %, das Ganze ist', fmt(y), fmt(x)), x ? fmt(y / x * 100) : '–']])); };
                    [p, g].forEach(x => x.addEventListener('input', calc)); setTimeout(calc, 0);
                    return [field(T('Zahl A (Prozent)'), p), field(T('Zahl B (Grundwert)'), g)];
                },
                rule: () => {
                    const a = numIn(CF.ls.get('pct.ra', '3')), b = numIn(CF.ls.get('pct.rb', '4,50')), c = numIn(CF.ls.get('pct.rc', '7'));
                    const calc = () => { const x = num(a.value), y = num(b.value), z = num(c.value); CF.ls.set('pct.ra', a.value); CF.ls.set('pct.rb', b.value); CF.ls.set('pct.rc', c.value); if (![x, y, z].every(isFinite) || !x) { fill(out); return; }
                        fill(out, kvBig([[T('Ergebnis'), fmt(y / x * z), true]]), el('p', { class: 'small muted', text: T('%s entspricht %s, also entspricht %s genau %s.', fmt(x), fmt(y), fmt(z), fmt(y / x * z)) })); };
                    [a, b, c].forEach(x => x.addEventListener('input', calc)); setTimeout(calc, 0);
                    return [el('div', { class: 'grid2' }, field(T('Wenn'), a), field(T('entspricht'), b)), field(T('dann entspricht'), c)];
                },
            };
            fill(box, forms[mode]());
        }
        fill(root, two([CF.seg([['vat', T('MwSt')], ['discount', T('Rabatt')], ['change', T('Veränderung')], ['part', T('Prozent von')], ['rule', T('Dreisatz')]], mode, v => { mode = v; render(); }), box], [CF.card(T('Ergebnis'), 'sparkles', out)]));
        render();
    },
};
})();
