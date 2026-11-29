/* Suchmaschine – Werkzeug „Währungen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, field, input, select } = CF;
const { num, fmt, money, numIn, two } = CF.Calc;

function chartSvg(points) {
    if (!points.length) return '';
    const W = 640, H = 220, pad = 34;
    const vals = points.map(p => p[1]);
    const lo = Math.min(...vals), hi = Math.max(...vals), span = hi - lo || hi * .01 || 1;
    const x = i => pad + (W - pad - 8) * i / Math.max(1, points.length - 1);
    const y = v => 10 + (H - 30) * (1 - (v - lo) / span);
    const line = points.map((p, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(p[1]).toFixed(1)).join('');
    const area = line + 'L' + x(points.length - 1).toFixed(1) + ' ' + (H - 20) + 'L' + pad + ' ' + (H - 20) + 'Z';
    const lab = v => v.toLocaleString(CF.locale(), { maximumSignificantDigits: 5 });
    return '<svg class="chart" viewBox="0 0 ' + W + ' ' + H + '" role="img"><path class="g" d="M' + pad + ' 10H' + W + 'M' + pad + ' ' + (H - 20) + 'H' + W + '"/>'
        + '<path class="a" d="' + area + '"/><path class="l" d="' + line + '"/>'
        + '<text x="2" y="16">' + lab(hi) + '</text><text x="2" y="' + (H - 22) + '">' + lab(lo) + '</text>'
        + '<text x="' + pad + '" y="' + (H - 4) + '">' + points[0][0] + '</text><text x="' + (W - 8) + '" y="' + (H - 4) + '" text-anchor="end">' + points[points.length - 1][0] + '</text></svg>';
}
const CUR_NAMES = { EUR: 'Euro', USD: 'US-Dollar', GBP: T('Britisches Pfund'), CHF: T('Schweizer Franken'), JPY: 'Yen', CNY: 'Renminbi', PLN: 'Złoty', CZK: T('Tschechische Krone'), SEK: T('Schwedische Krone'), NOK: T('Norwegische Krone'), DKK: T('Dänische Krone'), HUF: 'Forint', TRY: T('Türkische Lira'), AUD: T('Australischer Dollar'), CAD: T('Kanadischer Dollar') };
CF.views.waehrung = {
    mount(root, params) {
        const data = CF.boot.data || {};
        const rates = data.rates || { EUR: 1 };
        const codes = Object.keys(rates).sort((a, b) => a === 'EUR' ? -1 : b === 'EUR' ? 1 : a.localeCompare(b));
        let from = (params.from || CF.ls.get('fx.from', 'EUR')).toUpperCase();
        let targets = CF.ls.get('fx.to', ['USD', 'GBP', 'CHF']);
        if (params.to) targets = [params.to.toUpperCase()].concat(targets.filter(x => x !== params.to.toUpperCase())).slice(0, 8);
        const amt = numIn(params.n || CF.ls.get('fx.amt', '100'), '', { class: 'in big' });
        const fromSel = select(codes.map(c => [c, c + (CUR_NAMES[c] ? ' · ' + CUR_NAMES[c] : '')]), rates[from] ? from : 'EUR', v => { from = v; calc(); }, { class: 'in big' });
        const out = el('div', { class: 'stack' });
        const chartBox = el('div', { class: 'stack' });
        let chartCur = targets[0] || 'USD', range = 2;
        function calc() {
            CF.ls.set('fx.from', from); CF.ls.set('fx.to', targets); CF.ls.set('fx.amt', amt.value);
            const v = num(amt.value);
            fill(out, targets.map(t => {
                const r = isFinite(v) && rates[t] && rates[from] ? v / rates[from] * rates[t] : NaN;
                return el('div', { class: 'fx-row' }, el('div', { class: 'grow' }, el('div', { class: 'fx-big', text: money(r) + ' ' + t }), el('div', { class: 'tiny faint', text: '1 ' + from + ' = ' + fmt(rates[t] / rates[from], 6) + ' ' + t + (CUR_NAMES[t] ? ' · ' + CUR_NAMES[t] : '') })),
                    ibtn('chart', T('Kursverlauf'), () => { chartCur = t === 'EUR' ? from : t; loadChart(); }, 'sm'),
                    ibtn('copy', T('Kopieren'), () => CF.copy(money(r)), 'sm'),
                    ibtn('x', T('Entfernen'), () => { targets = targets.filter(x => x !== t); calc(); }, 'sm'));
            }), el('div', { class: 'row' }, select([['', T('+ Währung hinzufügen')]].concat(codes.filter(c => targets.indexOf(c) < 0).map(c => [c, c + (CUR_NAMES[c] ? ' · ' + CUR_NAMES[c] : '')])), '', v => { if (v) { targets.push(v); calc(); } }, { class: 'in', style: { width: 'auto' } }),
                ibtn('refresh', T('Tauschen'), () => { if (targets[0]) { const t = targets[0]; targets[0] = from; from = t; fromSel.value = from; calc(); } })));
        }
        async function loadChart() {
            const cur = chartCur === 'EUR' ? (from === 'EUR' ? 'USD' : from) : chartCur;
            fill(chartBox, el('div', { class: 'row small muted' }, el('span', { class: 'spinner' }), T('Kursverlauf wird geladen …')));
            if (!CF.loggedIn()) { fill(chartBox, CF.msg('info', T('Der Kursverlauf geht nach dem Anmelden.'))); return; }
            try {
                const r = await CF.api('fxhist', { cur, days: range });
                const pts = r.points;
                const first = pts[0], last = pts[pts.length - 1];
                const ch = first && last ? (last[1] - first[1]) / first[1] * 100 : 0;
                const box = el('div');
                box.innerHTML = chartSvg(pts);
                fill(chartBox, el('div', { class: 'row between' }, el('b', { text: T('1 Euro in %s', cur) }), CF.seg([['1', '30 T'], ['2', '90 T'], ['3', T('1 J')], ['4', T('5 J')]], String(range), v => { range = +v; loadChart(); })),
                    box, el('div', { class: 'row small' }, CF.badge((ch >= 0 ? '+' : '') + fmt(ch, 2) + ' %', ch >= 0 ? 'ok' : 'danger'),
                        el('span', { class: 'muted', text: last ? T('zuletzt %s am %s', fmt(last[1], 4), last[0]) : '' })));
            } catch (e) { fill(chartBox, CF.msg('warn', e.message)); }
        }
        amt.addEventListener('input', calc);
        fill(root, two([field(T('Betrag'), amt), field(T('Währung'), fromSel), CF.card(T('Umgerechnet'), 'coins', out)],
            [CF.card(T('Kursverlauf'), 'chart', chartBox), el('p', { class: 'tiny faint', text: T('Referenzkurse der Europäischen Zentralbank vom %s. Die EZB veröffentlicht sie werktags gegen 16 Uhr.', data.date || '?') })]));
        calc();
        loadChart();
    },
};
})();
