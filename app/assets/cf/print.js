/* Suchmaschine (aus CodeForge) – Drucken und Packen: Seiten über den Druckdialog des Browsers drucken (dort auch „Als PDF speichern“)
   und mehrere Dateien als ZIP speichern. Gemeinsamer Baustein von QR-Studio und QR drucken.
   Benutzen: im Manifest 'uses' => [… 'cf/print'], im Skript CF.printPages(svgs, papier, rand, einzeln), CF.zip(dateien) */
(function () {
'use strict';
const CF = window.CF;
const { T } = CF;

/* ---------- ZIP (ohne Kompression, reicht für Bilder und SVG) ---------- */

const CRC = (() => { const t = new Uint32Array(256); for (let n = 0; n < 256; n++) { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; t[n] = c >>> 0; } return t; })();
function crc32(b) { let c = 0xFFFFFFFF; for (let i = 0; i < b.length; i++) c = CRC[(c ^ b[i]) & 255] ^ (c >>> 8); return (c ^ 0xFFFFFFFF) >>> 0; }
/** files: [{ name, data: Uint8Array }] → Blob */
function zip(files) {
    const enc = new TextEncoder();
    const parts = [], central = [];
    let offset = 0;
    const d = new Date();
    const time = (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1);
    const date = ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate();
    for (const f of files) {
        const name = enc.encode(f.name);
        const crc = crc32(f.data);
        const h = new DataView(new ArrayBuffer(30));
        h.setUint32(0, 0x04034b50, true); h.setUint16(4, 20, true); h.setUint16(6, 0x0800, true); h.setUint16(8, 0, true);
        h.setUint16(10, time, true); h.setUint16(12, date, true); h.setUint32(14, crc, true);
        h.setUint32(18, f.data.length, true); h.setUint32(22, f.data.length, true); h.setUint16(26, name.length, true); h.setUint16(28, 0, true);
        parts.push(new Uint8Array(h.buffer), name, f.data);
        const c = new DataView(new ArrayBuffer(46));
        c.setUint32(0, 0x02014b50, true); c.setUint16(4, 20, true); c.setUint16(6, 20, true); c.setUint16(8, 0x0800, true); c.setUint16(10, 0, true);
        c.setUint16(12, time, true); c.setUint16(14, date, true); c.setUint32(16, crc, true); c.setUint32(20, f.data.length, true); c.setUint32(24, f.data.length, true);
        c.setUint16(28, name.length, true); c.setUint32(42, offset, true);
        central.push(new Uint8Array(c.buffer), name);
        offset += 30 + name.length + f.data.length;
    }
    const size = central.reduce((a, b) => a + b.length, 0);
    const e = new DataView(new ArrayBuffer(22));
    e.setUint32(0, 0x06054b50, true); e.setUint16(8, files.length, true); e.setUint16(10, files.length, true); e.setUint32(12, size, true); e.setUint32(16, offset, true);
    return new Blob([...parts, ...central, new Uint8Array(e.buffer)], { type: 'application/zip' });
}
CF.zip = zip;
CF.crc32 = crc32;

function printPages(svgs, pageCss, margin, single) {
    const old = document.getElementById('cf-print-frame');
    if (old) old.remove();
    const f = document.createElement('iframe');
    f.id = 'cf-print-frame';
    f.setAttribute('aria-hidden', 'true');
    f.tabIndex = -1;
    Object.assign(f.style, { position: 'fixed', right: '0', bottom: '0', width: '0', height: '0', border: '0', opacity: '0', pointerEvents: 'none' });
    document.body.append(f);
    const w = f.contentWindow, d = f.contentDocument || w.document;
    if (!d.head) d.documentElement.prepend(d.createElement('head'));
    if (!d.body) d.documentElement.append(d.createElement('body'));
    d.title = document.title;
    const link = d.createElement('link');
    link.rel = 'stylesheet';
    link.href = new URL('?a=printcss&s=' + encodeURIComponent(pageCss || 'auto') + '&m=' + (parseInt(margin, 10) || 0) + (single ? '&one=1' : ''), location.href).href;
    let done = false;
    const go = () => {
        if (done) return;
        done = true;
        setTimeout(() => {
            try { w.focus(); w.print(); }
            catch (e) { CF.toast(T('Drucken hat nicht geklappt. Bitte als PNG oder SVG laden und von dort drucken.'), 'warn'); }
        }, 80);
    };
    link.onload = go;
    link.onerror = go;
    setTimeout(go, 2500);   // Sicherheitsnetz, falls load nie kommt
    d.head.append(link);
    d.body.innerHTML = svgs.join('');
    w.addEventListener('afterprint', () => setTimeout(() => { if (f.isConnected) f.remove(); }, 1000), { once: true });
    return f;
}
CF.printPages = printPages;
})();
