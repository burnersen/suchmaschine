/* Suchmaschine – Werkzeug „Ist die Seite down?“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T } = CF;
const { dt, spin, kv, askBar, shell } = CF.Net;

CF.views.down = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        const bar = askBar('down', 'example.org', T('Prüfen'), async v => {
            fill(out, spin(T('Der Server fragt die Seite ab …')));
            try {
                const r = await CF.api('down', { url: v });
                const verdict = { up: ['ok', T('Erreichbar!'), T('Die Seite antwortet. Wenn sie bei dir nicht lädt, liegt es eher an deiner Verbindung, deinem DNS oder einem Werbeblocker.')],
                    blocked: ['warn', T('Antwortet, aber sperrt Abrufe'), T('Die Seite ist online, lässt aber automatische Abrufe nicht zu (Status %s). Im Browser klappt es meist trotzdem.', r.status)],
                    missing: ['warn', T('Seite nicht gefunden'), T('Der Server läuft, aber diese Adresse gibt es dort nicht (Status %s).', r.status)],
                    error: ['danger', T('Serverfehler'), T('Die Seite antwortet mit einem Fehler (Status %s). Das Problem liegt beim Betreiber.', r.status)],
                    down: ['danger', T('Nicht erreichbar'), r.error || T('Keine Antwort.')] }[r.verdict];
                fill(out, el('div', { class: 'status-big ' + (verdict[0] === 'ok' ? 'ok' : 'bad') }, CF.icon(verdict[0] === 'ok' ? 'check' : 'alert') ? el('span', { html: CF.icon(verdict[0] === 'ok' ? 'check' : 'alert') }) : null, el('span', { text: verdict[1] })),
                    CF.msg(verdict[0] === 'ok' ? 'info' : verdict[0], verdict[2]),
                    kv([[T('Antwortzeit'), r.ms + ' ms'], ['HTTP', (r.status || '–') + (r.http ? ' · HTTP/' + r.http : '')], [T('Endadresse'), r.final, true],
                        [T('Weiterleitungen'), String(Math.max(0, r.hops - 1))], [T('IP-Adressen'), (r.ips || []).join(', ') || r.dns], [T('Geprüft'), dt(r.checked)]]),
                    el('div', { class: 'row' }, btn(T('Nochmal prüfen'), 'btn-second btn-sm', () => bar.go(), 'refresh'),
                        btn(T('Header ansehen'), 'btn-ghost btn-sm', () => CF.go('header', { url: v }), 'list'),
                        btn(T('SSL prüfen'), 'btn-ghost btn-sm', () => CF.go('ssl', { q: v }), 'lock')));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, bar, out);
    },
};
})();
