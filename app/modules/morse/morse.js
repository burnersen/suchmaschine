/* Suchmaschine – Werkzeug „Morsecode“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field, input } = CF;
const { two } = CF.Calc;

const MORSE = { a: '.-', b: '-...', c: '-.-.', d: '-..', e: '.', f: '..-.', g: '--.', h: '....', i: '..', j: '.---', k: '-.-', l: '.-..', m: '--', n: '-.', o: '---', p: '.--.', q: '--.-', r: '.-.', s: '...', t: '-', u: '..-', v: '...-', w: '.--', x: '-..-', y: '-.--', z: '--..',
    0: '-----', 1: '.----', 2: '..---', 3: '...--', 4: '....-', 5: '.....', 6: '-....', 7: '--...', 8: '---..', 9: '----.', 'ä': '.-.-', 'ö': '---.', 'ü': '..--', 'ß': '...--..',
    '.': '.-.-.-', ',': '--..--', '?': '..--..', '!': '-.-.--', '/': '-..-.', '(': '-.--.', ')': '-.--.-', '&': '.-...', ':': '---...', ';': '-.-.-.', '=': '-...-', '+': '.-.-.', '-': '-....-', '"': '.-..-.', '@': '.--.-.', "'": '.----.' };
const RMORSE = Object.fromEntries(Object.entries(MORSE).map(([k, v]) => [v, k]));
CF.views.morse = {
    mount(root) {
        const txt = el('textarea', { class: 'in', rows: 4, placeholder: 'SOS', value: CF.ls.get('morse', 'SOS') });
        const mor = el('textarea', { class: 'in mono', rows: 4 });
        let wpm = 15, playing = null;
        const enc = () => { CF.ls.set('morse', txt.value); mor.value = txt.value.toLowerCase().split(/\s+/).filter(Boolean).map(w => Array.from(w).map(c => MORSE[c] || '').filter(Boolean).join(' ')).join(' / '); };
        const dec = () => { txt.value = mor.value.trim().split(/\s*\/\s*|\s{3,}/).map(w => w.split(/\s+/).map(c => RMORSE[c.replace(/[·•]/g, '.').replace(/[–—_]/g, '-')] || '').join('')).join(' ').toUpperCase(); };
        txt.addEventListener('input', enc);
        mor.addEventListener('input', dec);
        const lamp = el('div', { class: 'morse-lamp' });
        async function play() {
            if (playing) { playing.stop = true; return; }
            const me = playing = { stop: false };
            const unit = 1200 / wpm;
            let ctx = null;
            try { ctx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { /* ohne Ton */ }
            const beep = ms => new Promise(res => {
                lamp.classList.add('on');
                let o = null;
                if (ctx) { o = ctx.createOscillator(); const g = ctx.createGain(); g.gain.value = .15; o.frequency.value = 650; o.connect(g); g.connect(ctx.destination); o.start(); }
                setTimeout(() => { if (o) o.stop(); lamp.classList.remove('on'); res(); }, ms);
            });
            playBtn.lastChild.textContent = T('Stopp');
            for (const ch of mor.value) {
                if (me.stop) break;
                if (ch === '.') await beep(unit); else if (ch === '-') await beep(unit * 3); else if (ch === ' ') await CF.sleep(unit * 2); else if (ch === '/') await CF.sleep(unit * 2);
                await CF.sleep(unit);
            }
            if (ctx) ctx.close();
            playing = null;
            playBtn.lastChild.textContent = T('Abspielen');
        }
        const playBtn = btn(T('Abspielen'), 'btn-primary', play, 'play');
        fill(root, two([field(T('Text'), txt), field(T('Morsecode'), mor), el('div', { class: 'row' }, playBtn, lamp, el('span', { class: 'small muted', text: T('Tempo') }), CF.seg([['10', T('langsam')], ['15', T('normal')], ['22', T('schnell')]], '15', v => { wpm = +v; })),
            el('div', { class: 'row' }, btn(T('Kopieren'), 'btn-second btn-sm', () => CF.copy(mor.value), 'copy'))],
            [CF.card(T('Alphabet'), 'list', el('div', { class: 'morse-tab mono' }, Object.entries(MORSE).slice(0, 36).map(([k, v]) => el('div', {}, el('b', { text: k.toUpperCase() }), el('span', { text: v })))))]));
        enc();
        return () => { if (playing) playing.stop = true; };
    },
};
})();
