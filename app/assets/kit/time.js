/* Suchmaschine – gemeinsame Bausteine der Zeit-Werkzeuge (Timer, Stoppuhr, Countdown, Weltzeit):
   Zeit anzeigen und lesen, Ton am Ende, Bildschirm wach halten. Benutzen: im Manifest 'uses' => ['kit/time'],
   im Skript const { hms, parseDur, ring, stopRing } = CF.Time; */
(function () {
'use strict';
const CF = window.CF;
const { T } = CF;

const SOUNDS = [['glocke', T('Glocke')], ['gong', T('Gong')], ['dingdong', T('Ding-Dong')], ['sanft', T('Sanft')], ['wecker', T('Wecker')], ['vogel', T('Vogel')]];
const soundUrl = k => (CF.boot.base || './') + '?a=asset&f=sounds/' + k + '.mp3&v=' + encodeURIComponent(CF.boot.v || '');
const pad2 = n => String(n).padStart(2, '0');
function hms(sec, tenths) {
    const neg = sec < 0;
    sec = Math.abs(sec);
    const h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60), s = Math.floor(sec % 60);
    const t = (h ? h + ':' + pad2(m) : pad2(m)) + ':' + pad2(s) + (tenths ? ',' + Math.floor(sec * 10 % 10) : '');
    return (neg ? '−' : '') + t;
}
/** „5“, „1:30“, „90s“, „1,5h“, „1h20m“ → Sekunden */
function parseDur(s) {
    s = String(s).trim().toLowerCase().replace(',', '.');
    if (/^\d+(\.\d+)?$/.test(s)) return Math.round(parseFloat(s) * 60);
    let m = s.match(/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/);
    if (m) return m[3] !== undefined ? +m[1] * 3600 + +m[2] * 60 + +m[3] : +m[1] * 60 + +m[2];
    let t = 0, ok = false;
    s.replace(/(\d+(?:\.\d+)?)\s*(h|std|stunden?|m|min|minuten?|s|sek|sekunden?)/g, (x, n, u) => { ok = true; t += parseFloat(n) * (/^h|^std/.test(u) ? 3600 : /^m/.test(u) ? 60 : 1); });
    return ok ? Math.round(t) : NaN;
}

/* ---------- Ton, Vibration, Benachrichtigung, Bildschirm an ---------- */
let audio = null, ringing = 0;
function ring(title) {
    const snd = CF.ls.get('timer.sound', 'glocke');
    if (snd) {
        try {
            if (!audio) audio = new Audio();
            audio.src = soundUrl(snd);
            audio.loop = true;
            audio.play().catch(() => {});
            clearTimeout(ringing);
            ringing = setTimeout(stopRing, 60000);
        } catch (e) { /* kein Ton */ }
    }
    if (navigator.vibrate) navigator.vibrate([400, 200, 400, 200, 400]);
    if (window.Notification && Notification.permission === 'granted' && document.hidden) {
        try { new Notification(title, { body: T('Zeit ist um!'), tag: 'sm-timer' }); } catch (e) { /* egal */ }
    }
    CF.toast(title + ' · ' + T('Zeit ist um!'), 'info', 6000);
}
function stopRing() { clearTimeout(ringing); if (audio) { audio.pause(); audio.currentTime = 0; } }
function shortBeep(f) { CF.beep(f || 1320, 180); if (navigator.vibrate) navigator.vibrate(120); }
let wake = null;
async function keepAwake(on) {
    try {
        if (on && !wake && navigator.wakeLock) { wake = await navigator.wakeLock.request('screen'); wake.addEventListener('release', () => { wake = null; }); }
        if (!on && wake) { await wake.release(); wake = null; }
    } catch (e) { /* nicht erlaubt */ }
}

CF.Time = { SOUNDS, soundUrl, pad2, hms, parseDur, ring, stopRing, shortBeep, keepAwake };
})();
