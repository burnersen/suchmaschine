/* Suchmaschine – Werkzeug „SSL-Zertifikat“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T } = CF;
const { dt, spin, kv, askBar, shell } = CF.Net;

CF.views.ssl = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        const bar = askBar('ssl', 'example.org', T('Prüfen'), async v => {
            fill(out, spin());
            try {
                const r = await CF.api('ssl', { host: v });
                const ok = r.trusted && r.match && r.daysLeft >= 0;
                const warnDays = r.daysLeft < 14;
                fill(out,
                    el('div', { class: 'status-big ' + (ok && !warnDays ? 'ok' : 'bad') }, el('span', { html: CF.icon(ok ? 'lock' : 'alert') }),
                        el('span', { text: !r.trusted ? T('Zertifikat wird nicht vertraut') : !r.match ? T('Zertifikat passt nicht zum Namen') : r.daysLeft < 0 ? T('Zertifikat abgelaufen') : T('Gültig, noch %s Tage', r.daysLeft) })),
                    warnDays && r.daysLeft >= 0 ? CF.msg('warn', T('Läuft bald ab. Automatische Verlängerung prüfen!')) : null,
                    kv([[T('Ausgestellt für'), r.subject], [T('Aussteller'), r.issuer], [T('Gültig ab'), dt(r.from)], [T('Gültig bis'), dt(r.to)],
                        [T('Namen im Zertifikat'), r.sanCount + ': ' + r.san.slice(0, 30).join(', ') + (r.sanCount > 30 ? ' …' : '')],
                        [T('Schlüssel'), r.key], [T('Signatur'), r.sig], [T('Protokoll'), r.protocol + (r.cipher ? ' · ' + r.cipher + ' (' + r.cipherBits + ' Bit)' : '')],
                        [T('Seriennummer'), r.serial, true], ['SHA-256', r.sha256, true], ['IP', r.ip + ':' + r.port], [T('Verbindungsaufbau'), r.ms + ' ms']]),
                    r.chain && r.chain.length > 1 ? CF.card(T('Zertifikatskette'), 'link', el('div', { class: 'hops' }, r.chain.map((c, i) => el('div', {}, CF.badge(String(i)), el('span', { text: c.subject + ' ← ' + c.issuer }), el('span', { class: 'tiny faint', text: T('bis %s', dt(c.to)) }))))) : null);
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, bar, out);
    },
};
})();
