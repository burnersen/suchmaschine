/* Suchmaschine – Werkzeug „Weltzeituhr“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, input, select } = CF;
const { pad2 } = CF.Time;

const CITIES = [
    ['Berlin', 'Europe/Berlin'], ['London', 'Europe/London'], ['Lissabon', 'Europe/Lisbon'], ['Madrid', 'Europe/Madrid'], ['Paris', 'Europe/Paris'], ['Rom', 'Europe/Rome'], ['Zürich', 'Europe/Zurich'], ['Wien', 'Europe/Vienna'],
    ['Athen', 'Europe/Athens'], ['Istanbul', 'Europe/Istanbul'], ['Moskau', 'Europe/Moscow'], ['Kiew', 'Europe/Kyiv'], ['Helsinki', 'Europe/Helsinki'], ['Reykjavík', 'Atlantic/Reykjavik'],
    ['New York', 'America/New_York'], ['Chicago', 'America/Chicago'], ['Denver', 'America/Denver'], ['Los Angeles', 'America/Los_Angeles'], ['Toronto', 'America/Toronto'], ['Vancouver', 'America/Vancouver'],
    ['Mexiko-Stadt', 'America/Mexico_City'], ['São Paulo', 'America/Sao_Paulo'], ['Buenos Aires', 'America/Argentina/Buenos_Aires'], ['Honolulu', 'Pacific/Honolulu'], ['Anchorage', 'America/Anchorage'],
    ['Dubai', 'Asia/Dubai'], ['Mumbai', 'Asia/Kolkata'], ['Bangkok', 'Asia/Bangkok'], ['Singapur', 'Asia/Singapore'], ['Hongkong', 'Asia/Hong_Kong'], ['Peking', 'Asia/Shanghai'], ['Tokio', 'Asia/Tokyo'], ['Seoul', 'Asia/Seoul'],
    ['Sydney', 'Australia/Sydney'], ['Perth', 'Australia/Perth'], ['Auckland', 'Pacific/Auckland'], ['Kairo', 'Africa/Cairo'], ['Johannesburg', 'Africa/Johannesburg'], ['Lagos', 'Africa/Lagos'], ['Nairobi', 'Africa/Nairobi'], ['UTC', 'UTC'],
];
function tzParts(date, tz) {
    const f = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', hour12: false, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date);
    const g = k => +(f.find(p => p.type === k) || {}).value;
    return { h: g('hour') % 24, m: g('minute'), y: g('year'), mo: g('month'), d: g('day') };
}
function tzOffset(date, tz) { const p = tzParts(date, tz); return (Date.UTC(p.y, p.mo - 1, p.d, p.h, p.m) - Math.floor(date.getTime() / 60000) * 60000) / 60000; }
CF.views.weltzeit = {
    mount(root) {
        const here = (Intl.DateTimeFormat().resolvedOptions() || {}).timeZone || 'Europe/Berlin';
        let mine = CF.ls.get('wz', ['America/New_York', 'Europe/London', 'Asia/Tokyo', 'Australia/Sydney']);
        let shift = 0;   // Termin-Planer: Minuten ab jetzt
        const list = el('div', { class: 'stack' });
        const slider = el('input', { type: 'range', min: -720, max: 1440, step: 30, value: 0 });
        const sliderLabel = el('b', { class: 'mono' });
        const cityName = tz => (CITIES.find(c => c[1] === tz) || [tz.split('/').pop().replace(/_/g, ' ')])[0];
        function paint() {
            const base = new Date(Date.now() + shift * 60000);
            if (shift) base.setMinutes(Math.round(base.getMinutes() / 30) * 30, 0, 0);
            const offHere = tzOffset(base, here);
            sliderLabel.textContent = shift ? base.toLocaleString(CF.locale(), { weekday: 'short', hour: '2-digit', minute: '2-digit' }) + ' ' + T('bei dir') : T('jetzt');
            fill(list, [here].concat(mine.filter(z => z !== here)).map((tz, i) => {
                const p = tzParts(base, tz);
                const diff = (tzOffset(base, tz) - offHere) / 60;
                const work = p.h >= 8 && p.h < 18, night = p.h < 7 || p.h >= 22;
                return el('div', { class: 'wz' + (work ? ' is-work' : night ? ' is-night' : '') },
                    el('div', { class: 'grow' }, el('b', { text: (i === 0 ? '📍 ' : '') + cityName(tz) }), el('div', { class: 'tiny faint', text: tz + ' · ' + (diff === 0 ? T('gleiche Zeit') : (diff > 0 ? '+' : '') + String(diff).replace('.', ',') + ' h') })),
                    el('div', { class: 'wz__t mono', text: pad2(p.h) + ':' + pad2(p.m) }),
                    el('div', { class: 'tiny faint', style: { minWidth: '5.5rem', textAlign: 'right' }, text: new Date(Date.UTC(p.y, p.mo - 1, p.d)).toLocaleDateString(CF.locale(), { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' }) }),
                    i ? ibtn('x', T('Entfernen'), () => { mine = mine.filter(z => z !== tz); CF.ls.set('wz', mine); paint(); }, 'sm') : el('span', { style: { width: '2rem' } }));
            }));
        }
        slider.addEventListener('input', () => { shift = +slider.value; paint(); });
        const add = select([['', T('+ Stadt hinzufügen')]].concat(CITIES.map(c => [c[1], c[0]])), '', v => { if (v && mine.indexOf(v) < 0) { mine.push(v); CF.ls.set('wz', mine); paint(); } add.value = ''; }, { class: 'in', style: { width: 'auto' } });
        const iv = setInterval(() => { if (!shift) paint(); }, 15000);
        fill(root, el('div', { class: 'stack lg', style: { maxWidth: '48rem' } },
            el('div', { class: 'row' }, add),
            list,
            CF.card(T('Termin-Planer'), 'calendar', el('div', { class: 'stack' }, el('div', { class: 'row between' }, el('span', { class: 'small muted', text: T('Schieb die Zeit, um einen Termin für alle zu finden. Grün = übliche Arbeitszeit (8 bis 18 Uhr).') }), sliderLabel), slider,
                btn(T('Zurück auf jetzt'), 'btn-ghost btn-sm', () => { shift = 0; slider.value = 0; paint(); }, 'refresh')))));
        paint();
        return () => clearInterval(iv);
    },
};
})();
