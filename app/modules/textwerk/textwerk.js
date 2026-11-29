/* Suchmaschine – Werkzeug „Text-Werkzeuge“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field, input } = CF;
const { area, copyBtn, utf8, two } = CF.Dev;

const LOREM = 'lorem ipsum dolor sit amet consectetur adipiscing elit sed do eiusmod tempor incididunt ut labore et dolore magna aliqua ut enim ad minim veniam quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur excepteur sint occaecat cupidatat non proident sunt in culpa qui officia deserunt mollit anim id est laborum'.split(' ');
function lorem(par) {
    const r = n => Math.floor(Math.random() * n);
    return Array.from({ length: par }, (x, p) => Array.from({ length: 4 + r(4) }, (y, si) => { const w = Array.from({ length: 6 + r(10) }, () => LOREM[r(LOREM.length)]); if (!p && !si) w.splice(0, 5, 'lorem', 'ipsum', 'dolor', 'sit', 'amet'); const s = w.join(' '); return s[0].toUpperCase() + s.slice(1) + '.'; }).join(' ')).join('\n\n');
}
function slug(s) { return s.toLowerCase().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss').normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); }
const words = s => s.replace(/([a-z])([A-Z])/g, '$1 $2').split(/[^A-Za-z0-9äöüÄÖÜß]+/).filter(Boolean);
CF.views.textwerk = {
    mount(root) {
        const t = area(T('Text hier einfügen'), 12, CF.ls.get('dev.text', ''));
        const stats = el('div');
        function count() {
            CF.ls.set('dev.text', t.value.slice(0, 100000));
            const v = t.value;
            const w = (v.match(/[^\s]+/g) || []).length;
            fill(stats, el('div', { class: 'grid3 small' }, [[T('Zeichen'), v.length], [T('ohne Leerzeichen'), v.replace(/\s/g, '').length], [T('Wörter'), w], [T('Sätze'), (v.match(/[^.!?]+[.!?]+/g) || []).length],
                [T('Zeilenzahl'), v ? v.split('\n').length : 0], [T('Absätze'), v.trim() ? v.trim().split(/\n\s*\n/).length : 0], [T('Lesezeit'), T('%s Min.', Math.max(1, Math.round(w / 220)))], ['Bytes (UTF-8)', utf8(v).length]]
                .map(([k, n]) => el('div', { class: 'card flat tight' }, el('div', { class: 'tiny faint', text: k }), el('div', { style: { fontWeight: 750, fontSize: '1.1rem' }, text: typeof n === 'number' ? CF.fmtNum(n) : n })))));
        }
        const lines = fn => { t.value = fn(t.value.split('\n')).join('\n'); count(); };
        const set = fn => { t.value = fn(t.value); count(); };
        const ops = [
            [T('GROSS'), () => set(s => s.toUpperCase())], [T('klein'), () => set(s => s.toLowerCase())],
            [T('Satzanfang groß'), () => set(s => s.toLowerCase().replace(/(^\s*|[.!?]\s+)([a-zäöü])/g, (m, a, b) => a + b.toUpperCase()))],
            [T('Jedes Wort groß'), () => set(s => s.replace(/(^|\s)(\S)/g, (m, a, b) => a + b.toUpperCase()))],
            ['camelCase', () => set(s => s.split('\n').map(l => words(l).map((w, i) => i ? w[0].toUpperCase() + w.slice(1).toLowerCase() : w.toLowerCase()).join('')).join('\n'))],
            ['snake_case', () => set(s => s.split('\n').map(l => words(l).map(w => w.toLowerCase()).join('_')).join('\n'))],
            ['kebab-case', () => set(s => s.split('\n').map(l => words(l).map(w => w.toLowerCase()).join('-')).join('\n'))],
            ['Slug', () => set(s => s.split('\n').map(slug).join('\n'))],
            [T('A → Z'), () => lines(l => l.sort((a, b) => a.localeCompare(b, CF.locale())))], [T('Z → A'), () => lines(l => l.sort((a, b) => b.localeCompare(a, CF.locale())))],
            [T('nach Länge'), () => lines(l => l.sort((a, b) => a.length - b.length))], [T('mischen'), () => lines(l => { for (let i = l.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [l[i], l[j]] = [l[j], l[i]]; } return l; })],
            [T('umdrehen'), () => lines(l => l.reverse())], [T('Duplikate weg'), () => lines(l => [...new Set(l)])], [T('leere Zeilen weg'), () => lines(l => l.filter(x => x.trim()))],
            [T('Leerzeichen säubern'), () => set(s => s.split('\n').map(l => l.replace(/[ \t]+/g, ' ').trim()).join('\n'))], [T('nummerieren'), () => lines(l => l.map((x, i) => (i + 1) + '. ' + x))],
            [T('Zeilen verbinden'), () => set(s => s.split('\n').map(x => x.trim()).filter(Boolean).join(' '))],
        ];
        t.addEventListener('input', CF.debounce(count, 150));
        fill(root, two([field(T('Text'), t), el('div', { class: 'row' }, copyBtn(() => t.value), btn(T('Leeren'), 'btn-ghost btn-sm', () => { t.value = ''; count(); }, 'trash'))],
            [stats, CF.card(T('Umwandeln'), 'wand', el('div', { class: 'chips' }, ops.map(([n, fn]) => el('button', { type: 'button', class: 'chip', text: n, onclick: fn })))),
                CF.card('Lorem ipsum', 'text', el('div', { class: 'row' }, [1, 3, 5].map(n => btn(T('%s Absätze', n), 'btn-second btn-sm', () => { t.value = lorem(n); count(); }))))]));
        count();
    },
};
})();
