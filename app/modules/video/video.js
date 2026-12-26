/* Suchmaschine – Werkzeug „Video“: schneiden ohne Neucodierung, verkleinern und umwandeln, Video-Links abspielen.
   Alles läuft im Browser: Die Datei wird nie hochgeladen. Lesen und Schreiben der Container erledigt Mediabunny (mediabunny.js, MPL-2.0),
   das Neucodieren die WebCodecs des Browsers (wenn möglich mit der Grafikkarte).
   Aufbau: Helfer → Erkennung der Grafikkarte → mount() mit Quelle, Player, Zeitleiste, Schneiden, Komprimieren, Ergebnissen.
   Selbsttest: ?a=tools&tool=video&selftest=1 lädt selftest.js und prüft Schnitt und Komprimierung mit einem erzeugten Testvideo. */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, input, seg, select, toggle, msg, field } = CF;

const HERE = (document.currentScript && document.currentScript.src) || '';
const sibling = f => HERE.replace(/video\.js/, f);
// Mediabunny startet Hilfs-Worker sonst aus einer blob:-Adresse, das verbietet die CSP der Seite
if (HERE) globalThis[Symbol.for('mediabunny:workerUrl')] = sibling('mbworker.js');

Object.assign(CF.ICONS, {
    vdPause: '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
    vdPrev: '<path d="M6 5v14M19 5 9 12l10 7z"/>',
    vdNext: '<path d="M18 5v14M5 5l10 7-10 7z"/>',
    vdBack: '<path d="m11 5-7 7 7 7M20 5l-7 7 7 7"/>',
    vdFwd: '<path d="m13 5 7 7-7 7M4 5l7 7-7 7"/>',
    vdFull: '<path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M3 16v3a2 2 0 0 0 2 2h3"/>',
    vdCut: '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/>',
    vdFilm: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 3v18M17 3v18M3 8h4M3 16h4M17 8h4M17 16h4M3 12h18"/>',
    vdChip: '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',
    vdMinus: '<path d="M5 12h14"/>',
    vdShrink: '<path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"/>',
    vdStart: '<path d="M5 4v16M19 12H9M13 8l-4 4 4 4"/>',
    vdVol: '<path d="M4 9v6h4l5 4V5L8 9z"/><path class="wb__i1" d="M16 8.5a4.5 4.5 0 0 1 0 7M18.5 6a8 8 0 0 1 0 12"/><path class="wb__i2" d="M16.5 9.5l5 5M21.5 9.5l-5 5"/>',
    vdOpt: '<path d="M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4"/>',
    vdEnd: '<path d="M19 4v16M5 12h10M11 8l4 4-4 4"/>',
});

const RATES = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 1.75, 2];
const BIG_FILE = 1.5e9;          // ab hier ein Hinweis zum Arbeitsspeicher
const DISK_FROM = 300e6;         // größere Ergebnisse entstehen auf der Festplatte (privater Speicher des Browsers) statt im Arbeitsspeicher
const MIN_SEG = 0.04;
const CODECS = { avc: 'H.264', hevc: 'H.265 (HEVC)', av1: 'AV1', vp9: 'VP9', vp8: 'VP8' };
/* Schreibweisen je Codec, mit denen der Browser nach seinen Fähigkeiten gefragt wird. Treiber und Browser sind wählerisch:
   Manche Grafikkarten-Kodierer melden sich nur bei einem bestimmten Profil oder einer bestimmten Stufe. Darum mehrere Versuche. */
const PROBE = {
    avc: ['avc1.640028', 'avc1.64002a', 'avc1.640033', 'avc1.4d0028', 'avc1.4d002a', 'avc1.42e028', 'avc1.42002a', 'avc1.42001f'],
    hevc: ['hvc1.1.6.L120.B0', 'hev1.1.6.L120.B0', 'hvc1.1.6.L123.B0', 'hev1.1.6.L123.B0', 'hvc1.1.6.L93.B0'],
    av1: ['av01.0.08M.08', 'av01.0.09M.08', 'av01.0.12M.08', 'av01.0.05M.08'],
    vp9: ['vp09.00.40.08', 'vp09.00.41.08', 'vp09.00.31.08'],
};
const PROBE_SIZES = [[1920, 1080], [1280, 720]];
/* Bit pro Bildpunkt und Bild für H.264, die anderen Codecs brauchen für dieselbe Qualität weniger */
const BPP = { compact: 0.045, balanced: 0.09, high: 0.16 };
const CODEC_GAIN = { avc: 1, hevc: 0.65, av1: 0.55, vp9: 0.7 };
/* Auto-Qualität: Ziel als SSIM in Dezibel (−10·log10(1−SSIM)), gemessen an kurzen Proben des Videos. Höher = näher am Original. */
const AQ_TARGET = { compact: 13, balanced: 16, high: 19 };
const AQ_LEN = 1.5;              // Sekunden je Probe
const AQ_SIDE = 960;             // längere Seite der Vergleichsbilder
const AQ_EVERY = 3;              // jedes dritte Bild der Probe wird verglichen
const AUDIO_RATE = { compact: 96000, balanced: 128000, high: 160000, manual: 128000 };

/* ---------- Helfer ---------- */

const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const pad = (n, l) => String(n).padStart(l || 2, '0');
/** Sekunden → HH:MM:SS.mmm */
function fmtTime(t, short) {
    t = Math.max(0, Number(t) || 0);
    const ms = Math.round(t * 1000), h = Math.floor(ms / 3600000), m = Math.floor(ms / 60000) % 60, s = Math.floor(ms / 1000) % 60;
    return short ? (h ? h + ':' + pad(m) : m) + ':' + pad(s) : pad(h) + ':' + pad(m) + ':' + pad(s) + '.' + pad(ms % 1000, 3);
}
/** „1:02:03.5“, „2:10“ oder „75,5“ → Sekunden (null = nicht lesbar) */
function parseTime(str) {
    const p = String(str).trim().replace(',', '.').split(':');
    if (!p.length || p.length > 3 || p.some(x => x === '' || !/^\d+(\.\d+)?$/.test(x))) return null;
    return p.reduce((a, x) => a * 60 + parseFloat(x), 0);
}
function fmtSize(b) {
    const n = (v, d) => v.toLocaleString(CF.locale(), { minimumFractionDigits: d, maximumFractionDigits: d });
    if (b >= 1e9) return n(b / 1e9, 2) + ' GB';
    if (b >= 1e6) return n(b / 1e6, 1) + ' MB';
    return n(Math.max(1, b / 1e3), 0) + ' kB';
}
function fmtDur(s) {
    s = Math.max(0, Math.round(s));
    return s >= 3600 ? T('%s Std. %s Min.', Math.floor(s / 3600), Math.floor(s / 60) % 60) : s >= 60 ? T('%s Min. %s Sek.', Math.floor(s / 60), s % 60) : T('%s Sek.', s);
}
const cleanName = s => String(s).replace(/[\\/:*?"<>|\u0000-\u001f]+/g, '_').replace(/\s+/g, ' ').trim().slice(0, 80);
const baseName = n => cleanName(String(n).replace(/\.[a-z0-9]{2,5}$/i, '')) || 'video';
const even = n => Math.max(2, Math.round(n / 2) * 2);

/** Helligkeit eines Canvas als Bytes (für den Bildvergleich). Über eine eigene Fläche, die fürs häufige Auslesen angelegt ist. */
let lumaCv = null;
function lumaOf(canvas) {
    const w = canvas.width, h = canvas.height;
    if (!lumaCv) lumaCv = document.createElement('canvas');
    if (lumaCv.width !== w || lumaCv.height !== h) { lumaCv.width = w; lumaCv.height = h; }
    const c = lumaCv.getContext('2d', { willReadFrequently: true });
    c.drawImage(canvas, 0, 0);
    const d = c.getImageData(0, 0, w, h).data;
    const out = new Uint8Array(d.length >> 2);
    for (let i = 0, j = 0; j < out.length; i += 4, j++) out[j] = (d[i] * 77 + d[i + 1] * 150 + d[i + 2] * 29) >> 8;
    return out;
}
/** SSIM zweier Helligkeitsbilder über 8 × 8 große Felder, 1 = gleich */
function ssim(a, b, w, h) {
    const C1 = 6.5025, C2 = 58.5225;
    let sum = 0, n = 0;
    for (let y = 0; y + 8 <= h; y += 8) for (let x = 0; x + 8 <= w; x += 8) {
        let sa = 0, sb = 0, saa = 0, sbb = 0, sab = 0;
        for (let v = 0; v < 8; v++) {
            let o = (y + v) * w + x;
            for (let u = 0; u < 8; u++, o++) { const p = a[o], q = b[o]; sa += p; sb += q; saa += p * p; sbb += q * q; sab += p * q; }
        }
        const ma = sa / 64, mb = sb / 64, va = saa / 64 - ma * ma, vb = sbb / 64 - mb * mb, cov = sab / 64 - ma * mb;
        sum += ((2 * ma * mb + C1) * (2 * cov + C2)) / ((ma * ma + mb * mb + C1) * (va + vb + C2));
        n++;
    }
    return n ? sum / n : 1;
}
const ssimDb = v => -10 * Math.log10(Math.max(1e-4, 1 - v));

/* ---------- Grafikkarte und Codecs erkennen ---------- */

/** Aus „ANGLE (NVIDIA, NVIDIA GeForce RTX 5070 Ti Direct3D11 vs_5_0 ps_5_0, D3D11)“ wird „NVIDIA GeForce RTX 5070 Ti“ */
function gpuName(raw) {
    if (!raw || /swiftshader|llvmpipe|software|basic render|softpipe/i.test(raw)) return '';
    // Firefox nennt zum Schutz vor Wiedererkennung nur eine ähnliche Karte („…, or similar“). Dann stimmt nur der Hersteller.
    if (/or similar\s*$/i.test(raw)) {
        const v = /nvidia|amd|radeon|intel|apple|qualcomm|adreno|mali/i.exec(raw);
        return v ? T('%s-Grafikkarte', v[0].replace(/radeon/i, 'AMD').replace(/adreno/i, 'Qualcomm').replace(/^nvidia$/i, 'NVIDIA').replace(/^amd$/i, 'AMD').replace(/^intel$/i, 'Intel').replace(/^apple$/i, 'Apple')) : '';
    }
    let s = raw;
    const m = /^ANGLE \((.*)\)$/.exec(s);
    if (m) { const p = m[1].split(','); s = p[1] || p[0]; }
    return s.replace(/^\s*ANGLE Metal Renderer:\s*/i, '').replace(/\s*\(0x[0-9a-f]+\)/ig, '').replace(/\s+(Direct3D|OpenGL|Vulkan|Metal|D3D)\d*\b.*$/i, '')
        .replace(/\/PCIe.*$/i, '').replace(/\((R|TM)\)/g, '').replace(/\s+/g, ' ').trim();
}

let hwPromise = null;
/** { gpu, webcodecs, enc: {avc: true…} (Grafikkarte kodiert), dec: {…}, soft: {…} (Kodieren überhaupt möglich) } */
function detectHw() {
    if (hwPromise) return hwPromise;
    hwPromise = (async () => {
        const r = { gpu: '', webcodecs: typeof VideoEncoder === 'function' && typeof VideoDecoder === 'function', enc: {}, dec: {}, soft: {} };
        try {
            const cv = document.createElement('canvas');
            const gl = cv.getContext('webgl2') || cv.getContext('webgl');
            const ext = gl && gl.getExtension('WEBGL_debug_renderer_info');
            r.gpu = gpuName(gl ? String(gl.getParameter(ext ? ext.UNMASKED_RENDERER_WEBGL : gl.RENDERER) || '') : '');
            const lose = gl && gl.getExtension('WEBGL_lose_context');
            if (lose) lose.loseContext();
        } catch (e) { /* ohne WebGL bleibt der Name leer */ }
        if (!r.webcodecs) return r;
        const ok = async (cls, cfg) => { try { return !!(await cls.isConfigSupported(cfg)).supported; } catch (e) { return false; } };
        const MB = window.Mediabunny;
        r.how = {};   // für die Diagnose: mit welcher Schreibweise die Grafikkarte zugesagt hat
        await Promise.all(Object.entries(PROBE).map(async ([k, list]) => {
            r.enc[k] = r.dec[k] = r.soft[k] = false;
            for (const [w, h] of PROBE_SIZES) {
                // Erst so fragen, wie später wirklich kodiert wird (Mediabunny wählt Profil und Stufe selbst), dann die Liste durchgehen
                if (!r.enc[k] && MB && await MB.canEncodeVideo(k, { width: w, height: h, bitrate: 6e6, hardwareAcceleration: 'prefer-hardware' }).catch(() => false)) { r.enc[k] = true; r.how[k] = 'auto ' + w + '×' + h; }
                if (!r.soft[k] && MB && await MB.canEncodeVideo(k, { width: w, height: h, bitrate: 6e6 }).catch(() => false)) r.soft[k] = true;
                for (const codec of list) {
                    const e = { codec, width: w, height: h, bitrate: 6e6, framerate: 30 };
                    if (!r.enc[k]) for (const extra of [{}, { latencyMode: 'realtime' }, k === 'avc' ? { avc: { format: 'annexb' } } : null]) {
                        if (extra && await ok(VideoEncoder, Object.assign({ hardwareAcceleration: 'prefer-hardware' }, e, extra))) { r.enc[k] = true; r.how[k] = codec + ' ' + w + '×' + h + (Object.keys(extra).length ? ' ' + JSON.stringify(extra) : ''); break; }
                    }
                    if (!r.soft[k] && await ok(VideoEncoder, e)) r.soft[k] = true;
                    if (!r.dec[k] && await ok(VideoDecoder, { codec, codedWidth: w, codedHeight: h, hardwareAcceleration: 'prefer-hardware' })) r.dec[k] = true;
                }
            }
            if (r.enc[k]) r.soft[k] = true;
        }));
        return r;
    })();
    return hwPromise;
}

function hwBadge(hw) {
    const names = ['avc', 'hevc', 'av1'].filter(k => hw.enc[k] || hw.dec[k])
        .map(k => CODECS[k].replace(' (HEVC)', '') + ' (' + (hw.enc[k] && hw.dec[k] ? T('Kodieren und Dekodieren') : hw.enc[k] ? T('Kodieren') : T('Dekodieren')) + ')');
    const canEnc = ['avc', 'hevc', 'av1'].some(k => hw.enc[k]);
    const b = el('div', { class: 'vd-hw' + (names.length ? ' on' : ''), 'data-vd-hw': names.length ? 'gpu' : 'cpu' });
    b.insertAdjacentHTML('beforeend', CF.icon('vdChip'));
    const text = el('div', { class: 'vd-hwtext' });
    if (names.length) {
        text.append(el('strong', { text: hw.gpu ? T('GPU-Beschleunigung aktiv: %s', hw.gpu) : T('GPU-Beschleunigung aktiv') }),
            el('small', { text: T('Hardware-Codecs: %s', names.join(', ')) }));
        if (!canEnc) text.append(el('small', { class: 'vd-moved', 'data-vd-noenc': '', text: /Firefox\//.test(navigator.userAgent)
            ? T('Firefox lässt Webseiten nicht mit der Grafikkarte kodieren, Komprimieren rechnet darum der Prozessor. Mit Chrome oder Edge übernimmt das die Grafikkarte.')
            : T('Der Browser bietet dieser Seite keinen Kodierer der Grafikkarte an. Komprimieren rechnet darum der Prozessor.') }));
    } else {
        text.append(el('strong', { text: T('CPU-Modus aktiv') }),
            el('small', { text: hw.webcodecs ? T('Schneiden läuft ohne Rechenaufwand, Komprimieren rechnet der Prozessor.') : T('Schneiden klappt hier, zum Komprimieren fehlt diesem Browser die Technik (WebCodecs).') }));
    }
    if (hw.webcodecs) {
        // Diagnose: was der Browser je Codec gemeldet hat. Hilft beim Vergleich mit chrome://gpu („Video Acceleration Information“).
        const yes = v => (v ? T('ja') : T('nein'));
        const rows = ['avc', 'hevc', 'av1', 'vp9'].map(k => el('tr', {}, el('td', { text: CODECS[k] }), el('td', { text: yes(hw.enc[k]) }), el('td', { text: yes(hw.soft[k]) }), el('td', { text: yes(hw.dec[k]) })));
        const ua = (/(Edg|OPR|Firefox|Chrome|Version)\/[\d.]+/.exec(navigator.userAgent) || [''])[0].replace('Version', 'Safari').replace('Edg', 'Edge') + ' · ' + (navigator.platform || '');
        text.append(el('details', { class: 'vd-diag' }, el('summary', { text: T('Diagnose') }),
            el('table', {}, el('tr', {}, el('th', { text: T('Codec') }), el('th', { text: T('Kodieren GPU') }), el('th', { text: T('Kodieren CPU') }), el('th', { text: T('Dekodieren GPU') })), rows),
            el('p', { class: 'small muted', 'data-vd-diag': '', text: ua + (hw.gpu ? ' · ' + hw.gpu : '') + (Object.keys(hw.how || {}).length ? ' · ' + Object.entries(hw.how).map(([k, v]) => k + ': ' + v).join(', ') : '') }),
            el('p', { class: 'small muted', text: T('Ob die Grafikkarte kodieren darf, entscheidet der Browser. In Chrome und Edge zeigt die Seite chrome://gpu unter „Video Acceleration Information“, welche Kodierer er freigibt. Steht dort bei „Encoding“ nichts, hilft meist ein aktueller Grafiktreiber und eingeschaltete Hardwarebeschleunigung in den Browser-Einstellungen.') })));
    }
    b.append(text);
    return b;
}

/* ---------- Untertitel und letzte Stelle ---------- */

/** Untertitel-Datei (.srt oder .vtt) → [{ a, b, text }], Zeiten in Sekunden, aufsteigend */
function parseSubs(raw) {
    const out = [], time = '(?:(\\d+):)?(\\d{1,2}):(\\d{1,2})[.,](\\d{1,3})', line = new RegExp(time + '\\s*-->\\s*' + time);
    const sec = m => (+m[0] || 0) * 3600 + +m[1] * 60 + +m[2] + +m[3].padEnd(3, '0') / 1000;
    for (const block of String(raw).replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n').split(/\n[ \t]*\n/)) {
        const rows = block.split('\n'), at = rows.findIndex(x => line.test(x));
        if (at < 0) continue;
        const m = line.exec(rows[at]), a = sec(m.slice(1, 5)), b = sec(m.slice(5, 9));
        const text = rows.slice(at + 1).join('\n').replace(/<[^>\n]*>/g, '').replace(/\{\\[^}\n]*\}/g, '')
            .replace(/&(lt|gt|nbsp|amp);/g, (x, n) => ({ lt: '<', gt: '>', nbsp: ' ', amp: '&' })[n]).trim();
        if (b > a && text) out.push({ a, b, text });
    }
    return out.sort((x, y) => x.a - y.a);
}
/** Ältere Untertitel-Dateien sind oft nicht in UTF-8 gespeichert, dann stimmen sonst die Umlaute nicht */
function decodeText(buf) {
    const b = new Uint8Array(buf);
    if (b[0] === 0xFF && b[1] === 0xFE) return new TextDecoder('utf-16le').decode(buf);
    if (b[0] === 0xFE && b[1] === 0xFF) return new TextDecoder('utf-16be').decode(buf);
    try { return new TextDecoder('utf-8', { fatal: true }).decode(buf); } catch (e) { return new TextDecoder('windows-1252').decode(buf); }
}
/** Stecken in der Datei eigene Untertitel-Spuren? Mediabunny liest sie nicht, darum ein Blick in den Kopf der Datei (MKV, MP4, MOV). */
async function hasSubTracks(file) {
    const read = async (a, b) => new Uint8Array(await file.slice(a, b).arrayBuffer());
    const text = b => new TextDecoder('latin1').decode(b);
    try {
        const h = await read(0, 12);
        if (h[0] === 0x1A && h[1] === 0x45) return /S_(TEXT|HDMV|VOBSUB|ASS|SSA|DVBSUB|KATE)/.test(text(await read(0, 1048576)));
        if (text(h.slice(4, 8)) !== 'ftyp') return false;
        for (let at = 0, n = 0; at + 8 <= file.size && n < 500; n++) {
            const b = await read(at, at + 16), v = new DataView(b.buffer);
            let size = v.getUint32(0);
            if (size === 1 && b.length >= 16) size = Number(v.getBigUint64(8)); else if (size === 0) size = file.size - at;
            if (size < 8) return false;
            if (text(b.slice(4, 8)) === 'moov') return /hdlr[\s\S]{8}(sbtl|subt|clcp)/.test(text(await read(at, Math.min(at + size, at + 48e6))));
            at += size;
        }
    } catch (e) { /* unbekannt: dann eben kein Hinweis */ }
    return false;
}
/* Letzte Stelle je Video, nur in diesem Browser. Gemerkt wird eine Kennzahl aus Name und Größe, nicht der Name selbst. */
const POS_KEY = 'sm.vdpos', POS_MAX = 40;
function posId(src) {
    const x = src.kind === 'file' ? src.name + '|' + src.size : src.url;
    let a = 0xdeadbeef, b = 0x41c6ce57;
    for (let i = 0; i < x.length; i++) { const c = x.charCodeAt(i); a = Math.imul(a ^ c, 2654435761); b = Math.imul(b ^ c, 1597334677); }
    return (a >>> 0).toString(36) + (b >>> 0).toString(36);
}
function posAll() { try { const l = JSON.parse(localStorage.getItem(POS_KEY)); return Array.isArray(l) ? l.filter(x => Array.isArray(x)) : []; } catch (e) { return []; } }
function posGet(src) { const e = posAll().find(x => x[0] === posId(src)); return e ? +e[1] || 0 : 0; }
function posPut(src, t) {
    const id = posId(src), l = posAll().filter(x => x[0] !== id);
    if (t > 0) l.unshift([id, Math.round(t * 10) / 10]);
    try { if (l.length) localStorage.setItem(POS_KEY, JSON.stringify(l.slice(0, POS_MAX))); else localStorage.removeItem(POS_KEY); } catch (e) { /* kein Speicher: dann ohne */ }
}

/* ---------- Speicher: große Ergebnisse auf die Festplatte ---------- */

const OPFS_DIR = 'sm-video';
async function opfsDir(create) {
    if (!navigator.storage || !navigator.storage.getDirectory) return null;
    try { return await (await navigator.storage.getDirectory()).getDirectoryHandle(OPFS_DIR, { create: !!create }); } catch (e) { return null; }
}
/** Reste eines früheren Besuchs entfernen */
async function opfsPurge() {
    try { const root = await navigator.storage.getDirectory(); await root.removeEntry(OPFS_DIR, { recursive: true }); } catch (e) { /* nichts da */ }
}
/** Was dieser Browser für große Ergebnisse kann: 'folder' (direkt in einen Ordner schreiben), 'store' (Browser-Speicher), 'memory' */
function bigMode() {
    if (typeof window.showDirectoryPicker === 'function') return 'folder';
    return navigator.storage && navigator.storage.getDirectory && window.FileSystemFileHandle && 'createWritable' in FileSystemFileHandle.prototype ? 'store' : 'memory';
}
/** Freier Platz im Browser-Speicher in Byte (null = unbekannt) */
async function storeFree() {
    try { const e = await navigator.storage.estimate(); return e.quota ? Math.max(0, e.quota - (e.usage || 0)) : null; } catch (e) { return null; }
}
/** Freien Dateinamen im Ordner finden: aus „film.mp4“ wird „film (2).mp4“, wenn es die Datei schon gibt */
async function freeName(dir, name) {
    const dot = name.lastIndexOf('.'), stem = dot > 0 ? name.slice(0, dot) : name, ext = dot > 0 ? name.slice(dot) : '';
    for (let i = 1; i < 500; i++) {
        const n = i === 1 ? name : stem + ' (' + i + ')' + ext;
        try { await dir.getFileHandle(n); } catch (e) { return n; }
    }
    return stem + ' ' + CF.uid() + ext;
}
/**
 * Ziel für eine Ausgabedatei. o = { estimate, disk (erzwingen), dir (Ordner des Besuchers), name }
 *   Ordner gewählt:  direkt dorthin schreiben, ohne Größengrenze und ohne zweite Kopie
 *   groß, kein Ordner: privater Speicher des Browsers auf der Festplatte (begrenzt durch dessen Kontingent)
 *   sonst:           Arbeitsspeicher
 * Liefert { target, disk, saved (Name im Ordner oder ''), finish(mime) → Blob, discard() }.
 */
async function makeTarget(o) {
    const MB = window.Mediabunny;
    const stream = w => new MB.StreamTarget(w, { chunked: true, chunkSize: 8 * 1024 * 1024 });
    if (o.dir) {
        const name = await freeName(o.dir, o.name);
        const fh = await o.dir.getFileHandle(name, { create: true });
        const w = await fh.createWritable();
        return {
            target: stream(w), disk: true, saved: name,
            finish: async () => fh.getFile(),
            discard: async () => { try { await w.abort(); } catch (e) { /* schon zu */ } try { await o.dir.removeEntry(name); } catch (e) { /* schon weg */ } },
        };
    }
    if (o.estimate > DISK_FROM || o.disk) {
        let dir = null, name = '', w = null, fh = null;
        try {
            dir = await opfsDir(true);
            name = CF.uid() + '.bin';
            fh = await dir.getFileHandle(name, { create: true });
            w = await fh.createWritable();
        } catch (e) { w = null; /* kein Zugriff (z. B. privates Fenster): dann eben im Arbeitsspeicher */ }
        if (w) {
            // Der Browser schreibt erst in eine Zwischendatei und kopiert am Ende: es braucht etwa den doppelten Platz
            const free = await storeFree();
            if (free != null && o.estimate * 2.1 > free) {
                try { await w.abort(); } catch (e) { /* egal */ }
                try { await dir.removeEntry(name); } catch (e) { /* egal */ }
                throw Object.assign(new Error('store full'), { vdFull: free });
            }
            return {
                target: stream(w), disk: true, saved: '',
                finish: async mime => { const f = await fh.getFile(); return f.slice(0, f.size, mime); },
                discard: async () => { try { await w.abort(); } catch (e) { /* schon zu */ } try { await dir.removeEntry(name); } catch (e) { /* schon weg */ } },
            };
        }
    }
    const target = new MB.BufferTarget();
    return { target, disk: false, saved: '', finish: async mime => { const b = new Blob([target.buffer], { type: mime }); target.buffer = null; return b; }, discard: async () => { target.buffer = null; } };
}

/* ---------- Ausgabeformat ---------- */

const OUT = {
    mp4: { ext: 'mp4', mime: 'video/mp4', make: (MB, fast) => new MB.Mp4OutputFormat({ fastStart: fast ? 'in-memory' : false }) },
    mov: { ext: 'mov', mime: 'video/quicktime', make: (MB, fast) => new MB.MovOutputFormat({ fastStart: fast ? 'in-memory' : false }) },
    webm: { ext: 'webm', mime: 'video/webm', make: MB => new MB.WebMOutputFormat() },
    mkv: { ext: 'mkv', mime: 'video/x-matroska', make: MB => new MB.MkvOutputFormat() },
};
/** Container fürs verlustfreie Kopieren: derselbe wie die Quelle, sonst einer, der alle Spuren aufnehmen kann */
function pickContainer(MB, inFormat, vcodec, acodecs) {
    const order = inFormat instanceof MB.WebMInputFormat ? ['webm', 'mkv'] : inFormat instanceof MB.MatroskaInputFormat ? ['mkv']
        : inFormat instanceof MB.QuickTimeInputFormat ? ['mov', 'mp4', 'mkv'] : ['mp4', 'mkv'];
    let best = null;
    for (const id of order) {
        const sup = OUT[id].make(MB, false).getSupportedCodecs();
        if (!sup.includes(vcodec)) continue;
        const keep = acodecs.filter(c => sup.includes(c)).length;
        if (keep === acodecs.length) return { id, sup };
        if (!best || keep > best.keep) best = { id, sup, keep };
    }
    return best;
}

/* ---------- Die App ---------- */

CF.views.video = {
    mount(root, params) {
        const MB = window.Mediabunny;
        if (!MB) { fill(root, msg('danger', T('Die Video-Bibliothek konnte nicht geladen werden. Bitte die Seite neu laden.'))); return null; }
        const selftest = params.selftest === '1';
        const st = {
            gen: 0, src: null, objUrl: '', input: null, info: null, editable: false, why: '', playable: true,
            dur: 0, t0: 0, pos: 0, fd: 1 / 30, keys: [], keysDone: false,
            segs: [], sel: null, pin: null, cutMode: 'keep', join: { keep: false, remove: true }, snap: true, zoom: 1,
            tab: 'cut', results: [], busy: null, outDir: null, free: null, hw: { gpu: '', webcodecs: false, enc: {}, dec: {}, soft: {} },
            cmp: { res: 'orig', preset: 'balanced', codec: 'avc', kbit: 2500, resTouched: false },
        };
        let segSeq = 0, stopAt = null, raf = 0;
        opfsPurge().then(storeFree).then(f => { st.free = f; if (st.src) renderNotes(); });

        /* ----- Gerüst ----- */
        const hwBox = el('div', { class: 'vd-hwbox' });
        const fileInp = el('input', { type: 'file', accept: 'video/*,.mp4,.m4v,.mov,.webm,.mkv,.ts,.mts,.m2ts', class: 'vd-file', 'aria-label': T('Video auswählen') });
        const drop = el('div', { class: 'drop vd-drop', role: 'button', tabindex: '0' });
        drop.insertAdjacentHTML('beforeend', CF.icon('upload'));
        drop.append(el('strong', { text: T('Video hierher ziehen oder antippen') }), el('span', { class: 'small', text: T('MP4, MOV, WebM, MKV. Die Datei bleibt auf deinem Gerät.') }));
        const urlInp = input({ type: 'url', inputmode: 'url', placeholder: 'https://…/video.mp4', autocomplete: 'off', spellcheck: 'false', 'aria-label': T('Video-Link') });
        const urlRow = el('div', { class: 'vd-url' }, urlInp, btn(T('Abspielen'), 'btn-second', () => loadUrl(urlInp.value), 'play'));
        const urlHint = el('p', { class: 'small muted vd-hint', text: T('Direkter Link zu einer Videodatei. Dein Browser ruft ihn selbst ab, nichts läuft über diesen Server.') });
        const srcBar = el('div', { class: 'vd-src', hidden: true });
        const notes = el('div', { class: 'stack vd-notes' });
        const open = el('div', { class: 'vd-open stack' }, drop, fileInp, el('div', { class: 'vd-or small muted', text: T('oder Video-Link abspielen') }), urlRow, urlHint);

        const video = el('video', { class: 'vd-video', playsinline: true, 'webkit-playsinline': true, preload: 'metadata' });
        const noPrev = el('div', { class: 'vd-noprev', hidden: true });
        const fbCanvas = el('canvas', { class: 'vd-video vd-fbcanvas', hidden: true, 'data-vd-fb': '' });
        const subBox = el('div', { class: 'vd-subs', hidden: true, 'data-vd-subs': '' }, el('span'));
        const stage = el('div', { class: 'vd-stage' }, video, fbCanvas, noPrev, subBox);
        // Ersatz-Vorschau: Spielt der Browser die Datei nicht selbst ab, dekodiert die Seite die Bilder und zeichnet sie (ohne Ton)
        const fb = { on: false, failed: false, sink: null, want: null, busy: false, playing: false, run: 0, rate: 1 };
        const subs = { list: [], on: false, name: '', track: null };
        /* Eine Leiste für alles (dieselbe wie unter „Videos abspielen“, Stile .wb in app.css). Die Zeitleiste zum Schneiden liegt darunter,
           nur im Vollbild zeigt die Leiste ihre eigene schmale Linie. */
        const tcNow = el('span', { class: 'vd-tc', text: fmtTime(0), 'data-vd-tc': '' });
        const tcDur = el('span', { class: 'vd-tc2', text: '' });
        const wb = (ic, title, fn, cls, more) => el('button', Object.assign({ class: 'wb__b' + (cls ? ' ' + cls : ''), type: 'button', title, 'aria-label': title, icon: ic, onclick: fn }, more || {}));
        const range = (cls, max, label, more) => el('input', Object.assign({ type: 'range', class: cls, min: 0, max, step: 1, value: 0, 'aria-label': label }, more || {}));
        const playBtn = wb('play', T('Abspielen oder anhalten (Leertaste)'), () => togglePlay(), 'wb__play', { 'data-vd-play': '' });
        const seekInp = range('wb__seek', 1000, T('Stelle im Video'));
        const muteBtn = wb('vdVol', T('Ton aus und an (Taste M)'), () => mute(), 'wb__mute', { 'aria-pressed': 'false', 'data-vd-mute': '' });
        const volInp = range('wb__vol', 100, T('Lautstärke'));
        const rateSel = el('select', { class: 'wb__rate', title: T('Tempo'), 'aria-label': T('Tempo'), 'data-vd-rate': '' }, RATES.map(x => el('option', { value: x, text: x.toLocaleString(CF.locale()) + '×' })));
        rateSel.value = '1';
        const subInp = el('input', { type: 'file', accept: '.srt,.vtt,text/vtt,application/x-subrip', class: 'vd-file', tabindex: '-1', 'aria-label': T('Untertitel-Datei auswählen') });
        const subPick = el('button', { type: 'button', class: 'wb__row', 'data-vd-subpick': '', onclick: () => subInp.click() }, el('span', { text: T('Untertitel laden (.srt, .vtt)') }));
        const subTgl = el('button', { type: 'button', class: 'wb__row', 'aria-pressed': 'false', hidden: true, 'data-vd-subtgl': '', onclick: () => { subs.on = !subs.on; paintSubs(); } }, el('span', { text: T('Untertitel zeigen') }), el('i', { 'aria-hidden': 'true' }));
        const pipBtn = el('button', { type: 'button', class: 'wb__row', 'aria-pressed': 'false', 'data-vd-pip': '', onclick: () => { optBox.open = false; pip(); } }, el('span', { text: T('Bild im Bild') }), el('i', { 'aria-hidden': 'true' }));
        const optSum = el('summary', { class: 'wb__b', title: T('Optionen'), 'aria-label': T('Optionen'), icon: 'vdOpt' });
        const optBox = el('details', { class: 'wb__opt', 'data-vd-opt': '' }, optSum, el('div', { class: 'wb__menu' }, subPick, subTgl, pipBtn));
        const bar = el('div', { class: 'wb vd-wb', role: 'group', 'aria-label': T('Steuerung') }, seekInp,
            wb('vdBack', T('1 Sekunde zurück (Umschalt + Pfeil links)'), () => step(-1, true)), wb('vdPrev', T('Ein Bild zurück (Pfeil links)'), () => step(-1)),
            playBtn,
            wb('vdNext', T('Ein Bild vor (Pfeil rechts)'), () => step(1)), wb('vdFwd', T('1 Sekunde vor (Umschalt + Pfeil rechts)'), () => step(1, true)),
            el('div', { class: 'wb__time vd-time' }, tcNow, tcDur), el('span', { class: 'wb__gap' }),
            muteBtn, volInp, rateSel, optBox, wb('vdFull', T('Vollbild (Taste F)'), () => fullscreen(), '', { 'data-vd-full': '' }));
        const screen = el('div', { class: 'vd-screen' }, stage, bar);
        const inBtn = btn(T('In'), 'btn-soft vd-io', () => setIn(), 'vdStart', { title: T('Anfang markieren (Taste I)'), 'data-vd-in': '' });
        const outBtn = btn(T('Out'), 'btn-soft vd-io', () => setOut(), 'vdEnd', { title: T('Ende markieren (Taste O)'), 'data-vd-out': '' });

        const keysCv = el('canvas', { class: 'vd-keys', 'aria-hidden': 'true' });
        const cutLayer = el('div', { class: 'vd-cutlayer', 'aria-hidden': 'true' });
        const segLayer = el('div', { class: 'vd-seglayer' });
        const pinEl = el('div', { class: 'vd-pin', hidden: true });
        const head = el('div', { class: 'vd-head' });
        const track = el('div', { class: 'vd-track' }, cutLayer, segLayer, pinEl, head);
        const scale = el('div', { class: 'vd-scale small muted mono' });
        const inner = el('div', { class: 'vd-tlinner' }, scale, track);
        const tl = el('div', { class: 'vd-tl', tabindex: '0', role: 'slider', 'aria-label': T('Zeitleiste'), 'aria-valuemin': '0' }, inner);
        const zoomLbl = el('span', { class: 'small muted mono vd-zoomlbl', text: '1×' });
        const keyInfo = el('span', { class: 'small muted vd-keyinfo' });
        const tlTools = el('div', { class: 'vd-tltools' }, el('div', { class: 'vd-marks' }, inBtn, outBtn), keyInfo,
            el('div', { class: 'row nw' }, ibtn('vdMinus', T('Zeitleiste verkleinern'), () => setZoom(st.zoom / 2), 'sm'), zoomLbl, ibtn('plus', T('Zeitleiste vergrößern'), () => setZoom(st.zoom * 2), 'sm')));
        const legend = el('p', { class: 'small muted vd-legend', hidden: true }, el('span', { class: 'k' }), T('bleibt'), el('span', { class: 'k no' }), T('fällt weg'));
        const timeline = el('div', { class: 'vd-timeline' }, tlTools, el('div', { class: 'vd-tlwrap' }, tl, keysCv), legend);

        const tabs = seg([['cut', T('Schneiden'), 'vdCut'], ['cmp', T('Komprimieren'), 'vdShrink']], st.tab, v => { st.tab = v; renderPanel(); }, 'full vd-tabs');
        const panel = el('div', { class: 'vd-panel' });
        const resBox = el('div', { class: 'vd-results', hidden: true });
        const player = el('div', { class: 'card tight vd-player' }, screen, timeline, subInp);
        const side = el('div', { class: 'vd-side' }, el('div', { class: 'card tight' }, tabs, panel), resBox);
        const work = el('div', { class: 'vd-work', hidden: true }, player, side);
        const testBox = el('div', { class: 'vd-test', hidden: true });
        const app = el('div', { class: 'vd-app' }, hwBox, open, srcBar, notes, work, testBox,
            el('p', { class: 'small muted vd-keys-help', text: T('Tasten: Leertaste = Abspielen, Pfeile = ein Bild, Umschalt + Pfeile = 1 Sekunde, I und O = Anfang und Ende, M = Ton, F = Vollbild.') }));
        fill(root, app);

        detectHw().then(hw => { st.hw = hw; fill(hwBox, hwBadge(hw)); if (st.tab === 'cmp') renderPanel(); });

        /* ----- Quelle laden ----- */

        function unload() {
            keepPos();
            st.gen++;
            cancelAnimationFrame(raf);
            stopAt = null;
            try { video.pause(); } catch (e) { /* egal */ }
            Object.assign(fb, { on: false, failed: false, sink: null, want: null, playing: false });
            fb.run++;
            fbCanvas.hidden = true;
            video.removeAttribute('src');
            try { video.load(); } catch (e) { /* egal */ }
            setSubs([], '');
            if (st.objUrl) { URL.revokeObjectURL(st.objUrl); st.objUrl = ''; }
            if (st.input) { try { st.input.dispose(); } catch (e) { /* egal */ } }
            clearResults();
            Object.assign(st, { src: null, input: null, info: null, editable: false, why: '', playable: true, dur: 0, t0: 0, pos: 0, keys: [], keysDone: false, segs: [], sel: null, pin: null, zoom: 1, resume: 0, hasSubs: false });
            st.cmp.resTouched = false;
            st.aq = null;
        }

        function loadFile(file) {
            if (!file) return null;
            return load({ kind: 'file', file, name: file.name || 'video', size: file.size });
        }
        function loadUrl(raw) {
            let text = String(raw).trim(), u = null, upgraded = false;
            // „example.org/film.mp4“ ohne Anfang: https ergänzen
            if (/^[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?\//i.test(text)) text = 'https://' + text;
            try { u = new URL(text, location.href); } catch (e) { u = null; }
            // http-Links: Die Seite darf fremde Videos nur über https laden, darum umstellen (die meisten Server bieten beides)
            if (u && u.protocol === 'http:' && u.origin !== location.origin) { u.protocol = 'https:'; upgraded = true; }
            if (!u || (u.protocol !== 'https:' && u.origin !== location.origin)) {
                CF.toast(T('Bitte einen vollständigen Link eingeben, der mit https:// beginnt.'), 'warn', 4000);
                return null;
            }
            if (upgraded) CF.toast(T('Der Link wurde auf https umgestellt.'), 'info', 3000);
            let name = 'video';
            try { name = decodeURIComponent(u.pathname.split('/').pop() || '') || u.hostname; } catch (e) { name = u.hostname; }
            urlInp.value = u.href;
            return load({ kind: 'url', url: u.href, name, size: 0 });
        }

        async function load(src) {
            if (st.busy) { CF.toast(T('Bitte erst den laufenden Vorgang abwarten oder abbrechen.'), 'warn'); return; }
            unload();
            const gen = st.gen;
            st.src = src;
            st.resume = posGet(src);
            if (src.kind === 'file') hasSubTracks(src.file).then(y => { if (y && gen === st.gen) { st.hasSubs = true; if (st.info) renderNotes(); } });
            noPrev.hidden = true;
            video.hidden = false;
            video.src = src.kind === 'file' ? (st.objUrl = URL.createObjectURL(src.file)) : src.url;
            open.classList.add('compact');
            work.hidden = false;
            renderAll();
            fill(notes, el('p', { class: 'small muted vd-loading' }, el('span', { class: 'spinner' }), ' ', T('Video wird gelesen …')));
            if (src.kind === 'url') video.play().catch(() => { /* Autoplay verboten: dann startet der Besucher selbst */ });
            let inp = null;
            try {
                if (src.kind === 'url') {
                    // Darf diese Seite die Datei überhaupt lesen? Ohne Erlaubnis des fremden Servers (CORS) scheitert schon diese kleine Anfrage.
                    const ctl = new AbortController(), timer = setTimeout(() => ctl.abort(), 15000);
                    try {
                        const res = await fetch(src.url, { headers: { Range: 'bytes=0-0' }, mode: 'cors', credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store', signal: ctl.signal });
                        try { await res.body.cancel(); } catch (e) { /* egal */ }
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                    } catch (e) { throw Object.assign(new Error('not readable: ' + e.message), { vdWhy: 'cors' }); } finally { clearTimeout(timer); }
                    if (gen !== st.gen) return;
                }
                const source = src.kind === 'file' ? new MB.BlobSource(src.file)
                    : new MB.UrlSource(src.url, { requestInit: { credentials: 'omit', referrerPolicy: 'no-referrer' }, getRetryDelay: n => (n < 2 ? 400 : null) });
                inp = new MB.Input({ source, formats: MB.ALL_FORMATS });
                const info = await (src.kind === 'url' ? Promise.race([analyse(inp), new Promise((res, rej) => setTimeout(() => rej(Object.assign(new Error('timeout'), { vdWhy: 'cors' })), 30000))]) : analyse(inp));
                if (gen !== st.gen) { inp.dispose(); return; }
                st.input = inp;
                st.info = info;
                st.editable = true;
                st.dur = info.dur;
                st.t0 = info.t0;
                st.fd = 1 / info.fps;
                if (src.kind === 'url' && info.size) src.size = info.size;
                checkPreview();
            } catch (e) {
                if (inp) { try { inp.dispose(); } catch (e2) { /* egal */ } }
                if (gen !== st.gen) return;
                st.why = e && e.vdWhy ? e.vdWhy : (src.kind === 'url' && !(e instanceof MB.UnsupportedInputFormatError) ? 'cors' : 'format');
            }
            if (!st.dur && isFinite(video.duration)) st.dur = video.duration;
            renderAll();
            resume();
            if (st.editable) scanKeys(gen);
        }

        /** Spuren, Dauer, Bildrate. Wirft, wenn es keine Videospur gibt. */
        async function analyse(inp) {
            const format = await inp.getFormat();
            const v = await inp.getPrimaryVideoTrack();
            if (!v) throw Object.assign(new Error('no video track'), { vdWhy: 'novideo' });
            const auds = [];
            for (const a of await inp.getAudioTracks()) auds.push(a);
            const first = Math.max(0, await v.getFirstTimestamp());
            const t0 = first > 1 ? first : 0;   // Aufnahmen (z. B. MPEG-TS) beginnen oft nicht bei null
            const end = await inp.computeDuration();
            let fps = 30;
            try { const ps = await v.computePacketStats(120); if (ps.averagePacketRate > 1 && ps.averagePacketRate < 480) fps = ps.averagePacketRate; } catch (e) { /* Vorgabe bleibt */ }
            let size = 0;
            try { const s = await inp.source.getSizeOrNull(); if (s) size = s; } catch (e) { /* unbekannt */ }
            return {
                format, v, auds, t0, dur: Math.max(0, end - t0), fps, size,
                w: v.displayWidth, h: v.displayHeight, vcodec: v.codec, acodec: auds[0] ? auds[0].codec : null,
                canDecode: await v.canDecode().catch(() => false),
            };
        }

        /** Keyframes für die Striche auf der Zeitleiste sammeln (im Hintergrund, bei Links höchstens 20 Sekunden lang) */
        async function scanKeys(gen) {
            const sink = new MB.EncodedPacketSink(st.info.v);
            const until = Date.now() + (st.src.kind === 'url' ? 20000 : 120000);
            try {
                let p = await sink.getFirstKeyPacket({ metadataOnly: true });
                let n = 0;
                while (p && gen === st.gen && st.keys.length < 60000 && Date.now() < until) {
                    st.keys.push(p.timestamp - st.t0);
                    if (++n % 400 === 0) { drawKeys(); await CF.sleep(0); }
                    p = await sink.getNextKeyPacket(p, { metadataOnly: true });
                }
                if (gen !== st.gen) return;
                st.keysDone = !p;
            } catch (e) { /* ohne Striche geht es auch */ }
            drawKeys();
            renderKeyInfo();
            renderCutSummary();
        }

        /** Keyframe an oder vor t (Zeit der Zeitleiste). near = der nächstgelegene, egal in welcher Richtung */
        async function keyAt(t, near) {
            let k = null;
            if (st.keysDone && st.keys.length) {
                let lo = 0, hi = st.keys.length - 1;
                while (lo < hi) { const mid = (lo + hi + 1) >> 1; if (st.keys[mid] <= t + 1e-4) lo = mid; else hi = mid - 1; }
                k = st.keys[lo];
                if (near && lo + 1 < st.keys.length && st.keys[lo + 1] - t < t - k) k = st.keys[lo + 1];
            } else if (st.editable) {
                try {
                    const sink = new MB.EncodedPacketSink(st.info.v);
                    const p = await sink.getKeyPacket(t + st.t0, { metadataOnly: true });
                    if (p) {
                        k = p.timestamp - st.t0;
                        if (near) { const q = await sink.getNextKeyPacket(p, { metadataOnly: true }); if (q && q.timestamp - st.t0 - t < t - k) k = q.timestamp - st.t0; }
                    }
                } catch (e) { k = null; }
            }
            return k == null ? t : clamp(k, 0, st.dur);
        }

        /* ----- Player ----- */

        const now = () => (st.playable && video.readyState > 0 ? video.currentTime : st.pos);
        function seek(t) {
            t = clamp(t, 0, Math.max(0, st.dur - 0.001));
            st.pos = t;
            if (st.playable && video.readyState > 0) { try { video.currentTime = t; } catch (e) { /* egal */ } }
            if (fb.on) { if (fb.playing) fbPause(); fbShow(t); }
            drawHead();
        }

        /* ----- Letzte Stelle merken ----- */

        let keptAt = 0;
        /** Kurz nach dem Anfang und kurz vor dem Ende lohnt es nicht: dann beim nächsten Mal von vorn */
        function keepPos() {
            keptAt = Date.now();
            if (!st.src || st.dur < 60 || st.resume) return;
            const t = now();
            posPut(st.src, t > 10 && t < st.dur - 10 ? t : 0);
        }
        function resume() {
            const t = st.resume;
            if (!t || !st.dur || (st.playable && video.readyState < 1)) return;
            st.resume = 0;
            if (t >= st.dur - 10 || now() > 5) return;
            seek(t);
            CF.toast(T('Weiter bei %s, dort warst du zuletzt.', fmtTime(t, true)), 'info', 3500);
        }

        /* ----- Untertitel aus einer eigenen Datei: nur zum Ansehen, sie werden nicht ins Ergebnis geschrieben ----- */

        function setSubs(list, name) {
            Object.assign(subs, { list, name, on: list.length > 0 });
            // Das Vollbild des iPhones zeigt nur das Video selbst. Dafür liegen dieselben Texte auch als Textspur bereit.
            if (video.webkitEnterFullscreen && window.VTTCue) {
                if (!subs.track && list.length) subs.track = video.addTextTrack('subtitles', T('Untertitel'));
                if (subs.track) {
                    subs.track.mode = 'hidden';
                    while (subs.track.cues && subs.track.cues.length) subs.track.removeCue(subs.track.cues[0]);
                    list.forEach(c => subs.track.addCue(new VTTCue(c.a, c.b, c.text)));
                }
            }
            paintSubs();
        }
        function paintSubs() {
            subTgl.hidden = !subs.list.length;
            subTgl.setAttribute('aria-pressed', subs.on ? 'true' : 'false');
            const t = st.pos, text = subs.on ? subs.list.filter(c => t >= c.a && t < c.b).map(c => c.text).join('\n') : '';
            if (subBox.firstChild.textContent !== text) subBox.firstChild.textContent = text;
            subBox.hidden = !text;
        }
        async function loadSubs(file) {
            if (!file) return;
            let list = [];
            try { list = file.size < 20e6 ? parseSubs(decodeText(await file.arrayBuffer())) : []; } catch (e) { /* unlesbar */ }
            if (!list.length) { CF.toast(T('In dieser Datei wurden keine Untertitel gefunden. Es gehen .srt und .vtt.'), 'warn', 5000); return; }
            setSubs(list, file.name || '');
            optBox.open = false;
            CF.toast(T('%s Untertitel geladen, nur zum Ansehen. Ins Ergebnis kommen sie nicht.', list.length), 'ok', 4000);
        }
        subInp.addEventListener('change', () => { const f = subInp.files[0]; subInp.value = ''; loadSubs(f); });
        video.addEventListener('webkitbeginfullscreen', () => { if (subs.track && subs.on) subs.track.mode = 'showing'; });
        video.addEventListener('webkitendfullscreen', () => { if (subs.track) subs.track.mode = 'hidden'; });

        /* ----- Ersatz-Vorschau (wenn der Browser die Datei nicht selbst abspielt) ----- */

        /** Nach dem Laden und bei Player-Fehlern: Zeigt der Browser kein Bild, übernimmt die Ersatz-Vorschau */
        function checkPreview() {
            if (!st.src || !st.editable || !st.info || fb.on || fb.failed) return;
            // Manche Dateien spielt der Browser nur als Ton ab (Bildspur verworfen): auch dann selbst zeichnen
            const soundOnly = st.playable && video.readyState > 0 && !video.videoWidth;
            if (st.playable && !soundOnly) return;
            if (!st.info.canDecode || !MB.CanvasSink) return;
            if (soundOnly) { try { video.pause(); } catch (e) { /* egal */ } st.playable = false; video.hidden = true; }
            const f = Math.min(1, 1280 / Math.max(st.info.w, st.info.h));
            try { fb.sink = new MB.CanvasSink(st.info.v, { width: even(st.info.w * f), height: even(st.info.h * f), fit: 'fill', poolSize: 3 }); } catch (e) { fbFail(e); return; }
            fbCanvas.width = even(st.info.w * f);
            fbCanvas.height = even(st.info.h * f);
            fb.on = true;
            fbCanvas.hidden = false;
            noPrev.hidden = true;
            fbShow(st.pos);
            renderAll();
        }
        function fbFail(e) {
            if (window.console) console.warn('Video: Ersatz-Vorschau nicht möglich', e);
            fb.run++;
            Object.assign(fb, { on: false, failed: true, sink: null, want: null, playing: false });
            fbCanvas.hidden = true;
            noPrev.hidden = false;
            syncPlayIcon();
            renderAll();
        }
        function fbDraw(c) { fbCanvas.getContext('2d').drawImage(c, 0, 0, fbCanvas.width, fbCanvas.height); }
        /** Bild an der Stelle t zeigen. Kommen beim Ziehen viele Wünsche, zählt nur der letzte. */
        async function fbShow(t) {
            fb.want = t;
            if (fb.busy) return;
            fb.busy = true;
            const gen = st.gen;
            try {
                while (fb.on && fb.want != null && gen === st.gen) {
                    const at = fb.want + st.t0, sink = fb.sink;
                    fb.want = null;
                    let r = await sink.getCanvas(at);
                    if (!r) { const it = sink.canvases(); r = (await it.next()).value; await it.return(); }   // vor dem ersten Bild: das erste zeigen
                    if (r && fb.on && gen === st.gen && !fb.playing) fbDraw(r.canvas);
                }
            } catch (e) { if (gen === st.gen) fbFail(e); }
            fb.busy = false;
        }
        async function fbPlay() {
            if (!fb.on || fb.playing) return;
            const my = ++fb.run, gen = st.gen;
            fb.playing = true;
            syncPlayIcon();
            const start = st.pos >= st.dur - 0.05 ? 0 : st.pos, wall = performance.now();
            try {
                for await (const c of fb.sink.canvases(start + st.t0)) {
                    if (fb.run !== my) break;
                    const t = c.timestamp - st.t0, wait = (t - start) * 1000 / fb.rate - (performance.now() - wall);
                    if (wait > 0) await CF.sleep(wait);
                    if (fb.run !== my) break;
                    fbDraw(c.canvas);
                    st.pos = clamp(t, 0, st.dur);
                    drawHead();
                    if (stopAt != null && t >= stopAt) break;
                }
            } catch (e) { if (gen === st.gen && fb.run === my) { fbFail(e); return; } }
            if (fb.run === my) { fb.playing = false; stopAt = null; syncPlayIcon(); }
        }
        function fbPause() {
            fb.run++;
            fb.playing = false;
            syncPlayIcon();
        }
        function togglePlay() {
            if (fb.on) { stopAt = null; if (fb.playing) fbPause(); else fbPlay(); return; }
            if (!st.playable || !video.currentSrc) return;
            stopAt = null;
            if (video.paused) video.play().catch(() => {}); else video.pause();
        }
        function step(dir, second) {
            if (st.playable && !video.paused) video.pause();
            seek(now() + dir * (second ? 1 : st.fd));
        }
        const fsEl = () => document.fullscreenElement || document.webkitFullscreenElement;
        function fullscreen() {
            if (fsEl()) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); return; }
            const viaVideo = () => { if (!fb.on && video.webkitEnterFullscreen) { try { video.webkitEnterFullscreen(); return true; } catch (e) { /* noch nicht bereit */ } } return false; };
            const go = screen.requestFullscreen || screen.webkitRequestFullscreen;
            // iPhone: nur das Video selbst kann ins Vollbild (eigener Player des Systems)
            if (!go) { if (!viaVideo()) CF.toast(T('Vollbild wird von diesem Browser nicht unterstützt.'), 'warn'); return; }
            try { const p = go.call(screen); if (p && p.catch) p.catch(viaVideo); } catch (e) { viaVideo(); }
        }
        function mute() {
            if (video.muted || !video.volume) { video.muted = false; if (!video.volume) video.volume = 1; } else video.muted = true;
        }
        function pip() {
            if (video.webkitSetPresentationMode && !video.requestPictureInPicture) { video.webkitSetPresentationMode(video.webkitPresentationMode === 'picture-in-picture' ? 'inline' : 'picture-in-picture'); return; }
            const p = document.pictureInPictureElement ? document.exitPictureInPicture() : video.requestPictureInPicture();
            p.catch(() => CF.toast(T('Bild im Bild geht gerade nicht. Erst abspielen, dann noch einmal versuchen.'), 'warn', 4000));
        }
        const canPip = () => !fb.on && st.playable && (document.pictureInPictureEnabled || (video.webkitSupportsPresentationMode && video.webkitSupportsPresentationMode('picture-in-picture')));
        // iPhone und iPad lassen Webseiten die Lautstärke nicht ändern, dort gelten die Tasten am Gerät
        const fixedVol = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        function paintBar() {
            const m = video.muted || !video.volume;
            muteBtn.setAttribute('aria-pressed', m ? 'true' : 'false');
            muteBtn.hidden = fb.on;
            volInp.hidden = fb.on || fixedVol;
            volInp.value = m ? 0 : Math.round(video.volume * 100);
            volInp.style.setProperty('--p', volInp.value + '%');
            pipBtn.hidden = !canPip();
            pipBtn.setAttribute('aria-pressed', document.pictureInPictureElement === video ? 'true' : 'false');
        }
        video.addEventListener('volumechange', paintBar);
        video.addEventListener('enterpictureinpicture', paintBar);
        video.addEventListener('leavepictureinpicture', paintBar);
        volInp.addEventListener('input', () => { video.muted = false; video.volume = volInp.value / 100; });
        volInp.addEventListener('change', () => volInp.blur());
        rateSel.addEventListener('change', () => {
            fb.rate = video.defaultPlaybackRate = video.playbackRate = parseFloat(rateSel.value);
            if (fb.playing) { const end = stopAt; fbPause(); stopAt = end; fbPlay(); }
            rateSel.blur();
        });
        seekInp.addEventListener('input', () => seek(st.dur * seekInp.value / 1000));
        seekInp.addEventListener('change', () => seekInp.blur());
        // Im Vollbild liegt die Leiste über dem Bild und geht nach ein paar Sekunden weg. Bewegung, eine Taste oder Pause holt sie zurück.
        let wakeT = 0;
        const running = () => (fb.on ? fb.playing : !video.paused);
        function wake() {
            clearTimeout(wakeT);
            screen.classList.add('is-awake');
            if (fsEl() === screen && running()) wakeT = setTimeout(() => { if (running()) screen.classList.remove('is-awake'); }, 3000);
        }
        // Tippen aufs Bild: abspielen oder anhalten. Mit dem Finger im Vollbild holt der erste Tipp nur die Leiste.
        let slept = false;
        stage.addEventListener('pointerdown', e => { slept = e.pointerType !== 'mouse' && fsEl() === screen && !screen.classList.contains('is-awake'); }, true);
        screen.addEventListener('pointermove', wake);
        screen.addEventListener('pointerdown', wake);
        stage.addEventListener('click', () => { if (!slept && !optBox.open) togglePlay(); });
        stage.addEventListener('dblclick', () => fullscreen());
        document.addEventListener('fullscreenchange', wake);
        document.addEventListener('webkitfullscreenchange', wake);
        const onOut = e => { if (optBox.open && !optBox.contains(e.target)) optBox.open = false; };
        document.addEventListener('click', onOut, true);
        optBox.addEventListener('keydown', e => { if (e.key === 'Escape' && optBox.open) { optBox.open = false; e.stopPropagation(); optSum.focus(); } });

        function tick() {
            cancelAnimationFrame(raf);
            if (stopAt != null && video.currentTime >= stopAt) { video.pause(); stopAt = null; }
            drawHead();
            if (!video.paused && !video.ended) raf = requestAnimationFrame(tick);
        }
        function syncPlayIcon() { playBtn.innerHTML = CF.icon(running() ? 'vdPause' : 'play'); wake(); }
        video.addEventListener('play', () => { syncPlayIcon(); tick(); });
        video.addEventListener('pause', () => { syncPlayIcon(); drawHead(); keepPos(); });
        video.addEventListener('seeked', drawHead);
        video.addEventListener('timeupdate', () => { drawHead(); if (Date.now() - keptAt > 5000) keepPos(); });
        window.addEventListener('pagehide', keepPos);
        video.addEventListener('loadedmetadata', () => {
            if (!st.dur && isFinite(video.duration)) { st.dur = video.duration; renderAll(); }
            if (!st.info && video.videoWidth) renderSource();
            checkPreview();
            resume();
        });
        video.addEventListener('error', () => {
            if (!st.src || !video.getAttribute('src')) return;
            st.playable = false;
            video.hidden = true;
            noPrev.hidden = false;
            checkPreview();
            renderAll();
        });

        /* ----- Zeitleiste ----- */

        const pct = t => (st.dur > 0 ? clamp(t / st.dur, 0, 1) * 100 : 0) + '%';
        function drawHead() {
            const t = now();
            st.pos = t;
            head.style.left = pct(t);
            tcNow.textContent = fmtTime(t);
            seekInp.value = st.dur > 0 ? Math.round(t / st.dur * 1000) : 0;
            seekInp.style.setProperty('--p', pct(t));
            if (subs.list.length) paintSubs();
            tl.setAttribute('aria-valuenow', String(Math.round(t)));
            if (st.zoom > 1 && (fb.on ? fb.playing : st.playable && !video.paused)) follow();
        }
        function follow() {
            const x = (st.dur > 0 ? st.pos / st.dur : 0) * inner.offsetWidth;
            if (x < tl.scrollLeft + 20 || x > tl.scrollLeft + tl.clientWidth - 20) tl.scrollLeft = Math.max(0, x - tl.clientWidth * 0.2);
        }
        function setZoom(z) {
            const max = Math.max(1, Math.min(256, Math.pow(2, Math.ceil(Math.log2(Math.max(1, st.dur / 20))))));
            z = clamp(z, 1, max);
            const center = st.dur > 0 ? st.pos / st.dur : 0;
            st.zoom = z;
            inner.style.width = (z * 100) + '%';
            zoomLbl.textContent = z + '×';
            tl.scrollLeft = Math.max(0, center * inner.offsetWidth - tl.clientWidth / 2);
            drawScale();
            drawKeys();
        }
        function drawScale() {
            const n = Math.max(2, Math.min(40, Math.round(4 * st.zoom)));
            const kids = [];
            for (let i = 0; i <= n; i++) {
                const s = el('span', { text: fmtTime(st.dur * i / n, true) });
                s.style.left = (i / n * 100) + '%';
                if (i === n) s.className = 'last';
                kids.push(s);
            }
            fill(scale, kids);
        }
        /** Striche für die Keyframes: gezeichnet wird nur der sichtbare Ausschnitt */
        function drawKeys() {
            const w = tl.clientWidth, h = track.offsetHeight || 56;
            if (!w) return;
            const dpr = Math.min(2, window.devicePixelRatio || 1);
            keysCv.width = Math.round(w * dpr);
            keysCv.height = Math.round(h * dpr);
            keysCv.style.width = w + 'px';
            keysCv.style.height = h + 'px';
            keysCv.style.top = track.offsetTop + 'px';
            const c = keysCv.getContext('2d');
            c.clearRect(0, 0, keysCv.width, keysCv.height);
            if (!st.keys.length || !st.dur) return;
            const total = inner.offsetWidth, from = tl.scrollLeft;
            c.fillStyle = getComputedStyle(tl).getPropertyValue('--vd-key').trim() || '#888';
            let lastX = -9;
            for (const k of st.keys) {
                const x = k / st.dur * total - from;
                if (x < 0 || x > w || x - lastX < 3) continue;
                lastX = x;
                c.fillRect(Math.round(x * dpr), 0, Math.max(1, Math.round(dpr)), Math.round(h * dpr * 0.28));
            }
        }
        function renderKeyInfo() {
            const snap = toggle(T('An Keyframes einrasten'), st.snap, v => { st.snap = v; renderCutSummary(); });
            snap.classList.add('vd-snap');
            snap.title = T('Ohne Neucodierung kann ein Teil nur an einem Keyframe beginnen. Mit dem Einrasten sitzt die Markierung genau dort.');
            fill(keyInfo, st.editable ? snap : null);
        }
        const timeAt = x => { const r = inner.getBoundingClientRect(); return clamp((x - r.left) / Math.max(1, r.width), 0, 1) * st.dur; };

        /** Welche Kante bestimmt den Anfang eines exportierten Teils? Beim Behalten der Anfang der Markierung, beim Entfernen ihr Ende. */
        const snapEdge = () => (st.cutMode === 'keep' ? 'start' : 'end');
        async function snapSeg(s, edge) {
            if (!st.snap || !st.editable || edge !== snapEdge()) return;
            const k = await keyAt(s[edge], true);
            if (edge === 'start' && k < s.end - MIN_SEG) s.start = k;
            if (edge === 'end' && k > s.start + MIN_SEG) s.end = k;
        }

        let drag = null;
        track.addEventListener('pointerdown', e => {
            if (!st.dur || (e.button != null && e.button > 0)) return;
            const h = e.target.closest('[data-h]'), sg = e.target.closest('[data-seg]');
            const s = sg ? st.segs.find(x => String(x.id) === sg.getAttribute('data-seg')) : null;
            const t = timeAt(e.clientX);
            drag = { mode: s ? (h ? h.getAttribute('data-h') : 'move') : 'seek', s, x: e.clientX, t, start: s ? s.start : 0, end: s ? s.end : 0, moved: false };
            try { track.setPointerCapture(e.pointerId); } catch (e2) { /* egal */ }
            if (st.playable && !video.paused) video.pause();
            if (s && st.sel !== s.id) { st.sel = s.id; paintSegs(); }
            if (drag.mode === 'seek') seek(t);
            e.preventDefault();
        });
        track.addEventListener('pointermove', e => {
            if (!drag) return;
            const t = timeAt(e.clientX), s = drag.s;
            if (Math.abs(e.clientX - drag.x) > 3) drag.moved = true;
            if (drag.mode === 'seek') { seek(t); return; }
            if (!drag.moved) return;
            if (drag.mode === 'start') { s.start = clamp(t, 0, s.end - MIN_SEG); seek(s.start); }
            else if (drag.mode === 'end') { s.end = clamp(t, s.start + MIN_SEG, st.dur); seek(s.end); }
            else { const len = drag.end - drag.start, a = clamp(drag.start + (t - drag.t), 0, st.dur - len); s.start = a; s.end = a + len; }
            paintSegs();
        });
        const dragEnd = async () => {
            if (!drag) return;
            const d = drag;
            drag = null;
            if (d.mode === 'seek') return;
            if (!d.moved) { seek(d.t); return; }
            if (d.mode === 'move') await snapSeg(d.s, snapEdge()); else await snapSeg(d.s, d.mode);
            renderSegs();
        };
        track.addEventListener('pointerup', dragEnd);
        track.addEventListener('pointercancel', dragEnd);
        tl.addEventListener('scroll', drawKeys, { passive: true });
        tl.addEventListener('keydown', e => {
            if (e.key === 'Home') { seek(0); e.preventDefault(); }
            if (e.key === 'End') { seek(st.dur); e.preventDefault(); }
        });
        let ro = null;
        // Die Leiste richtet sich nach dem Platz in der Karte, nicht nach der Breite des Fensters: erst rückt die Zeit in eine eigene Zeile, dann geht der Lautstärkeregler
        const fitBar = () => { const w = bar.clientWidth; if (w) { bar.classList.toggle('is-mid', w < 760); bar.classList.toggle('is-slim', w < 560); } };
        if (window.ResizeObserver) { ro = new ResizeObserver(() => { fitBar(); drawKeys(); }); ro.observe(tl); ro.observe(bar); }

        /* ----- Markierungen (Segmente) ----- */

        function addSeg(start, end, name) {
            const s = { id: ++segSeq, name: name || '', start: clamp(start, 0, st.dur), end: clamp(end, 0, st.dur) };
            st.segs.push(s);
            st.segs.sort((a, b) => a.start - b.start);
            st.sel = s.id;
            return s;
        }
        async function setIn() {
            if (!st.dur) return;
            let t = now();
            if (st.snap && st.editable && snapEdge() === 'start') t = await keyAt(t, false);
            st.pin = t;
            paintSegs();
            CF.toast(T('Anfang gesetzt bei %s. Jetzt zum Ende gehen und Out drücken.', fmtTime(t)), 'info', 2600);
        }
        async function setOut() {
            if (!st.dur) return;
            let t = now();
            const sel = st.segs.find(s => s.id === st.sel);
            if (st.pin != null && t > st.pin + MIN_SEG) {
                const s = addSeg(st.pin, t);
                st.pin = null;
                await snapSeg(s, 'end');
            } else if (st.pin == null && sel && t > sel.start + MIN_SEG) {
                sel.end = t;
                await snapSeg(sel, 'end');
            } else if (st.pin == null && !st.segs.length && t > MIN_SEG) {
                addSeg(0, t);   // nur „Out“ gedrückt: vom Anfang bis hier
            } else {
                CF.toast(st.pin != null ? T('Das Ende muss hinter dem Anfang liegen.') : T('Erst mit „In“ den Anfang markieren.'), 'warn');
                return;
            }
            st.tab = 'cut';
            tabs.set('cut');
            renderPanel();
            paintSegs();
        }
        function playSeg(s) {
            if (fb.on) { seek(s.start); stopAt = s.end; fbPlay(); return; }
            if (!st.playable) { seek(s.start); return; }
            seek(s.start);
            stopAt = s.end;
            video.play().catch(() => {});
        }

        /** Balken auf der Zeitleiste (ohne die Liste neu zu bauen, damit Eingabefelder den Fokus behalten) */
        function paintSegs() {
            const have = new Map([...segLayer.children].map(n => [n.getAttribute('data-seg'), n]));
            st.segs.forEach((s, i) => {
                let n = have.get(String(s.id));
                if (!n) {
                    n = el('div', { class: 'vd-seg', 'data-seg': String(s.id) }, el('span', { class: 'vd-segno' }), el('i', { class: 'vd-h a', 'data-h': 'start' }), el('i', { class: 'vd-h b', 'data-h': 'end' }));
                    segLayer.append(n);
                }
                have.delete(String(s.id));
                n.style.left = pct(s.start);
                n.style.width = (st.dur > 0 ? Math.max(0, (s.end - s.start) / st.dur) * 100 : 0) + '%';
                n.classList.toggle('sel', s.id === st.sel);
                n.firstChild.textContent = String(i + 1);
                const row = panel.querySelector('[data-row="' + s.id + '"]');
                if (row) {
                    row.classList.toggle('sel', s.id === st.sel);
                    const a = row.querySelector('[data-t="start"]'), b = row.querySelector('[data-t="end"]');
                    if (a && document.activeElement !== a) a.value = fmtTime(s.start);
                    if (b && document.activeElement !== b) b.value = fmtTime(s.end);
                }
            });
            have.forEach(n => n.remove());
            paintCut();
            pinEl.hidden = st.pin == null;
            if (st.pin != null) pinEl.style.left = pct(st.pin);
            summaryLater();
        }

        /** Grün bleibt, rot gestreift fällt weg. Ohne Markierung bleibt die Zeitleiste neutral. */
        function paintCut() {
            const kids = [], add = (a, b, no) => {
                if (b - a < 1e-3) return;
                const n = el('div', { class: 'vd-part' + (no ? ' no' : '') });
                n.style.left = pct(a);
                n.style.width = (b - a) / st.dur * 100 + '%';
                kids.push(n);
            };
            if (st.dur > 0 && st.segs.length) {
                let at = 0;
                for (const p of parts()) { add(at, p.start, true); add(Math.max(at, p.start), p.end); at = Math.max(at, p.end); }
                add(at, st.dur, true);
            }
            fill(cutLayer, kids);
            legend.hidden = !kids.length;
        }

        /** Die Teile, die beim Export entstehen: Zeiten der Zeitleiste, aufsteigend */
        function parts() {
            const segs = st.segs.filter(s => s.end - s.start >= MIN_SEG).slice().sort((a, b) => a.start - b.start);
            if (st.cutMode === 'keep') return segs.map((s, i) => ({ start: s.start, end: s.end, name: s.name, no: i + 1 }));
            const out = [];
            let at = 0;
            for (const s of segs) {
                if (s.start - at >= 0.1) out.push({ start: at, end: s.start });
                at = Math.max(at, s.end);
            }
            if (st.dur - at >= 0.1) out.push({ start: at, end: st.dur });
            return out.map((p, i) => Object.assign(p, { name: '', no: i + 1 }));
        }

        /* ----- Bereich „Schneiden“ ----- */

        const cutSummary = el('div', { class: 'vd-summary small', 'data-vd-summary': '' });
        const cutProgress = el('div', { class: 'vd-progress', hidden: true });
        const summaryLater = CF.debounce(() => renderCutSummary(), 120);

        function blocked() {
            if (st.editable) return null;
            if (!st.src) return msg('info', T('Erst ein Video laden.'));
            if (!st.why) return el('p', { class: 'small muted' }, el('span', { class: 'spinner' }), ' ', T('Video wird gelesen …'));
            if (st.why === 'cors' && !st.playable) return msg('warn', T('Der Link ließ sich nicht abspielen. Ist es wirklich ein direkter Link zu einer Videodatei?'));
            if (st.why === 'cors') {
                const a = el('a', { class: 'btn btn-second btn-sm', href: st.src.url, target: '_blank', rel: 'noopener noreferrer', download: '' });
                a.insertAdjacentHTML('beforeend', CF.icon('download'));
                a.append(el('span', { text: T('Datei herunterladen') }));
                return el('div', { class: 'stack', 'data-vd-cors': '' }, msg('info', el('div', { class: 'body' },
                    el('b', { text: T('Abspielen geht, Bearbeiten leider nicht direkt.') }), ' ',
                    T('Der Server dieses Videos erlaubt fremden Seiten nicht, die Datei zu lesen (CORS). Lade sie erst herunter und zieh sie dann hier hinein, danach kannst du schneiden und komprimieren.'))), el('div', {}, a));
            }
            return msg('warn', st.why === 'novideo' ? T('In dieser Datei steckt keine Videospur.') : T('Dieses Format kann hier nicht gelesen werden. Schneiden und Komprimieren klappt mit MP4, MOV, WebM und MKV.'));
        }

        function renderCut() {
            const b = blocked();
            if (b) return [b];
            const mode = seg([['keep', T('Markiertes behalten')], ['remove', T('Markiertes entfernen')]], st.cutMode, v => { st.cutMode = v; renderPanel(); paintSegs(); }, 'full');
            const hint = el('p', { class: 'small muted', text: st.cutMode === 'keep'
                ? T('Jede markierte Szene wird eine eigene Datei.')
                : T('Die markierten Stellen (z. B. Werbung) fallen weg, der Rest bleibt.') });
            const list = el('div', { class: 'vd-seglist' });
            if (!st.segs.length) {
                list.append(el('p', { class: 'small muted vd-empty', text: T('Noch nichts markiert. Geh zum Anfang einer Szene und drück „In“, dann zum Ende und drück „Out“.') }));
            }
            st.segs.forEach((s, i) => {
                const name = input({ class: 'in vd-name', value: s.name, maxlength: 60, placeholder: T('Name (freiwillig)'), 'aria-label': T('Name der Markierung %s', i + 1), oninput: e => { s.name = e.target.value; summaryLater(); } });
                const tIn = (which, label) => input({ class: 'in mono vd-t', value: fmtTime(s[which]), 'data-t': which, inputmode: 'decimal', 'aria-label': label, onchange: async e => {
                    const v = parseTime(e.target.value);
                    if (v != null) {
                        if (which === 'start') s.start = clamp(v, 0, s.end - MIN_SEG); else s.end = clamp(v, s.start + MIN_SEG, st.dur);
                    }
                    e.target.value = fmtTime(s[which]);
                    st.segs.sort((a, c) => a.start - c.start);
                    paintSegs();
                } });
                const setTo = async which => {
                    const t = now();
                    if (which === 'start' && t < s.end - MIN_SEG) s.start = t; else if (which === 'end' && t > s.start + MIN_SEG) s.end = t; else { CF.toast(T('Das Ende muss hinter dem Anfang liegen.'), 'warn'); return; }
                    await snapSeg(s, which);
                    st.sel = s.id;
                    paintSegs();
                };
                list.append(el('div', { class: 'vd-row' + (s.id === st.sel ? ' sel' : ''), 'data-row': String(s.id), onpointerdown: () => { if (st.sel !== s.id) { st.sel = s.id; paintSegs(); } } },
                    el('span', { class: 'vd-no', text: String(i + 1) }), name,
                    el('div', { class: 'vd-rowbtns' },
                        ibtn('play', T('Markierung abspielen'), () => playSeg(s), 'sm'),
                        ibtn('trash', T('Markierung löschen'), () => { st.segs = st.segs.filter(x => x !== s); if (st.sel === s.id) st.sel = null; renderPanel(); paintSegs(); }, 'sm')),
                    el('div', { class: 'vd-times' },
                        el('div', { class: 'vd-pair' }, ibtn('vdStart', T('Anfang auf die aktuelle Stelle setzen'), () => setTo('start'), 'sm'), tIn('start', T('Anfang'))),
                        el('div', { class: 'vd-pair' }, tIn('end', T('Ende')), ibtn('vdEnd', T('Ende auf die aktuelle Stelle setzen'), () => setTo('end'), 'sm')))));
            });
            const join = toggle(T('Zu einer Datei zusammenfügen'), st.join[st.cutMode], v => { st.join[st.cutMode] = v; renderCutSummary(); },
                T('Sonst wird jeder Teil einzeln gespeichert.'));
            const go = btn(T('Verlustfrei exportieren'), 'btn-primary full vd-go', () => exportCut(), 'download', { 'data-vd-export': '' });
            return [mode, hint, list, join, cutSummary, cutProgress, go,
                el('p', { class: 'small muted', text: T('Ohne Neucodierung: Bild und Ton bleiben unverändert, der Export dauert nur Sekunden.') })];
        }

        async function renderCutSummary() {
            if (!st.editable || st.tab !== 'cut') return;
            const gen = st.gen, ps = parts();
            const go = panel.querySelector('[data-vd-export]');
            if (go) go.disabled = !ps.length || !!st.busy;
            if (!ps.length) {
                fill(cutSummary, st.segs.length && st.cutMode === 'remove' ? el('span', { text: T('Es bliebe nichts übrig.') }) : null);
                return;
            }
            const rows = [];
            let total = 0;
            for (const p of ps) {
                const real = await keyAt(p.start, false);
                if (gen !== st.gen) return;
                total += p.end - real;
                const moved = Math.abs(real - p.start) > st.fd / 2;
                rows.push(el('li', {}, el('span', { class: 'mono', text: fmtTime(real) + ' – ' + fmtTime(p.end) }),
                    moved ? el('span', { class: 'vd-moved', text: ' ' + T('(beginnt am Keyframe, %s früher)', (p.start - real).toLocaleString(CF.locale(), { maximumFractionDigits: 2 }) + ' s') }) : null));
            }
            const join = st.join[st.cutMode] && ps.length > 1;
            const est = st.src.size && st.dur ? st.src.size * total / st.dur : 0;
            fill(cutSummary,
                el('strong', { text: join ? T('Es entsteht 1 Datei aus %s Teilen', ps.length) : ps.length === 1 ? T('Es entsteht 1 Datei') : T('Es entstehen %s Dateien', ps.length) }),
                el('span', { class: 'muted', text: ' · ' + fmtDur(total) + (est ? ' · ' + T('etwa %s', fmtSize(est)) : '') }),
                el('ol', { class: 'vd-parts' }, rows),
                est > DISK_FROM && bigMode() === 'folder' ? el('div', { class: 'muted', 'data-vd-folder': '', text: st.outDir
                    ? T('Wird direkt in den Ordner „%s“ geschrieben.', st.outDir.name)
                    : T('Großes Ergebnis: Beim Export fragt der Browser nach einem Ordner und schreibt direkt dorthin.') }) : null);
        }

        /* ----- Verlustfreies Kopieren ----- */

        /**
         * Kopiert die Bereiche (Zeiten der Datei, in Sekunden) ohne Neucodierung hintereinander in eine neue Datei.
         * Jeder Bereich beginnt am Keyframe an oder vor seinem Anfang, sonst wäre das Bild bis zum nächsten Keyframe kaputt.
         * Bild und Ton bekommen dieselbe Verschiebung, bleiben also synchron.
         * opts.strict: Am Ende eines Bereichs erscheint kein Bild von dahinter (dafür fehlen bei B-Frames bis zu drei Bilder davor).
         * Ohne strict geht nichts Markiertes verloren (dafür können bis zu drei Bilder mehr zu sehen sein).
         */
        async function copyRanges(ranges, job, opts) {
            const info = st.info, v = info.v;
            const firstPackets = await Promise.all(info.auds.map(a => new MB.EncodedPacketSink(a).getFirstPacket({ metadataOnly: true }).catch(() => null)));
            const auds = info.auds.filter((a, i) => a.codec && firstPackets[i]);
            if (!v.codec) throw new Error(T('Der Video-Codec dieser Datei wird nicht unterstützt.'));
            const pick = pickContainer(MB, info.format, v.codec, auds.map(a => a.codec));
            if (!pick) throw new Error(T('Der Video-Codec dieser Datei wird nicht unterstützt.'));
            const C = OUT[pick.id];
            const length = ranges.reduce((a, r) => a + r.end - r.start, 0);
            const estimate = st.src.size && st.dur ? st.src.size * length / st.dur : 0;
            const tgt = await makeTarget({ estimate, disk: opts && opts.disk, dir: opts && opts.dir, name: opts && opts.fileName ? opts.fileName(C.ext) : 'video.' + C.ext });
            const out = new MB.Output({ format: C.make(MB, !tgt.disk && estimate < 150e6), target: tgt.target });
            job.cancel = async () => { job.cancelled = true; };
            try {
                const vsrc = new MB.EncodedVideoPacketSource(v.codec);
                out.addVideoTrack(vsrc, { rotation: await v.getRotation(), languageCode: v.languageCode });
                const tracks = [];
                for (const a of auds.filter(x => pick.sup.includes(x.codec))) {
                    const s = new MB.EncodedAudioPacketSource(a.codec);
                    out.addAudioTrack(s, { languageCode: a.languageCode, name: a.name || undefined });
                    tracks.push({ a, s, sink: new MB.EncodedPacketSink(a), cfg: await a.getDecoderConfig(), first: true, end: 0 });
                }
                try { out.setMetadataTags(await st.input.getMetadataTags()); } catch (e) { /* ohne Angaben */ }
                await out.start();
                const vsink = new MB.EncodedPacketSink(v);
                const vcfg = await v.getDecoderConfig();
                let offset = 0, vfirst = true, done = 0;
                const strict = !!(opts && opts.strict);
                for (const r of ranges) {
                    const key = (await vsink.getKeyPacket(r.start)) || (await vsink.getFirstKeyPacket());
                    if (!key) throw new Error(T('In diesem Bereich wurde kein Keyframe gefunden.'));
                    const base = key.timestamp;
                    // Erst nur die Zeiten lesen: Wo endet das Bild dieses Bereichs wirklich? Der Ton hört an derselben Stelle auf.
                    let lastKey = await vsink.getKeyPacket(Math.max(base, r.end - 1e-3), { metadataOnly: true });
                    if (!lastKey || lastKey.timestamp < base) lastKey = key;
                    let vend = lastKey.timestamp, held = 0;
                    for await (const p of vsink.packets(lastKey, undefined, { metadataOnly: true })) {
                        if (p.timestamp < lastKey.timestamp - 1e-6) continue;
                        if (p.timestamp >= r.end - 1e-6) { if (strict || p.type === 'key' || ++held > 32) break; continue; }
                        vend = Math.max(vend, p.timestamp + p.duration);
                        held = 0;
                    }
                    if (!strict) vend = Math.max(vend, Math.min(r.end, vend + 1));   // großzügig: Bilder hinter dem Ende, die noch gebraucht werden, zählen mit (siehe unten)
                    const video$ = (async () => {
                        let pend = [];
                        for await (const p of vsink.packets(key)) {
                            if (job.cancelled) return;
                            if (p.timestamp < base - 1e-6) continue;   // offene Bildgruppe: Bilder, die vor dem Keyframe gezeigt würden
                            if (p.timestamp >= r.end - 1e-6) {
                                // Bild hinter dem Ende (kommt bei B-Frames früher in der Datei als Bilder davor). Streng: hier ist Schluss, es erscheint
                                // nichts von dahinter. Großzügig: behalten, falls ein späteres Paket noch vor dem Ende liegt und dieses Bild braucht.
                                if (strict || p.type === 'key' || pend.length >= 32) break;
                                pend.push(p);
                                continue;
                            }
                            pend.push(p);
                            for (const q of pend) {
                                await vsrc.add(q.clone({ timestamp: q.timestamp - base + offset }), vfirst ? { decoderConfig: vcfg } : undefined);
                                vfirst = false;
                                vend = Math.max(vend, q.timestamp + q.duration);
                            }
                            pend = [];
                            job.progress((done + clamp(p.timestamp - base, 0, r.end - base)) / Math.max(0.001, length));
                        }
                    })();
                    const audio$ = tracks.map(t => (async () => {
                        const from = (await t.sink.getPacket(base)) || (await t.sink.getFirstPacket());
                        if (!from) return;
                        for await (const q of t.sink.packets(from)) {
                            if (job.cancelled) return;
                            const mid = q.timestamp + q.duration / 2;
                            if (mid < base) continue;
                            if (mid >= vend) break;
                            let ts = Math.max(0, q.timestamp - base + offset);
                            if (ts < t.end - q.duration / 2) continue;   // Naht zwischen zwei Bereichen: überlappendes Ton-Paket auslassen
                            ts = Math.max(ts, t.end);
                            await t.s.add(q.clone({ timestamp: ts }), t.first ? { decoderConfig: t.cfg } : undefined);
                            t.first = false;
                            t.end = ts + q.duration;
                        }
                    })());
                    await Promise.all([video$, ...audio$]);
                    if (job.cancelled) break;
                    done += r.end - r.start;
                    offset += vend - base;
                }
                if (job.cancelled) { await out.cancel(); await tgt.discard(); return null; }
                await out.finalize();
                const blob = await tgt.finish(C.mime);
                return { blob, ext: C.ext, dur: offset, discard: tgt.saved ? null : tgt.discard, disk: tgt.disk, saved: tgt.saved, dropped: auds.length - tracks.length };
            } catch (e) {
                try { await out.cancel(); } catch (e2) { /* egal */ }
                await tgt.discard();
                throw e;
            }
        }

        function progressUi(box, label) {
            const bar = el('div', { class: 'vd-bar' }, el('i'));
            const txt = el('span', { class: 'small muted', text: label });
            const job = { cancelled: false, cancel: null, started: Date.now(), progress: null };
            const stop = btn(T('Abbrechen'), 'btn-ghost btn-sm', async () => { stop.disabled = true; if (job.cancel) await job.cancel(); });
            let last = 0;
            job.progress = (p, extra) => {
                const t = Date.now();
                if (p < 1 && t - last < 100) return;
                last = t;
                p = clamp(p, 0, 1);
                bar.firstChild.style.width = (p * 100).toFixed(1) + '%';
                const el2 = (t - job.started) / 1000;
                const left = p > 0.03 && el2 > 1.5 ? el2 * (1 - p) / p : null;
                txt.textContent = (extra || label) + ' · ' + Math.round(p * 100) + ' %' + (left != null && p < 1 ? ' · ' + T('noch etwa %s', fmtDur(left)) : '');
            };
            fill(box, bar, el('div', { class: 'row between' }, txt, stop));
            box.hidden = false;
            return job;
        }

        function setBusy(job) {
            st.busy = job;
            panel.querySelectorAll('.vd-go').forEach(b => { b.disabled = !!job; });
        }

        /** Export der markierten Teile. opts.quiet = nichts herunterladen (Selbsttest) */
        async function exportCut(opts) {
            if (st.busy || !st.editable) return null;
            const ps = parts();
            if (!ps.length) { CF.toast(T('Erst mit „In“ und „Out“ etwas markieren.'), 'warn'); return null; }
            const join = st.join[st.cutMode] && ps.length > 1;
            const stem = baseName(st.src.name);
            const groups = join ? [ps] : ps.map(p => [p]);
            const total = st.src.size && st.dur ? st.src.size * ps.reduce((a, p) => a + p.end - p.start, 0) / st.dur : 0;
            const dir = await askFolder(total, opts);
            if (dir === false) { CF.toast(T('Kein Ordner gewählt, der Export wurde nicht gestartet.'), 'warn', 4000); return null; }
            const job = progressUi(cutProgress, T('Wird geschnitten'));
            setBusy(job);
            clearResults();
            const made = [];
            let dropped = 0;
            try {
                for (let i = 0; i < groups.length; i++) {
                    const g = groups[i];
                    const sub = { cancelled: false, cancel: null, progress: p => job.progress((i + p) / groups.length, groups.length > 1 ? T('Teil %s von %s', i + 1, groups.length) : null) };
                    job.cancel = async () => { job.cancelled = true; sub.cancelled = true; };
                    const label = join ? (st.cutMode === 'remove' ? T('geschnitten') : T('zusammen')) : (cleanName(g[0].name) || T('teil%s', g[0].no));
                    const fileName = ext => stem + '_' + label + '.' + ext;
                    const r = await copyRanges(g.map(p => ({ start: p.start + st.t0, end: p.end + st.t0 })), sub, Object.assign({ strict: st.cutMode === 'remove' }, opts, { dir, fileName }));
                    if (!r || job.cancelled) break;
                    dropped = Math.max(dropped, r.dropped);
                    made.push(addResult(fileName(r.ext), r));
                }
                job.progress(1);
            } catch (e) {
                if (window.console) console.error(e);
                CF.toast(T('Der Export ist fehlgeschlagen: %s', explain(e)), 'bad', 9000);
            }
            cutProgress.hidden = true;
            setBusy(null);
            renderResults(dropped ? T('Hinweis: %s Tonspur(en) passten nicht in das Zielformat und fehlen.', dropped) : '');
            renderCutSummary();
            if (made.length && !job.cancelled) {
                doneToast(made, dir);
                if (!(opts && opts.quiet)) downloadAll(made);
            }
            return made;
        }

        /* ----- Bereich „Komprimieren“ ----- */

        const cmpProgress = el('div', { class: 'vd-progress', hidden: true });
        const cmpEstimate = el('div', { class: 'vd-summary small', 'data-vd-estimate': '' });
        const cmpResult = el('div', { class: 'vd-compare', hidden: true });

        /** Zielgröße in Bildpunkten: „720p“ meint die kürzere Seite, die Form bleibt erhalten, größer als das Original wird es nie */
        function targetSize() {
            const { w, h } = st.info, short = Math.min(w, h);
            const p = st.cmp.res === 'orig' ? short : Math.min(short, Number(st.cmp.res));
            const f = p / short;
            return { w: even(w * f), h: even(h * f), p };
        }
        function videoBitrate() {
            if (st.cmp.preset === 'manual') return clamp(Number(st.cmp.kbit) || 2500, 100, 100000) * 1000;
            const { w, h } = targetSize();
            const fps = clamp(st.info.fps, 10, 60);
            return Math.round(clamp(w * h * fps * BPP[st.cmp.preset] * (CODEC_GAIN[st.cmp.codec] || 1), 150e3, 60e6));
        }

        function renderCmp() {
            const b = blocked();
            if (b) return [b];
            const c = st.cmp, hw = st.hw;
            if (!hw.webcodecs) return [msg('info', T('Zum Komprimieren fehlt diesem Browser die Technik (WebCodecs). Schneiden klappt trotzdem. Mit einem aktuellen Chrome, Edge oder Safari geht beides.'))];
            if (!st.info.canDecode) return [msg('info', T('Dieser Browser kann den Codec des Videos (%s) nicht dekodieren. Schneiden klappt trotzdem.', CODECS[st.info.vcodec] || st.info.vcodec || '?'))];
            const short = Math.min(st.info.w, st.info.h);
            const resOpts = [['orig', T('Original (%s)', st.info.w + ' × ' + st.info.h)]].concat([1080, 720, 480].filter(p => p < short).map(p => [String(p), p + 'p']));
            if (!resOpts.some(o => o[0] === c.res)) c.res = 'orig';
            const usable = ['avc', 'hevc', 'av1', 'vp9'].filter(k => hw.soft[k]);
            if (!usable.includes(c.codec)) c.codec = usable[0] || 'avc';
            const codecOpts = ['avc', 'hevc', 'av1', 'vp9'].filter(k => k !== 'vp9' || hw.soft.vp9).map(k => [k,
                CODECS[k] + (k === 'avc' ? ' · ' + T('läuft überall') : k === 'vp9' ? ' · WebM' : '') + (hw.enc[k] ? ' · GPU' : '') + (hw.soft[k] ? '' : ' · ' + T('hier nicht möglich'))]);
            const resSel = select(resOpts, c.res, v => { c.res = v; c.resTouched = true; renderEstimate(); }, { 'data-vd-res': '' });
            const preSel = select([['compact', T('WhatsApp / Kompakt')], ['balanced', T('Ausgewogen (gute Qualität)')], ['high', T('Hohe Qualität')], ['manual', T('Eigene Bitrate')]], c.preset, v => {
                c.preset = v;
                // Kompakt heißt meist „soll klein werden“: dann reichen 720p, solange niemand selbst eine Größe gewählt hat
                if (v === 'compact' && !c.resTouched && short > 720) c.res = '720';
                renderPanel();
            }, { 'data-vd-preset': '' });
            const codecSel = select(codecOpts, c.codec, v => { c.codec = v; renderEstimate(); }, { 'data-vd-codec': '' });
            [...codecSel.options].forEach(o => { o.disabled = !hw.soft[o.value]; });
            const kbit = input({ type: 'number', min: 100, max: 100000, step: 100, value: c.kbit, inputmode: 'numeric', oninput: e => { c.kbit = Number(e.target.value); renderEstimate(); } });
            const go = btn(T('Komprimieren starten'), 'btn-primary full vd-go', () => compress(), 'vdShrink', { 'data-vd-compress': '' });
            go.disabled = !!st.busy || !usable.length;
            setTimeout(renderEstimate, 0);
            return [el('div', { class: 'vd-form' }, field(T('Auflösung'), resSel), field(T('Qualität'), preSel),
                c.preset === 'manual' ? field(T('Video-Bitrate'), kbit, 'kbit/s') : null, field(T('Codec'), codecSel)),
                aqBox, cmpEstimate, cmpProgress, go, cmpResult];
        }

        function renderEstimate() {
            if (!st.editable || st.tab !== 'cmp') return;
            const { w, h } = targetSize(), vb = videoBitrate();
            const ab = st.info.auds.length ? AUDIO_RATE[st.cmp.preset] : 0;
            const est = (vb + ab) / 8 * st.dur;
            const src = st.src.size;
            fill(cmpEstimate,
                el('strong', { text: T('Ergebnis etwa %s', fmtSize(est)) }),
                el('span', { class: 'muted', text: (src ? ' · ' + T('vorher %s', fmtSize(src)) : '') + ' · ' + w + ' × ' + h + ' · ' + (vb / 1e6).toLocaleString(CF.locale(), { maximumFractionDigits: 1 }) + ' Mbit/s' }),
                src && est > src * 0.95 ? el('div', { class: 'vd-moved', text: T('Das wäre nicht kleiner als das Original. Wähle eine kleinere Auflösung oder Qualität.') }) : null);
            renderAq();
        }

        /* ----- Auto-Qualität: an kurzen Proben messen, welche Bitrate je Codec das Qualitätsziel gerade hält -----
           Vorbild ist das Auto-CQ von NVENCForge, hier in klein: Proben wählen (die schwerste Szene ist immer dabei), mit dem echten
           Kodierer des Browsers bei zwei Bitraten kodieren, gegen das gleich skalierte Original messen (SSIM), die passende Bitrate
           ausrechnen und nachmessen. Das Ziel ist eine Untergrenze: Vorgeschlagen wird die kleinste gemessene Bitrate, die es hält. */
        const aqBox = el('div', { class: 'vd-aq', 'data-vd-aq': '' });
        const aqPreset = () => (st.cmp.preset === 'manual' ? (st.aq && st.aq.preset) || 'balanced' : st.cmp.preset);
        const aqKey = () => { const { w, h } = targetSize(); return w + 'x' + h + ':' + aqPreset(); };
        const presetBitrate = (preset, codec) => { const { w, h } = targetSize(); return w * h * clamp(st.info.fps, 10, 60) * BPP[preset] * (CODEC_GAIN[codec] || 1); };

        /** Bis zu drei Probenfenster: das schwerste (meiste Daten je Sekunde) und zwei gewöhnlichere, jeweils ab einem Keyframe */
        async function aqWindows() {
            const { t0, v } = st.info, dur = st.dur;
            if (dur <= AQ_LEN * 1.5) return [{ start: t0, end: t0 + dur }];
            const sink = new MB.EncodedPacketSink(v), n = Math.min(12, Math.floor(dur / AQ_LEN)), cand = [];
            for (let i = 0; i < n; i++) {
                const key = await sink.getKeyPacket(t0 + dur * (i + 0.5) / n, { metadataOnly: true }).catch(() => null);
                if (!key) continue;
                const start = Math.max(t0, key.timestamp);
                if (start + AQ_LEN > t0 + dur || cand.some(c => Math.abs(c.start - start) < AQ_LEN)) continue;
                let bytes = 0, count = 0;
                for await (const pk of sink.packets(key, undefined, { metadataOnly: true })) {
                    if (pk.timestamp >= start + AQ_LEN || ++count > 400) break;
                    bytes += pk.byteLength;
                }
                cand.push({ start, end: start + AQ_LEN, bytes });
            }
            if (!cand.length) return [{ start: t0, end: t0 + Math.min(dur, AQ_LEN) }];
            cand.sort((a, b) => b.bytes - a.bytes);
            const pick = [cand[0]];
            for (const i of [Math.floor(cand.length / 2), Math.floor(cand.length / 4)]) if (i > 0 && !pick.includes(cand[i])) pick.push(cand[i]);
            return pick;
        }

        /** Vergleichsbilder des Originals je Fenster (jedes AQ_EVERY-te Bild, auf die Vergleichsgröße skaliert) */
        async function aqReference(wins, cw, ch, job) {
            const sink = new MB.CanvasSink(st.info.v, { width: cw, height: ch, fit: 'fill', poolSize: 2 });
            for (const win of wins) {
                win.ref = [];
                let i = 0;
                for await (const fr of sink.canvases(win.start, win.end)) {
                    if (job.cancelled) return;
                    if (i++ % AQ_EVERY === 0) win.ref.push(lumaOf(fr.canvas));
                }
            }
        }

        /** Eine Messung: alle Fenster mit dieser Bitrate kodieren und mit dem Original vergleichen → { b, db, secs, video } */
        async function aqMeasure(codec, bitrate, wins, size, accel, job) {
            const C = OUT[codec === 'vp9' ? 'webm' : 'mp4'];
            // Der Schnitt trifft nicht immer genau dasselbe erste Bild: Für −1, 0 und +1 Bild Versatz mitrechnen, der beste zählt
            const acc = [0, 0, 0], cnt = [0, 0, 0];
            let secs = 0, video = 0;
            for (const win of wins) {
                const out = new MB.Output({ format: C.make(MB, false), target: new MB.BufferTarget() });
                const conv = await MB.Conversion.init({
                    input: st.input, output: out, showWarnings: false, trim: { start: win.start, end: win.end },
                    video: { codec, bitrate, width: size.w, height: size.h, fit: 'fill', hardwareAcceleration: accel, forceTranscode: true },
                    audio: { discard: true },
                });
                if (!conv.isValid) throw new Error(T('Dieses Video lässt sich hier nicht umwandeln.'));
                job.cancel = async () => { job.cancelled = true; await conv.cancel().catch(() => {}); };
                const t = Date.now();
                try { await conv.execute(); } catch (e) { if (job.cancelled) return null; throw e; }
                if (job.cancelled) return null;
                secs += (Date.now() - t) / 1000;
                video += win.end - win.start;
                const inp = new MB.Input({ source: new MB.BufferSource(out.target.buffer), formats: MB.ALL_FORMATS });
                try {
                    const sink = new MB.CanvasSink(await inp.getPrimaryVideoTrack(), { width: size.cw, height: size.ch, fit: 'fill', poolSize: 2 });
                    let j = 0;
                    for await (const fr of sink.canvases()) {
                        for (let off = -1; off <= 1; off++) {
                            const i = j - off;
                            if (i < 0 || i % AQ_EVERY || !win.ref[i / AQ_EVERY]) continue;
                            acc[off + 1] += ssim(win.ref[i / AQ_EVERY], lumaOf(fr.canvas), size.cw, size.ch);
                            cnt[off + 1]++;
                        }
                        j++;
                    }
                } finally { try { inp.dispose(); } catch (e) { /* egal */ } }
                job.step();
            }
            const best = Math.max(...acc.map((a, k) => (cnt[k] ? a / cnt[k] : 0)));
            return { b: bitrate, db: ssimDb(best), secs, video };
        }

        /** Bitrate suchen, die das Ziel hält: zwei Anker, daraus rechnen, nachmessen, bei Bedarf ein Schritt nach */
        async function aqSearch(codec, target, wins, size, job) {
            const hwOk = await MB.canEncodeVideo(codec, { width: size.w, height: size.h, bitrate: 4e6, hardwareAcceleration: 'prefer-hardware' }).catch(() => false);
            let accel = hwOk ? 'prefer-hardware' : 'no-preference';
            const base = presetBitrate('balanced', codec), lo = Math.max(100e3, base / 10);
            // Mehr als das Original braucht niemand (bei gleicher Bildgröße)
            const srcRate = st.src.size && st.dur ? st.src.size * 8 / st.dur : Infinity;
            const hi = Math.max(lo * 2, Math.min(base * 4, 60e6, size.w === st.info.w ? srcRate : Infinity));
            const round = b => Math.round(clamp(b, lo, hi) / 50e3) * 50e3;
            const pts = [];
            const measure = async b => {
                b = round(b);
                const known = pts.find(p => p.b === b);
                if (known) return known;
                let m;
                try { m = await aqMeasure(codec, b, wins, size, accel, job); } catch (e) {
                    if (accel !== 'prefer-hardware' || job.cancelled) throw e;
                    accel = 'no-preference';   // die Grafikkarte ist ausgestiegen: weiter mit dem Prozessor
                    m = await aqMeasure(codec, b, wins, size, accel, job);
                }
                if (m) pts.push(m);
                return m;
            };
            /** Aus den zwei Messpunkten, die dem Ziel am nächsten liegen: Qualität wächst etwa gleichmäßig mit dem Logarithmus der Bitrate */
            const guess = () => {
                const near = pts.slice().sort((a, b) => Math.abs(a.db - target) - Math.abs(b.db - target));
                const p = near[0], q = near[1];
                const slope = Math.max(0.8, (p.db - q.db) / (Math.log(p.b) - Math.log(q.b)) || 0);
                return Math.exp(Math.log(p.b) + (target - p.db) / slope);
            };
            const a = await measure(Math.min(base, hi));
            if (!a) return null;
            if (!await measure(a.db >= target ? a.b / 2.5 : a.b * 2)) return null;
            for (let i = 0; i < 3; i++) {
                const ok = pts.filter(p => p.db >= target).sort((x, y) => x.b - y.b)[0];
                const next = round(guess() * (i ? 1.08 : 1.04));   // knapp darüber zielen, das Ziel ist eine Untergrenze
                // Fertig, wenn ein Punkt das Ziel hält und der nächste Versuch kaum noch etwas sparen würde
                if (pts.some(p => p.b === next) || (ok && i && next > ok.b * 0.88)) break;
                if (!await measure(next)) return null;
            }
            const ok = pts.filter(p => p.db >= target - 0.15).sort((x, y) => x.b - y.b)[0];
            const top = pts.slice().sort((x, y) => y.db - x.db)[0];
            const pick = ok || top, speed = pts.reduce((n, p) => n + p.video, 0) / Math.max(0.01, pts.reduce((n, p) => n + p.secs, 0));
            return { codec, kbit: Math.round(pick.b / 1000), db: pick.db, hit: !!ok, gpu: accel === 'prefer-hardware', speed, tries: pts.length };
        }

        async function autoQuality(opts) {
            if (st.busy || !st.editable) return null;
            const preset = aqPreset(), target = AQ_TARGET[preset], { w, h } = targetSize();
            const f = Math.min(1, AQ_SIDE / Math.max(w, h));
            const size = { w, h, cw: Math.max(16, Math.round(w * f / 8) * 8), ch: Math.max(16, Math.round(h * f / 8) * 8) };
            const want = (opts && opts.codecs) || ['avc', 'hevc', 'av1', 'vp9'].filter(k => st.hw.soft[k] && (k !== 'vp9' || st.cmp.codec === 'vp9'));
            const codecs = want.slice().sort((x, y) => (y === st.cmp.codec) - (x === st.cmp.codec));
            const job = progressUi(cmpProgress, T('Qualität wird gemessen'));
            setBusy(job);
            const aq = { key: aqKey(), preset, rows: [] };
            try {
                const wins = await aqWindows();
                let done = 0;
                const total = codecs.length * 4 * wins.length + 1;
                let label = T('Proben werden vorbereitet');
                job.step = () => job.progress(Math.min(0.99, ++done / total), label);
                job.cancel = async () => { job.cancelled = true; };
                job.progress(0, label);
                await aqReference(wins, size.cw, size.ch, job);
                job.step();
                for (let i = 0; i < codecs.length && !job.cancelled; i++) {
                    label = T('%s wird gemessen', CODECS[codecs[i]]);
                    done = i * 4 * wins.length + 1;
                    job.progress(done / total, label);
                    try {
                        const r = await aqSearch(codecs[i], target, wins, size, job);
                        if (r) aq.rows.push(r);
                    } catch (e) {
                        if (job.cancelled) break;
                        if (window.console) console.warn('Video: Messung für ' + codecs[i] + ' fehlgeschlagen', e);
                        aq.rows.push({ codec: codecs[i], failed: explain(e) });
                    }
                }
            } catch (e) {
                if (window.console) console.error(e);
                if (!job.cancelled) CF.toast(T('Die Messung ist fehlgeschlagen: %s', explain(e)), 'bad', 9000);
            }
            cmpProgress.hidden = true;
            setBusy(null);
            if (!job.cancelled && aq.rows.length) st.aq = aq;
            renderPanel();
            return job.cancelled ? null : aq;
        }

        function aqApply(r) {
            Object.assign(st.cmp, { codec: r.codec, preset: 'manual', kbit: r.kbit });
            renderPanel();
            CF.toast(T('%s mit %s übernommen', CODECS[r.codec], fmtRate(r.kbit)), 'ok', 2500);
        }
        const fmtRate = kbit => (kbit >= 1000 ? (kbit / 1000).toLocaleString(CF.locale(), { maximumFractionDigits: 1 }) + ' Mbit/s' : kbit + ' kbit/s');

        function renderAq() {
            const names = { compact: T('WhatsApp / Kompakt'), balanced: T('Ausgewogen (gute Qualität)'), high: T('Hohe Qualität') };
            const go = btn(st.aq ? T('Neu messen') : T('Optimale Bitrate messen'), 'btn-ghost full', () => autoQuality(), 'vdChip', { 'data-vd-aqgo': '' });
            go.disabled = !!st.busy;
            const hint = el('p', { class: 'small muted', text: T('Kodiert kurze Proben deines Videos und vergleicht sie mit dem Original. So findet sich je Codec die kleinste Bitrate, die das Ziel „%s“ hält.', names[aqPreset()]) });
            if (!st.aq) return fill(aqBox, go, hint);
            const stale = st.aq.key !== aqKey();
            const good = st.aq.rows.filter(r => !r.failed), best = good.slice().sort((a, b) => a.kbit - b.kbit)[0];
            const ab = st.info.auds.length ? AUDIO_RATE.manual : 0, src = st.src.size;
            fill(aqBox,
                el('h4', { text: T('Gemessen für „%s“', names[st.aq.preset]) }),
                stale ? el('p', { class: 'small vd-moved', text: T('Auflösung oder Qualität haben sich seitdem geändert. Miss neu, damit die Werte passen.') }) : null,
                el('div', { class: 'vd-aqrows' }, st.aq.rows.map(r => {
                    if (r.failed) return el('div', { class: 'vd-aqrow' }, el('div', {}, el('strong', { text: CODECS[r.codec] }), el('small', { class: 'muted', text: T('Messung nicht möglich') })));
                    const est = (r.kbit * 1000 + ab) / 8 * st.dur, pct = src ? Math.round((est / src - 1) * 100) : null;
                    const on = st.cmp.preset === 'manual' && st.cmp.codec === r.codec && Number(st.cmp.kbit) === r.kbit;
                    return el('div', { class: 'vd-aqrow' + (r === best ? ' best' : '') + (on ? ' on' : ''), 'data-vd-aqrow': r.codec },
                        el('div', {},
                            el('strong', { text: CODECS[r.codec] + ' · ' + fmtRate(r.kbit) }),
                            r === best && good.length > 1 ? el('span', { class: 'vd-tag', text: T('kleinste Datei') }) : null,
                            el('small', { class: 'muted', text: T('etwa %s', fmtSize(est)) + (pct != null ? ' (' + (pct > 0 ? '+' : '') + pct + ' %)' : '')
                                + ' · ' + (r.gpu ? 'GPU' : 'CPU') + ' · ' + T('dauert etwa %s', fmtDur(Math.max(1, st.dur / Math.max(0.01, r.speed))))
                                + (r.hit ? '' : ' · ' + T('Ziel nicht ganz erreicht')) })),
                        btn(on ? T('Gewählt') : T('Übernehmen'), 'btn-sm ' + (on ? 'btn-ghost' : 'btn-primary'), () => aqApply(r), null, { 'data-vd-aqpick': r.codec }));
                })),
                go);
        }

        /** Ton: unverändert übernehmen, wenn er ins Ziel passt, sonst AAC (MP4) oder Opus neu kodieren */
        async function audioPlan(containerId, preset) {
            const a = st.info.auds[0];
            if (!a) return { opt: { discard: true }, note: '' };
            const sup = OUT[containerId].make(MB, false).getSupportedCodecs();
            const fits = a.codec && sup.includes(a.codec) && (containerId !== 'mp4' || a.codec === 'aac' || a.codec === 'opus' || a.codec === 'mp3');
            if (fits && preset !== 'compact') return { opt: {}, note: '' };
            const want = containerId === 'webm' ? ['opus', 'vorbis'] : ['aac', 'opus'];
            const canDec = await a.canDecode().catch(() => false);
            const codec = canDec ? await MB.getFirstEncodableAudioCodec(want.filter(c => sup.includes(c)), { bitrate: AUDIO_RATE[preset] }).catch(() => null) : null;
            if (codec) return { opt: { codec, bitrate: AUDIO_RATE[preset], forceTranscode: preset === 'compact' && codec !== a.codec ? true : undefined }, note: '' };
            if (fits) return { opt: {}, note: '' };
            return { opt: { discard: true }, note: T('Der Ton konnte in diesem Browser nicht umgewandelt werden und fehlt im Ergebnis.') };
        }

        /** Neu kodieren. over = Einstellungen überschreiben, opts.quiet = nichts herunterladen (Selbsttest) */
        async function compress(over, opts) {
            if (st.busy || !st.editable) return null;
            Object.assign(st.cmp, over || {});
            const c = st.cmp, { w, h, p } = targetSize(), bitrate = videoBitrate();
            const cid = c.codec === 'vp9' ? 'webm' : 'mp4';
            const C = OUT[cid];
            const estimate = (bitrate + AUDIO_RATE[c.preset]) / 8 * st.dur;
            const outName = baseName(st.src.name) + '_' + (c.res === 'orig' ? T('komprimiert') : p + 'p') + '.' + C.ext;
            const dir = await askFolder(estimate, opts);
            if (dir === false) { CF.toast(T('Kein Ordner gewählt, der Export wurde nicht gestartet.'), 'warn', 4000); return null; }
            const job = progressUi(cmpProgress, T('Wird komprimiert'));
            setBusy(job);
            cmpResult.hidden = true;
            clearResults();
            let made = null, used = 'CPU';
            try {
                const plan = await audioPlan(cid, c.preset);
                const hwOk = await MB.canEncodeVideo(c.codec, { width: w, height: h, bitrate, hardwareAcceleration: 'prefer-hardware' }).catch(() => false);
                const softOk = hwOk || await MB.canEncodeVideo(c.codec, { width: w, height: h, bitrate }).catch(() => false);
                if (!softOk) throw new Error(T('%s in %s kann dieser Browser nicht kodieren. Wähle eine kleinere Auflösung oder einen anderen Codec.', CODECS[c.codec], w + ' × ' + h));
                const run = async accel => {
                    const tgt = await makeTarget({ estimate, disk: opts && opts.disk, dir, name: outName });
                    const out = new MB.Output({ format: C.make(MB, !tgt.disk && estimate < 150e6), target: tgt.target });
                    try {
                        const conv = await MB.Conversion.init({
                            input: st.input, output: out, showWarnings: false,
                            video: { codec: c.codec, bitrate, width: w, height: h, fit: 'fill', hardwareAcceleration: accel, forceTranscode: true },
                            audio: plan.opt,
                        });
                        if (!conv.isValid) throw new Error(T('Dieses Video lässt sich hier nicht umwandeln.'));
                        conv.onProgress = pr => job.progress(pr, accel === 'prefer-hardware' ? T('Wird komprimiert (GPU)') : T('Wird komprimiert (CPU)'));
                        job.cancel = async () => { job.cancelled = true; await conv.cancel(); };
                        await conv.execute();
                        if (job.cancelled) { await tgt.discard(); return null; }
                        return { blob: await tgt.finish(C.mime), ext: C.ext, dur: st.dur, discard: tgt.saved ? null : tgt.discard, disk: tgt.disk, saved: tgt.saved };
                    } catch (e) {
                        try { await out.cancel(); } catch (e2) { /* egal */ }
                        await tgt.discard();
                        if (job.cancelled || e instanceof MB.ConversionCanceledError) return null;
                        throw e;
                    }
                };
                let r = null;
                if (hwOk) {
                    used = 'GPU';
                    try { r = await run('prefer-hardware'); } catch (e) {
                        if (window.console) console.warn('Video: Grafikkarte ist ausgestiegen, weiter mit dem Prozessor', e);
                        used = 'CPU';
                        job.started = Date.now();
                        r = await run('no-preference');
                    }
                } else r = await run('no-preference');
                if (r) {
                    job.progress(1);
                    made = addResult(outName, r);
                    made.used = used;
                    made.note = plan.note;
                    made.w = w;
                    made.h = h;
                }
            } catch (e) {
                if (window.console) console.error(e);
                CF.toast(T('Das Komprimieren ist fehlgeschlagen: %s', explain(e)), 'bad', 9000);
            }
            cmpProgress.hidden = true;
            setBusy(null);
            if (made) {
                const before = st.src.size, after = made.blob.size, secs = (Date.now() - job.started) / 1000;
                const change = before ? Math.round((after / before - 1) * 100) : null;
                fill(cmpResult,
                    el('div', { class: 'vd-cmpnums' },
                        el('div', {}, el('small', { text: T('Vorher') }), el('strong', { text: before ? fmtSize(before) : '?' })),
                        el('div', { class: 'vd-arrow', text: '→' }),
                        el('div', {}, el('small', { text: T('Nachher') }), el('strong', { text: fmtSize(after) })),
                        change != null ? el('div', { class: 'vd-pct' + (change < 0 ? ' ok' : ' warn'), text: (change > 0 ? '+' : '') + change + ' %' }) : null),
                    el('p', { class: 'small muted', text: T('Kodiert mit %s in %s', used === 'GPU' ? T('der Grafikkarte') : T('dem Prozessor'), fmtDur(secs)) + (made.note ? ' · ' + made.note : '') }));
                cmpResult.hidden = false;
                renderResults(made.note);
                doneToast([made], dir);
                if (!(opts && opts.quiet)) downloadAll([made]);
            } else renderResults('');
            const go = panel.querySelector('[data-vd-compress]');
            if (go) go.disabled = false;
            return made;
        }

        /* ----- Ergebnisse ----- */

        /**
         * Großes Ergebnis? Dann fragt der Browser nach einem Ordner, in den direkt geschrieben wird (Chrome, Edge am Computer).
         * Muss gleich auf den Klick folgen. Liefert den Ordner, null (ohne Ordner weiter) oder false (Besucher hat abgebrochen).
         */
        async function askFolder(estimate, opts) {
            if (opts && 'dir' in opts) return opts.dir;
            if (estimate <= DISK_FROM || bigMode() !== 'folder' || (opts && opts.quiet)) return null;
            if (st.outDir) {
                try { if ((await st.outDir.queryPermission({ mode: 'readwrite' })) === 'granted') return st.outDir; } catch (e) { /* neu fragen */ }
            }
            try {
                st.outDir = await window.showDirectoryPicker({ id: 'smvideo', mode: 'readwrite', startIn: 'videos' });
                return st.outDir;
            } catch (e) {
                st.outDir = null;
                return e && e.name === 'AbortError' ? false : null;   // anderes Problem (z. B. vom Browser verboten): dann über den Browser-Speicher
            }
        }
        /** Fehler in verständliche Worte fassen */
        function explain(e) {
            if (e && e.vdFull != null) return T('Im Zwischenspeicher des Browsers ist zu wenig Platz (frei: %s). Mit Chrome oder Edge am Computer wird direkt in einen Ordner geschrieben, dann gibt es keine Grenze.', fmtSize(e.vdFull));
            if (e && (e.name === 'QuotaExceededError' || /quota/i.test(e.message || ''))) return T('Der Speicherplatz reicht nicht für das Ergebnis.');
            if (e && e.name === 'NotAllowedError') return T('Der Browser hat das Schreiben in den Ordner nicht erlaubt.');
            return (e && e.message) || String(e);
        }
        function doneToast(made, dir) {
            if (made.some(m => m.saved)) CF.toast(made.length === 1 ? T('Gespeichert im Ordner „%s“', dir.name) : T('%s Dateien gespeichert im Ordner „%s“', made.length, dir.name), 'ok', 5000);
            else CF.toast(made.length === 1 ? T('Fertig: 1 Datei') : T('Fertig: %s Dateien', made.length), 'ok');
        }

        function addResult(name, r) {
            const res = { name: r.saved || name, blob: r.blob, url: r.saved ? '' : URL.createObjectURL(r.blob), dur: r.dur, discard: r.discard, disk: r.disk, saved: !!r.saved };
            st.results.push(res);
            return res;
        }
        /** Speicher freigeben: Adressen der Ergebnisse, ihre Daten und Dateien im privaten Speicher des Browsers. Im Ordner Gespeichertes bleibt. */
        function clearResults() {
            for (const r of st.results) {
                if (r.url) URL.revokeObjectURL(r.url);
                r.blob = null;
                if (r.discard) r.discard();
            }
            st.results = [];
            resBox.hidden = true;
            resBox.replaceChildren();
        }
        function download(r) {
            const a = el('a', { href: r.url, download: r.name });
            document.body.append(a);
            a.click();
            a.remove();
        }
        /** Einzeln und mit Abstand, sonst sperrt der Browser mehrere Downloads auf einmal */
        async function downloadAll(list) {
            let n = 0;
            for (const r of list) {
                if (r.saved) continue;
                if (n++) await CF.sleep(700);
                if (st.results.includes(r)) download(r);
            }
        }
        function renderResults(note) {
            if (!st.results.length) { resBox.hidden = true; return; }
            const rows = st.results.map(r => {
                let a;
                if (r.saved) {
                    a = el('span', { class: 'badge ok vd-saved' });
                    a.insertAdjacentHTML('beforeend', CF.icon('check'));
                    a.append(el('span', { text: T('gespeichert') }));
                } else {
                    a = el('a', { class: 'btn btn-second btn-sm', href: r.url, download: r.name, title: T('Herunterladen') });
                    a.insertAdjacentHTML('beforeend', CF.icon('download'));
                    a.append(el('span', { text: T('Herunterladen') }));
                }
                return el('div', { class: 'vd-res', 'data-vd-result': r.name }, el('div', { class: 'vd-resname' }, el('strong', { text: r.name }), el('small', { class: 'muted', text: fmtSize(r.blob.size) + ' · ' + fmtDur(r.dur) })), a);
            });
            const saved = st.results.some(r => r.saved), loose = st.results.some(r => !r.saved);
            fill(resBox, el('div', { class: 'card tight' },
                el('div', { class: 'row between' }, el('h3', { text: T('Fertige Dateien') }), btn(T('Leeren'), 'btn-ghost btn-sm', () => { clearResults(); cmpResult.hidden = true; }, 'trash')),
                note ? el('p', { class: 'small vd-moved', text: note }) : null, rows,
                saved && st.outDir ? el('p', { class: 'small muted', text: T('Die Dateien liegen fertig im Ordner „%s“.', st.outDir.name) }) : null,
                loose ? el('p', { class: 'small muted', text: T('Die Downloads starten von selbst. Falls der Browser nachfragt, mehrere Downloads erlauben oder die Knöpfe benutzen.') }) : null));
            resBox.hidden = false;
        }

        /* ----- Anzeige ----- */

        function renderSource() {
            if (!st.src) { srcBar.hidden = true; return; }
            const i = st.info, bits = [];
            if (st.src.size) bits.push(fmtSize(st.src.size));
            if (i) {
                bits.push(i.w + ' × ' + i.h, (CODECS[i.vcodec] || i.vcodec || '?') + (i.acodec ? ' + ' + String(i.acodec).toUpperCase() : ' · ' + T('ohne Ton')),
                    (Math.round(i.fps * 100) / 100).toLocaleString(CF.locale()) + ' fps');
            } else if (video.videoWidth) bits.push(video.videoWidth + ' × ' + video.videoHeight);
            if (st.dur) bits.push(fmtDur(st.dur));
            const ico = el('span', { class: 'vd-srcico' });
            ico.insertAdjacentHTML('beforeend', CF.icon(st.src.kind === 'url' ? 'link' : 'vdFilm'));
            fill(srcBar, ico, el('div', { class: 'vd-srctext' }, el('strong', { text: st.src.name }), el('small', { class: 'muted', text: bits.join(' · ') })),
                btn(T('Anderes Video'), 'btn-second btn-sm', () => { if (st.busy) return; unload(); open.classList.remove('compact'); work.hidden = true; fill(notes); renderSource(); }, 'refresh'));
            srcBar.hidden = false;
        }
        function renderNotes() {
            const list = [];
            const size = st.src ? st.src.size : 0, mode = bigMode();
            if (size > BIG_FILE && mode === 'folder') {
                list.push(msg('info', T('Große Datei (%s): Beim Export wählst du einen Ordner, das Ergebnis wird direkt dorthin geschrieben. Eine Größengrenze gibt es so nicht, es zählt nur der freie Platz auf der Festplatte.', fmtSize(size))));
            } else if (mode === 'store' && size > DISK_FROM && (size > BIG_FILE || (st.free != null && size * 2.1 > st.free))) {
                list.push(msg(st.free != null && size * 2.1 > st.free ? 'warn' : 'info', st.free != null
                    ? T('Große Datei (%s): Dieser Browser lagert große Ergebnisse in seinem eigenen Speicher zwischen. Frei sind dort %s, das reicht für Ergebnisse bis etwa %s. Ohne Grenze geht es mit Chrome oder Edge am Computer.', fmtSize(size), fmtSize(st.free), fmtSize(st.free / 2.1))
                    : T('Große Datei (%s): Dieser Browser lagert große Ergebnisse in seinem eigenen Speicher zwischen, der Platz dort ist begrenzt. Ohne Grenze geht es mit Chrome oder Edge am Computer.', fmtSize(size))));
            } else if (mode === 'memory' && size > 500e6) {
                list.push(msg('warn', T('Große Datei (%s): Dieser Browser kann Ergebnisse nur im Arbeitsspeicher halten, ab etwa 1,5 GB wird es eng. Ohne Grenze geht es mit Chrome oder Edge am Computer.', fmtSize(size))));
            }
            // Brave ist Chrome-Technik, hält den direkten Zugriff auf Ordner aber ab Werk verschlossen
            if (navigator.brave && mode !== 'folder' && size > DISK_FROM) {
                list.push(msg('info', T('Brave: Schalte unter brave://flags/#file-system-access-api die „File System Access API“ ein und starte Brave neu. Dann schreibt Brave große Ergebnisse direkt in einen Ordner, ohne Größengrenze.')));
            }
            if (fb.on) list.push(msg('info', T('Ersatz-Vorschau ohne Ton: Der Browser spielt diese Datei nicht selbst ab, darum zeichnet die Seite das Bild selbst. Schneiden und Komprimieren klappen wie gewohnt, der Ton bleibt im Ergebnis erhalten.')));
            if (st.hasSubs) list.push(msg('info', T('In dieser Datei stecken eigene Untertitel. Beim Schneiden und Komprimieren fallen sie weg, Bild und Ton bleiben. Die Originaldatei wird nicht verändert.')));
            if (!st.playable) {
                fill(noPrev, el('div', {}, el('strong', { text: T('Keine Vorschau') }), el('p', { class: 'small', text: st.editable
                    ? T('Dieser Browser kann das Format nicht abspielen. Schneiden nach Zeit klappt trotzdem.')
                    : st.src && st.src.kind === 'url' ? T('Der Link ließ sich nicht abspielen. Ist es wirklich ein direkter Link zu einer Videodatei?') : T('Dieser Browser kann die Datei nicht abspielen.') })));
            }
            fill(notes, list);
        }
        function renderPanel() {
            fill(panel, st.tab === 'cut' ? renderCut() : renderCmp());
            if (st.tab === 'cut') renderCutSummary();
            panel.querySelectorAll('.vd-go').forEach(b => { if (st.busy) b.disabled = true; });
        }
        function renderAll() {
            renderSource();
            renderNotes();
            tcDur.textContent = st.dur ? '/ ' + fmtTime(st.dur) : '';
            tl.setAttribute('aria-valuemax', String(Math.round(st.dur)));
            timeline.hidden = !st.dur;
            inBtn.disabled = outBtn.disabled = !st.editable;
            setZoom(st.zoom);
            renderKeyInfo();
            renderPanel();
            paintSegs();
            paintBar();
            drawHead();
        }

        /* ----- Datei wählen, ziehen, Tasten ----- */

        drop.addEventListener('click', () => fileInp.click());
        drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInp.click(); } });
        fileInp.addEventListener('change', () => { const f = fileInp.files[0]; fileInp.value = ''; loadFile(f); });
        urlInp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); loadUrl(urlInp.value); } });
        const hasFiles = e => e.dataTransfer && [...(e.dataTransfer.types || [])].includes('Files');
        const onOver = e => { if (hasFiles(e)) { e.preventDefault(); app.classList.add('over'); } };
        const onLeave = e => { if (!e.relatedTarget || !app.contains(e.relatedTarget)) app.classList.remove('over'); };
        const onDrop = e => {
            if (!hasFiles(e)) return;
            e.preventDefault();
            app.classList.remove('over');
            const sub = [...e.dataTransfer.files].find(x => /\.(srt|vtt)$/i.test(x.name));
            if (sub && st.src && e.dataTransfer.files.length === 1) { loadSubs(sub); return; }
            const f = [...e.dataTransfer.files].find(x => /^video\//.test(x.type) || /\.(mp4|m4v|mov|webm|mkv|ts|mts|m2ts)$/i.test(x.name)) || e.dataTransfer.files[0];
            loadFile(f);
        };
        app.addEventListener('dragover', onOver);
        app.addEventListener('dragleave', onLeave);
        app.addEventListener('drop', onDrop);
        // Nach einem Mausklick den Fokus vom Knopf nehmen, sonst löst die Leertaste ihn noch einmal aus statt abzuspielen
        app.addEventListener('click', e => { const b = e.target.closest('button'); if (b && e.detail > 0) b.blur(); });

        const onKey = e => {
            if (!st.src || e.ctrlKey || e.metaKey || e.altKey || document.querySelector('.cf-layer .overlay')) return;
            const t = e.target, tag = t && t.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) return;
            const k = e.key.toLowerCase();
            if (k === ' ' || e.code === 'Space') { if (tag === 'BUTTON' || tag === 'A') return; e.preventDefault(); togglePlay(); }
            else if (k === 'arrowleft') { e.preventDefault(); step(-1, e.shiftKey); }
            else if (k === 'arrowright') { e.preventDefault(); step(1, e.shiftKey); }
            else if (k === 'i' && st.editable) { e.preventDefault(); setIn(); }
            else if (k === 'o' && st.editable) { e.preventDefault(); setOut(); }
            else if (k === 'm') { e.preventDefault(); mute(); }
            else if (k === 'f') { e.preventDefault(); fullscreen(); }
            else return;
            wake();
        };
        document.addEventListener('keydown', onKey, true);

        renderAll();
        if (params.u) loadUrl(params.u);

        /* ----- Selbsttest ----- */
        if (selftest || params.selftest === 'api') {
            const api = { st, MB, root, testBox, bigMode, unloadResults: () => clearResults(), loadFile, loadUrl, load, unload, addSeg, parts, exportCut, compress, autoQuality, renderAll, paintSegs, renderPanel, detectHw, seek, tabs, parseSubs, loadSubs, hasSubTracks, subs,
                setMode: m => { st.cutMode = m; }, setJoin: v => { st.join[st.cutMode] = v; } };
            CF.videoApi = api;   // selftest=api: nur die Funktionen bereitstellen (für Tests mit eigenen Dateien)
            if (selftest) {
                const s = el('script', { src: sibling('selftest.js') });
                s.addEventListener('error', () => fill(testBox, msg('danger', 'selftest.js fehlt')));
                testBox.hidden = false;
                document.head.append(s);
            }
        }

        return () => {
            document.removeEventListener('keydown', onKey, true);
            document.removeEventListener('click', onOut, true);
            document.removeEventListener('fullscreenchange', wake);
            document.removeEventListener('webkitfullscreenchange', wake);
            window.removeEventListener('pagehide', keepPos);
            clearTimeout(wakeT);
            if (ro) ro.disconnect();
            unload();
            opfsPurge();
        };
    },
};
})();
