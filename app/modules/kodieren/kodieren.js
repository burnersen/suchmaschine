/* Suchmaschine – Werkzeug „Kodieren und Dekodieren“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field, input } = CF;
const { area, copyBtn, utf8, deutf8, toHex, b64enc, b64dec, two } = CF.Dev;

const CODECS = {
    b64: ['Base64', s => b64enc(utf8(s)), s => deutf8(b64dec(s))],
    b64u: ['Base64url', s => b64enc(utf8(s), true), s => deutf8(b64dec(s))],
    url: [T('URL (Komponente)'), s => encodeURIComponent(s), s => decodeURIComponent(s.replace(/\+/g, ' '))],
    urlf: [T('URL (ganze Adresse)'), s => encodeURI(s), s => decodeURI(s)],
    html: [T('HTML-Entities'), s => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])).replace(/[ -￿]/g, c => '&#' + c.charCodeAt(0) + ';'),
        s => { const t = document.createElement('textarea'); t.innerHTML = s; return t.value; }],
    hex: ['Hex', s => toHex(utf8(s)), s => deutf8(Uint8Array.from((s.replace(/[^0-9a-f]/gi, '').match(/../g) || []).map(x => parseInt(x, 16))))],
    bin: [T('Binär'), s => Array.from(utf8(s), x => x.toString(2).padStart(8, '0')).join(' '), s => deutf8(Uint8Array.from((s.replace(/[^01]/g, '').match(/.{8}/g) || []).map(x => parseInt(x, 2))))],
    uni: [T('Unicode-Escape'), s => Array.from(s, c => { const cp = c.codePointAt(0); return cp < 128 ? c : cp > 0xffff ? '\\u{' + cp.toString(16) + '}' : '\\u' + cp.toString(16).padStart(4, '0'); }).join(''),
        s => s.replace(/\\u\{([0-9a-f]+)\}|\\u([0-9a-f]{4})|\\x([0-9a-f]{2})/gi, (m, a, b, c) => String.fromCodePoint(parseInt(a || b || c, 16)))],
    rot13: ['ROT13', s => s.replace(/[a-z]/gi, c => String.fromCharCode((c <= 'Z' ? 90 : 122) >= (c = c.charCodeAt(0) + 13) ? c : c - 26)), s => CODECS.rot13[1](s)],
};
CF.views.kodieren = {
    mount(root) {
        let codec = CF.ls.get('dev.codec', 'b64');
        const a = area(T('Klartext'), 9), b = area(T('Kodiert'), 9);
        const msg = el('div');
        const enc = () => { try { b.value = CODECS[codec][1](a.value); fill(msg); } catch (e) { fill(msg, CF.msg('warn', e.message)); } };
        const dec = () => { try { a.value = CODECS[codec][2](b.value); fill(msg); } catch (e) { fill(msg, CF.msg('warn', T('Lässt sich nicht dekodieren: %s', e.message))); } };
        a.addEventListener('input', enc);
        b.addEventListener('input', dec);
        fill(root, el('div', { class: 'stack lg' },
            CF.seg(Object.entries(CODECS).map(([k, v]) => [k, v[0]]), codec, v => { codec = v; CF.ls.set('dev.codec', v); enc(); }),
            two([field(T('Klartext'), a), el('div', { class: 'row' }, copyBtn(() => a.value), btn(T('Kodieren →'), 'btn-primary btn-sm', enc, 'right'))],
                [field(T('Kodiert'), b), el('div', { class: 'row' }, copyBtn(() => b.value), btn(T('← Dekodieren'), 'btn-primary btn-sm', dec, 'refresh'))]), msg,
            el('p', { class: 'tiny faint', text: T('Tipp: einfach in eines der beiden Felder tippen oder einfügen, das andere rechnet sofort mit.') })));
    },
};
})();
