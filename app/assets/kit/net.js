/* Suchmaschine – gemeinsame Bausteine der Netz-Werkzeuge (Ist die Seite down?, Header, SSL, DNS, WHOIS …):
   Eingabezeile mit Knopf, Schlüssel/Wert-Tabelle, Warte-Anzeige. Benutzen: im Manifest 'uses' => ['kit/net'],
   im Skript const { askBar, shell, kv, spin } = CF.Net; */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, input } = CF;

const statusKind = s => s >= 200 && s < 300 ? 'ok' : s >= 300 && s < 400 ? 'info' : s ? 'danger' : 'warn';
const dt = ts => ts ? new Date(ts * 1000).toLocaleString(CF.locale(), { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '–';
const spin = text => el('div', { class: 'row small muted' }, el('span', { class: 'spinner' }), text || T('Wird abgefragt …'));
function kv(rows) {
    const g = el('div', { class: 'kv' });
    rows.filter(Boolean).forEach(([k, v, copy]) => {
        g.append(el('div', { class: 'k', text: k }), el('div', { class: 'v' + (typeof v === 'string' && v.length > 60 ? ' break' : '') }, v == null || v === '' ? '–' : v),
            el('div', { class: 'a' }, copy ? ibtn('copy', T('Kopieren'), () => CF.copy(String(copy === true ? v : copy)), 'sm') : null));
    });
    return g;
}
/** Eingabezeile mit Knopf; merkt sich die letzte Eingabe; ?q=… in der Adresse startet sofort */
function askBar(key, placeholder, label, run, params) {
    const inp = input({ class: 'in big', placeholder, value: (params && (params.q || params.url)) || CF.ls.get('net.' + key, ''), autocomplete: 'off', spellcheck: 'false', inputmode: 'url' });
    const go = () => { const v = inp.value.trim(); if (!v) { inp.focus(); return; } CF.ls.set('net.' + key, v); run(v); };
    inp.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
    const bar = el('div', { class: 'row nw ask' }, el('div', { class: 'grow' }, inp), btn(label, 'btn-primary btn-lg', go, 'search'));
    bar.go = go;
    bar.inp = inp;
    if (params && (params.q || params.url)) setTimeout(go, 0);
    else setTimeout(() => CF.focus(inp), 30);
    return bar;
}
function shell(root, bar, out, side) {
    fill(root, el('div', { class: 'stack lg' }, bar, out, side || null));
}

CF.Net = { statusKind, dt, spin, kv, askBar, shell };
})();
