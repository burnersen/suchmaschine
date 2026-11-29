/* Suchmaschine – Werkzeug „Hash“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { area, kv, utf8, toHex, two } = CF.Dev;

// MD5 (für Prüfsummen von Downloads; nicht für Passwörter). Nach RFC 1321.
function md5(bytes) {
    const K = new Int32Array(64), S = [7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22, 5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20, 4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23, 6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21];
    for (let i = 0; i < 64; i++) K[i] = Math.floor(Math.abs(Math.sin(i + 1)) * 4294967296) | 0;
    const len = bytes.length, n = ((len + 8) >>> 6) + 1, w = new Int32Array(n * 16);
    for (let i = 0; i < len; i++) w[i >> 2] |= bytes[i] << ((i % 4) * 8);
    w[len >> 2] |= 0x80 << ((len % 4) * 8);
    w[n * 16 - 2] = len * 8;
    w[n * 16 - 1] = Math.floor(len / 536870912);
    let a0 = 0x67452301, b0 = 0xefcdab89 | 0, c0 = 0x98badcfe | 0, d0 = 0x10325476;
    for (let o = 0; o < w.length; o += 16) {
        let a = a0, b = b0, c = c0, d = d0;
        for (let i = 0; i < 64; i++) {
            let f, g;
            if (i < 16) { f = (b & c) | (~b & d); g = i; } else if (i < 32) { f = (d & b) | (~d & c); g = (5 * i + 1) % 16; } else if (i < 48) { f = b ^ c ^ d; g = (3 * i + 5) % 16; } else { f = c ^ (b | ~d); g = (7 * i) % 16; }
            const tmp = d; d = c; c = b;
            const x = (a + f + K[i] + w[o + g]) | 0;
            b = (b + ((x << S[i]) | (x >>> (32 - S[i])))) | 0;
            a = tmp;
        }
        a0 = (a0 + a) | 0; b0 = (b0 + b) | 0; c0 = (c0 + c) | 0; d0 = (d0 + d) | 0;
    }
    return [a0, b0, c0, d0].map(v => [0, 8, 16, 24].map(s => ((v >>> s) & 255).toString(16).padStart(2, '0')).join('')).join('');
}
function crc32(bytes) {
    let c, crc = -1;
    for (let i = 0; i < bytes.length; i++) { c = (crc ^ bytes[i]) & 255; for (let k = 0; k < 8; k++) c = c & 1 ? (c >>> 1) ^ 0xedb88320 : c >>> 1; crc = (crc >>> 8) ^ c; }
    return ((crc ^ -1) >>> 0).toString(16).padStart(8, '0');
}
async function allHashes(bytes, key) {
    const out = [];
    for (const alg of ['SHA-256', 'SHA-512', 'SHA-384', 'SHA-1']) out.push([alg, toHex(new Uint8Array(await crypto.subtle.digest(alg, bytes)))]);
    out.push(['MD5', md5(bytes)], ['CRC32', crc32(bytes)]);
    if (key) {
        for (const alg of ['SHA-256', 'SHA-512']) {
            const k = await crypto.subtle.importKey('raw', utf8(key), { name: 'HMAC', hash: alg }, false, ['sign']);
            out.push(['HMAC-' + alg, toHex(new Uint8Array(await crypto.subtle.sign('HMAC', k, bytes)))]);
        }
    }
    return out;
}
CF.views.hash = {
    mount(root) {
        const t = area(T('Text, dessen Prüfsumme du brauchst'), 6);
        const key = input({ placeholder: T('optional: Schlüssel für HMAC'), autocomplete: 'off', spellcheck: 'false' });
        const cmp = input({ placeholder: T('optional: erwartete Prüfsumme zum Vergleichen'), class: 'in mono', autocomplete: 'off', spellcheck: 'false' });
        const out = el('div');
        let last = null, src = '';
        async function show(bytes, label) {
            if (!crypto.subtle) { fill(out, CF.msg('danger', T('Prüfsummen gehen nur über HTTPS.'))); return; }
            last = bytes; src = label;
            const list = await allHashes(bytes, key.value);
            const want = cmp.value.trim().toLowerCase().replace(/[^0-9a-f]/g, '');
            const match = want ? list.find(x => x[1] === want) : null;
            fill(out, el('div', { class: 'stack' }, el('div', { class: 'small muted', text: label + ' · ' + T('%s Bytes', CF.fmtNum(bytes.length)) }),
                want ? CF.msg(match ? 'ok' : 'danger', match ? T('Passt! Stimmt mit %s überein.', match[0]) : T('Passt nicht zu den berechneten Prüfsummen.')) : null,
                kv(list.map(([a, h]) => [a, h]))));
        }
        t.addEventListener('input', CF.debounce(() => show(utf8(t.value), T('Text')), 200));
        key.addEventListener('input', CF.debounce(() => last && show(last, src), 250));
        cmp.addEventListener('input', CF.debounce(() => last && show(last, src), 250));
        const drop = el('div', { class: 'drop', onclick: async () => { const f = await CF.pickFile('*/*'); if (f) file(f); } }, T('Datei wählen oder hierher ziehen (bleibt im Browser)'));
        drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
        drop.addEventListener('dragleave', () => drop.classList.remove('over'));
        drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('over'); if (e.dataTransfer.files[0]) file(e.dataTransfer.files[0]); });
        async function file(f) {
            if (f.size > 1024 * 1048576) { CF.toast(T('Höchstens 1 GB.'), 'warn'); return; }
            fill(out, el('div', { class: 'row small muted' }, el('span', { class: 'spinner' }), T('Lese %s …', f.name)));
            show(new Uint8Array(await f.arrayBuffer()), f.name);
        }
        fill(root, two([field(T('Text'), t), drop, field('HMAC', key), field(T('Vergleichen'), cmp)], [CF.card(T('Prüfsummen'), 'hash', out)]));
        show(utf8(''), T('Text'));
    },
};
})();
