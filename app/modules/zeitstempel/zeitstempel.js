/* Suchmaschine – Werkzeug „Unix-Zeitstempel“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, ibtn, T, input } = CF;
const { copyBtn, kv, two } = CF.Dev;

CF.views.zeitstempel = {
    mount(root) {
        const now = el('div', { class: 'big-num mono' });
        const nowMs = el('div', { class: 'small muted mono' });
        const ts = input({ class: 'in big mono', placeholder: '1798761600', value: String(Math.floor(Date.now() / 1000)) });
        const dtIn = input({ type: 'datetime-local', step: 1 });
        const out = el('div');
        const out2 = el('div');
        const tick = () => { now.textContent = Math.floor(Date.now() / 1000); nowMs.textContent = Date.now() + ' ms · ' + new Date().toISOString(); };
        const rel = d => { const s = Math.round((d - Date.now()) / 1000); const a = Math.abs(s); const u = a < 90 ? [s, 'second'] : a < 5400 ? [Math.round(s / 60), 'minute'] : a < 129600 ? [Math.round(s / 3600), 'hour'] : a < 3888000 ? [Math.round(s / 86400), 'day'] : a < 47304000 ? [Math.round(s / 2592000), 'month'] : [Math.round(s / 31536000), 'year']; try { return new Intl.RelativeTimeFormat(CF.locale(), { numeric: 'auto' }).format(u[0], u[1]); } catch (e) { return ''; } };
        const show = d => el('div', { class: 'kv' }, [[T('Ortszeit'), d.toLocaleString(CF.locale(), { dateStyle: 'full', timeStyle: 'long' })], ['UTC', d.toUTCString()], ['ISO 8601', d.toISOString()],
            [T('Sekunden'), String(Math.floor(d / 1000))], [T('Millisekunden'), String(d.getTime())], [T('relativ'), rel(d)]].map(([k, v]) => [el('div', { class: 'k', text: k }), el('div', { class: 'v mono', text: v }), el('div', { class: 'a' }, ibtn('copy', T('Kopieren'), () => CF.copy(v), 'sm'))]).flat());
        function fromTs() {
            const v = ts.value.trim();
            if (!/^-?\d+(\.\d+)?$/.test(v)) { fill(out, v ? CF.msg('warn', T('Bitte nur Ziffern eingeben.')) : null); return; }
            let n = +v;
            const unit = Math.abs(n) > 1e14 ? T('Mikrosekunden') : Math.abs(n) > 1e11 ? T('Millisekunden') : T('Sekunden');
            if (Math.abs(n) > 1e14) n /= 1000; else if (Math.abs(n) <= 1e11) n *= 1000;
            fill(out, el('div', { class: 'stack' }, el('div', { class: 'tiny faint', text: T('Erkannt als %s', unit) }), show(new Date(n))));
        }
        function fromDate() { if (!dtIn.value) { fill(out2); return; } fill(out2, show(new Date(dtIn.value))); }
        ts.addEventListener('input', fromTs);
        dtIn.addEventListener('input', fromDate);
        tick();
        const iv = setInterval(tick, 1000);
        fill(root, el('div', { class: 'stack lg' },
            CF.card(T('Jetzt'), 'refresh', el('div', { class: 'row between' }, el('div', {}, now, nowMs), copyBtn(() => now.textContent))),
            two([CF.card(T('Zeitstempel → Datum'), 'calendar', el('div', { class: 'stack' }, ts, out))], [CF.card(T('Datum → Zeitstempel'), 'calendar', el('div', { class: 'stack' }, dtIn, out2))])));
        fromTs();
        return () => clearInterval(iv);
    },
};
})();
