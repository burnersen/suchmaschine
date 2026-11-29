/* Suchmaschine – Werkzeug „Countdown“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, field, input } = CF;
const { pad2 } = CF.Time;

function easter(y) { const a = y % 19, b = Math.floor(y / 100), c = y % 100, d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25), g = Math.floor((b - f + 1) / 3), h = (19 * a + b - d - g + 15) % 30, i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7, m = Math.floor((a + 11 * h + 22 * l) / 451); return new Date(y, Math.floor((h + l - 7 * m + 114) / 31) - 1, (h + l - 7 * m + 114) % 31 + 1); }
const NAMED = {
    weihnachten: [T('Heiligabend'), y => new Date(y, 11, 24)], silvester: [T('Silvester'), y => new Date(y, 11, 31, 23, 59, 59)], neujahr: [T('Neujahr'), y => new Date(y + 1, 0, 1)],
    ostern: [T('Ostern'), y => easter(y)], nikolaus: [T('Nikolaus'), y => new Date(y, 11, 6)], valentinstag: [T('Valentinstag'), y => new Date(y, 1, 14)], halloween: ['Halloween', y => new Date(y, 9, 31)],
    sommer: [T('Sommeranfang'), y => new Date(y, 5, 21)], winter: [T('Winteranfang'), y => new Date(y, 11, 21)],
};
CF.views.countdown = {
    mount(root, params) {
        let saved = CF.ls.get('countdowns', []);
        const title = input({ placeholder: T('z. B. Urlaub, Hochzeit, Prüfung'), maxlength: 60, value: params.title || '' });
        const date = input({ type: 'date', value: params.d || '' });
        const time = input({ type: 'time', value: params.t || '' });
        const big = el('div', { class: 'cd' });
        const listBox = el('div', { class: 'hlist' });
        let target = null, label = '';
        function setTarget(d, l) { target = d; label = l; paint(); }
        function fromInputs() {
            if (!date.value) return;
            const d = new Date(date.value + 'T' + (time.value || '00:00'));
            setTarget(d, title.value || d.toLocaleDateString(CF.locale(), { dateStyle: 'long' }));
        }
        function paint() {
            if (!target) { fill(big, el('p', { class: 'muted', text: T('Wähle ein Datum oder einen Anlass.') })); return; }
            let s = Math.max(0, (target - Date.now()) / 1000);
            const d = Math.floor(s / 86400); s -= d * 86400;
            const h = Math.floor(s / 3600); s -= h * 3600;
            const m = Math.floor(s / 60); s = Math.floor(s - m * 60);
            fill(big, el('div', { class: 'cd__label', text: label }),
                target <= Date.now() ? el('div', { class: 'cd__done', text: T('Geschafft! 🎉') }) :
                el('div', { class: 'cd__grid' }, [[d, T('Tage')], [h, T('Stunden')], [m, T('Minuten')], [s, T('Sekunden')]].map(([v, n]) => el('div', { class: 'cd__cell' }, el('b', { class: 'mono', text: n === T('Tage') ? CF.fmtNum(v) : pad2(v) }), el('span', { text: n })))),
                el('div', { class: 'small muted', text: target.toLocaleString(CF.locale(), { dateStyle: 'full', timeStyle: 'short' }) + ' · ' + T('%s Wochen', CF.fmtNum(Math.floor((target - Date.now()) / 604800000))) }));
        }
        function link() {
            const u = new URL(CF.toolUrl('countdown'), location.href);
            if (target) { u.searchParams.set('d', target.getFullYear() + '-' + pad2(target.getMonth() + 1) + '-' + pad2(target.getDate())); if (target.getHours() || target.getMinutes()) u.searchParams.set('t', pad2(target.getHours()) + ':' + pad2(target.getMinutes())); }
            if (label) u.searchParams.set('title', label);
            return u.href;
        }
        function renderList() {
            fill(listBox, saved.length ? saved.map((c, i) => el('div', { class: 'hrow', onclick: () => { setTarget(new Date(c.ts), c.label); } }, el('div', { class: 'grow' }, el('div', { class: 't', text: c.label }), el('div', { class: 'm', text: new Date(c.ts).toLocaleString(CF.locale(), { dateStyle: 'medium', timeStyle: 'short' }) + ' · ' + T('noch %s Tage', Math.max(0, Math.ceil((c.ts - Date.now()) / 86400000))) })),
                ibtn('trash', T('Entfernen'), e => { e.stopPropagation(); saved.splice(i, 1); CF.ls.set('countdowns', saved); renderList(); }, 'sm'))) : el('p', { class: 'small muted', text: T('Gemerkte Countdowns erscheinen hier.') }));
        }
        [title, date, time].forEach(x => x.addEventListener('input', fromInputs));
        const iv = setInterval(paint, 500);
        const named = el('div', { class: 'chips' }, Object.entries(NAMED).map(([k, [n, fn]]) => el('button', { type: 'button', class: 'chip', text: n, onclick: () => {
            const y = new Date().getFullYear();
            let d = fn(y);
            if (d < new Date()) d = fn(y + 1);
            title.value = n; date.value = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); time.value = pad2(d.getHours()) + ':' + pad2(d.getMinutes());
            setTarget(d, n);
        } })));
        fill(root, el('div', { class: 'layout' },
            el('div', { class: 'stack lg' }, big,
                el('div', { class: 'row' }, btn(T('Vollbild'), 'btn-second btn-sm', () => { const fs = big.requestFullscreen || big.webkitRequestFullscreen; if (fs) fs.call(big); }, 'zoom'),
                    btn(T('Link kopieren'), 'btn-second btn-sm', () => CF.copy(link()), 'link'),
                    btn(T('Merken'), 'btn-ghost btn-sm', () => { if (!target) return; saved = [{ ts: target.getTime(), label }].concat(saved.filter(c => c.label !== label)).slice(0, 20); CF.ls.set('countdowns', saved); renderList(); }, 'star'))),
            el('div', { class: 'stack lg sticky' },
                CF.card(T('Countdown bis'), 'calendar', el('div', { class: 'stack' }, field(T('Titel'), title), el('div', { class: 'grid2' }, field(T('Datum'), date), field(T('Uhrzeit'), time)), named)),
                CF.card(T('Gemerkt'), 'star', listBox))));
        if (params.named && NAMED[params.named]) named.querySelectorAll('button')[Object.keys(NAMED).indexOf(params.named)].click();
        else if (date.value) fromInputs();
        else if (saved[0]) setTarget(new Date(saved[0].ts), saved[0].label);
        else paint();
        renderList();
        return () => clearInterval(iv);
    },
};
})();
