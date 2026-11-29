/* Suchmaschine – gemeinsame Bausteine der Rechen-Werkzeuge (Rechner, Prozent, Einheiten, Währungen, Zinsen …):
   Zahlen lesen und hübsch ausgeben, Zahlenfeld, Ergebnis-Tabelle, zweispaltiger Aufbau. Benutzen: im Manifest 'uses' => ['kit/calc'],
   im Skript const { num, fmt, money, numIn, kvBig, two } = CF.Calc; */
(function () {
'use strict';
const CF = window.CF;
const { el, ibtn, T, input } = CF;

const DE = CF.lang !== 'en';
/** Zahl lesen: Komma oder Punkt, Tausenderpunkte, Leerzeichen */
function num(s) {
    s = String(s == null ? '' : s).trim().replace(/[\s'’]/g, '');
    if (!s) return NaN;
    const dot = s.lastIndexOf('.'), com = s.lastIndexOf(',');
    if (dot >= 0 && com >= 0) s = dot > com ? s.replace(/,/g, '') : s.replace(/\./g, '').replace(',', '.');
    else if (com >= 0) s = (s.split(',').length > 2 || /,\d{3}$/.test(s) && !DE) ? s.replace(/,/g, '') : s.replace(',', '.');
    else if (dot >= 0 && s.split('.').length > 2) s = s.replace(/\./g, '');
    return /^-?\d*\.?\d+(e-?\d+)?$/i.test(s) ? parseFloat(s) : NaN;
}
/** Zahl hübsch: bis zu 10 Nachkommastellen, ohne Rundungsrauschen */
function fmt(v, maxFrac) {
    if (!isFinite(v)) return isNaN(v) ? '–' : (v > 0 ? '∞' : '−∞');
    if (Math.abs(v) >= 1e15 || (Math.abs(v) < 1e-7 && v !== 0)) return v.toExponential(8).replace(/\.?0+e/, 'e').replace('.', DE ? ',' : '.');
    return v.toLocaleString(CF.locale(), { maximumFractionDigits: maxFrac == null ? 10 : maxFrac });
}
const money = v => isFinite(v) ? v.toLocaleString(CF.locale(), { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '–';
const numIn = (val, ph, extra) => { const i = input(Object.assign({ value: val == null ? '' : String(val).replace('.', DE ? ',' : '.'), inputmode: 'decimal', placeholder: ph || '', autocomplete: 'off' }, extra || {})); return i; };
function kvBig(rows) {
    const g = el('div', { class: 'kv' });
    rows.filter(Boolean).forEach(([k, v, strong]) => g.append(el('div', { class: 'k', text: k }), el('div', { class: 'v' + (strong ? ' strong' : ''), text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))));
    return g;
}
const two = (a, b) => el('div', { class: 'layout' }, el('div', { class: 'stack lg' }, a), el('div', { class: 'stack lg sticky' }, b));

CF.Calc = { DE, num, fmt, money, numIn, kvBig, two };
})();
