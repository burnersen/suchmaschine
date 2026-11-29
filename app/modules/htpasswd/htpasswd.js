/* Suchmaschine – Werkzeug „.htpasswd-Generator“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, field, input } = CF;
const { copyBtn, two } = CF.Dev;

CF.views.htpasswd = {
    mount(root) {
        const user = input({ placeholder: T('Benutzername'), autocomplete: 'off', spellcheck: 'false' });
        const pass = input({ type: 'text', placeholder: T('Passwort'), autocomplete: 'off', spellcheck: 'false' });
        let algo = 'bcrypt';
        const out = el('div', { class: 'stack' });
        const go = btn(T('Zeile erzeugen'), 'btn-primary', async () => {
            go.disabled = true;
            try {
                const r = await CF.api('htpasswd', { user: user.value, pass: pass.value, algo });
                const conf = 'AuthType Basic\nAuthName "' + T('Geschützter Bereich') + '"\nAuthUserFile /absoluter/pfad/zu/.htpasswd\nRequire valid-user';
                fill(out, field('.htpasswd', el('div', { class: 'out-box', text: r.line })), el('div', { class: 'row' }, copyBtn(r.line)),
                    field('.htaccess', el('div', { class: 'out-box', text: conf })), el('div', { class: 'row' }, copyBtn(conf)),
                    CF.msg('info', T('Den Pfad bei AuthUserFile durch den echten, absoluten Pfad auf deinem Webspace ersetzen. Die .htpasswd am besten außerhalb des öffentlichen Ordners ablegen.')));
            } catch (e) { CF.toast(e.message, 'bad', 4000); }
            go.disabled = false;
        }, 'lock');
        fill(root, two([field(T('Benutzer'), user), field(T('Passwort'), pass), el('div', { class: 'row' }, btn(T('Passwort erzeugen'), 'btn-ghost btn-sm', () => { pass.value = Array.from(crypto.getRandomValues(new Uint8Array(18)), x => 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'[x % 56]).join(''); }, 'refresh')),
            field(T('Verfahren'), CF.seg([['bcrypt', T('bcrypt (empfohlen)')], ['sha', T('SHA-1 (alt)')]], algo, v => { algo = v; })), el('div', { class: 'row' }, go),
            el('p', { class: 'tiny faint', text: T('bcrypt rechnet dein eigener Server (password_hash), das Passwort wird nicht gespeichert.') })], [out]));
    },
};
})();
