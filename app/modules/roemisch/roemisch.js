/* Suchmaschine – Werkzeug „Römische Zahlen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, input } = CF;
const { num, fmt } = CF.Calc;

const ROM = [[1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'], [100, 'C'], [90, 'XC'], [50, 'L'], [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
function toRoman(n) { let s = ''; ROM.forEach(([v, r]) => { while (n >= v) { s += r; n -= v; } }); return s; }
function fromRoman(s) {
    s = s.toUpperCase().replace(/\s/g, '');
    if (!/^M{0,3}(CM|CD|D?C{0,3})(XC|XL|L?X{0,3})(IX|IV|V?I{0,3})$/.test(s) || !s) return NaN;
    let n = 0, i = 0;
    ROM.forEach(([v, r]) => { while (s.slice(i, i + r.length) === r) { n += v; i += r.length; } });
    return n;
}
CF.views.roemisch = {
    mount(root) {
        const inp = input({ class: 'in big mono', placeholder: T('2026 oder MMXXVI'), value: CF.ls.get('rom', String(new Date().getFullYear())), autocomplete: 'off', spellcheck: 'false' });
        const out = el('div', { class: 'stack' });
        function run() {
            CF.ls.set('rom', inp.value);
            const v = inp.value.trim();
            if (!v) { fill(out); return; }
            if (/^\d+$/.test(v)) {
                const n = +v;
                fill(out, n >= 1 && n <= 3999 ? el('div', { class: 'big-num mono', text: toRoman(n) }) : CF.msg('warn', T('Römische Zahlen gehen von 1 bis 3999.')),
                    n >= 1 && n <= 3999 ? el('div', { class: 'small muted', text: ROM.filter(([x]) => x <= n).length ? T('So zusammengesetzt: %s', (() => { let m = n, p = []; ROM.forEach(([x, r]) => { while (m >= x) { p.push(r + ' (' + x + ')'); m -= x; } }); return p.join(' + '); })()) : '' }) : null);
            } else {
                const n = fromRoman(v);
                fill(out, isNaN(n) ? CF.msg('warn', T('Keine gültige römische Zahl.')) : el('div', { class: 'big-num', text: fmt(n) }));
            }
        }
        inp.addEventListener('input', run);
        fill(root, el('div', { class: 'stack lg' }, inp, out, el('div', { class: 'chips' }, ROM.slice().reverse().filter(r => r[1].length === 1).map(([v, r]) => el('span', { class: 'badge', text: r + ' = ' + v })))));
        run();
    },
};
})();
