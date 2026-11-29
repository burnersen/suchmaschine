/* Suchmaschine – Werkzeug „Subnetz-Rechner“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, input } = CF;
const { kv } = CF.Dev;

function ip4(s) { const p = s.split('.'); if (p.length !== 4 || p.some(x => !/^\d{1,3}$/.test(x) || +x > 255)) return null; return p.reduce((a, x) => a * 256 + +x, 0); }
const ip4s = n => [24, 16, 8, 0].map(s => Math.floor(n / Math.pow(2, s)) % 256).join('.');
function ip6(s) {
    s = s.toLowerCase();
    if (s.indexOf('.') >= 0) { const i = s.lastIndexOf(':'); const v4 = ip4(s.slice(i + 1)); if (v4 === null) return null; s = s.slice(0, i + 1) + (Math.floor(v4 / 65536)).toString(16) + ':' + (v4 % 65536).toString(16); }
    const halves = s.split('::');
    if (halves.length > 2) return null;
    const a = halves[0] ? halves[0].split(':') : [], b = halves.length === 2 && halves[1] ? halves[1].split(':') : [];
    const fill0 = halves.length === 2 ? 8 - a.length - b.length : 0;
    const parts = a.concat(Array(Math.max(0, fill0)).fill('0'), b);
    if (parts.length !== 8 || parts.some(x => !/^[0-9a-f]{1,4}$/.test(x))) return null;
    return parts.reduce((acc, x) => (acc << 16n) + BigInt(parseInt(x, 16)), 0n);
}
function ip6s(n) {
    const p = [];
    for (let i = 7; i >= 0; i--) p.push(((n >> BigInt(i * 16)) & 0xffffn).toString(16));
    const s = p.join(':');
    const best = (s.match(/(^|:)0(:0)+(:|$)/g) || []).sort((x, y) => y.length - x.length)[0];
    return best ? s.replace(best, '::').replace(/^:::/, '::').replace(/:::$/, '::') : s;
}
CF.views.subnetz = {
    mount(root) {
        const inp = input({ class: 'in big mono', value: CF.ls.get('dev.net', '192.168.10.37/24'), spellcheck: 'false', autocomplete: 'off' });
        const out = el('div', { class: 'stack' });
        function run() {
            CF.ls.set('dev.net', inp.value);
            const m = inp.value.trim().match(/^([0-9a-fA-F:.]+)(?:\/(\d{1,3}))?(?:\s+(\d+\.\d+\.\d+\.\d+))?$/);
            if (!m) { fill(out, CF.msg('warn', T('Bitte so eingeben: 192.168.1.10/24, 10.0.0.1 255.255.0.0 oder 2001:db8::1/64'))); return; }
            const v4 = ip4(m[1]);
            if (v4 !== null) {
                let pre = m[2] !== undefined ? +m[2] : 32;
                if (m[3]) { const mk = ip4(m[3]); const bin = mk.toString(2).padStart(32, '0'); if (!/^1*0*$/.test(bin)) { fill(out, CF.msg('warn', T('Ungültige Netzmaske.'))); return; } pre = bin.indexOf('0') < 0 ? 32 : bin.indexOf('0'); }
                if (pre > 32) { fill(out, CF.msg('warn', T('Präfix höchstens /32.'))); return; }
                const size = Math.pow(2, 32 - pre), net = Math.floor(v4 / size) * size, bc = net + size - 1;
                const mask = 4294967296 - size;
                const cls = v4 < 2147483648 ? 'A' : v4 < 3221225472 ? 'B' : v4 < 3758096384 ? 'C' : v4 < 4026531840 ? 'D (Multicast)' : 'E';
                const priv = /^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.|127\.|169\.254\.)/.test(ip4s(v4));
                fill(out, el('div', { class: 'kv' }, [[T('Netz'), ip4s(net) + '/' + pre], [T('Netzmaske'), ip4s(mask)], [T('Wildcard'), ip4s(4294967295 - mask)], [T('Broadcast'), ip4s(bc)],
                    [T('Erste nutzbare Adresse'), pre >= 31 ? ip4s(net) : ip4s(net + 1)], [T('Letzte nutzbare Adresse'), pre >= 31 ? ip4s(bc) : ip4s(bc - 1)],
                    [T('Nutzbare Adressen'), CF.fmtNum(pre >= 31 ? size : size - 2)], [T('Adressen insgesamt'), CF.fmtNum(size)], [T('Klasse'), cls], [T('Art'), priv ? T('privat / lokal') : T('öffentlich')],
                    [T('Binär'), v4.toString(2).padStart(32, '0').replace(/(.{8})(?!$)/g, '$1.')]].map(([k, v]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v mono', text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))]).flat()),
                    pre < 30 && pre >= 8 ? CF.card(T('Aufteilen'), 'grid', el('div', { class: 'small mono stack' }, [1, 2, 3].map(k => pre + k <= 30 ? el('div', {}, T('%s Netze /%s mit je %s Adressen', Math.pow(2, k), pre + k, CF.fmtNum(Math.pow(2, 32 - pre - k)))) : null))) : null);
                return;
            }
            const v6 = ip6(m[1]);
            if (v6 === null) { fill(out, CF.msg('warn', T('Keine gültige IP-Adresse.'))); return; }
            const pre = m[2] !== undefined ? Math.min(128, +m[2]) : 128;
            const hostBits = BigInt(128 - pre);
            const net = (v6 >> hostBits) << hostBits;
            const last = net + (1n << hostBits) - 1n;
            fill(out, el('div', { class: 'kv' }, [[T('Netz'), ip6s(net) + '/' + pre], [T('Erste Adresse'), ip6s(net)], [T('Letzte Adresse'), ip6s(last)],
                [T('Adressen'), pre >= 64 ? CF.fmtNum(Number(1n << hostBits)) : '2^' + (128 - pre)], [T('Ausgeschrieben'), Array.from({ length: 8 }, (x, i) => ((v6 >> BigInt((7 - i) * 16)) & 0xffffn).toString(16).padStart(4, '0')).join(':')],
                [T('Gekürzt'), ip6s(v6)], [T('/64-Netze darin'), pre <= 64 ? (pre <= 11 ? '2^' + (64 - pre) : CF.fmtNum(Math.pow(2, 64 - pre))) : '–']].map(([k, v]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v mono break', text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))]).flat()));
        }
        inp.addEventListener('input', CF.debounce(run, 150));
        fill(root, el('div', { class: 'stack lg' }, inp, el('div', { class: 'chips' }, ['192.168.1.0/24', '10.0.0.0/8', '172.16.5.4 255.255.240.0', '2001:db8::/48', 'fe80::1/64'].map(x => el('button', { type: 'button', class: 'chip mono', text: x, onclick: () => { inp.value = x; run(); } }))), out));
        run();
    },
};
})();
