/* Suchmaschine – Werkzeug „UUID und IDs“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T } = CF;
const { outBox, copyBtn, toHex } = CF.Dev;

const CROCK = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
function uuid4() { return crypto.randomUUID ? crypto.randomUUID() : (() => { const b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128; const h = toHex(b); return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20); })(); }
function uuid7() {
    const b = crypto.getRandomValues(new Uint8Array(16));
    let ts = Date.now();
    for (let i = 5; i >= 0; i--) { b[i] = ts % 256; ts = Math.floor(ts / 256); }
    b[6] = (b[6] & 15) | 0x70; b[8] = (b[8] & 63) | 128;
    const h = toHex(b);
    return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
}
function ulid() {
    let ts = Date.now(), t = '';
    for (let i = 0; i < 10; i++) { t = CROCK[ts % 32] + t; ts = Math.floor(ts / 32); }
    const r = crypto.getRandomValues(new Uint8Array(16));
    return t + Array.from(r, x => CROCK[x & 31]).join('');
}
function nanoid(n) { const a = 'useandom-26T198340PX75pxJACKVERYMINDBUSHWOLF_GQZbfghjklqvwyzrict'; return Array.from(crypto.getRandomValues(new Uint8Array(n || 21)), x => a[x & 63]).join(''); }
CF.views.uuid = {
    mount(root) {
        let kind = CF.ls.get('dev.idk', 'v4'), n = 10, upper = false, noDash = false;
        const out = outBox();
        let list = [];
        const gen = () => {
            const f = { v4: uuid4, v7: uuid7, ulid, nano: () => nanoid(21), nil: () => '00000000-0000-0000-0000-000000000000' }[kind];
            list = [];
            for (let i = 0; i < n; i++) { let s = f(); if (noDash) s = s.replace(/-/g, ''); if (upper) s = s.toUpperCase(); list.push(s); }
            out.textContent = list.join('\n');
        };
        fill(root, el('div', { class: 'stack lg' },
            CF.seg([['v4', 'UUID v4'], ['v7', T('UUID v7 (zeitlich sortiert)')], ['ulid', 'ULID'], ['nano', 'Nano ID'], ['nil', 'Nil UUID']], kind, v => { kind = v; CF.ls.set('dev.idk', v); gen(); }),
            el('div', { class: 'row' }, el('span', { class: 'small muted', text: T('Anzahl') }), CF.seg([['1', '1'], ['10', '10'], ['50', '50'], ['100', '100']], String(n), v => { n = +v; gen(); }),
                CF.toggle(T('Großbuchstaben'), upper, v => { upper = v; gen(); }), CF.toggle(T('ohne Bindestriche'), noDash, v => { noDash = v; gen(); })),
            out, el('div', { class: 'row' }, btn(T('Neu erzeugen'), 'btn-primary', gen, 'refresh'), copyBtn(() => list.join('\n'), T('Alle kopieren'))),
            el('p', { class: 'tiny faint', text: T('v4 ist rein zufällig. v7 und ULID beginnen mit der Uhrzeit und lassen sich darum gut als Datenbank-Schlüssel sortieren.') })));
        gen();
    },
};
})();
