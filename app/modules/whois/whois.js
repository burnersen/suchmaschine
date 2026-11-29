/* Suchmaschine – Werkzeug „WHOIS“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T } = CF;
const { spin, kv, askBar, shell } = CF.Net;

CF.views.whois = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        const bar = askBar('whois', 'example.org · 1.1.1.1 · AS13335', T('Abfragen'), async v => {
            fill(out, spin());
            try {
                const r = await CF.api('whois', { q: v });
                if (r.free) { fill(out, el('div', { class: 'status-big ok' }, el('span', { html: CF.icon('check') }), el('span', { text: T('Diese Domain scheint frei zu sein!') }))); return; }
                if (r.raw) { fill(out, CF.msg('info', T('Für diese Endung gibt es kein RDAP, hier die Antwort des WHOIS-Servers:')), el('div', { class: 'out-box', text: r.raw })); return; }
                const ev = r.events || {};
                const ent = r.entities || {};
                const exp = ev.expiration ? Math.round((new Date(ev.expiration) - new Date()) / 86400000) : null;
                fill(out,
                    kv([[T('Name'), r.name], [T('Kennung'), r.handle], [T('Registrar'), ent.registrar], [T('Inhaber'), ent.registrant || T('nicht öffentlich')],
                        [T('Registriert'), ev.registration], [T('Zuletzt geändert'), ev['last changed']], [T('Läuft ab'), ev.expiration ? ev.expiration + (exp !== null ? ' (' + (exp >= 0 ? T('in %s Tagen', exp) : T('abgelaufen')) + ')' : '') : ''],
                        [T('Status'), (r.status || []).join(', ')], [T('Nameserver'), (r.nameservers || []).join(', ')], r.dnssec !== null && r.dnssec !== undefined ? ['DNSSEC', r.dnssec ? T('an') : T('aus')] : null,
                        r.range ? [T('Adressbereich'), r.range + (r.cidr && r.cidr.length ? ' (' + r.cidr.join(', ') + ')' : '')] : null, r.asn ? ['AS', r.asn] : null,
                        r.country ? [T('Land'), r.country] : null, r.type ? [T('Art'), r.type] : null,
                        ent.abuse ? [T('Missbrauch melden'), ent.abuse] : null]),
                    el('p', { class: 'tiny faint', text: T('Quelle: %s. Inhaberdaten sind wegen Datenschutz meist nicht öffentlich.', r.source || 'RDAP') }));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, bar, out);
    },
};
})();
