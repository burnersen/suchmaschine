/* Suchmaschine – Werkzeug „Text-Schnipsel“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, ibtn, T, field, input, select } = CF;
const { fmtDT, qrSvg, qrDialog } = CF.Share;

const b64u = a => { let s = ''; a.forEach(x => { s += String.fromCharCode(x); }); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); };
const hex = a => Array.from(a, x => x.toString(16).padStart(2, '0')).join('');

/**
 * Verschlüsseln (v2): der Schlüssel kommt ganz aus dem Passwort (PBKDF2, 600.000 Runden, SHA-256). Aus 512 Bit werden
 * 256 Bit AES-Schlüssel und 256 Bit Prüfwert (auth). Nur die Prüfsumme des Prüfwerts liegt auf dem Server, darum braucht der Link keinen Schlüssel.
 * Liefert { data (JSON-Text für den Server), auth }
 */
async function seal(text, pass) {
    const salt = crypto.getRandomValues(new Uint8Array(16));
    const base = await crypto.subtle.importKey('raw', new TextEncoder().encode(pass), 'PBKDF2', false, ['deriveBits']);
    const bits = new Uint8Array(await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations: 600000 }, base, 512));
    const iv = crypto.getRandomValues(new Uint8Array(12));
    const k = await crypto.subtle.importKey('raw', bits.slice(0, 32), 'AES-GCM', false, ['encrypt']);
    const ct = new Uint8Array(await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, k, new TextEncoder().encode(JSON.stringify({ t: text }))));
    return { data: JSON.stringify({ v: 2, iv: b64u(iv), ct: b64u(ct), salt: b64u(salt) }), auth: hex(bits.slice(32)) };
}
/** Gut lesbares Zufallspasswort (ohne verwechselbare Zeichen), 12 Zeichen ≈ 70 Bit */
function randomPass() {
    const abc = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const r = crypto.getRandomValues(new Uint32Array(12));
    return Array.from(r, x => abc[x % abc.length]).join('');
}
const NOTE_MIN_PASS = 8;

CF.views.schnipsel = {
    mount(root, params) {
        if (!CF.loggedIn()) { fill(root, CF.msg('info', T('Text-Schnipsel kann man nach dem Anmelden anlegen. Abholen geht für jeden mit dem Link.')), el('a', { class: 'btn btn-primary', href: CF.boot.login, text: T('Anmelden') })); return; }
        if (!window.crypto || !crypto.subtle) { fill(root, CF.msg('danger', T('Verschlüsseln geht nur über HTTPS.'))); return; }
        const links = CF.ls.get('notes', {});
        const ta = el('textarea', { class: 'in', rows: 9, placeholder: T('Text, Passwort, Zugangsdaten, Notiz …'), maxlength: 80000 });
        if (params.text) ta.value = params.text;
        let hours = CF.ls.get('noteHours', 24), views = CF.ls.get('noteViews', 1);
        const pass = input({ type: 'text', placeholder: T('mindestens %s Zeichen', NOTE_MIN_PASS), autocomplete: 'off', spellcheck: 'false', autocapitalize: 'off' });
        pass.value = randomPass();
        const label = input({ placeholder: T('optional, nur für dich'), maxlength: 80 });
        const count = el('span', { class: 'tiny faint' });
        ta.addEventListener('input', () => { count.textContent = T('%s Zeichen', ta.value.length); });
        const out = el('div');
        const listBox = el('div', { class: 'hlist' });
        const make = btn(T('Verschlüsseln und Link erzeugen'), 'btn-primary btn-lg', async () => {
            if (!ta.value.trim()) { ta.focus(); return; }
            if (pass.value.length < NOTE_MIN_PASS) { CF.toast(T('Das Passwort braucht mindestens %s Zeichen.', NOTE_MIN_PASS), 'warn'); pass.focus(); return; }
            make.disabled = true;
            const pw = pass.value;
            try {
                const s = await seal(ta.value, pw);
                const r = await CF.api('note_create', { data: s.data, hours, views, pass: 1, auth: s.auth, label: label.value });
                const link = r.url;
                links[r.id] = link;
                CF.ls.set('notes', links);
                ta.value = ''; pass.value = randomPass(); label.value = ''; count.textContent = '';
                const pv = el('div', { class: 'preview', style: { minHeight: '0', padding: '.6rem', maxWidth: '9rem' } });
                pv.innerHTML = qrSvg(link);
                fill(out, el('div', { class: 'card flat', style: { marginTop: '.8rem' } }, el('div', { class: 'row nw res-row', style: { alignItems: 'flex-start' } }, pv,
                    el('div', { class: 'stack grow' }, CF.msg('ok', T('Fertig. Schick diesen Link an die Person, die den Text lesen soll:')),
                        el('div', { class: 'code-line' }, el('span', { text: link })),
                        el('div', { class: 'row' }, btn(T('Link kopieren'), 'btn-primary btn-sm', () => CF.copy(link), 'copy'),
                            navigator.share ? btn(T('Teilen'), 'btn-second btn-sm', () => CF.share({ url: link }), 'share') : null,
                            btn(T('QR-Code'), 'btn-ghost btn-sm', () => qrDialog(link, T('Text-Schnipsel')), 'qr')),
                        el('div', { class: 'small', text: T('Passwort (am besten auf einem anderen Weg schicken):') }),
                        el('div', { class: 'code-line' }, el('span', { text: pw })),
                        el('div', { class: 'row' }, btn(T('Passwort kopieren'), 'btn-second btn-sm', () => CF.copy(pw), 'copy'),
                            btn(T('Link und Passwort kopieren'), 'btn-ghost btn-sm', () => CF.copy(link + '\n' + T('Passwort: %s', pw)), 'copy'))))));
                CF.copy(link, true);
                CF.toast(T('Link kopiert'));
                load();
            } catch (e) { CF.toast(e.message, 'bad', 4500); }
            make.disabled = false;
        }, 'lock');
        async function load() {
            try {
                const r = await CF.api('note_list', {});
                fill(listBox, r.notes.length ? r.notes.map(n => el('div', { class: 'hrow note-row' },
                    el('div', { class: 'ico', icon: n.pass ? 'lock' : 'text' }),
                    el('div', { class: 'grow' }, el('div', { class: 't', text: n.label || T('Schnipsel vom %s', fmtDT(n.created)) }),
                        el('div', { class: 'm', text: T('gültig bis %s', fmtDT(n.expires)) + ' · ' + (n.left === 0 ? T('beliebig oft bis dahin') : n.left === 1 ? T('wird beim Lesen gelöscht') : T('noch %s Abrufe', n.left)) })),
                    links[n.id] ? ibtn('copy', T('Link kopieren'), () => CF.copy(links[n.id]), 'sm') : el('span', { class: 'tiny faint', title: T('Den Link kennt nur der Browser, in dem du ihn erzeugt hast.'), text: T('Link nur dort') }),
                    ibtn('trash', T('Löschen'), async () => { if (await CF.confirm(T('Schnipsel löschen? Der Link funktioniert dann nicht mehr.'), T('Löschen'), true)) { await CF.api('note_delete', { id: n.id }); delete links[n.id]; CF.ls.set('notes', links); load(); } }, 'sm')))
                    : CF.empty('text', T('Keine offenen Schnipsel.')));
                // Links zu längst gelöschten Schnipseln vergessen
                Object.keys(links).forEach(id => { if (!r.notes.some(n => n.id === id)) delete links[id]; });
                CF.ls.set('notes', links);
            } catch (e) { fill(listBox, CF.msg('danger', e.message)); }
        }
        fill(root, el('div', { class: 'layout' },
            el('div', { class: 'stack lg' },
                CF.card(T('Neuer Schnipsel'), 'lock', el('div', { class: 'stack' },
                    field(T('Text'), ta), count,
                    el('div', { class: 'grid2' },
                        field(T('Gültig'), select([['1', T('1 Stunde')], ['24', T('1 Tag')], ['72', T('3 Tage')], ['168', T('7 Tage')], ['720', T('30 Tage')]], String(hours), v => { hours = +v; CF.ls.set('noteHours', hours); })),
                        field(T('Abrufe'), select([['1', T('einmal, danach weg')], ['3', T('3 Mal')], ['10', T('10 Mal')], ['0', T('beliebig bis zum Ablauf')]], String(views), v => { views = +v; CF.ls.set('noteViews', views); }))),
                    el('div', { class: 'grid2' }, field(T('Passwort (Pflicht)'), el('div', { class: 'row nw' }, pass, ibtn('refresh', T('Neues Zufallspasswort'), () => { pass.value = randomPass(); }, 'sm')), T('schon ausgefüllt, getrennt vom Link schicken')), field(T('Bezeichnung'), label)),
                    el('div', { class: 'row' }, make), out)),
                CF.card(T('Deine offenen Schnipsel'), 'list', listBox)),
            el('div', { class: 'sticky stack lg' },
                CF.card(T('So funktioniert es'), 'shield', el('div', { class: 'stack small' },
                    el('p', { text: T('Dein Browser verschlüsselt den Text mit AES-256-GCM. Der Schlüssel entsteht aus dem Passwort und verlässt deinen Browser nie, darum ist der Link so kurz.') }),
                    el('p', { text: T('Auf dem Server liegt nur unlesbarer Datensalat. Nach dem letzten erlaubten Abruf oder nach Ablauf wird er gelöscht.') }),
                    el('p', { text: T('Die Abholseite zeigt den Text erst nach einem Klick. So verbrauchen Linkvorschauen in Messengern keinen Abruf.') }),
                    el('p', { text: T('Schick das Passwort auf einem anderen Weg als den Link (z. B. per Anruf oder anderem Messenger). Wer nur den Link hat, kann nichts lesen.') }))))));
        load();
        setTimeout(() => CF.focus(ta), 30);
    },
};
})();
