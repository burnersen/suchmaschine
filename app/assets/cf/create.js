/* Suchmaschine (aus CodeForge) – Codes erzeugen: alle Formate (QR, Data Matrix, Aztec, PDF417, Strichcodes …) und
   Inhalt + Format + Design → SVG. Gemeinsamer Baustein von QR-Studio, QR drucken und Nummern-Detektiv.
   Benutzen: im Manifest 'uses' => [… 'cf/create'], im Skript CF.generate(text, format, design), CF.isLinear(f), CF.MATRIX */
(function () {
'use strict';
const CF = window.CF;
const { T } = CF;

/* ---------- Formate ---------- */

const MATRIX = {
    QRCode: { name: 'QR Code', own: true },
    MicroQRCode: { name: 'Micro QR', zx: 'MicroQRCode', hint: 'sehr kleine Codes, kurze Inhalte' },
    RMQRCode: { name: 'rMQR (rechteckig)', zx: 'rMQRCode', hint: 'schmale Flächen' },
    DataMatrix: { name: 'Data Matrix', zx: 'DataMatrix', hint: 'Industrie, Pharma, Post' },
    Aztec: { name: 'Aztec', zx: 'Aztec', hint: 'Tickets' },
    PDF417: { name: 'PDF417', zx: 'PDF417', hint: 'Ausweise, Bordkarten', wide: true },
};
const FORMAT_GROUPS = [
    { group: '2D-Codes', items: Object.entries(MATRIX).map(([k, v]) => [k, v.name]) },
    { group: 'Strichcodes (1D)', items: Object.entries(CF.Bars.FORMATS).map(([k, v]) => [k, v.name]) },
];
CF.isLinear = f => !!CF.Bars.FORMATS[f];
CF.isMatrix = f => !!MATRIX[f];
CF.MATRIX = MATRIX;

/* ---------- Erzeugen: Inhalt + Format + Design → SVG ---------- */

/**
 * Liefert { svg, W, H, info, kind, qr?, symbol?, bars? } oder wirft einen Fehler mit verständlicher Meldung
 */
async function generate(text, format, design) {
    if (format === 'QRCode') {
        const st = Object.assign({}, design);
        let ecl = st.ecl || 'M';
        if (st.logo && st.logo.src) ecl = 'H';
        const q = CF.QR.encode(text, { ecl, boost: true, eci: !!st.eci });
        const r = CF.Render.qr(q, st);
        return { svg: r.svg, W: r.W, H: r.H, kind: 'qr', qr: q, modules: q.size, quiet: st.margin,
            info: T('Version %s', q.version) + ' · ' + q.size + '×' + q.size + ' · ' + T('Fehlerkorrektur %s', q.ecl) + ' (' + CF.QR.recovery[q.ecl] + ' %) · ' + Math.ceil(q.usedBits / 8) + '/' + (q.capacityBits / 8) + ' Bytes' };
    }
    if (MATRIX[format]) {
        const m = MATRIX[format];
        let opts = '';
        let payload = text;
        if (CF.GS1.isHri(text) && (format === 'DataMatrix' || format === 'QRCode' || format === 'Aztec')) opts = 'gs1';
        if (format === 'DataMatrix' && !design.dmRect) opts += (opts ? ',' : '') + 'forceSquare';
        if (format !== 'PDF417' && format !== 'Aztec' && design.ecl && (format === 'MicroQRCode' || format === 'RMQRCode')) opts += (opts ? ',' : '') + 'ecLevel=' + (format === 'RMQRCode' && design.ecl === 'L' ? 'M' : format === 'RMQRCode' && design.ecl === 'Q' ? 'H' : design.ecl);
        let sym;
        try { sym = await CF.Engine.write(payload, m.zx, opts); } catch (e) { throw new Error(T('Passt nicht in dieses Format oder enthält unzulässige Zeichen.') + (/too long|Input too long|requires/i.test(e.message) ? ' ' + T('Der Inhalt ist zu lang.') : '')); }
        if (format === 'PDF417') sym.wide = true;
        const st = Object.assign({}, design, { logo: null, eyeFrame: 'square', eyeBall: 'square', margin: design.margin == null ? 2 : Math.min(design.margin, 4) });
        if (format === 'PDF417') st.dots = 'square';
        const r = CF.Render.matrix(sym, st);
        return { svg: r.svg, W: r.W, H: r.H, kind: 'matrix', symbol: sym, modules: Math.max(sym.width, sym.height), quiet: st.margin, info: m.name + ' · ' + sym.width + '×' + (format === 'PDF417' ? sym.height / 3 + ' ' + T('Zeilen') : sym.height) };
    }
    const code = CF.Bars.encode(format, text);
    const r = CF.Render.linear(code, { fg: design.barFg || '#000000', bg: design.transparent ? 'transparent' : (design.barBg || '#ffffff'), transparent: !!design.transparent, height: design.barHeight || 55, text: design.barText !== false });
    return { svg: r.svg, W: r.W, H: r.H, kind: 'linear', bars: code, modules: code.modules.length, info: CF.Bars.FORMATS[format].name + ' · ' + code.modules.length + ' ' + T('Module') + (code.value !== text ? ' · ' + T('Prüfziffer ergänzt: %s', code.value) : '') };
}
CF.generate = generate;

/** Adresse für einen Link-Code: ohne „https://“ zeigt das Handy nur Text statt eines Links. „example.org:8080“ ist eine Adresse, kein Protokoll. */
const HOST = /^(localhost|[^\s\/:?#]+\.[^\s\/:?#]+)(:\d+)?([\/?#]|$)/i;
CF.webLink = s => { const u = String(s || '').trim(); return u && (HOST.test(u) || !/^[a-z][a-z0-9+.\-]*:/i.test(u)) ? 'https://' + u : u; };
/** Dasselbe für Felder, in denen auch einfacher Text stehen darf: nur ergänzen, was klar nach einer Adresse aussieht */
CF.maybeLink = s => (/^([\w\-]+\.)+[a-z]{2,}(:\d+)?([\/?#]\S*)?$/i.test(String(s || '').trim()) ? CF.webLink(s) : String(s || '').trim());
CF.FORMAT_GROUPS = FORMAT_GROUPS;
})();
