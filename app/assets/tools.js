/* Suchmaschine – Seite „Werkzeuge“: Übersicht mit Suche, Favoriten (☆) und „Zuletzt benutzt“ (Favoriten mit Konto beim Konto, sonst im Browser).
   Wird nur auf den Werkzeug-Seiten geladen. Die Werkzeuge selbst bringen ihre Skripte mit (app/modules/<id>/). */
(function () {
'use strict';
var SM = window.SM, $ = SM.$, $$ = SM.$$;

/* ---------- Werkzeuge: alte Adressen mit #rechner, #qr … öffnen das Werkzeug direkt ---------- */
if (/[?&]a=tools(&|$)/.test(location.search) && !/[?&]tool=/.test(location.search) && /^#[a-z]{2,12}$/.test(location.hash)) {
    var toolCard = document.getElementById(location.hash.slice(1));
    if (toolCard && toolCard.classList.contains('toolcard')) location.replace(toolCard.href);
}

/* ---------- Werkzeuge: Suche, Favoriten (☆) und „Zuletzt benutzt“, alles nur im Browser gespeichert ---------- */
var TF = 'sm_tools_fav', TR = 'sm_tools_recent';
function tget(k) { try { var v = JSON.parse(localStorage.getItem(k) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } }
function tsetLocal(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
/* Mit Konto liegen die Favoriten beim Konto (gleich auf jedem Gerät), der Browser hält nur eine Kopie. Ohne Konto bleibt es beim Browser. */
var favHost = $('[data-tools-fav-post]');
function favPush(v) {
    if (!favHost || !window.fetch) return;
    var fd = new FormData();
    fd.append('csrf', favHost.getAttribute('data-csrf'));
    fd.append('ids', JSON.stringify(v));
    fetch(favHost.getAttribute('data-tools-fav-post'), { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
}
function tset(k, v) { tsetLocal(k, v); if (k === TF) favPush(v); }
if (favHost) {
    var favSrv = [];
    try { favSrv = JSON.parse(favHost.getAttribute('data-tools-favs') || '[]'); } catch (e) {}
    // Erster Besuch nach dem Update: Favoriten aus diesem Browser einmalig zum Konto umziehen
    if (!favSrv.length && tget(TF).length && !localStorage.getItem(TF + '_moved')) favPush(tget(TF));
    else tsetLocal(TF, favSrv);
    try { localStorage.setItem(TF + '_moved', '1'); } catch (e) {}
}
var page = $('[data-tool-page]');
if (page) {
    var tid = page.getAttribute('data-tool-page');
    tset(TR, [tid].concat(tget(TR).filter(function (x) { return x !== tid; })).slice(0, 8));
    var pin = $('[data-tool-pin]');
    if (pin) {
        var paintPin = function () {
            var on = tget(TF).indexOf(tid) >= 0;
            pin.textContent = on ? '★' : '☆';
            pin.classList.toggle('is-on', on);
            pin.title = pin.getAttribute(on ? 'data-on' : 'data-off');
            pin.setAttribute('aria-label', pin.title);
        };
        pin.addEventListener('click', function () {
            var f = tget(TF);
            tset(TF, f.indexOf(tid) >= 0 ? f.filter(function (x) { return x !== tid; }) : f.concat([tid]));
            paintPin();
        });
        paintPin();
    }
}
var find = $('[data-tools-find]');
if (find) {
    var cards = $$('.toolcard[data-tool]');
    var byId = {};
    cards.forEach(function (c) { byId[c.getAttribute('data-tool')] = c; });
    var fillBox = function (box, list, ids) {
        list.textContent = '';
        ids.forEach(function (id) {
            if (!byId[id]) return;
            var c = byId[id].cloneNode(true);
            c.removeAttribute('id');
            c.classList.add('toolcard--copy');
            var pb = c.querySelector('.toolcard__pin');
            if (pb) pb.remove();
            list.appendChild(c);
        });
        box.hidden = !list.children.length;
    };
    var favs = function () {
        fillBox($('[data-tools-pinned]'), $('[data-tools-pinned-list]'), tget(TF));
        fillBox($('[data-tools-recent]'), $('[data-tools-recent-list]'), tget(TR).filter(function (x) { return tget(TF).indexOf(x) < 0; }).slice(0, 4));
    };
    // Stern an jeder Kachel
    cards.forEach(function (c) {
        var id = c.getAttribute('data-tool');
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'toolcard__pin';
        var paint = function () {
            var on = tget(TF).indexOf(id) >= 0;
            b.textContent = on ? '★' : '☆';
            b.classList.toggle('is-on', on);
            b.title = b.getAttribute('aria-label');
        };
        b.setAttribute('aria-label', '☆');
        b.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            var f = tget(TF);
            tset(TF, f.indexOf(id) >= 0 ? f.filter(function (x) { return x !== id; }) : f.concat([id]));
            paint();
            favs();
        });
        paint();
        c.appendChild(b);
    });
    favs();
    var norm = function (s) { return s.toLowerCase().replace(/ä/g, 'a').replace(/ö/g, 'o').replace(/ü/g, 'u').replace(/ß/g, 'ss'); };
    var run = function () {
        var q = norm(find.value.trim());
        var words = q.split(/\s+/).filter(Boolean);
        var any = false;
        $$('[data-tools-sec]').forEach(function (sec) {
            var vis = 0;
            $$('.toolcard', sec).forEach(function (c) {
                var kw = norm(c.getAttribute('data-kw') || '');
                var on = words.every(function (w) { return kw.indexOf(w) >= 0; });
                c.hidden = !on;
                if (on) vis++;
            });
            sec.hidden = !vis;
            if (vis) any = true;
        });
        var jump = $('[data-tools-jump]');
        if (jump) jump.hidden = !!q;
        if (q) $$('[data-tools-pinned], [data-tools-recent]').forEach(function (b) { b.hidden = true; });
        else favs();
        $('[data-tools-none]').hidden = any;
    };
    find.addEventListener('input', run);
    find.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') {
            var first = $$('[data-tools-sec] .toolcard').filter(function (c) { return !c.hidden; })[0];
            if (first) { ev.preventDefault(); location.href = first.href; }
        } else if (ev.key === 'Escape') { find.value = ''; run(); }
    });
}
})();
