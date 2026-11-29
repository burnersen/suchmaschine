/* Suchmaschine – Werkzeug „Link-Checker“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field } = CF;
const { spin } = CF.Net;

function checkTable(results) {
    return el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' },
        el('tr', {}, el('th', { text: T('Adresse') }), el('th', { text: T('Ergebnis') }), el('th', { class: 'num', text: 'ms' })),
        results.map(r => {
            const dead = r.status === 404 || r.status === 410 || r.error === 'nx' || r.error === 'connect';
            const moved = r.final !== r.url;
            return el('tr', {},
                el('td', { class: 'small break' }, el('div', { text: r.url }), moved ? el('div', { class: 'tiny faint', text: '→ ' + r.final }) : null),
                el('td', {}, el('span', { class: dead ? 'pill-bad' : r.status >= 200 && r.status < 400 ? (moved ? 'pill-mid' : 'pill-ok') : 'pill-mid',
                    text: dead ? T('tot') : r.status >= 200 && r.status < 400 ? (moved ? T('umgeleitet') : 'OK') : (r.status ? String(r.status) : T('Fehler')) }),
                    r.errText ? el('div', { class: 'tiny faint', text: r.errText }) : (r.status ? el('div', { class: 'tiny faint', text: 'HTTP ' + r.status }) : null),
                    dead ? el('a', { class: 'tiny', href: 'https://web.archive.org/web/*/' + r.url, target: '_blank', rel: 'noopener noreferrer', text: T('im Internet Archive') }) : null),
                el('td', { class: 'num small', text: r.ms || '' }));
        })));
}
CF.views.linkcheck = {
    mount(root, params) {
        const ta = el('textarea', { class: 'in code', rows: 8, placeholder: 'https://example.org/\nhttps://example.com/alte-seite\n…' });
        if (params.text) ta.value = params.text;
        const out = el('div', { class: 'stack' });
        const go = btn(T('Links prüfen'), 'btn-primary btn-lg', async () => {
            const urls = (ta.value.match(/https?:\/\/[^\s<>"')\]]+/g) || ta.value.split(/\s+/).filter(x => /\.[a-z]{2,}/i.test(x))).slice(0, 200);
            if (!urls.length) { ta.focus(); return; }
            go.disabled = true;
            const all = [];
            for (let i = 0; i < urls.length; i += 50) {
                fill(out, spin(T('Prüfe %s von %s …', Math.min(i + 50, urls.length), urls.length)));
                try { const r = await CF.api('check', { urls: urls.slice(i, i + 50) }); all.push(...r.results); } catch (e) { fill(out, CF.msg('danger', e.message)); go.disabled = false; return; }
            }
            const dead = all.filter(r => r.status === 404 || r.status === 410 || r.error === 'nx' || r.error === 'connect');
            fill(out, el('div', { class: 'row' }, CF.badge(T('%s geprüft', all.length)), CF.badge(T('%s tot', dead.length), dead.length ? 'danger' : 'ok'),
                CF.badge(T('%s umgeleitet', all.filter(r => r.final !== r.url).length), 'info'),
                btn('CSV', 'btn-ghost btn-sm', () => CF.download('linkcheck-' + CF.fileStamp() + '.csv', new Blob([CF.csv([['url', 'status', 'ziel', 'fehler', 'ms']].concat(all.map(r => [r.url, r.status, r.final, r.errText, r.ms])))], { type: 'text/csv;charset=utf-8' })), 'download')),
                checkTable(all));
            go.disabled = false;
        }, 'test');
        fill(root, el('div', { class: 'stack lg' }, field(T('Adressen, eine pro Zeile (oder einfach Text mit Links hineinkopieren)'), ta), el('div', { class: 'row' }, go,
            el('span', { class: 'tiny faint', text: T('bis zu 200 Links, je 50 parallel') })), out,
            el('p', { class: 'tiny faint', text: T('Als tot gelten 404, 410, nicht vorhandene Domains und Verbindungsfehler. Manche Seiten sperren automatische Abrufe (403, 429), die sind deshalb nicht automatisch kaputt.') })));
    },
};
})();
