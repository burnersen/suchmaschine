/* Suchmaschine – Werkzeug „Zahlensysteme“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, field, input } = CF;
const { kv, two } = CF.Dev;

CF.views.zahlen = {
    mount(root) {
        let base = CF.ls.get('dev.base', 10);
        const inp = input({ class: 'in big mono', value: CF.ls.get('dev.num', '255'), spellcheck: 'false', autocomplete: 'off' });
        const custom = input({ type: 'number', min: 2, max: 36, value: 36, style: { width: '5rem' } });
        const out = el('div', { class: 'stack' });
        const digits = '0123456789abcdefghijklmnopqrstuvwxyz';
        function parseBig(s, b) {
            s = s.trim().toLowerCase().replace(/[\s_']/g, '');
            let neg = false;
            if (s[0] === '-') { neg = true; s = s.slice(1); }
            if (b === 16) s = s.replace(/^0x/, ''); if (b === 2) s = s.replace(/^0b/, ''); if (b === 8) s = s.replace(/^0o/, '');
            if (!s) throw new Error(T('Bitte eine Zahl eingeben.'));
            let v = 0n;
            for (const ch of s) { const d = digits.indexOf(ch); if (d < 0 || d >= b) throw new Error(T('„%s“ ist keine Ziffer zur Basis %s.', ch, b)); v = v * BigInt(b) + BigInt(d); }
            return neg ? -v : v;
        }
        const group = (s, n) => s.replace(new RegExp('\\B(?=(.{' + n + '})+(?!.))', 'g'), ' ');
        function run() {
            CF.ls.set('dev.num', inp.value); CF.ls.set('dev.base', base);
            try {
                const v = parseBig(inp.value, base);
                const abs = v < 0n ? -v : v;
                const neg = v < 0n ? '-' : '';
                const rows = [[T('Dezimal'), neg + group(abs.toString(10), 3)], ['Hex', neg + group(abs.toString(16).toUpperCase(), 4)], [T('Oktal'), neg + abs.toString(8)], [T('Binär'), neg + group(abs.toString(2), 4)],
                    [T('Basis %s', custom.value), neg + abs.toString(Math.max(2, Math.min(36, +custom.value || 36)))]];
                const bits = abs.toString(2).length;
                const extra = [];
                if (v < 0n && bits < 64) { const tw = (1n << 64n) + v; extra.push([T('Zweierkomplement (64 Bit)'), group(tw.toString(16).toUpperCase(), 4)]); }
                if (abs < 1114112n && abs > 31n) extra.push([T('Zeichen'), String.fromCodePoint(Number(abs))]);
                fill(out, el('div', { class: 'kv' }, rows.concat(extra).map(([k, val]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v mono break', text: val }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(val.replace(/ /g, '')), 'sm'))]).flat()),
                    el('div', { class: 'small muted', text: T('%s Bit nötig', bits) + (bits <= 8 ? ' · 1 Byte' : bits <= 16 ? ' · 2 Bytes' : bits <= 32 ? ' · 4 Bytes' : bits <= 64 ? ' · 8 Bytes' : '') }));
            } catch (e) { fill(out, CF.msg('warn', e.message)); }
        }
        inp.addEventListener('input', CF.debounce(run, 100));
        custom.addEventListener('input', run);
        fill(root, two([field(T('Zahl'), inp), field(T('Eingabe ist zur Basis'), CF.seg([['10', T('Dezimal')], ['16', 'Hex'], ['2', T('Binär')], ['8', T('Oktal')]], String(base), v => { base = +v; run(); })),
            field(T('Eigene Basis'), custom)], [out]));
        run();
    },
};
})();
