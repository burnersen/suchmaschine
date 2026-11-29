/* Suchmaschine – Werkzeug „DNS-Abfrage“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T } = CF;
const { spin, askBar, shell } = CF.Net;

CF.views.dns = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        const bar = askBar('dns', 'example.org', T('Abfragen'), async v => {
            fill(out, spin());
            try {
                const r = await CF.api('dns', { name: v });
                const types = ['A', 'AAAA', 'CNAME', 'MX', 'NS', 'TXT', 'CAA', 'SOA', 'PTR'];
                const groups = types.map(t => [t, r.records.filter(x => x.type === t)]).filter(g => g[1].length);
                fill(out,
                    r.mail ? CF.card(T('E-Mail-Sicherheit'), 'mail', el('div', { class: 'stack' },
                        CF.msg(r.mail.mx ? 'ok' : 'info', r.mail.mx ? T('%s Mailserver (MX)', r.mail.mx) : T('Kein Mailserver eingetragen.')),
                        CF.msg(r.mail.spf ? 'ok' : 'warn', r.mail.spf ? 'SPF: ' + r.mail.spf : T('Kein SPF-Eintrag: Fremde können leichter E-Mails im Namen dieser Domain fälschen.')),
                        CF.msg(r.mail.dmarc ? (r.mail.policy === 'none' ? 'warn' : 'ok') : 'warn', r.mail.dmarc ? 'DMARC: ' + r.mail.dmarc + (r.mail.policy === 'none' ? ' · ' + T('nur beobachten (p=none)') : '') : T('Kein DMARC-Eintrag.')))) : null,
                    groups.length ? el('div', { class: 'tbl-wrap' }, el('table', { class: 'tbl' }, el('tr', {}, el('th', { text: T('Typ') }), el('th', { text: T('Wert') }), el('th', { class: 'num', text: 'TTL' })),
                        groups.map(([t, list]) => list.map(x => el('tr', {}, el('td', { class: 'mono', text: t }), el('td', { class: 'mono break', text: x.value }), el('td', { class: 'num', text: x.ttl ? x.ttl + ' s' : '' }))))))
                        : CF.msg('warn', T('Keine Einträge gefunden.')),
                    el('div', { class: 'row' }, btn(T('WHOIS'), 'btn-ghost btn-sm', () => CF.go('whois', { q: v }), 'user'), btn(T('SSL prüfen'), 'btn-ghost btn-sm', () => CF.go('ssl', { q: v }), 'lock')));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, bar, out, el('p', { class: 'tiny faint', text: T('Gefragt wird der DNS-Server, den dieser Server benutzt. Auch eine IP-Adresse geht (Reverse DNS).') }));
    },
};
})();
