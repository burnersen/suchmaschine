/* Suchmaschine – Werkzeug „JWT-Decoder“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, field, input } = CF;
const { area, kv, utf8, deutf8, b64enc, b64dec, two } = CF.Dev;

CF.views.jwt = {
    mount(root, params) {
        const t = area('eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9…', 6, params.text || '');
        const secret = input({ placeholder: T('optional: Schlüssel für HS256/384/512'), autocomplete: 'off', spellcheck: 'false' });
        const out = el('div', { class: 'stack' });
        const time = v => typeof v === 'number' ? new Date(v * 1000).toLocaleString(CF.locale()) : '';
        async function run() {
            const s = t.value.trim().replace(/^Bearer\s+/i, '');
            if (!s) { fill(out); return; }
            const parts = s.split('.');
            if (parts.length < 2) { fill(out, CF.msg('danger', T('Ein JWT besteht aus drei Teilen, getrennt durch Punkte.'))); return; }
            let h, p;
            try { h = JSON.parse(deutf8(b64dec(parts[0]))); p = JSON.parse(deutf8(b64dec(parts[1]))); } catch (e) { fill(out, CF.msg('danger', T('Lässt sich nicht lesen: %s', e.message))); return; }
            const now = Date.now() / 1000;
            const notes = [];
            if (typeof p.exp === 'number') notes.push(p.exp < now ? CF.msg('danger', T('Abgelaufen am %s', time(p.exp))) : CF.msg('ok', T('Gültig bis %s', time(p.exp))));
            if (typeof p.nbf === 'number' && p.nbf > now) notes.push(CF.msg('warn', T('Erst gültig ab %s', time(p.nbf))));
            if (h.alg === 'none') notes.push(CF.msg('danger', T('Unsigniert (alg: none). Niemals so akzeptieren!')));
            let sig = null;
            if (secret.value && /^HS(256|384|512)$/.test(h.alg) && parts[2] !== undefined) {
                const k = await crypto.subtle.importKey('raw', utf8(secret.value), { name: 'HMAC', hash: 'SHA-' + h.alg.slice(2) }, false, ['sign']);
                const calc = b64enc(new Uint8Array(await crypto.subtle.sign('HMAC', k, utf8(parts[0] + '.' + parts[1]))), true);
                sig = calc === parts[2];
                notes.push(CF.msg(sig ? 'ok' : 'danger', sig ? T('Signatur stimmt.') : T('Signatur stimmt NICHT.')));
            }
            fill(out, notes,
                CF.card(T('Kopf'), 'settings', el('div', { class: 'out-box', text: JSON.stringify(h, null, 2) })),
                CF.card(T('Nutzdaten'), 'text', el('div', { class: 'stack' }, el('div', { class: 'out-box', text: JSON.stringify(p, null, 2) }),
                    kv([['iat', time(p.iat)], ['nbf', time(p.nbf)], ['exp', time(p.exp)], ['sub', p.sub], ['iss', p.iss], ['aud', Array.isArray(p.aud) ? p.aud.join(', ') : p.aud]].filter(r => r[1])))),
                el('p', { class: 'tiny faint', text: T('Das Token wird nur in deinem Browser zerlegt, nichts wird gesendet.') }));
        }
        t.addEventListener('input', CF.debounce(run, 200));
        secret.addEventListener('input', CF.debounce(run, 300));
        fill(root, two([field('JWT', t), field(T('Signatur prüfen'), secret)], [out]));
        run();
    },
};
})();
