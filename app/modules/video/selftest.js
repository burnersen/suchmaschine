/* Suchmaschine – Werkzeug „Video“: Selbsttest. Wird nur mit ?a=tools&tool=video&selftest=1 geladen (von video.js).
   Erzeugt im Browser ein 6 Sekunden langes Testvideo (1280 × 720, Sekundenzähler, Farbbalken, Piepton zu jeder vollen Sekunde)
   und prüft damit Schnitt und Komprimierung: gültige Dateien, Dauer, Bild- und Tonspur, Gleichlauf von Bild und Ton.
   Das Ergebnis steht auf der Seite und in window.__vdSelftest (für tests mit einem ferngesteuerten Browser). */
(function () {
'use strict';
const CF = window.CF, api = CF.videoApi;
if (!api) return;
const { el, fill } = CF;
const MB = api.MB, st = api.st;
const W = 1280, H = 720, FPS = 30, DUR = 6;
const rows = [], files = {};
const out = window.__vdSelftest = { done: false, ok: false, rows, files, source: null };

const table = el('table');
fill(api.testBox, el('div', { class: 'card tight' }, el('h3', { text: 'Selbsttest' }), el('p', { class: 'small muted', 'data-vd-teststate': '', text: 'läuft …' }), table));
function row(name, ok, detail) {
    rows.push({ name, ok: !!ok, detail: String(detail || '') });
    table.append(el('tr', {}, el('td', { class: ok ? 'ok' : 'bad', text: ok ? 'OK' : 'FEHLER' }), el('td', { text: name }), el('td', { class: 'muted', text: String(detail || '') })));
}
const near = (a, b, tol) => Math.abs(a - b) <= tol;

/** Testvideo erzeugen: Graustufe des Feldes oben links = Sekunde (für die Prüfung), dazu sichtbarer Zähler und Farbbalken */
async function generate() {
    const vcodec = (await MB.getFirstEncodableVideoCodec(['avc', 'vp9', 'vp8'], { width: W, height: H })) || 'vp8';
    const acodec = (await MB.getFirstEncodableAudioCodec(vcodec === 'avc' ? ['aac', 'opus'] : ['opus'])) || 'opus';
    const mp4 = vcodec === 'avc';
    const cv = document.createElement('canvas');
    cv.width = W;
    cv.height = H;
    const c = cv.getContext('2d');
    const o = new MB.Output({ format: mp4 ? new MB.Mp4OutputFormat() : new MB.WebMOutputFormat(), target: new MB.BufferTarget() });
    const vs = new MB.CanvasSource(cv, { codec: vcodec, bitrate: 6e6, keyFrameInterval: 1 });
    o.addVideoTrack(vs, { frameRate: FPS });
    const as = new MB.AudioBufferSource({ codec: acodec, bitrate: 128000 });
    o.addAudioTrack(as);
    await o.start();
    const oac = new OfflineAudioContext(2, 48000 * DUR, 48000);
    for (let s = 0; s < DUR; s++) {
        const os = oac.createOscillator(), g = oac.createGain();
        os.frequency.value = 1000;
        g.gain.value = 0.8;
        os.connect(g);
        g.connect(oac.destination);
        os.start(s);
        os.stop(s + 0.1);
    }
    const audio = await oac.startRendering();
    const bars = ['#fff', '#ff0', '#0ff', '#0f0', '#f0f', '#f00', '#00f'];
    for (let f = 0; f < FPS * DUR; f++) {
        const t = f / FPS, sec = Math.floor(t);
        bars.forEach((col, i) => { c.fillStyle = col; c.fillRect(i * W / 7, 0, W / 7 + 1, H); });
        // bewegtes Rauschen, damit das Video nicht zu leicht zu komprimieren ist
        for (let i = 0; i < 900; i++) { c.fillStyle = 'hsl(' + ((i * 37 + f * 11) % 360) + ' 80% 50%)'; c.fillRect((i * 97 + f * 13) % W, 420 + (i * 53 + f * 7) % 280, 22, 22); }
        const g = 40 * sec + 20;
        c.fillStyle = 'rgb(' + g + ',' + g + ',' + g + ')';
        c.fillRect(0, 0, 160, 160);
        c.fillStyle = '#000';
        c.fillRect(400, 190, 480, 200);
        c.fillStyle = '#fff';
        c.font = 'bold 150px sans-serif';
        c.textAlign = 'center';
        c.fillText(sec + ' s', W / 2, 340);
        c.font = '28px sans-serif';
        c.fillText('Bild ' + f, W / 2, 380);
        await vs.add(t, 1 / FPS);
    }
    await as.add(audio);
    await o.finalize();
    const ext = mp4 ? 'mp4' : 'webm';
    return { file: new File([o.target.buffer], 'testvideo.' + ext, { type: mp4 ? 'video/mp4' : 'video/webm' }), vcodec, acodec };
}

/** Datei untersuchen: Spuren, Dauer, Zeitpunkte der Pieptöne, gezeigte Sekunde an bestimmten Stellen, Dauer laut <video> */
async function inspect(blob, at) {
    const inp = new MB.Input({ source: new MB.BlobSource(blob), formats: MB.ALL_FORMATS });
    const r = { size: blob.size, beeps: [], secs: [] };
    try {
        const v = await inp.getPrimaryVideoTrack(), a = await inp.getPrimaryAudioTrack();
        r.dur = await inp.computeDuration();
        if (v) {
            r.v = { codec: v.codec, w: v.displayWidth, h: v.displayHeight, first: await v.getFirstTimestamp(), end: await v.computeDuration() };
            const cs = new MB.CanvasSink(v, { width: 64, height: 36, fit: 'fill' });
            for (const t of at || [0]) {
                const wc = await cs.getCanvas(t);
                r.secs.push(wc ? Math.round((wc.canvas.getContext('2d').getImageData(3, 3, 1, 1).data[0] - 20) / 40) : null);
            }
        }
        if (a) {
            r.a = { codec: a.codec, first: await a.getFirstTimestamp(), end: await a.computeDuration() };
            let prev = -9;
            for await (const { buffer, timestamp } of new MB.AudioBufferSink(a).buffers()) {
                const d = buffer.getChannelData(0), sr = buffer.sampleRate;
                for (let i = 0; i + 96 <= d.length; i += 96) {
                    let e = 0;
                    for (let j = 0; j < 96; j++) e += d[i + j] * d[i + j];
                    const t = timestamp + i / sr;
                    if (Math.sqrt(e / 96) > 0.1) { if (t - prev > 0.3) r.beeps.push(Math.round(t * 1000) / 1000); prev = t; }
                }
            }
        }
    } finally { inp.dispose(); }
    // Spielt der Browser die Datei ab?
    const vd = document.createElement('video');
    vd.muted = true;
    const url = URL.createObjectURL(blob);
    r.play = await new Promise(res => {
        const t = setTimeout(() => res(null), 5000);
        vd.onloadedmetadata = () => { clearTimeout(t); res(vd.duration); };
        vd.onerror = () => { clearTimeout(t); res(null); };
        vd.src = url;
    });
    vd.removeAttribute('src');
    vd.load();
    URL.revokeObjectURL(url);
    return r;
}

/** Erwartung prüfen: Dauer, Spuren, Pieptöne (jeder erwartete Zeitpunkt muss getroffen sein), Sekunden im Bild */
function verify(name, r, want) {
    const p = [];
    const ok = (cond, text) => { if (!cond) p.push(text); };
    ok(!!r.v, 'keine Videospur');
    ok(!!r.a, 'keine Tonspur');
    ok(near(r.dur, want.dur, 0.12), 'Dauer ' + (r.dur || 0).toFixed(3) + ' s statt ' + want.dur + ' s');
    if (r.v && r.a) {
        ok(near(r.v.first, 0, 0.05), 'Bild beginnt bei ' + r.v.first.toFixed(3) + ' s');
        ok(near(r.a.first, 0, 0.05), 'Ton beginnt bei ' + r.a.first.toFixed(3) + ' s');
        ok(near(r.v.end, r.a.end, 0.12), 'Bild endet bei ' + r.v.end.toFixed(3) + ' s, Ton bei ' + r.a.end.toFixed(3) + ' s');
    }
    for (const b of want.beeps) ok(r.beeps.some(x => near(x, b, 0.045)), 'Piepton bei ' + b + ' s fehlt (gefunden: ' + r.beeps.join(', ') + ')');
    ok(r.beeps.length <= want.beeps.length + 1, 'zu viele Pieptöne: ' + r.beeps.join(', '));
    ok(JSON.stringify(r.secs) === JSON.stringify(want.secs), 'Bild zeigt Sekunde ' + JSON.stringify(r.secs) + ' statt ' + JSON.stringify(want.secs));
    ok(r.play != null && near(r.play, want.dur, 0.15), 'Browser spielt die Datei nicht ab (Dauer ' + r.play + ')');
    if (want.h) ok(r.v && r.v.h === want.h && r.v.w === want.w, 'Größe ' + (r.v ? r.v.w + '×' + r.v.h : '?') + ' statt ' + want.w + '×' + want.h);
    row(name, !p.length, p.length ? p.join('; ') : (r.dur.toFixed(3) + ' s, ' + (r.v ? r.v.codec + ' ' + r.v.w + '×' + r.v.h : '') + ' + ' + (r.a ? r.a.codec : 'kein Ton')
        + ', Pieptöne bei ' + r.beeps.join(' / ') + ' s, Bild/Ton-Ende ' + (r.v ? r.v.end.toFixed(3) : '?') + ' / ' + (r.a ? r.a.end.toFixed(3) : '?') + ' s, ' + Math.round(r.size / 1024) + ' kB'));
    return !p.length;
}

function setSegs(list, mode, join, snap) {
    st.segs = [];
    st.sel = null;
    st.snap = snap !== false;
    api.setMode(mode);
    api.setJoin(!!join);
    list.forEach(([a, b, n]) => api.addSeg(a, b, n));
    api.renderPanel();
    api.paintSegs();
}

async function run() {
    const state = api.testBox.querySelector('[data-vd-teststate]');
    try {
        const hw = await api.detectHw();
        row('Erkennung Grafikkarte', true, (hw.gpu || 'kein GPU-Name') + ' · Hardware kodieren: ' + (Object.keys(hw.enc).filter(k => hw.enc[k]).join(', ') || 'nein')
            + ' · dekodieren: ' + (Object.keys(hw.dec).filter(k => hw.dec[k]).join(', ') || 'nein') + ' · Abzeichen: ' + (api.root.querySelector('[data-vd-hw]') || { dataset: {} }).dataset.vdHw);

        state.textContent = 'Testvideo wird erzeugt …';
        const src = await generate();
        out.source = { vcodec: src.vcodec, acodec: src.acodec, size: src.file.size, name: src.file.name };
        files[src.file.name] = src.file;
        verify('Testvideo erzeugt (' + src.vcodec + ' + ' + src.acodec + ')', await inspect(src.file, [0, 2.5, 5.9]), { dur: 6, beeps: [0, 1, 2, 3, 4, 5], secs: [0, 2, 5] });

        await api.loadFile(src.file);
        row('Testvideo geladen', st.editable && near(st.dur, 6, 0.1) && st.info.w === W, 'Dauer ' + st.dur.toFixed(3) + ' s, ' + (st.info ? st.info.w + '×' + st.info.h : ''));
        await CF.sleep(300);
        row('Keyframes gefunden', st.keysDone && st.keys.length === 6, st.keys.map(k => k.toFixed(2)).join(', '));

        // Die Leiste: genau eine, der Browser zeigt keine eigene dazu
        const vid = api.root.querySelector('video.vd-video'), q = x => api.root.querySelector(x);
        row('Eine Leiste statt zwei', !vid.controls && api.root.querySelectorAll('.vd-wb').length === 1, vid.controls ? 'der Browser zeigt seine eigene noch' : '');
        q('[data-vd-mute]').click();
        const quiet = vid.muted;
        q('[data-vd-mute]').click();
        q('[data-vd-rate]').value = '1.5';
        q('[data-vd-rate]').dispatchEvent(new Event('change'));
        const fast = vid.playbackRate;
        q('[data-vd-rate]').value = '1';
        q('[data-vd-rate]').dispatchEvent(new Event('change'));
        row('Leiste: Ton und Tempo', quiet && !vid.muted && fast === 1.5 && vid.playbackRate === 1, 'stumm ' + quiet + ', Tempo ' + fast);

        // Farben auf der Zeitleiste müssen zu dem passen, was der Export macht
        const paint = () => [...api.root.querySelectorAll('.vd-part')].map(n => (n.classList.contains('no') ? '-' : '+') + Math.round(parseFloat(n.style.left) * st.dur / 100) + ':' + Math.round(parseFloat(n.style.width) * st.dur / 100)).join(' ');
        setSegs([[1, 3, ''], [4, 5, '']], 'keep', false);
        const keepPaint = paint();
        setSegs([[1, 3, ''], [4, 5, '']], 'remove', false);
        const dropPaint = paint();
        setSegs([], 'keep', false);
        row('Grün bleibt, Rot fällt weg', keepPaint === '-0:1 +1:2 -3:1 +4:1 -5:1' && dropPaint === '+0:1 -1:2 +3:1 -4:1 +5:1' && paint() === '', keepPaint + ' | ' + dropPaint);

        // Untertitel aus einer eigenen Datei, hier in alter Windows-Schreibweise (Umlaute)
        const latin = x => new File([Uint8Array.from(x, c => c.charCodeAt(0))], 'test.srt');
        await api.loadSubs(latin('1\r\n00:00:01,000 --> 00:00:02,000\r\n<i>Gr\u00fc\u00dfe</i>\r\nzweite Zeile\r\n\r\n2\r\n00:00:03,500 --> 00:00:04,000\r\nEnde\r\n'));
        const box = q('[data-vd-subs]');
        api.seek(1.5);
        const sub1 = box.hidden ? '' : box.textContent;
        api.seek(2.5);
        const sub2 = box.hidden ? '' : box.textContent;
        row('Untertitel-Datei (.srt)', sub1 === 'Gr\u00fc\u00dfe\nzweite Zeile' && sub2 === '' && api.subs.list.length === 2, JSON.stringify(sub1));
        const vtt = api.parseSubs('WEBVTT\n\nNOTE Notiz\n\n00:01.000 --> 00:02.500 align:start\nA &amp; B\n\n01:00:00.000 --> 01:00:01.000\nspät');
        row('Untertitel-Datei (.vtt)', vtt.length === 2 && vtt[0].a === 1 && vtt[0].b === 2.5 && vtt[0].text === 'A & B' && vtt[1].a === 3600, JSON.stringify(vtt));
        api.seek(0);

        state.textContent = 'Schnitt-Test …';
        setSegs([[1, 3, ''], [4, 6, 'Schluss']], 'keep', false);
        let made = await api.exportCut({ quiet: true });
        row('Schnitt: zwei einzelne Dateien', made && made.length === 2, made ? made.map(m => m.name).join(', ') : 'kein Ergebnis');
        if (made && made.length === 2) {
            files[made[0].name] = made[0].blob;
            files[made[1].name] = made[1].blob;
            verify('Schnitt Teil 1 (Sekunde 1 bis 3)', await inspect(made[0].blob, [0, 0.5, 1.5]), { dur: 2, beeps: [0, 1], secs: [1, 1, 2] });
            verify('Schnitt Teil 2 (Sekunde 4 bis 6)', await inspect(made[1].blob, [0, 0.5, 1.5]), { dur: 2, beeps: [0, 1], secs: [4, 4, 5] });
            row('Dateinamen', made[0].name === 'testvideo_teil1.' + made[0].name.split('.').pop() && /^testvideo_Schluss\./.test(made[1].name), made.map(m => m.name).join(', '));
        }

        setSegs([[1.5, 2.7, '']], 'keep', false, false);
        made = await api.exportCut({ quiet: true });
        if (made && made[0]) {
            files['schnitt_zwischen_keyframes.' + made[0].name.split('.').pop()] = made[0].blob;
            verify('Schnitt zwischen Keyframes (1,5 bis 2,7 s, beginnt am Keyframe bei 1 s)', await inspect(made[0].blob, [0, 1.2]), { dur: 1.7, beeps: [0, 1], secs: [1, 2] });
        } else row('Schnitt zwischen Keyframes', false, 'kein Ergebnis');

        setSegs([[2, 4, 'Werbung']], 'remove', true);
        made = await api.exportCut({ quiet: true });
        if (made && made.length === 1) {
            files[made[0].name] = made[0].blob;
            verify('Bereich entfernen und zusammenfügen (2 bis 4 s raus)', await inspect(made[0].blob, [0, 1.9, 2.1, 3.5]), { dur: 4, beeps: [0, 1, 2, 3], secs: [0, 1, 4, 5] });
        } else row('Bereich entfernen und zusammenfügen', false, made ? made.length + ' Dateien' : 'kein Ergebnis');

        setSegs([[2, 4, '']], 'remove', false);
        made = await api.exportCut({ quiet: true });
        row('Bereich entfernen, Teile einzeln', made && made.length === 2, made ? made.map(m => m.name).join(', ') : 'kein Ergebnis');

        setSegs([[1, 3, '']], 'keep', false);
        made = await api.exportCut({ quiet: true, disk: true });
        if (made && made[0]) {
            row('Großdatei-Weg: Ergebnis liegt auf der Festplatte', made[0].disk === true, made[0].disk ? 'privater Speicher des Browsers' : 'im Arbeitsspeicher (kein Zugriff auf den Speicher)');
            verify('Schnitt über die Festplatte', await inspect(made[0].blob, [0]), { dur: 2, beeps: [0, 1], secs: [1] });
        } else row('Schnitt über die Festplatte', false, 'kein Ergebnis');

        // Direkt in einen Ordner schreiben (Weg für sehr große Dateien). Als Ordner dient hier einer im privaten Speicher des Browsers,
        // er verhält sich wie ein Ordner, den der Besucher im Dialog auswählt.
        if (api.bigMode() !== 'memory') {
            const rootDir = await navigator.storage.getDirectory();
            const outDir = await rootDir.getDirectoryHandle('sm-video-selftest', { create: true });
            try {
                setSegs([[1, 3, 'Ordner']], 'keep', false);
                const one = await api.exportCut({ quiet: true, dir: outDir });
                const two = await api.exportCut({ quiet: true, dir: outDir });
                const names = [];
                for await (const k of outDir.keys()) names.push(k);
                const want = one && one[0] ? one[0].name : '';
                row('Ordner-Export: Datei liegt im gewählten Ordner', !!want && one[0].saved && !one[0].url && names.includes(want), names.sort().join(', '));
                row('Ordner-Export: vorhandene Datei wird nicht überschrieben', !!(two && two[0]) && two[0].name !== want && names.includes(two[0].name), two && two[0] ? two[0].name : 'kein Ergebnis');
                if (want) verify('Ordner-Export: Inhalt', await inspect(await (await outDir.getFileHandle(want)).getFile(), [0]), { dur: 2, beeps: [0, 1], secs: [1] });
                api.unloadResults();
                const after = [];
                for await (const k of outDir.keys()) after.push(k);
                row('Ordner-Export: „Leeren“ löscht gespeicherte Dateien nicht', after.length === names.length && names.length === 2, after.length + ' Dateien noch da');
            } finally { await rootDir.removeEntry('sm-video-selftest', { recursive: true }).catch(() => {}); }
        }

        state.textContent = 'Komprimierungs-Test …';
        api.st.tab = 'cmp';
        api.tabs.set('cmp');
        api.renderPanel();
        const codec = hw.soft.avc ? 'avc' : 'vp9';
        const aq = await api.autoQuality({ codecs: [codec] });
        const aqr = aq && aq.rows[0];
        row('Auto-Qualität schlägt eine Bitrate vor', aqr && aqr.kbit > 0 && aqr.db > 5, aqr && !aqr.failed ? aqr.kbit + ' kbit/s, ' + aqr.db.toFixed(1) + ' dB, ' + aqr.tries + ' Messungen' : 'kein Ergebnis');
        const done = await api.compress({ res: '480', preset: 'compact', codec }, { quiet: true });
        if (done) {
            files[done.name] = done.blob;
            const r = await inspect(done.blob, [0, 3.5, 5.9]);
            verify('Komprimieren auf 480p (' + codec + ', ' + done.used + ')', r, { dur: 6, beeps: [0, 1, 2, 3, 4, 5], secs: [0, 3, 5], w: 854, h: 480 });
            row('Komprimiert ist kleiner', done.blob.size < src.file.size, Math.round(src.file.size / 1024) + ' kB → ' + Math.round(done.blob.size / 1024) + ' kB');
            out.compressed = { name: done.name, used: done.used, vcodec: r.v && r.v.codec, acodec: r.a && r.a.codec };
        } else row('Komprimieren auf 480p', false, 'kein Ergebnis');

        state.textContent = 'Speicher-Test …';
        const oldUrl = st.objUrl, n = st.results.length;
        api.unload();
        await CF.sleep(400);
        let left = -1;
        try { left = 0; const d = await (await navigator.storage.getDirectory()).getDirectoryHandle('sm-video'); for await (const k of d.keys()) left += k ? 1 : 0; } catch (e) { left = 0; }
        row('Aufräumen nach dem Entladen', n > 0 && st.results.length === 0 && !st.objUrl && !st.input && oldUrl !== '' && left === 0, 'Ergebnisse: ' + st.results.length + ', Adresse der Datei freigegeben, Dateien im Browser-Speicher: ' + left);
        api.renderAll();
    } catch (e) {
        row('Selbsttest abgebrochen', false, (e && e.stack) || String(e));
    }
    out.ok = rows.every(r => r.ok);
    out.done = true;
    state.textContent = out.ok ? 'Alle ' + rows.length + ' Prüfungen bestanden.' : rows.filter(r => !r.ok).length + ' von ' + rows.length + ' Prüfungen fehlgeschlagen.';
    state.className = 'small ' + (out.ok ? 'ok' : 'bad');
}
run();
})();
