/* Suchmaschine – gemeinsame Bausteine von Kurzlinks und Text-Schnipseln: Datum anzeigen, QR-Code zum Link (Dialog mit PNG und SVG),
   Säulen für die Statistik. Braucht cf/qr und cf/render. Benutzen: im Manifest 'uses' => ['cf/qr', 'cf/render', 'kit/share'],
   im Skript const { qrDialog, bars, fmtDate } = CF.Share; */
(function () {
'use strict';
const CF = window.CF;
const { el, btn, T } = CF;

const fmtDate = ts => ts ? new Date(ts * 1000).toLocaleDateString(CF.locale(), { day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
const fmtDT = ts => ts ? new Date(ts * 1000).toLocaleString(CF.locale(), { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
const isoDay = ts => { const d = new Date(ts * 1000); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };

/** QR-Code als SVG (für Kurzlinks und Schnipsel) */
function qrSvg(text) {
    if (!CF.QR || !CF.Render) return '';
    try { return CF.Render.qr(CF.QR.encode(text, { ecl: 'M', boost: true }), { margin: 4 }).svg; } catch (e) { return ''; }
}
function qrDialog(text, title) {
    const svg = qrSvg(text);
    const box = el('div', { class: 'stack', style: { alignItems: 'center' } });
    const pv = el('div', { class: 'preview', style: { minHeight: '0', width: '100%' } });
    pv.innerHTML = svg;
    box.append(pv, el('code', { class: 'mono break', text: text }));
    const m = CF.modal({ title: title || T('QR-Code'), body: box, actions: [
        btn('PNG', 'btn-primary', async () => CF.download('qr-' + CF.fileStamp() + '.png', await CF.Render.svgToPng(svg, 1024, 1024)), 'download'),
        btn('SVG', 'btn-second', () => CF.download('qr-' + CF.fileStamp() + '.svg', new Blob([svg], { type: 'image/svg+xml' })), 'download'),
        btn(T('Im QR-Studio gestalten'), 'btn-ghost', () => { m.close(); CF.go('qr', { text }); }, 'palette')] });
}

/** Säulen für die Statistik */
function bars(days) {
    const keys = Object.keys(days);
    const max = Math.max(1, ...keys.map(k => days[k]));
    return el('div', { class: 'stack' },
        el('div', { class: 'bars' }, keys.map(k => el('span', { title: k + ': ' + days[k], style: { height: Math.max(1, days[k] / max * 100) + '%', opacity: days[k] ? '.9' : '.25' } }))),
        el('div', { class: 'row between tiny faint' }, el('span', { text: keys[0] || '' }), el('span', { text: keys[keys.length - 1] || '' })));
}

CF.Share = { fmtDate, fmtDT, isoDay, qrSvg, qrDialog, bars };
})();
