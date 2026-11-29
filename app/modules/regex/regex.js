/* Suchmaschine – Werkzeug „Regex-Tester“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { area, outBox, two } = CF.Dev;

const REGEX_LIB = [['E-Mail', '[\\w.+-]+@[\\w-]+(\\.[\\w-]+)+'], ['URL', 'https?:\\/\\/[^\\s/$.?#].[^\\s]*'], ['IPv4', '\\b(?:(?:25[0-5]|2[0-4]\\d|1?\\d?\\d)\\.){3}(?:25[0-5]|2[0-4]\\d|1?\\d?\\d)\\b'],
    [T('Datum TT.MM.JJJJ'), '\\b(0?[1-9]|[12]\\d|3[01])\\.(0?[1-9]|1[0-2])\\.(\\d{4})\\b'], [T('PLZ'), '\\b\\d{5}\\b'], ['IBAN', '\\b[A-Z]{2}\\d{2}(?: ?[A-Z0-9]{4}){3,7}(?: ?[A-Z0-9]{1,3})?\\b'],
    [T('Telefon'), '(?:\\+\\d{1,3}[ -]?)?\\(?\\d{2,5}\\)?[ -/]?\\d{3,}[ -]?\\d*'], ['Hex-Farbe', '#(?:[0-9a-fA-F]{3}){1,2}\\b']];
CF.views.regex = {
    mount(root) {
        const s = CF.ls.get('dev.re', { p: '(\\w+)@(\\w+)\\.de', f: 'g', t: 'anna@beispiel.de, bernd@example.org, carla@test.de', r: '$1 bei $2' });
        const pat = input({ class: 'in mono big', value: s.p, spellcheck: 'false', autocomplete: 'off' });
        const flags = input({ class: 'in mono', value: s.f, style: { width: '6rem' }, spellcheck: 'false' });
        const text = area(T('Text zum Testen'), 8, s.t);
        const rep = input({ class: 'in mono', value: s.r, placeholder: T('Ersetzen durch ($1, $2 …)'), spellcheck: 'false' });
        const view = el('div', { class: 'out-box' });
        const info = el('div');
        const list = el('div');
        const repOut = outBox();
        function run() {
            CF.ls.set('dev.re', { p: pat.value, f: flags.value, t: text.value.slice(0, 20000), r: rep.value });
            let re;
            try { re = new RegExp(pat.value, flags.value.replace(/[^gimsuyd]/g, '')); } catch (e) { fill(info, CF.msg('danger', e.message)); view.textContent = text.value; fill(list); repOut.textContent = ''; return; }
            const g = new RegExp(re.source, re.flags.indexOf('g') < 0 ? re.flags + 'g' : re.flags);
            const ms = [];
            let m, guard = 0;
            while ((m = g.exec(text.value)) && guard++ < 2000) { ms.push(m); if (m[0] === '') g.lastIndex++; }
            fill(info, CF.msg(ms.length ? 'ok' : 'info', T('%s Treffer', ms.length)));
            const frag = [];
            let pos = 0;
            ms.forEach((x, i) => { frag.push(text.value.slice(pos, x.index)); frag.push(el('mark', { class: i % 2 ? 'hl2' : 'hl', text: x[0] || '∅' })); pos = x.index + x[0].length; });
            frag.push(text.value.slice(pos));
            fill(view, frag);
            fill(list, ms.length ? el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: '#' }), el('th', { text: T('Treffer') }), el('th', { text: T('Gruppen') }), el('th', { class: 'num', text: T('Position') })),
                ms.slice(0, 200).map((x, i) => el('tr', {}, el('td', { text: i + 1 }), el('td', { class: 'mono', text: x[0] }), el('td', { class: 'mono small', text: x.slice(1).map((v, k) => '$' + (k + 1) + '=' + (v === undefined ? '∅' : v)).join('  ') + (x.groups ? '  ' + Object.entries(x.groups).map(([k, v]) => k + '=' + v).join('  ') : '') }), el('td', { class: 'num', text: x.index }))))) : null);
            try { repOut.textContent = text.value.replace(re, rep.value); } catch (e) { repOut.textContent = ''; }
        }
        [pat, flags, text, rep].forEach(x => x.addEventListener('input', CF.debounce(run, 150)));
        fill(root, el('div', { class: 'stack lg' },
            el('div', { class: 'row nw' }, el('span', { class: 'mono big-num', text: '/' }), el('div', { class: 'grow' }, pat), el('span', { class: 'mono big-num', text: '/' }), flags),
            el('div', { class: 'chips' }, REGEX_LIB.map(([n, p]) => el('button', { type: 'button', class: 'chip', text: n, onclick: () => { pat.value = p; run(); } }))),
            info,
            two([field(T('Text'), text), field(T('Ersetzen'), rep), field(T('Ergebnis nach dem Ersetzen'), repOut)], [field(T('Treffer im Text'), view), list]),
            el('p', { class: 'tiny faint', text: T('Flags: g = alle Treffer, i = Groß/klein egal, m = ^ und $ je Zeile, s = Punkt passt auch auf Zeilenumbruch, u = Unicode. Läuft mit der Regex-Maschine deines Browsers (JavaScript).') })));
        run();
    },
};
})();
