/* Suchmaschine – Werkzeug „Farben“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, field, input } = CF;
const { kv, two } = CF.Dev;

function parseColor(s) {
    const c = document.createElement('canvas').getContext('2d');
    c.fillStyle = '#010203';
    c.fillStyle = String(s).trim();
    const v = c.fillStyle;
    if (v === '#010203' && !/^#?010203$/i.test(String(s).trim())) return null;
    if (v[0] === '#') return [parseInt(v.slice(1, 3), 16), parseInt(v.slice(3, 5), 16), parseInt(v.slice(5, 7), 16), 1];
    const m = v.match(/[\d.]+/g).map(Number);
    return [m[0], m[1], m[2], m[3] === undefined ? 1 : m[3]];
}
const hex2 = n => Math.round(n).toString(16).padStart(2, '0');
const toHexC = ([r, g, b]) => '#' + hex2(r) + hex2(g) + hex2(b);
function toHsl([r, g, b]) {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2;
    let h = 0, s = 0;
    if (max !== min) {
        const d = max - min;
        s = l > .5 ? d / (2 - max - min) : d / (max + min);
        h = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
        h *= 60;
    }
    return [Math.round(h), Math.round(s * 100), Math.round(l * 100)];
}
function fromHsl(h, s, l) {
    s /= 100; l /= 100;
    const k = n => (n + h / 30) % 12, a = s * Math.min(l, 1 - l);
    const f = n => l - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1)));
    return [f(0) * 255, f(8) * 255, f(4) * 255];
}
function lum([r, g, b]) { const c = x => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }; return .2126 * c(r) + .7152 * c(g) + .0722 * c(b); }
const contrast = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
CF.views.farben = {
    mount(root) {
        const fg = input({ class: 'in big mono', value: CF.ls.get('dev.fg', '#4f46e5') });
        const bg = input({ class: 'in mono', value: CF.ls.get('dev.bg', '#ffffff') });
        const pick = el('input', { type: 'color' }), pick2 = el('input', { type: 'color' });
        const out = el('div', { class: 'stack' });
        function sw(c, label) { const h = toHexC(c); return el('button', { type: 'button', class: 'color-sw', title: h, style: { background: h, color: lum(c) > .35 ? '#000' : '#fff' }, onclick: () => { fg.value = h; run(); } }, el('span', { text: label || h })); }
        function run() {
            CF.ls.set('dev.fg', fg.value); CF.ls.set('dev.bg', bg.value);
            const c = parseColor(fg.value), b = parseColor(bg.value);
            if (!c) { fill(out, CF.msg('danger', T('Diese Farbe kenne ich nicht. Erlaubt: #hex, rgb(), hsl(), Namen wie „tomato“.'))); return; }
            pick.value = toHexC(c); if (b) pick2.value = toHexC(b);
            const [h, s, l] = toHsl(c);
            const k = 1 - Math.max(c[0], c[1], c[2]) / 255;
            const cmyk = k >= 1 ? [0, 0, 0, 100] : [(1 - c[0] / 255 - k) / (1 - k), (1 - c[1] / 255 - k) / (1 - k), (1 - c[2] / 255 - k) / (1 - k), k].map(x => Math.round(x * 100));
            const ratio = b ? contrast(c, b) : 0;
            const pass = (min, label) => el('span', { class: ratio >= min ? 'pill-ok' : 'pill-bad', text: label + (ratio >= min ? ' ✓' : ' ✗') });
            fill(out,
                el('div', { class: 'color-big', style: { background: toHexC(c), color: b ? toHexC(b) : '#fff' } }, el('b', { text: 'Aa' }), el('span', { text: T('Beispieltext in dieser Farbe') })),
                el('div', { class: 'kv' }, [['HEX', toHexC(c)], ['RGB', 'rgb(' + c.slice(0, 3).map(Math.round).join(', ') + ')'], ['HSL', 'hsl(' + h + ', ' + s + '%, ' + l + '%)'], ['CMYK', cmyk.join('% ') + '%'],
                    ['CSS', c[3] < 1 ? 'rgba(' + c.slice(0, 3).map(Math.round).join(', ') + ', ' + c[3] + ')' : toHexC(c)]].map(([k2, v]) => [el('div', { class: 'k', text: k2 }), el('div', { class: 'v mono', text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))]).flat()),
                b ? CF.card(T('Kontrast zum Hintergrund: %s : 1', ratio.toFixed(2)), 'eye', el('div', { class: 'row' }, pass(4.5, 'AA'), pass(7, 'AAA'), pass(3, T('AA groß')), pass(4.5, T('AAA groß')),
                    el('span', { class: 'tiny faint', text: T('WCAG 2: normaler Text braucht 4,5 (AA) bzw. 7 (AAA), großer Text 3 bzw. 4,5.') }))) : null,
                CF.card(T('Abstufungen'), 'palette', el('div', { class: 'color-row' }, [95, 85, 75, 65, 55, 45, 35, 25, 15, 8].map(L => sw(fromHsl(h, s, L))))),
                CF.card(T('Passende Farben'), 'sparkles', el('div', { class: 'color-row' }, [[180, T('Gegenfarbe')], [30, T('analog')], [-30, T('analog')], [120, T('Triade')], [240, T('Triade')], [150, T('geteilt')], [210, T('geteilt')]].map(([d, n]) => sw(fromHsl((h + d + 360) % 360, s, l), n)))));
        }
        pick.addEventListener('input', () => { fg.value = pick.value; run(); });
        pick2.addEventListener('input', () => { bg.value = pick2.value; run(); });
        [fg, bg].forEach(x => x.addEventListener('input', CF.debounce(run, 150)));
        fill(root, two([field(T('Farbe'), el('div', { class: 'row nw' }, pick, el('div', { class: 'grow' }, fg))), field(T('Hintergrund (für den Kontrast)'), el('div', { class: 'row nw' }, pick2, el('div', { class: 'grow' }, bg)))], [out]));
        run();
    },
};
})();
