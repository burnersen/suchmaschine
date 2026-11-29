/* Suchmaschine – Werkzeug „Lesezeichen aufräumen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, input } = CF;
const { dt } = CF.Net;

CF.views.lesezeichen = {
    mount(root) {
        let items = [];   // { title, url, folder, add, node }
        let doc = null;
        const out = el('div', { class: 'stack' });
        const drop = el('div', { class: 'drop', onclick: () => pick() }, el('span', { html: CF.icon('upload'), style: { display: 'inline-block', verticalAlign: 'middle', marginRight: '.4rem' } }),
            T('Lesezeichen-Datei (HTML) hierher ziehen oder klicken'));
        drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
        drop.addEventListener('dragleave', () => drop.classList.remove('over'));
        drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('over'); if (e.dataTransfer.files[0]) read(e.dataTransfer.files[0]); });
        async function pick() { const f = await CF.pickFile('.html,.htm,text/html'); if (f) read(f); }
        const norm = u => { try { const x = new URL(u); x.hash = ''; let s = x.href.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, ''); return s.toLowerCase(); } catch (e) { return u; } };
        async function read(f) {
            const html = await f.text();
            doc = new DOMParser().parseFromString(html, 'text/html');
            items = [];
            doc.querySelectorAll('a[href]').forEach(a => {
                const folders = [];
                let p = a.closest('dl');
                while (p) { const h = p.previousElementSibling && p.previousElementSibling.tagName === 'H3' ? p.previousElementSibling : (p.parentElement && p.parentElement.querySelector(':scope > h3')); if (h) folders.unshift(h.textContent.trim()); p = p.parentElement && p.parentElement.closest('dl'); }
                items.push({ title: a.textContent.trim(), url: a.getAttribute('href'), folder: folders.join(' / '), node: a, status: null, remove: false });
            });
            analyse();
        }
        function analyse() {
            const groups = {};
            items.forEach(i => { if (/^https?:/i.test(i.url)) (groups[norm(i.url)] = groups[norm(i.url)] || []).push(i); });
            const dups = Object.values(groups).filter(g => g.length > 1);
            dups.forEach(g => g.slice(1).forEach(i => { i.remove = true; i.why = 'dup'; }));
            render(dups);
        }
        function render(dups) {
            const web = items.filter(i => /^https?:/i.test(i.url));
            const dead = items.filter(i => i.why === 'dead');
            const rm = items.filter(i => i.remove);
            const checkBtn = btn(T('Tote Links suchen'), 'btn-second', async () => {
                checkBtn.disabled = true;
                const todo = web.filter(i => !i.remove);
                for (let k = 0; k < todo.length; k += 50) {
                    checkBtn.lastChild.textContent = T('Prüfe %s von %s …', Math.min(k + 50, todo.length), todo.length);
                    try {
                        const r = await CF.api('check', { urls: todo.slice(k, k + 50).map(i => i.url) });
                        r.results.forEach((x, j) => { const it = todo[k + j]; if (!it) return; it.status = x; if (x.status === 404 || x.status === 410 || x.error === 'nx') { it.remove = true; it.why = 'dead'; } });
                    } catch (e) { CF.toast(e.message, 'bad'); break; }
                }
                render(dups);
            }, 'test');
            fill(out,
                el('div', { class: 'row' }, CF.badge(T('%s Lesezeichen', items.length)), CF.badge(T('%s doppelt', items.filter(i => i.why === 'dup').length), 'warn'), CF.badge(T('%s tot', dead.length), dead.length ? 'danger' : ''),
                    CF.badge(T('%s werden entfernt', rm.length), 'acc')),
                el('div', { class: 'row' }, CF.loggedIn() ? checkBtn : el('span', { class: 'small muted', text: T('Tote Links prüfen geht nach dem Anmelden.') }),
                    btn(T('Bereinigte Datei herunterladen'), 'btn-primary', () => download(), 'download', { disabled: !doc })),
                rm.length ? el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: T('Entfernen') }), el('th', { text: T('Lesezeichen') }), el('th', { text: T('Grund') })),
                    rm.slice(0, 500).map(i => el('tr', {}, el('td', {}, el('input', { type: 'checkbox', checked: true, onchange: e => { i.remove = e.target.checked; } })),
                        el('td', { class: 'small break' }, el('b', { text: i.title || i.url }), el('div', { class: 'tiny faint', text: (i.folder ? i.folder + ' · ' : '') + i.url })),
                        el('td', { class: 'small', text: i.why === 'dup' ? T('doppelt') : T('tot (%s)', i.status && (i.status.status || i.status.errText)) }))))) : CF.msg('ok', T('Nichts zum Aufräumen gefunden.')));
        }
        function download() {
            items.forEach(i => { if (i.remove && i.node) { const dt = i.node.closest('dt'); (dt || i.node).remove(); } });
            const html = '<!DOCTYPE NETSCAPE-Bookmark-file-1>\n' + doc.documentElement.outerHTML.replace(/^<html>|<\/html>$/g, '');
            CF.download('lesezeichen-aufgeraeumt-' + CF.fileStamp() + '.html', new Blob([html], { type: 'text/html;charset=utf-8' }));
            CF.toast(T('Fertig. Die Datei im Browser über „Lesezeichen importieren“ einlesen.'));
        }
        fill(root, el('div', { class: 'stack lg' },
            CF.msg('info', T('So geht es: Im Browser die Lesezeichen als HTML-Datei exportieren (Firefox: Lesezeichen verwalten → Importieren und Sichern → Exportieren; Chrome/Edge: Lesezeichen-Manager → ⋮ → Exportieren). Hier einlesen, prüfen, bereinigte Datei herunterladen und wieder importieren.'), 'info'),
            drop, out,
            el('p', { class: 'tiny faint', text: T('Die Datei wird nur in deinem Browser gelesen. Zum Prüfen auf tote Links schickt der Browser nur die Adressen an deinen eigenen Server, gespeichert wird nichts.') })));
    },
};
})();
