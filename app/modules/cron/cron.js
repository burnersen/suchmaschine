/* Suchmaschine – Werkzeug „Cron-Erklärer“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, T, input } = CF;

const MON = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], DOW = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
function cronField(s, lo, hi, names) {
    const set = new Set();
    s.toLowerCase().split(',').forEach(part => {
        let [r, step] = part.split('/');
        step = step ? +step : 1;
        if (!(step >= 1)) throw new Error(T('Ungültige Schrittweite: %s', part));
        let a, b;
        const num = x => { const i = names ? names.indexOf(x) : -1; if (i >= 0) return i + (lo === 1 && names === MON ? 1 : 0); const n = +x; if (!/^\d+$/.test(x)) throw new Error(T('Ungültiger Wert: %s', x)); return n; };
        if (r === '*') { a = lo; b = hi; }
        else if (r.indexOf('-') > 0) { [a, b] = r.split('-').map(num); }
        else { a = num(r); b = step > 1 ? hi : a; }
        if (names === DOW) { if (a === 7) a = 0; if (b === 7) b = 6 === b ? 6 : 7; }
        for (let i = a; i <= b; i += step) set.add(names === DOW && i === 7 ? 0 : i);
    });
    set.forEach(v => { if (v < lo || v > hi) throw new Error(T('Wert außerhalb des Bereichs %s bis %s: %s', lo, hi, v)); });
    return set;
}
function parseCron(expr) {
    const alias = { '@yearly': '0 0 1 1 *', '@annually': '0 0 1 1 *', '@monthly': '0 0 1 * *', '@weekly': '0 0 * * 0', '@daily': '0 0 * * *', '@midnight': '0 0 * * *', '@hourly': '0 * * * *' };
    let e = expr.trim().replace(/^CRON_TZ=\S+\s+/, '');
    e = alias[e.toLowerCase()] || e;
    const f = e.split(/\s+/);
    if (f.length !== 5) throw new Error(T('Ein Cron-Ausdruck hat fünf Felder: Minute Stunde Tag Monat Wochentag.'));
    return { raw: f, min: cronField(f[0], 0, 59), hour: cronField(f[1], 0, 23), dom: cronField(f[2], 1, 31), mon: cronField(f[3], 1, 12, MON), dow: cronField(f[4], 0, 7, DOW), domStar: f[2] === '*', dowStar: f[4] === '*' };
}
function cronNext(c, from, n) {
    const out = [];
    const d = new Date(from.getTime());
    d.setSeconds(0, 0);
    d.setMinutes(d.getMinutes() + 1);
    for (let i = 0; i < 600000 && out.length < n; i++) {
        const domOk = c.dom.has(d.getDate()), dowOk = c.dow.has(d.getDay());
        const dayOk = c.domStar || c.dowStar ? domOk && dowOk : domOk || dowOk;
        if (!c.mon.has(d.getMonth() + 1)) { d.setMonth(d.getMonth() + 1, 1); d.setHours(0, 0); continue; }
        if (!dayOk) { d.setDate(d.getDate() + 1); d.setHours(0, 0); continue; }
        if (!c.hour.has(d.getHours())) { d.setHours(d.getHours() + 1, 0); continue; }
        if (c.min.has(d.getMinutes())) out.push(new Date(d.getTime()));
        d.setMinutes(d.getMinutes() + 1);
    }
    return out;
}
function cronDescribe(c) {
    const list = (set, fmt) => [...set].sort((a, b) => a - b).map(fmt).join(', ');
    const days = CF.lang === 'en' ? ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] : ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
    const months = Array.from({ length: 12 }, (x, i) => new Date(2026, i, 1).toLocaleString(CF.locale(), { month: 'long' }));
    let time;
    if (c.min.size === 60 && c.hour.size === 24) time = T('jede Minute');
    else if (c.min.size === 1 && c.hour.size === 24) time = T('jede Stunde um :%s', String([...c.min][0]).padStart(2, '0'));
    else if (c.min.size === 1 && c.hour.size <= 6) time = T('um %s', list(c.hour, h => h + ':' + String([...c.min][0]).padStart(2, '0')));
    else if (c.min.size === 60) time = T('jede Minute in den Stunden %s', list(c.hour, h => h));
    else time = T('in den Minuten %s', list(c.min, m => m)) + (c.hour.size < 24 ? ', ' + T('in den Stunden %s', list(c.hour, h => h)) : '');
    const parts = [time];
    if (!c.dowStar) parts.push(T('an %s', list(c.dow, d => days[d])));
    if (!c.domStar) parts.push(T('am %s. Tag des Monats', list(c.dom, d => d)));
    if (c.mon.size < 12) parts.push(T('im %s', list(c.mon, m => months[m - 1])));
    if (!c.domStar && !c.dowStar) parts.push(T('(Tag oder Wochentag passt)'));
    return parts.join(', ');
}
CF.views.cron = {
    mount(root, params) {
        const inp = input({ class: 'in big mono', value: params.text || CF.ls.get('dev.cron', '37 8 * * 1-5'), spellcheck: 'false', autocomplete: 'off' });
        const out = el('div', { class: 'stack' });
        const run = () => {
            CF.ls.set('dev.cron', inp.value);
            try {
                const c = parseCron(inp.value);
                const next = cronNext(c, new Date(), 10);
                fill(out, el('div', { class: 'big-num', style: { fontSize: '1.35rem' }, text: cronDescribe(c) }),
                    el('div', { class: 'grid3 small mono' }, ['Minute', T('Stunde'), T('Tag'), T('Monat'), T('Wochentag')].map((n, i) => el('div', {}, el('div', { class: 'tiny faint', text: n }), el('div', { text: c.raw[i] })))),
                    CF.card(T('Die nächsten Läufe (Uhrzeit dieses Geräts)'), 'calendar', el('div', { class: 'stack small mono' }, next.length ? next.map(d => el('div', { text: d.toLocaleString(CF.locale(), { weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }) })) : T('Läuft nie.'))));
            } catch (e) { fill(out, CF.msg('danger', e.message)); }
        };
        inp.addEventListener('input', CF.debounce(run, 150));
        fill(root, el('div', { class: 'stack lg' }, inp,
            el('div', { class: 'chips' }, [['*/5 * * * *', T('alle 5 Minuten')], ['0 * * * *', T('stündlich')], ['30 2 * * *', T('täglich 2:30')], ['37 8 * * 1-5', T('werktags 8:37')], ['0 0 1 * *', T('Monatsanfang')], ['0 9 * * mon', T('montags 9 Uhr')], ['@weekly', '@weekly']].map(([e, n]) => el('button', { type: 'button', class: 'chip', title: e, text: n, onclick: () => { inp.value = e; run(); } }))),
            out, el('p', { class: 'tiny faint', text: T('Fünf Felder: Minute (0–59), Stunde (0–23), Tag (1–31), Monat (1–12 oder jan–dec), Wochentag (0–7 oder sun–sat, 0 und 7 = Sonntag). Erlaubt: * , - / und @daily, @hourly …') })));
        run();
    },
};
})();
