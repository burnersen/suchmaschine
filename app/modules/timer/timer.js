/* Suchmaschine – Werkzeug „Timer und Stoppuhr“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, field, input, select } = CF;
const { SOUNDS, pad2, hms, parseDur, ring, stopRing, shortBeep, keepAwake } = CF.Time;

CF.views.timer = {
    mount(root, params) {
        let timers = CF.ls.get('timers', []);
        const save = () => CF.ls.set('timers', timers);
        const list = el('div', { class: 'stack' });
        const title0 = document.title;
        const now = () => Date.now();
        const leftOf = t => t.paused ? t.left : (t.end - now()) / 1000;
        function add(t) { t.id = CF.uid(); timers.unshift(t); save(); render(); keepAwake(CF.ls.get('timer.awake', false)); }
        function addTimer(sec, name) { if (!(sec > 0)) { CF.toast(T('Bitte eine Dauer wie 5, 1:30 oder 90s eingeben.'), 'warn'); return; } add({ kind: 'timer', name: name || T('Timer %s', hms(sec)), dur: sec, end: now() + sec * 1000, paused: false, left: sec }); }
        function addSeq(name, steps, rounds) { add({ kind: 'seq', name, steps, idx: 0, rounds, dur: steps[0].sec, end: now() + steps[0].sec * 1000, paused: false, left: steps[0].sec }); }
        function addAlarm(hm, name) {
            const [h, m] = hm.split(':').map(Number);
            const d = new Date(); d.setHours(h, m, 0, 0);
            if (d <= new Date()) d.setDate(d.getDate() + 1);
            add({ kind: 'alarm', name: name || T('Wecker %s', hm), dur: (d - now()) / 1000, end: d.getTime(), paused: false, left: 0 });
        }
        if (params.min) addTimer(Math.round(parseFloat(String(params.min).replace(',', '.')) * 60));

        const custom = input({ class: 'in big mono', placeholder: T('5 · 1:30 · 90s · 1h20m'), autocomplete: 'off' });
        const name = input({ placeholder: T('Name (optional), z. B. Nudeln'), maxlength: 40 });
        custom.addEventListener('keydown', e => { if (e.key === 'Enter') { addTimer(parseDur(custom.value), name.value); custom.value = ''; name.value = ''; } });
        const quick = el('div', { class: 'chips' },
            [10, 30, 45, 90].map(s => el('button', { type: 'button', class: 'chip', text: s + ' s', onclick: () => addTimer(s, name.value) })),
            [1, 3, 5, 10, 15, 20, 30, 45, 60].map(m => el('button', { type: 'button', class: 'chip', text: m + ' min', onclick: () => addTimer(m * 60, name.value) })));
        // Genau einstellen ohne Tastatur: Stunden, Minuten, Sekunden mit − und +
        const pick = CF.ls.get('timer.pick', { h: 0, m: 5, s: 0 });
        const pickOut = {};
        const savePick = () => { CF.ls.set('timer.pick', pick); Object.keys(pickOut).forEach(k => { pickOut[k].textContent = pad2(pick[k]); }); };
        const stepper = (k, label, max, step) => {
            pickOut[k] = el('output', { class: 'mono step__val', text: pad2(pick[k]) });
            const ch = d => { pick[k] = (pick[k] + d + max + 1) % (max + 1); savePick(); };
            return el('div', { class: 'step' }, el('span', { class: 'step__lbl', text: label }),
                el('button', { type: 'button', class: 'step__btn', 'aria-label': label + ' +', text: '+', onclick: () => ch(step) }),
                pickOut[k],
                el('button', { type: 'button', class: 'step__btn', 'aria-label': label + ' −', text: '−', onclick: () => ch(-step) }));
        };
        const picker = el('div', { class: 'steps' }, stepper('h', T('Std'), 23, 1), el('span', { class: 'step__sep', text: ':' }), stepper('m', T('Min'), 59, 1), el('span', { class: 'step__sep', text: ':' }), stepper('s', T('Sek'), 59, 5));
        const startPick = () => { const sec = custom.value.trim() ? parseDur(custom.value) : pick.h * 3600 + pick.m * 60 + pick.s; addTimer(sec, name.value); custom.value = ''; name.value = ''; };

        // Pomodoro und Intervall
        const pomo = () => { const s = []; for (let i = 1; i <= 4; i++) { s.push({ label: T('Fokus %s/4', i), sec: CF.ls.get('pomo.work', 25) * 60 }); s.push({ label: i < 4 ? T('kurze Pause') : T('lange Pause'), sec: (i < 4 ? CF.ls.get('pomo.short', 5) : CF.ls.get('pomo.long', 15)) * 60 }); } addSeq('Pomodoro', s, 1); };
        const work = input({ type: 'number', min: 5, max: 3600, value: CF.ls.get('hiit.work', 40), style: { width: '5.5rem' } });
        const rest = input({ type: 'number', min: 0, max: 3600, value: CF.ls.get('hiit.rest', 20), style: { width: '5.5rem' } });
        const rounds = input({ type: 'number', min: 1, max: 99, value: CF.ls.get('hiit.rounds', 8), style: { width: '5rem' } });
        const hiit = () => {
            CF.ls.set('hiit.work', +work.value); CF.ls.set('hiit.rest', +rest.value); CF.ls.set('hiit.rounds', +rounds.value);
            const s = [{ label: T('Bereit machen'), sec: 10 }];
            for (let i = 1; i <= +rounds.value; i++) { s.push({ label: T('Belastung %s/%s', i, rounds.value), sec: +work.value }); if (+rest.value && i < +rounds.value) s.push({ label: T('Pause'), sec: +rest.value }); }
            addSeq(T('Intervall'), s, 1);
        };
        const alarmIn = input({ type: 'time', value: CF.ls.get('alarm.t', '07:00') });

        function render() {
            fill(list, timers.length ? timers.map(t => {
                const row = el('div', { class: 'tm' + (t.done ? ' is-done' : '') + (t.paused ? ' is-paused' : ''), 'data-id': t.id });
                const step = t.kind === 'seq' ? t.steps[t.idx] : null;
                fill(row, el('div', { class: 'tm__head' }, el('b', { text: t.name }), step ? CF.badge(step.label, 'acc') : null, t.kind === 'alarm' ? CF.badge(new Date(t.end).toLocaleTimeString(CF.locale(), { hour: '2-digit', minute: '2-digit' })) : null),
                    el('div', { class: 'tm__time mono', 'data-time': '' }), el('div', { class: 'meter' }, el('span', { 'data-bar': '' })),
                    el('div', { class: 'row' },
                        t.done ? btn(T('Ton aus'), 'btn-danger btn-sm', () => { stopRing(); t.done = false; t.ack = true; save(); render(); }, 'volume') : null,
                        t.kind !== 'alarm' && !t.done ? btn(t.paused ? T('Weiter') : T('Pause'), 'btn-second btn-sm', () => { if (t.paused) { t.end = now() + t.left * 1000; t.paused = false; } else { t.left = leftOf(t); t.paused = true; } save(); render(); }, t.paused ? 'play' : 'stop') : null,
                        t.kind === 'timer' ? btn('+1 min', 'btn-ghost btn-sm', () => { if (t.paused) t.left += 60; else t.end += 60000; t.dur += 60; t.done = false; t.ack = false; stopRing(); save(); render(); }, 'plus') : null,
                        t.kind !== 'alarm' ? ibtn('refresh', T('Neu starten'), () => { if (t.kind === 'seq') t.idx = 0; const d = t.kind === 'seq' ? t.steps[0].sec : t.dur; t.end = now() + d * 1000; t.left = d; t.paused = false; t.done = false; t.ack = false; stopRing(); save(); render(); }, 'sm') : null,
                        ibtn('trash', T('Entfernen'), () => { timers = timers.filter(x => x !== t); stopRing(); save(); render(); }, 'sm')));
                return row;
            }) : CF.empty('history', T('Kein Timer läuft. Wähle oben eine Zeit.')));
            tick();
        }
        function tick() {
            let soonest = null;
            timers.forEach(t => {
                let left = leftOf(t);
                if (!t.paused && left <= 0 && !t.done && !t.ack) {
                    if (t.kind === 'seq' && t.idx < t.steps.length - 1) {
                        t.idx++;
                        t.end = now() + t.steps[t.idx].sec * 1000;
                        t.dur = t.steps[t.idx].sec;
                        shortBeep(/Pause/.test(t.steps[t.idx].label) ? 880 : 1320);
                        save(); render(); return;
                    }
                    t.done = true;
                    save();
                    ring(t.name);
                    render();
                    return;
                }
                if (t.kind === 'seq' && !t.paused && left > 0 && left <= 3.05 && Math.abs(left - Math.round(left)) < .13 && t.lastBeep !== Math.round(left)) { t.lastBeep = Math.round(left); CF.beep(880, 80); }
                const row = list.querySelector('[data-id="' + t.id + '"]');
                if (!row) return;
                const dur = t.kind === 'seq' ? t.steps[t.idx].sec : t.dur;
                row.querySelector('[data-time]').textContent = t.done || t.ack ? '00:00' : hms(Math.max(0, Math.ceil(left)));
                row.querySelector('[data-bar]').style.width = Math.max(0, Math.min(100, 100 - left / dur * 100)) + '%';
                if (!t.paused && !t.done && !t.ack && (soonest === null || left < soonest[0])) soonest = [left, t.name];
            });
            document.title = soonest ? hms(Math.max(0, Math.ceil(soonest[0]))) + ' · ' + soonest[1] : title0;
        }
        const iv = setInterval(tick, 200);

        const soundSel = select(SOUNDS.concat([['', T('kein Ton')]]), CF.ls.get('timer.sound', 'glocke'), v => CF.ls.set('timer.sound', v), { style: { width: 'auto' } });
        const notifyBtn = window.Notification && Notification.permission === 'default' ? btn(T('Benachrichtigungen erlauben'), 'btn-ghost btn-sm', () => Notification.requestPermission().then(() => notifyBtn.remove()), 'info') : null;
        fill(root, el('div', { class: 'layout' },
            el('div', { class: 'stack lg' },
                CF.card(T('Neuer Timer'), 'play', el('div', { class: 'stack' }, quick, el('div', { class: 'row timer-set' }, picker, btn(T('Start'), 'btn-primary btn-lg', startPick, 'play')),
                    el('details', { class: 'adv' }, el('summary', {}, T('Dauer eintippen oder Name geben')), el('div', { class: 'stack' }, custom, name)))),
                CF.card(T('Laufende Timer'), 'history', list)),
            el('div', { class: 'stack lg sticky' },
                CF.card('Pomodoro', 'sparkles', el('div', { class: 'stack' }, el('p', { class: 'small muted', text: T('4 × 25 Minuten konzentriert arbeiten, dazwischen 5 Minuten Pause, am Ende 15.') }), btn(T('Pomodoro starten'), 'btn-second', pomo, 'play'))),
                CF.card(T('Intervall-Training'), 'refresh', el('div', { class: 'stack' }, el('div', { class: 'row' }, field(T('Belastung (s)'), work), field(T('Pause (s)'), rest), field(T('Runden'), rounds)), btn(T('Intervall starten'), 'btn-second', hiit, 'play'))),
                CF.card(T('Wecker'), 'calendar', el('div', { class: 'row' }, alarmIn, btn(T('Wecker stellen'), 'btn-second', () => { CF.ls.set('alarm.t', alarmIn.value); addAlarm(alarmIn.value); }, 'check'))),
                CF.card(T('Ton und Anzeige'), 'volume', el('div', { class: 'stack' }, el('div', { class: 'row' }, soundSel, btn(T('Ton testen'), 'btn-ghost btn-sm', () => { ring(T('Test')); setTimeout(stopRing, 2500); }, 'play')),
                    CF.toggle(T('Bildschirm anlassen'), CF.ls.get('timer.awake', false), v => { CF.ls.set('timer.awake', v); keepAwake(v); }), notifyBtn,
                    el('p', { class: 'tiny faint', text: T('Timer laufen weiter, auch wenn du die Seite neu lädst. Der Ton klingt nur, solange der Tab offen ist.') }))))));
        render();
        if (CF.ls.get('timer.awake', false) && timers.length) keepAwake(true);
        return () => { clearInterval(iv); document.title = title0; keepAwake(false); };
    },
};

/* ---------- Stoppuhr (eigene Ansicht innerhalb des Timers? Nein: eigener Bereich auf derselben Seite) ---------- */
CF.views.stoppuhr = {
    mount(root) {
        let st = CF.ls.get('sw', { start: 0, acc: 0, run: false, laps: [] });
        const save = () => CF.ls.set('sw', st);
        const show = el('div', { class: 'sw-time mono' });
        const laps = el('div', { class: 'stack' });
        const elapsed = () => (st.acc + (st.run ? Date.now() - st.start : 0)) / 1000;
        const go = btn(T('Start'), 'btn-primary btn-lg', () => { if (st.run) { st.acc += Date.now() - st.start; st.run = false; } else { st.start = Date.now(); st.run = true; } save(); paint(); }, 'play');
        function paint() {
            go.lastChild.textContent = st.run ? T('Pause') : (st.acc ? T('Weiter') : T('Start'));
            const best = st.laps.length > 1 ? Math.min(...st.laps.map(l => l.d)) : null, worst = st.laps.length > 1 ? Math.max(...st.laps.map(l => l.d)) : null;
            fill(laps, st.laps.slice().reverse().map((l, i) => el('div', { class: 'row between mono small sw-lap' + (l.d === best ? ' best' : l.d === worst ? ' worst' : '') },
                el('span', { text: T('Runde %s', st.laps.length - i) }), el('span', { text: hms(l.d, true) }), el('span', { class: 'faint', text: hms(l.t, true) }))));
        }
        const iv = setInterval(() => { show.textContent = hms(elapsed(), true); }, 50);
        fill(root, el('div', { class: 'stack lg', style: { maxWidth: '40rem' } }, show,
            el('div', { class: 'row' }, go, btn(T('Runde'), 'btn-second btn-lg', () => { if (!st.run) return; const t = elapsed(); const last = st.laps.length ? st.laps[st.laps.length - 1].t : 0; st.laps.push({ t, d: t - last }); save(); paint(); }, 'list'),
                btn(T('Zurücksetzen'), 'btn-ghost', () => { st = { start: 0, acc: 0, run: false, laps: [] }; save(); paint(); }, 'refresh'),
                btn(T('Runden kopieren'), 'btn-ghost', () => CF.copy(st.laps.map((l, i) => (i + 1) + '\t' + hms(l.d, true) + '\t' + hms(l.t, true)).join('\n')), 'copy')),
            laps));
        paint();
        return () => clearInterval(iv);
    },
};
// Die Timer-Seite zeigt Timer und Stoppuhr als Reiter
const timerMount = CF.views.timer.mount;
CF.views.timer.mount = function (root, params) {
    const a = el('div'), b = el('div');
    let tab = params.watch === '1' ? 'sw' : CF.ls.get('timer.tab', 'timer');
    let clean1 = null, clean2 = null;
    const seg = CF.seg([['timer', T('Timer'), 'history'], ['sw', T('Stoppuhr'), 'play']], tab, v => { tab = v; CF.ls.set('timer.tab', v); show(); });
    fill(root, el('div', { class: 'row cf-bar' }, seg), a, b);
    function show() {
        a.hidden = tab !== 'timer'; b.hidden = tab !== 'sw';
        if (tab === 'timer' && !clean1) clean1 = timerMount(a, params) || true;
        if (tab === 'sw' && !clean2) clean2 = CF.views.stoppuhr.mount(b, params) || true;
    }
    show();
    return () => { [clean1, clean2].forEach(c => { if (typeof c === 'function') c(); }); };
};
})();
