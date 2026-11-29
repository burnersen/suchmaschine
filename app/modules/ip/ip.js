/* Suchmaschine – Werkzeug „Meine IP und was Seiten sehen“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T } = CF;
const { spin, kv } = CF.Net;

CF.views.ip = {
    mount(root) {
        const d = CF.boot.data || {};
        const nav = navigator;
        const scr = window.screen || {};
        const tz = (Intl.DateTimeFormat().resolvedOptions() || {}).timeZone || '';
        const rows = [
            [T('Bildschirm'), (scr.width || '?') + ' × ' + (scr.height || '?') + ' px, ' + T('Fenster %s', innerWidth + ' × ' + innerHeight) + ', ' + T('Pixeldichte %s', devicePixelRatio)],
            [T('Farbtiefe'), (scr.colorDepth || '?') + ' Bit'],
            [T('Sprachen'), (nav.languages || [nav.language]).join(', ')],
            [T('Zeitzone'), tz + ' (UTC' + (-(new Date().getTimezoneOffset()) >= 0 ? '+' : '') + (-(new Date().getTimezoneOffset()) / 60) + ')'],
            [T('Betriebssystem'), (nav.userAgentData && nav.userAgentData.platform) || nav.platform || '?'],
            [T('Prozessorkerne'), nav.hardwareConcurrency || '?'],
            [T('Arbeitsspeicher'), nav.deviceMemory ? T('mindestens %s GB', nav.deviceMemory) : T('wird nicht verraten')],
            [T('Touch'), nav.maxTouchPoints ? T('ja, %s Punkte', nav.maxTouchPoints) : T('nein')],
            [T('Cookies'), nav.cookieEnabled ? T('erlaubt') : T('gesperrt')],
            ['Do Not Track', nav.doNotTrack === '1' ? T('an') : T('aus')],
            ['Global Privacy Control', nav.globalPrivacyControl ? T('an') : T('aus')],
            [T('Dunkles Design bevorzugt'), matchMedia('(prefers-color-scheme: dark)').matches ? T('ja') : T('nein')],
            [T('Weniger Bewegung bevorzugt'), matchMedia('(prefers-reduced-motion: reduce)').matches ? T('ja') : T('nein')],
            [T('Grafik (WebGL)'), (() => { try { const c = document.createElement('canvas').getContext('webgl'); const x = c && c.getExtension('WEBGL_debug_renderer_info'); return x ? c.getParameter(x.UNMASKED_RENDERER_WEBGL) : T('verborgen'); } catch (e) { return T('nicht verfügbar'); } })()],
        ];
        const rtcBox = el('div', { class: 'stack' }, btn(T('WebRTC prüfen'), 'btn-second btn-sm', () => rtc(), 'test'));
        async function rtc() {
            fill(rtcBox, spin(T('Prüft …')));
            const ips = new Set();
            try {
                const pc = new RTCPeerConnection({ iceServers: [] });
                pc.createDataChannel('x');
                pc.onicecandidate = e => { if (e.candidate && e.candidate.candidate) { const m = e.candidate.candidate.split(' ')[4]; if (m) ips.add(m); } };
                await pc.setLocalDescription(await pc.createOffer());
                await CF.sleep(1500);
                pc.close();
            } catch (e) { fill(rtcBox, CF.msg('ok', T('WebRTC ist in diesem Browser aus. Darüber kann nichts durchsickern.'))); return; }
            const list = [...ips];
            const leak = list.filter(x => !/\.local$/.test(x));
            fill(rtcBox, leak.length ? CF.msg('warn', T('Dein Browser verrät über WebRTC lokale Adressen: %s', leak.join(', ')))
                : CF.msg('ok', list.length ? T('Lokale Adressen sind verschleiert (%s).', list.join(', ')) : T('WebRTC verrät keine Adressen.')));
        }
        // Die andere Version (meist IPv4, wenn das Handy per IPv6 kommt) sieht der Server nicht: der Browser fragt eine Adresse, die nur darüber geht
        const other = d.v6 ? 'IPv4' : 'IPv6';
        const src = d.other || {};
        const otherBox = el('div', { class: 'stack' });
        const askOther = url => fetch(url, { cache: 'no-store', credentials: 'omit', referrerPolicy: 'no-referrer' })
            .then(r => { if (!r.ok) throw new Error(); return r.json(); })
            .then(j => {
                const ip = String(j.ip || '');
                if (!/^[0-9a-fA-F:.]{3,45}$/.test(ip)) throw new Error();
                fill(otherBox, el('div', { class: 'row' }, el('div', { class: 'big-num mono', text: ip }), ibtn('copy', T('Kopieren'), () => CF.copy(ip))));
            });
        const noOther = () => fill(otherBox, CF.msg('info', T('Keine %s gefunden. Vermutlich hat dein Anschluss gerade keine.', other)));
        const askBtn = () => fill(otherBox, el('div', { class: 'row' }, btn(T('%s auch anzeigen', other), 'btn-second btn-sm', () => { fill(otherBox, spin(T('Prüft …'))); askOther(src.ext).catch(noOther); }, 'search')),
            el('p', { class: 'tiny faint', text: T('Fragt dafür einmal ipify.org. Der Dienst sieht dabei deine Adresse.') }));
        if (src.own) { fill(otherBox, spin(T('Prüft …'))); askOther(src.own).catch(askBtn); } else if (src.ext) askBtn(); else noOther();
        fill(root, el('div', { class: 'layout' },
            el('div', { class: 'stack lg' },
                CF.card(T('So sieht dich das Internet'), 'monitor', el('div', { class: 'stack' },
                    el('div', { class: 'row' }, el('div', { class: 'big-num mono', text: d.ip || '?' }), ibtn('copy', T('Kopieren'), () => CF.copy(d.ip || ''))),
                    kv([[T('Version'), d.v6 ? 'IPv6' : 'IPv4'], [T('Rechnername (Reverse DNS)'), d.host || '–'], [T('Verbindung'), (d.https ? 'HTTPS' : 'HTTP') + (d.proto ? ' · ' + d.proto : '')]]),
                    el('p', { class: 'small muted', text: T('Diese Adresse sieht jede Webseite, die du aufrufst. Ein VPN oder Tor ersetzt sie durch eine andere.') }))),
                CF.card(T('Deine %s-Adresse', other), 'wifi', otherBox),
                CF.card(T('Was dein Browser mitschickt'), 'list', el('div', { class: 'stack' },
                    el('p', { class: 'small muted', text: T('Diese Kopfzeilen gehen bei jedem Seitenaufruf mit, ganz ohne JavaScript.') }),
                    kv((d.headers || []).map(h => [h[0], h[1]]))))),
            el('div', { class: 'sticky stack lg' },
                CF.card(T('Was Seiten per JavaScript erfahren'), 'eye', el('div', { class: 'stack' }, kv(rows.map(r => [r[0], String(r[1])])),
                    el('p', { class: 'tiny faint', text: T('Zusammen ergeben solche Merkmale einen recht eindeutigen Fingerabdruck. Nichts davon wird hier gespeichert.') }))),
                CF.card('WebRTC', 'shield', rtcBox))));
    },
};
})();
