/* Suchmaschine – Werkzeug „Link-Vorschau“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T } = CF;
const { spin, kv, askBar, shell } = CF.Net;

CF.views.vorschau = {
    mount(root, params) {
        const out = el('div', { class: 'stack' });
        const bar = askBar('preview', 'https://example.org/artikel', T('Vorschau'), async v => {
            fill(out, spin(T('Seite wird gelesen …')));
            try {
                const r = await CF.api('preview', { url: v });
                const title = r.ogTitle || r.twTitle || r.title;
                const desc = r.ogDesc || r.twDesc || r.desc;
                const host = (() => { try { return new URL(r.final).host; } catch (e) { return ''; } })();
                const img = r.image ? el('img', { src: r.image, alt: '' }) : null;
                const card = (cls, label) => el('div', { class: 'stack' }, el('div', { class: 'small muted', text: label }),
                    el('div', { class: 'lp lp--' + cls }, img ? img.cloneNode() : null,
                        el('div', { class: 'lp__body' }, el('div', { class: 'lp__site' }, r.icon ? el('img', { src: r.icon, alt: '', class: 'lp__ico' }) : null, el('span', { text: r.site || host })),
                            el('div', { class: 'lp__title', text: title || T('(kein Titel)') }), desc ? el('div', { class: 'lp__desc', text: desc }) : null)));
                const checks = [
                    [!!(r.ogTitle), T('og:title gesetzt')], [!!(r.ogDesc || r.desc), T('Beschreibung vorhanden')], [!!r.ogImage, T('og:image gesetzt')],
                    [!!r.image, r.ogImage && !r.image ? T('og:image lässt sich nicht laden') : T('Bild lädt') + (r.imageInfo ? ' (' + r.imageInfo + ')' : '')],
                    [!!r.twCard, T('twitter:card gesetzt')], [!!r.canonical, T('Canonical-Adresse gesetzt')], [!/noindex/i.test(r.robots || ''), r.robots ? 'robots: ' + r.robots : T('keine robots-Sperre')],
                ];
                fill(out, el('div', { class: 'layout' },
                    el('div', { class: 'stack lg' }, card('chat', T('Messenger (WhatsApp, Signal, Telegram)')), card('social', T('Soziale Netze (Mastodon, LinkedIn, X)')), card('search', T('Suchergebnis'))),
                    el('div', { class: 'stack lg' },
                        CF.card(T('Prüfung'), 'test', el('div', { class: 'stack' }, checks.map(([ok, t]) => CF.msg(ok ? 'ok' : 'warn', t)))),
                        CF.card(T('Gefundene Angaben'), 'list', kv([[T('Titel'), r.title], ['og:title', r.ogTitle], ['og:description', r.ogDesc], ['description', r.desc], ['og:image', r.ogImage, r.ogImage ? true : false],
                            ['og:type', r.type], ['twitter:card', r.twCard], ['canonical', r.canonical], [T('Sprache'), r.lang], ['theme-color', r.theme], [T('Endadresse'), r.final]])))));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        }, params);
        shell(root, bar, out);
    },
};
})();
