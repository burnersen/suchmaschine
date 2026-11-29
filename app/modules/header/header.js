/* Suchmaschine – Werkzeug „Header und Weiterleitungen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T } = CF;
const { statusKind, spin, askBar, shell } = CF.Net;

CF.views.header = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        let method = 'GET';
        const bar = askBar('header', 'https://example.org/', T('Abrufen'), async v => {
            fill(out, spin());
            try {
                const r = await CF.api('headers', { url: v, method });
                const sec = el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: T('Sicherheits-Kopfzeile') }), el('th', { text: T('Einstufung') }), el('th', { text: T('Wert') })),
                    r.security.map(([n, lv, val]) => el('tr', {}, el('td', { class: 'mono', text: n }), el('td', {}, el('span', { class: 'pill-' + lv, text: lv === 'ok' ? T('gut') : lv === 'mid' ? T('mittel') : T('fehlt') })), el('td', { class: 'small break', text: val })))));
                const score = r.security.filter(x => x[1] === 'ok').length;
                fill(out,
                    CF.card(T('Weiterleitungskette'), 'right', el('div', { class: 'hops' }, r.hops.map((h, i) => el('div', {},
                        CF.badge(h.status ? String(h.status) : '–', statusKind(h.status)), el('code', { class: 'mono', text: (i + 1) + '. ' + h.url }),
                        el('span', { class: 'tiny faint', text: (h.ms ? h.ms + ' ms' : '') + (h.ip ? ' · ' + h.ip : '') + (h.http ? ' · HTTP/' + h.http : '') }),
                        h.error ? el('span', { class: 'small', style: { color: 'var(--bad)' }, text: h.error }) : null)))),
                    CF.card(T('Sicherheit: %s von %s', score, r.security.length), 'shield', sec),
                    r.hops.map((h, i) => h.headers && h.headers.length ? el('details', { class: 'adv', open: i === r.hops.length - 1 ? true : null }, el('summary', {}, T('Kopfzeilen von Station %s (%s)', i + 1, h.status || '–')),
                        el('div', { class: 'stack' }, el('div', { class: 'out-box' }, h.headers.map(x => x[0] + ': ' + x[1]).join('\n')),
                            el('div', { class: 'row' }, btn(T('Kopieren'), 'btn-ghost btn-sm', () => CF.copy(h.headers.map(x => x[0] + ': ' + x[1]).join('\n')), 'copy')))) : null));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, el('div', { class: 'stack' }, bar, CF.seg([['GET', 'GET'], ['HEAD', 'HEAD']], method, v => { method = v; })), out);
    },
};
})();
