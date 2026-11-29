/* Suchmaschine – gemeinsame Bausteine der Entwickler-Werkzeuge (JSON, Kodieren, Hash, JWT …):
   Textfeld für Code, Ausgabe-Kasten, Kopier-Knopf, Schlüssel/Wert-Tabelle, UTF-8, Hex und Base64. Benutzen: im Manifest 'uses' => ['kit/dev'],
   im Skript const { area, outBox, copyBtn, kv, two } = CF.Dev; */
(function () {
'use strict';
const CF = window.CF;
const { el, btn, ibtn, T } = CF;

const area = (ph, rows, val) => el('textarea', { class: 'in code', rows: rows || 8, placeholder: ph || '', spellcheck: 'false', autocomplete: 'off', value: val || '' });
const outBox = () => el('div', { class: 'out-box' });
const copyBtn = (get, label) => btn(label || T('Kopieren'), 'btn-second btn-sm', () => CF.copy(typeof get === 'function' ? get() : get), 'copy');
function kv(rows) {
    const g = el('div', { class: 'kv' });
    rows.filter(Boolean).forEach(([k, v]) => g.append(el('div', { class: 'k', text: k }), el('div', { class: 'v mono break', text: v == null ? '–' : String(v) }), el('div', { class: 'a' }, v != null && v !== '' ? ibtn('copy', T('Kopieren'), () => CF.copy(String(v)), 'sm') : null)));
    return g;
}
const utf8 = s => new TextEncoder().encode(s);
const deutf8 = b => new TextDecoder().decode(b);
const toHex = b => Array.from(b, x => x.toString(16).padStart(2, '0')).join('');
function b64enc(bytes, url) { let s = ''; bytes.forEach(x => { s += String.fromCharCode(x); }); s = btoa(s); return url ? s.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') : s; }
function b64dec(s) { s = String(s).trim().replace(/\s+/g, '').replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; const b = atob(s); return Uint8Array.from(b, c => c.charCodeAt(0)); }
const two = (a, b) => el('div', { class: 'layout' }, el('div', { class: 'stack lg' }, a), el('div', { class: 'stack lg' }, b));

CF.Dev = { area, outBox, copyBtn, kv, utf8, deutf8, toHex, b64enc, b64dec, two };
})();
