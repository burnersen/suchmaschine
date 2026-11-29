/* Suchmaschine – Werkzeug „Einheiten“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, field, input, select } = CF;
const { num, fmt, numIn, two } = CF.Calc;

const U = {
    len: [T('Länge'), [['mm', 1e-3], ['cm', .01], ['dm', .1], ['m', 1], ['km', 1000], ['in', .0254, T('Zoll')], ['ft', .3048, T('Fuß')], ['yd', .9144, 'Yard'], ['mi', 1609.344, T('Meile')], ['nmi', 1852, T('Seemeile')], ['ly', 9.4607e15, T('Lichtjahr')]]],
    mass: [T('Gewicht'), [['mg', 1e-6], ['g', 1e-3], ['kg', 1], ['t', 1000], ['oz', .028349523125, T('Unze')], ['lb', .45359237, T('Pfund (US)')], ['st', 6.35029318, 'Stone'], ['ct', 2e-4, T('Karat')], ['Pfd', .5, T('Pfund (500 g)')]]],
    temp: [T('Temperatur'), [['°C'], ['°F'], ['K']]],
    vol: [T('Volumen'), [['ml', 1e-3], ['cl', .01], ['dl', .1], ['l', 1], ['m³', 1000], ['TL', .005, T('Teelöffel')], ['EL', .015, T('Esslöffel')], ['cup', .2365882365, T('Tasse (US)')], ['fl oz', .0295735295625], ['pt', .473176473, 'Pint (US)'], ['qt', .946352946, 'Quart (US)'], ['gal', 3.785411784, T('Gallone (US)')], ['gal UK', 4.54609, T('Gallone (UK)')], ['bbl', 158.987294928, T('Barrel')]]],
    area: [T('Fläche'), [['cm²', 1e-4], ['m²', 1], ['a', 100, 'Ar'], ['ha', 1e4], ['km²', 1e6], ['ft²', .09290304], ['acre', 4046.8564224], ['mi²', 2589988.110336], [T('Fußballfeld'), 7140]]],
    speed: [T('Geschwindigkeit'), [['m/s', 1], ['km/h', 1 / 3.6], ['mph', .44704], ['kn', 1852 / 3600, T('Knoten')], ['ft/s', .3048], ['Mach', 343]]],
    time: [T('Zeit'), [['ms', .001], ['s', 1], ['min', 60], ['h', 3600], [T('Tag'), 86400], [T('Woche'), 604800], [T('Monat'), 2629800], [T('Jahr'), 31557600]]],
    data: [T('Datenmengen'), [['bit', .125], ['B', 1], ['kB', 1e3], ['MB', 1e6], ['GB', 1e9], ['TB', 1e12], ['PB', 1e15], ['KiB', 1024], ['MiB', 1048576], ['GiB', 1073741824], ['TiB', 1099511627776], ['Mbit', 125000], ['Gbit', 125000000]]],
    rate: [T('Datenrate'), [['kbit/s', 125], ['Mbit/s', 125000], ['Gbit/s', 125000000], ['kB/s', 1000], ['MB/s', 1e6], ['GB/s', 1e9]]],
    fuel: [T('Verbrauch'), [['l/100km'], ['km/l'], ['mpg US'], ['mpg UK']]],
    press: [T('Druck'), [['Pa', 1], ['hPa', 100], ['kPa', 1000], ['bar', 1e5], ['mbar', 100], ['psi', 6894.757293168], ['atm', 101325], ['mmHg', 133.322387415]]],
    energy: [T('Energie'), [['J', 1], ['kJ', 1000], ['cal', 4.184], ['kcal', 4184], ['Wh', 3600], ['kWh', 3.6e6], ['BTU', 1055.05585262], ['eV', 1.602176634e-19]]],
    power: [T('Leistung'), [['W', 1], ['kW', 1000], ['MW', 1e6], ['PS', 735.49875], ['hp', 745.69987158227]]],
    angle: [T('Winkel'), [['°', Math.PI / 180, T('Grad')], ['rad', 1], ['gon', Math.PI / 200], ['′', Math.PI / 10800, T('Bogenminute')], [T('Umdrehung'), 2 * Math.PI]]],
};
function convUnit(g, v, from, to) {
    if (g === 'temp') {
        const c = from === '°C' ? v : from === '°F' ? (v - 32) * 5 / 9 : v - 273.15;
        return to === '°C' ? c : to === '°F' ? c * 9 / 5 + 32 : c + 273.15;
    }
    if (g === 'fuel') {
        const toL = { 'l/100km': x => x, 'km/l': x => 100 / x, 'mpg US': x => 235.214583 / x, 'mpg UK': x => 282.480936 / x };
        const fromL = { 'l/100km': x => x, 'km/l': x => 100 / x, 'mpg US': x => 235.214583 / x, 'mpg UK': x => 282.480936 / x };
        return fromL[to](toL[from](v));
    }
    const f = U[g][1].find(u => u[0] === from)[1], t = U[g][1].find(u => u[0] === to)[1];
    return v * f / t;
}
CF.views.einheiten = {
    mount(root, params) {
        let g = CF.ls.get('unit.g', 'len');
        const val = numIn(params.n || CF.ls.get('unit.v', '1'), '', { class: 'in big' });
        const fromBox = el('div'), toBox = el('div');
        let from, to;
        const out = el('div', { class: 'big-num' });
        const table = el('div');
        function sel(cur, cb) { return select(U[g][1].map(u => [u[0], u[2] ? u[0] + ' · ' + u[2] : u[0]]), cur, cb, { class: 'in big' }); }
        function setup() {
            CF.ls.set('unit.g', g);
            const list = U[g][1].map(u => u[0]);
            const saved = CF.ls.get('unit.' + g, null);
            from = saved && list.indexOf(saved[0]) >= 0 ? saved[0] : list[g === 'temp' ? 0 : Math.min(3, list.length - 2)];
            to = saved && list.indexOf(saved[1]) >= 0 ? saved[1] : list[g === 'temp' ? 1 : Math.min(4, list.length - 1)];
            if (params.from && list.indexOf(params.from) >= 0) from = params.from;
            if (params.to && list.indexOf(params.to) >= 0) to = params.to;
            fill(fromBox, sel(from, v => { from = v; calc(); }));
            fill(toBox, sel(to, v => { to = v; calc(); }));
            calc();
        }
        function calc() {
            CF.ls.set('unit.' + g, [from, to]); CF.ls.set('unit.v', val.value);
            const v = num(val.value);
            if (!isFinite(v)) { out.textContent = '–'; fill(table); return; }
            const r = convUnit(g, v, from, to);
            out.textContent = fmt(v) + ' ' + from + ' = ' + fmt(r, Math.abs(r) >= 100 ? 4 : 8) + ' ' + to;
            fill(table, el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' }, U[g][1].map(u => el('tr', { class: u[0] === to ? 'is-cur' : '' },
                el('td', { text: u[2] || u[0] }), el('td', { class: 'num mono', text: fmt(convUnit(g, v, from, u[0]), 8) }), el('td', { class: 'mono', text: u[0] }))))));
        }
        val.addEventListener('input', calc);
        const swap = ibtn('refresh', T('Tauschen'), () => { [from, to] = [to, from]; fromBox.firstChild.value = from; toBox.firstChild.value = to; calc(); });
        fill(root, two([field(T('Art'), select(Object.entries(U).map(([k, v]) => [k, v[0]]), g, v => { g = v; setup(); }, { class: 'in' })),
            field(T('Wert'), val), el('div', { class: 'unit-row' }, field(T('von'), fromBox), swap, field(T('in'), toBox)), CF.card(T('Ergebnis'), 'sparkles', out)],
            [CF.card(T('Alle Einheiten'), 'list', table)]));
        setup();
    },
};
})();
