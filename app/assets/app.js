/* Suchmaschine – etwas Komfort im Browser. Ohne JavaScript funktioniert alles auch, nur schlichter. */
(function () {
    'use strict';

    var root = document.documentElement;
    var body = document.body;
    root.classList.add('has-js');
    var $ = function (sel, el) { return (el || document).querySelector(sel); };
    var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
    // Für die kleinen Skripte der Module (app/modules/<id>/card.js …): dieselben Helfer wie hier
    window.SM = { $: $, $$: $$, copy: copyText, rnd: rnd, lang: root.lang };

    function loading(on) { body.classList.toggle('is-loading', on); }
    window.addEventListener('pageshow', function () { loading(false); });

    function plainClick(ev) { return ev.button === 0 && !ev.ctrlKey && !ev.metaKey && !ev.shiftKey && !ev.altKey; }

    /* ---------- Zurück-Taste: schließt erst, was gerade offen ist (Bildvorschau, QR-Code, Tastenkürzel), statt die Seite zu verlassen ----------
       Beim Öffnen kommt ein Eintrag in den Verlauf des Browsers. „Zurück“ (Taste oder Wischen am Handy) nimmt ihn wieder weg
       und schließt dabei. Wird über den Knopf geschlossen, geht der Eintrag von selbst wieder weg. */
    var layers = [], layerSkip = 0, canPush = !!(window.history && history.pushState);
    function layerOpen(closeFn) {
        if (!canPush || layers.indexOf(closeFn) >= 0) return;
        try { history.pushState({ smLayer: layers.length + 1 }, ''); layers.push(closeFn); } catch (e) {}
    }
    function layerClosed(closeFn) {
        var i = layers.lastIndexOf(closeFn);
        if (i < 0) return;
        layers.splice(i, 1);
        layerSkip++;
        history.back();
    }
    if (canPush) {
        window.addEventListener('popstate', function () {
            if (layerSkip > 0) { layerSkip--; return; }
            var f = layers.pop();
            if (f) f();
        });
        // Seite neu geladen, während etwas offen war: der übrig gebliebene Eintrag soll kein zweites „Zurück“ kosten
        try { if (history.state && history.state.smLayer) { layerSkip++; history.back(); } } catch (e) {}
    }

    // Ladeanzeige bei Formularen und internen Links
    $$('form[data-busy], form[data-search]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (body.classList.contains('is-loading')) { ev.preventDefault(); return; }
            loading(true);
        });
    });
    $$('a[data-load], .brand').forEach(function (a) {
        a.addEventListener('click', function (ev) { if (plainClick(ev)) loading(true); });
    });

    /* ---------- Platzhalter beim Suchen: Manche Dienste brauchen live mehrere Sekunden (DataForSEO fragt Google in dem Moment ab).
       Bis die neue Seite da ist, zeigt die alte sofort graue Platzhalter statt der alten Treffer, nach ein paar Sekunden mit einem Hinweis.
       Nur für Konten (data-skel): Gäste werden ohnehin gleich zu ihrer Suchmaschine weitergeschickt. ---------- */
    var skelText = body.getAttribute('data-skel'), skelT = 0;
    // Führt die Adresse zu einer Trefferseite hier? Bangs und eingefügte Adressen gehen woandershin, Aktionen (?a=…) auch.
    function skelUrl(href) {
        var u;
        try { u = new URL(href, location.href); } catch (e) { return null; }
        if (u.origin !== location.origin || u.searchParams.has('a') || u.searchParams.has('part')) return null;
        var q = (u.searchParams.get('q') || '').trim();
        if (!q || /(^|\s)![^\s!]/.test(q) || /^https?:\/\//i.test(q) || /^[^\s\/]+\.[a-z]{2,}(\/\S*)?$/i.test(q)) return null;
        return u;
    }
    function skelBar(cls) { var s = document.createElement('span'); s.className = 'skel__bar' + (cls ? ' skel__bar--' + cls : ''); return s; }
    function skelDiv(cls) { var d = document.createElement('div'); d.className = cls; return d; }
    function skeleton(href) {
        if (skelText === null || $('.skel')) return false;
        var u = skelUrl(href);
        if (!u) return false;
        var serp = $('main.serp'), home = $('main.home');
        if (!serp && !home) return false;
        var kind = u.searchParams.get('t') || 'web';
        if (['web', 'images', 'news', 'videos'].indexOf(kind) < 0) kind = 'web';
        var box = skelDiv('skel skel--' + kind);
        box.setAttribute('role', 'status');
        box.setAttribute('aria-busy', 'true');
        var note = document.createElement('p');
        note.className = 'skel__note';
        note.textContent = skelText;
        box.appendChild(note);
        if (kind === 'images') {
            var grid = skelDiv('skel__grid');
            for (var g = 0; g < 18; g++) grid.appendChild(skelDiv('skel__tile'));
            box.appendChild(grid);
        } else {
            for (var i = 0; i < 6; i++) {
                var row = skelDiv('skel__res'), text = skelDiv('skel__text'), head = skelDiv('skel__head');
                head.appendChild(skelDiv('skel__dot'));
                head.appendChild(skelBar('site'));
                text.appendChild(head);
                text.appendChild(skelBar('title'));
                text.appendChild(skelBar());
                text.appendChild(skelBar('short'));
                row.appendChild(text);
                if (kind !== 'web') row.appendChild(skelDiv('skel__thumb'));
                box.appendChild(row);
            }
        }
        if (serp) {
            serp.parentNode.insertBefore(box, serp);
            window.scrollTo(0, 0);
        } else {
            home.appendChild(box);
        }
        body.classList.add('is-skel');
        // Der Hinweis kommt erst, wenn es dauert: bei schnellen Diensten sieht man ihn nie
        skelT = setTimeout(function () { box.classList.add('is-slow'); }, 2500);
        return true;
    }
    function skelOff() {
        clearTimeout(skelT);
        var s = $('.skel');
        if (s) s.parentNode.removeChild(s);
        body.classList.remove('is-skel');
    }
    // Zurück-Taste: Der Browser zeigt die Seite aus seinem Speicher wieder, dann ohne Platzhalter
    window.addEventListener('pageshow', skelOff);
    // Ausgefüllte Adresse eines Formulars mit GET (Suchfeld, Filter)
    function formUrl(f, btn) {
        if (!f || (f.method || 'get').toLowerCase() !== 'get' || !window.URLSearchParams || !window.FormData) return '';
        var p = new URLSearchParams();
        new FormData(f).forEach(function (v, k) { if (typeof v === 'string') p.append(k, v); });
        if (btn && btn.name) p.append(btn.name, btn.value);
        var u = new URL(f.action || location.href, location.href);
        u.search = p.toString();
        return u.href;
    }
    if (skelText !== null) {
        // Läuft nach den Handlern der Formulare und Links: Was die schon abgefangen haben (leeres Feld, doppelt abgeschickt), bleibt, wie es ist
        document.addEventListener('submit', function (ev) {
            if (!ev.defaultPrevented) skeleton(formUrl(ev.target, ev.submitter));
        });
        document.addEventListener('click', function (ev) {
            if (ev.defaultPrevented || !plainClick(ev)) return;
            var a = ev.target.closest && ev.target.closest('a[href]');
            if (!a || a.hasAttribute('download') || (a.target && a.target !== '_self')) return;
            if (skeleton(a.href) && a.classList.contains('tabs__tab')) {
                $$('.tabs__tab.is-active').forEach(function (t) { t.classList.remove('is-active'); });
                a.classList.add('is-active');
            }
        });
    }

    // „Links in neuem Tab öffnen“: gilt für jeden Link nach draußen, egal wo er steht (Treffer, Wetter, Kurzinfo, Hilfe …).
    // Läuft vor allen anderen Klick-Handlern, damit niemand den Link vorher im selben Tab öffnet.
    var newTab = body.hasAttribute('data-newtab');
    function external(a) {
        if (!a || !a.href || a.hasAttribute('download')) return false;
        try { var u = new URL(a.href, location.href); return (u.protocol === 'https:' || u.protocol === 'http:') && u.origin !== location.origin; } catch (e) { return false; }
    }
    function forceNewTab(a) {
        if (!newTab || !external(a)) return;
        a.target = '_blank';
        var parts = (a.getAttribute('rel') || '').split(' ').filter(Boolean);
        ['noopener', 'noreferrer'].forEach(function (r) { if (parts.indexOf(r) < 0) parts.push(r); });
        a.setAttribute('rel', parts.join(' '));
    }
    document.addEventListener('click', function (ev) { forceNewTab(ev.target.closest && ev.target.closest('a[href]')); }, true);

    // Autofokus nur am Rechner: am Handy würde sonst sofort die Tastatur aufgehen und die halbe Seite verdecken
    var coarse = !!(window.matchMedia && matchMedia('(pointer: coarse)').matches);
    $$('[data-autofocus]').forEach(function (i) { if (!coarse) { i.focus(); } });

    /* ---------- Suchfeld: Löschen-Knopf und Vorschläge aus dem eigenen Verlauf ---------- */
    var HKEY = 'sm_history';
    function hist() { try { var h = JSON.parse(localStorage.getItem(HKEY) || '[]'); return Array.isArray(h) ? h : []; } catch (e) { return []; } }
    function histSave(h) { try { localStorage.setItem(HKEY, JSON.stringify(h.slice(0, 60))); } catch (e) {} }
    function histAdd(q) {
        q = q.trim();
        if (!q) return;
        var h = hist().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); });
        h.unshift(q);
        histSave(h);
    }
    function histDel(q) { histSave(hist().filter(function (x) { return x !== q; })); }

    $$('form[data-search]').forEach(function (form) {
        var input = $('input[name="q"]', form);
        var clear = $('[data-clear]', form);
        var list = $('.sbox__list', form);
        var useHist = form.getAttribute('data-history') === '1';
        var bangUrl = form.getAttribute('data-bangs');
        var sugUrl = form.getAttribute('data-suggest');
        var sugCache = {}, sugT = 0;
        var target = $('[data-bang-target]', form);
        var active = -1;
        var items = [];     // {kind: 'hist', text} oder {kind: 'bang', t, n, d, dead}
        var mode = '';
        var bangCache = {};
        var seq = 0, tSeq = 0;

        function sync() { form.classList.toggle('has-value', input.value.length > 0); }
        input.addEventListener('input', function () { sync(); render(); showTarget(); });
        sync();
        clear.addEventListener('click', function () { input.value = ''; sync(); input.focus(); render(); showTarget(); });

        form.addEventListener('submit', function (ev) {
            if (!input.value.trim()) { ev.preventDefault(); loading(false); input.focus(); return; }
            if (useHist) histAdd(input.value);
            close();
        });

        function close() { list.hidden = true; form.classList.remove('is-open'); input.setAttribute('aria-expanded', 'false'); active = -1; mode = ''; }

        function mark(text, q) {
            var span = document.createElement('span');
            span.className = 'sbox__text';
            var i = q ? text.toLowerCase().indexOf(q.toLowerCase()) : -1;
            if (i === 0) {
                span.appendChild(document.createTextNode(text.slice(0, q.length)));
                var b = document.createElement('b');
                b.textContent = text.slice(q.length);
                span.appendChild(b);
            } else {
                span.textContent = text;
            }
            return span;
        }

        /* ---- Bangs: das Wort mit „!“ an der Schreibmarke, Vorschläge vom Server, Ziel unter dem Feld ---- */
        function bangAt() {
            var v = input.value, pos = input.selectionStart === null || input.selectionStart === undefined ? v.length : input.selectionStart;
            var start = v.lastIndexOf(' ', pos - 1) + 1, end = v.indexOf(' ', pos);
            if (end < 0) end = v.length;
            var w = v.slice(start, end);
            return w.charAt(0) === '!' ? { w: w.slice(1).toLowerCase(), start: start, end: end } : null;
        }
        function bangGet(q, cb) {
            if (!bangUrl) return;
            if (bangCache.hasOwnProperty(q)) { cb(bangCache[q]); return; }
            fetch(bangUrl + (bangUrl.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) { if (j) { bangCache[q] = j; cb(j); } })
                .catch(function () {});
        }
        // Erstes oder letztes Wort ist ein Bang? Dann zeigen, wohin es geht
        var tTimer = 0;
        function showTarget() {
            if (!target || !bangUrl) return;
            clearTimeout(tTimer);
            var words = input.value.trim().split(/\s+/), w = '', rest = '';
            if (words[0] && words[0].charAt(0) === '!' && words[0].length > 1) { w = words[0]; rest = words.slice(1).join(' '); }
            else if (words.length > 1 && words[words.length - 1].charAt(0) === '!' && words[words.length - 1].length > 1) { w = words[words.length - 1]; rest = words.slice(0, -1).join(' '); }
            if (!w) { target.hidden = true; form.classList.remove('has-bang'); return; }
            tTimer = setTimeout(function () {
                var my = ++tSeq;
                bangGet(w.slice(1).toLowerCase(), function (j) {
                    if (my !== tSeq) return;
                    var e = j.exact;
                    target.innerHTML = '';
                    if (!e) { target.hidden = true; form.classList.remove('has-bang'); return; }
                    var go = document.createElement('span');
                    go.className = 'sbox__go-to';
                    go.textContent = (form.getAttribute('data-label-go') || '→') + ' ';
                    var b = document.createElement('b');
                    b.textContent = e.n;
                    var d = document.createElement('small');
                    d.textContent = ' ' + e.d;
                    target.appendChild(go); target.appendChild(b); target.appendChild(d);
                    if (e.dead) { var x = document.createElement('span'); x.className = 'tag tag--warn'; x.textContent = form.getAttribute('data-label-dead'); target.appendChild(document.createTextNode(' ')); target.appendChild(x); }
                    if (!rest) { var h = document.createElement('span'); h.className = 'sbox__hint'; h.textContent = ' · ' + form.getAttribute('data-label-type'); target.appendChild(h); }
                    target.hidden = false;
                    form.classList.add('has-bang');
                });
            }, 80);
        }

        function open() {
            list.hidden = false;
            form.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        }

        function render() {
            if (document.activeElement !== input) { close(); return; }
            var bw = bangUrl ? bangAt() : null;
            if (bw) {
                var my = ++seq;
                bangGet(bw.w, function (j) {
                    if (my !== seq || document.activeElement !== input) return;
                    items = (j.list || []).map(function (b) { return { kind: 'bang', t: b.t, n: b.n, d: b.d, dead: b.dead }; });
                    draw(bw.w);
                });
                return;
            }
            var q = input.value.trim();
            var lq = q.toLowerCase();
            var mine = !useHist ? [] : hist().filter(function (x) { return !lq || (x.toLowerCase().indexOf(lq) !== -1 && x.toLowerCase() !== lq); })
                .slice(0, lq ? 4 : 8).map(function (x) { return { kind: 'hist', text: x }; });
            var my = ++seq;   // noch laufende Bang-Vorschläge gelten nicht mehr
            items = mine;
            draw(q);
            // Vorschläge von Brave (Autosuggest, über den eigenen Server) unter den eigenen letzten Suchen
            if (!sugUrl || q.length < 2 || q.charAt(0) === '!') return;
            function add(list) {
                if (my !== seq || document.activeElement !== input || input.value.trim() !== q) return;
                var have = {};
                mine.forEach(function (it) { have[it.text.toLowerCase()] = true; });
                items = mine.concat(list.filter(function (x) { return !have[x.toLowerCase()] && x.toLowerCase() !== lq; })
                    .slice(0, 10 - mine.length).map(function (x) { return { kind: 'sug', text: x }; }));
                draw(q);
            }
            clearTimeout(sugT);
            if (sugCache[lq]) { add(sugCache[lq]); return; }
            // Bis die Antwort da ist: passende Vorschläge vom Anfang des Worts gleich zeigen (schon geladen, kostet nichts)
            for (var n = lq.length - 1; n >= 2; n--) {
                var old = sugCache[lq.slice(0, n)];
                if (!old) continue;
                old = old.filter(function (x) { return x.toLowerCase().indexOf(lq) === 0; });
                if (old.length) add(old);
                break;
            }
            sugT = setTimeout(function () {
                fetch(sugUrl + (sugUrl.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (j) { if (j && Array.isArray(j.list)) { sugCache[lq] = j.list; add(j.list); } })
                    .catch(function () {});
            }, 200);
        }

        function draw(q) {
            list.innerHTML = '';
            active = -1;
            if (!items.length) { close(); return; }
            mode = items[0].kind;
            items.forEach(function (it, i) {
                var li = document.createElement('li');
                li.className = 'sbox__opt' + (it.kind === 'bang' ? ' sbox__opt--bang' : '');
                li.setAttribute('role', 'option');
                li.id = 'sbox-opt-' + i;
                if (it.kind === 'bang') {
                    var c = document.createElement('code');
                    c.appendChild(mark('!' + it.t, '!' + q));
                    li.appendChild(c);
                    var n = document.createElement('span');
                    n.className = 'sbox__text';
                    n.textContent = it.n;
                    li.appendChild(n);
                    var d = document.createElement('small');
                    d.className = 'sbox__dom' + (it.dead ? ' is-dead' : '');
                    d.textContent = it.d;
                    if (it.dead) d.title = form.getAttribute('data-label-dead');
                    li.appendChild(d);
                    li.addEventListener('mousedown', function (ev) { ev.preventDefault(); pickBang(it.t); });
                } else if (it.kind === 'sug') {
                    li.className += ' sbox__opt--sug';
                    li.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.8-4.8"/></svg>';
                    li.appendChild(mark(it.text, q));
                    li.addEventListener('mousedown', function (ev) { ev.preventDefault(); pick(it.text); });
                } else {
                    li.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>';
                    li.appendChild(mark(it.text, q));
                    var del = document.createElement('button');
                    del.type = 'button';
                    del.className = 'sbox__del';
                    del.textContent = form.getAttribute('data-label-remove') || '×';
                    del.addEventListener('mousedown', function (ev) { ev.preventDefault(); ev.stopPropagation(); histDel(it.text); render(); });
                    li.appendChild(del);
                    li.addEventListener('mousedown', function (ev) { ev.preventDefault(); pick(it.text); });
                }
                list.appendChild(li);
            });
            open();
        }

        function pick(text) {
            input.value = text;
            sync();
            close();
            if (typeof form.requestSubmit === 'function') { form.requestSubmit(); } else { histAdd(text); loading(true); form.submit(); }
        }

        // Bang übernehmen: Kürzel einsetzen, Leerzeichen dahinter, weiter tippen
        function pickBang(t) {
            var bw = bangAt(), v = input.value;
            if (!bw) { bw = { start: 0, end: 0 }; }
            var after = v.slice(bw.end).replace(/^\s+/, '');
            input.value = v.slice(0, bw.start) + '!' + t + ' ' + after;
            var pos = bw.start + t.length + 2;
            input.setSelectionRange(pos, pos);
            sync();
            close();
            showTarget();
            input.focus();
        }

        var typed = input.value;
        input.addEventListener('input', function () { typed = input.value; });

        function move(d) {
            if (list.hidden || !items.length) return;
            active += d;
            if (active >= items.length) active = -1;
            if (active < -1) active = items.length - 1;
            $$('.sbox__opt', list).forEach(function (li, i) { li.classList.toggle('is-active', i === active); });
            input.setAttribute('aria-activedescendant', active >= 0 ? 'sbox-opt-' + active : '');
            if (mode !== 'bang') { input.value = active >= 0 ? items[active].text : typed; sync(); }
        }

        input.addEventListener('focus', function () { typed = input.value; render(); });
        input.addEventListener('click', function () { if (bangAt()) render(); });
        input.addEventListener('blur', function () { setTimeout(function () { if (document.activeElement !== input) close(); }, 120); });
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowDown') { ev.preventDefault(); if (list.hidden) render(); else move(1); }
            else if (ev.key === 'ArrowUp') { ev.preventDefault(); move(-1); }
            else if (ev.key === 'Escape') { if (!list.hidden) { ev.preventDefault(); close(); } else { input.blur(); } }
            else if (ev.key === 'Delete' && ev.shiftKey && active >= 0 && items[active].kind === 'hist') { ev.preventDefault(); histDel(items[active].text); render(); }
            else if (mode === 'bang' && !list.hidden && (ev.key === 'Tab' || (ev.key === 'Enter' && active >= 0))) {
                var it = items[active >= 0 ? active : 0];
                // Enter ohne Auswahl, wenn das Kürzel schon stimmt: ganz normal abschicken
                if (ev.key === 'Tab' && ev.shiftKey) return;
                ev.preventDefault();
                pickBang(it.t);
            }
        });
        // Knopf „!“: Bang an den Anfang setzen und die Liste öffnen
        var bbtn = $('[data-bang-btn]', form);
        if (bbtn) bbtn.addEventListener('click', function () {
            var v = input.value.replace(/^\s+/, '');
            if (v.charAt(0) !== '!') input.value = '!' + (v ? ' ' + v : '');
            input.focus();
            input.setSelectionRange(1, 1);
            sync();
            render();
        });
        showTarget();
    });

    // Verlauf löschen (Einstellungen)
    $$('[data-clear-history]').forEach(function (b) {
        b.addEventListener('click', function () {
            try { localStorage.removeItem(HKEY); } catch (e) {}
            b.textContent = b.getAttribute('data-done');
            b.disabled = true;
        });
    });

    /* ---------- Favicons: erst zeigen, wenn geladen; sonst bleibt der Anfangsbuchstabe ---------- */
    $$('.fav img').forEach(function (img) {
        function ok() { img.classList.add('is-loaded'); }
        if (img.complete && img.naturalWidth > 1) ok(); else img.addEventListener('load', function () { if (img.naturalWidth > 1) ok(); });
    });
    document.addEventListener('error', function (ev) {
        var el = ev.target;
        if (el && el.tagName === 'IMG') {
            if (el.parentNode && el.parentNode.classList && el.parentNode.classList.contains('fav')) el.remove();
            else if (el.closest('.grid__item')) el.closest('.grid__item').remove();
            // Vorschaubild eines Treffers lädt nicht: ganz weg, damit der Text die volle Breite bekommt statt neben einem grauen Kasten zu stehen
            else if (el.classList.contains('res__thumb') || el.classList.contains('news__img')) el.remove();
            else if (!el.hasAttribute('data-lb-img')) el.style.visibility = 'hidden';
        }
    }, true);

    /* ---------- Design umschalten: automatisch → hell → dunkel ---------- */
    var order = ['auto', 'light', 'dark'];
    $$('[data-theme-toggle]').forEach(function (btn) {
        function label() { btn.title = btn.getAttribute('data-label-' + root.getAttribute('data-theme')) || ''; }
        label();
        btn.addEventListener('click', function () {
            var next = order[(order.indexOf(root.getAttribute('data-theme')) + 1) % order.length];
            root.setAttribute('data-theme', next);
            // Nur für das Verzeichnis der Suchmaschine, nicht für andere Programme auf derselben Domain
            var path = btn.getAttribute('data-path') || '/';
            document.cookie = 'sm_theme=' + next + '; path=' + path + '; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            if (path !== '/') document.cookie = 'sm_theme=; path=/; max-age=0';   // alter Cookie von Version 1.4 und früher
            label();
            themeColor();
        });
    });

    /* ---------- Statusleiste des Handys in der Farbe der Seite (theme-color), auch bei eigenen Farben und nach dem Umschalten ---------- */
    function themeColor() {
        var bg = '';
        try { bg = getComputedStyle(root).getPropertyValue('--bg').trim(); } catch (e) {}
        if (!/^#[0-9a-f]{3,8}$/i.test(bg)) return;
        $$('meta[name="theme-color"]').forEach(function (m) {
            m.removeAttribute('media');
            // Solange die Bildvorschau offen ist, bleibt die Leiste schwarz: dann nur merken, was danach gilt
            if (m.hasAttribute('data-orig') && m.getAttribute('content') === '#000000') m.setAttribute('data-orig', bg);
            else { m.setAttribute('content', bg); if (m.hasAttribute('data-orig')) m.setAttribute('data-orig', bg); }
        });
    }
    themeColor();
    window.addEventListener('load', themeColor);   // das Stylesheet mit dem eigenen Aussehen kann später fertig sein
    if (window.matchMedia) {
        var mq = matchMedia('(prefers-color-scheme: dark)');
        if (mq.addEventListener) mq.addEventListener('change', themeColor); else if (mq.addListener) mq.addListener(themeColor);
    }

    /* ---------- App: Service Worker (Seite „Keine Verbindung“, schneller Start), nur über https ---------- */
    var swUrl = body.getAttribute('data-sw');
    if (swUrl && 'serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () { navigator.serviceWorker.register(swUrl).catch(function () {}); });
    }
    // Seite „Keine Verbindung“: von selbst neu laden, sobald das Netz zurück ist
    if ($('[data-offline]')) {
        window.addEventListener('online', function () { location.reload(); });
        $$('[data-offline-retry]').forEach(function (a) { a.addEventListener('click', function (ev) { ev.preventDefault(); loading(true); location.reload(); }); });
        // Liegen Werkzeuge auf dem Gerät, gibt es einen Knopf dorthin
        var offLink = $('[data-offline-tools]');
        if (offLink && window.caches && 'serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistration().then(function (reg) {
                return reg && caches.match(new URL('?sm-off=_', reg.scope).href);
            }).then(function (hit) { if (hit) offLink.hidden = false; }).catch(function () {});
        }
    }

    /* ---------- Installierte App: Werkzeuge für „ohne Internet“ auf dem Gerät ablegen (app/assets/sw.js) ----------
       Jede Seite nennt die Kennung des Pakets. In der installierten App legt der Service Worker es an, sonst hält er nur
       ein schon vorhandenes Paket aktuell (zum Beispiel nach dem Abmelden). */
    var isApp = !!(window.matchMedia && (matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: fullscreen)').matches
        || matchMedia('(display-mode: minimal-ui)').matches)) || navigator.standalone === true;
    if (isApp) root.classList.add('is-app');
    var offKey = body.getAttribute('data-offkey');
    if (offKey && swUrl && 'serviceWorker' in navigator && window.isSecureContext && navigator.onLine !== false) {
        navigator.serviceWorker.ready.then(function (reg) {
            if (reg.active) reg.active.postMessage({ type: 'offsync', key: offKey, url: body.getAttribute('data-offpack'), install: isApp });
        }).catch(function () {});
    }
    // Hinweis in der Werkzeug-Übersicht: in der App „liegt schon auf dem Gerät“ statt „als App speichern“
    $$('[data-offhint]').forEach(function (p) {
        var span = $('span', p);
        if (isApp && span && p.getAttribute('data-app-text')) span.textContent = p.getAttribute('data-app-text');
    });
    // Abgelegte Übersicht ohne Internet: Werkzeuge, die das Netz brauchen, ausgrauen
    if ($('[data-offcopy]')) {
        $$('.toolcard[data-tool]').forEach(function (a) {
            if (a.hasAttribute('data-off')) return;
            a.classList.add('is-needs-net');
            a.setAttribute('aria-disabled', 'true');
        });
    }

    /* ---------- Zeilen zum Wischen: Einstellungen, Verwaltung, Gruppen der Werkzeuge, Reiter der Suche ----------
       Nie darf ein Knopf am Rand angeschnitten sein. Darum wird die Zeile in Seiten aufgeteilt: Was nicht mehr ganz passt, rückt komplett
       auf die nächste Seite, und beim Wischen rastet immer eine ganze Seite ein. Der aktive Punkt ist beim Laden zu sehen. */
    $$('.subnav, .tools__jump, .tabs__inner').forEach(function (bar) {
        function edges() {
            var strip = bar.classList.contains('is-strip');
            bar.classList.toggle('is-more-left', strip && bar.scrollLeft > 4);
            bar.classList.toggle('is-more-right', strip && bar.scrollLeft + bar.clientWidth < bar.scrollWidth - 4);
        }
        function layout() {
            var items = [].slice.call(bar.children).filter(function (el) { return el.offsetWidth > 0; });
            bar.classList.remove('is-strip');
            items.forEach(function (el) { el.style.marginRight = ''; el.classList.remove('is-first'); });
            if (getComputedStyle(bar).flexDirection === 'column' || bar.scrollWidth <= bar.clientWidth + 1 || !items.length) { edges(); return; }
            var cs = getComputedStyle(bar), W = bar.clientWidth, padL = parseFloat(cs.paddingLeft) || 0, padR = parseFloat(cs.paddingRight) || 0;
            // Erst alles messen, dann verschieben. Bei anderer Schriftgröße (Aussehen, zoom) misst Safari die Knöpfe vergrößert, die Zeile aber nicht: umrechnen
            var z = bar.getBoundingClientRect().width / bar.offsetWidth || 1;
            var box = items.map(function (el) { var r = el.getBoundingClientRect(); return [r.left / z, r.right / z]; });
            var start = 0, cur = 0, first = [0];
            for (var k = 1; k < items.length; k++) {
                if (box[k][1] - box[start][0] <= W - padL - padR + 0.5) continue;
                items[k - 1].style.marginRight = Math.max(0, Math.ceil(W - (box[k][0] - box[start][0]))) + 'px';   // Abstand bis zur nächsten Seite
                start = k;
                first.push(k);
            }
            var last = items.length - 1;
            items[last].style.marginRight = Math.max(0, Math.ceil(W - padL - padR - (box[last][1] - box[start][0]))) + 'px';
            bar.classList.add('is-strip');
            items.forEach(function (el, n) { if (el.classList.contains('is-active') || el.hasAttribute('aria-current')) cur = n; });
            first.forEach(function (n) { items[n].classList.add('is-first'); });
            var page = first.filter(function (n) { return n <= cur; }).pop();
            bar.scrollLeft = items[page].offsetLeft - items[0].offsetLeft;
            edges();
        }
        layout();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(layout);
        bar.addEventListener('scroll', edges, { passive: true });
        var w = bar.clientWidth;
        window.addEventListener('resize', function () { if (bar.clientWidth !== w) { w = bar.clientWidth; layout(); } });
    });

    /* ---------- Menüs schließen, wenn man daneben klickt ---------- */
    document.addEventListener('click', function (ev) {
        $$('details.menu[open], details.tools[open], details.pop[open], details.resmenu[open]').forEach(function (d) {
            if (!d.contains(ev.target)) d.removeAttribute('open');
        });
    });
    // Zeitraum-Menü unter den Reiter setzen (das Reiter-Band scrollt seitlich)
    $$('details.tools').forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (!d.open) return;
            var r = $('summary', d).getBoundingClientRect();
            var p = $('.tools__panel', d);
            p.style.left = Math.max(8, Math.min(r.left, window.innerWidth - p.offsetWidth - 8)) + 'px';
            p.style.top = r.bottom + 'px';
            $$('details.tools[open]').forEach(function (o) { if (o !== d) o.removeAttribute('open'); });
        });
    });
    // Beim Scrollen zu, außer man tippt gerade im Menü (eigener Dateityp; die Handy-Tastatur scrollt die Seite)
    window.addEventListener('scroll', function () {
        $$('details.tools[open]').forEach(function (d) {
            var f = document.activeElement;
            if (!(f && f.tagName === 'INPUT' && d.contains(f))) d.removeAttribute('open');
        });
    }, { passive: true });

    // Sicherheitsfragen (auch für Formulare, die erst später auf die Seite kommen, und für einzelne Knöpfe mit data-confirm-btn)
    document.addEventListener('submit', function (ev) {
        var f = ev.target, b = ev.submitter;
        var msg = b && b.getAttribute && b.getAttribute('data-confirm-btn') || (f.getAttribute && f.getAttribute('data-confirm'));
        if (msg && !window.confirm(msg)) { ev.preventDefault(); ev.stopImmediatePropagation(); loading(false); }
    }, true);
    // Auswahl, die sofort speichert (Suchmaschine der Gäste auf der Startseite), der Knopf wird dann nicht gebraucht
    $$('select[data-autosubmit-select]').forEach(function (s) {
        var b = $('[data-nojs]', s.form);
        if (b) b.hidden = true;
        s.addEventListener('change', function () { loading(true); s.form.submit(); });
    });
    // KI-Antwort von Brave: auf Knopfdruck oder automatisch, die Trefferliste wartet nicht darauf
    $$('[data-answer]').forEach(function (box) {
        var btn = $('[data-answer-go]', box), out = $('[data-answer-text]', box), spin = $('.spinner', box), go = $('.answer__go', box);
        function get() {
            if (!window.fetch) { box.hidden = true; return; }
            btn.disabled = true;
            spin.hidden = false;
            fetch(box.getAttribute('data-answer'), { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (r) { return r.status === 200 ? r.text() : ''; })
                .then(function (html) {
                    if (!html.trim()) { box.hidden = true; return; }
                    out.innerHTML = html;
                    go.hidden = true;
                    $('.answer__note', box).hidden = false;
                }, function () { out.textContent = box.getAttribute('data-error'); go.hidden = true; });
        }
        btn.addEventListener('click', get);
        if (box.hasAttribute('data-answer-auto')) get();
    });

    // Filter in der Trefferliste ohne OK-Knopf: Auswahl wirkt sofort, ein Zeitraum, sobald beide Tage stehen (oder einer, mit Enter)
    $$('.tools__form select').forEach(function (s) {
        s.addEventListener('change', function () { loading(true); skeleton(formUrl(s.form)); s.form.submit(); });
    });
    $$('.tools__form--range').forEach(function (f) {
        var d = $$('input[type="date"]', f);
        d.forEach(function (i) {
            i.addEventListener('change', function () { if (d.every(function (x) { return x.value; })) { loading(true); skeleton(formUrl(f)); f.submit(); } });
        });
    });

    // Schalter, die sofort speichern
    $$('form[data-autosubmit] input[type="checkbox"]').forEach(function (c) {
        c.addEventListener('change', function () { loading(true); c.form.submit(); });
    });

    // Passwortfelder für Keys: Anzeigen-Knopf
    $$('input[data-reveal]').forEach(function (input) {
        var wrap = document.createElement('span');
        wrap.className = 'reveal';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var b = document.createElement('button');
        b.type = 'button';
        var de = root.lang === 'de';
        b.textContent = de ? 'Zeigen' : 'Show';
        b.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.textContent = show ? (de ? 'Verbergen' : 'Hide') : (de ? 'Zeigen' : 'Show');
        });
        wrap.appendChild(b);
    });

    // Kopieren
    $$('[data-copy]').forEach(function (el) {
        el.addEventListener('click', function () {
            var t = el.textContent;
            if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () {
                el.textContent = el.getAttribute('data-done');
                setTimeout(function () { el.textContent = t; }, 1400);
            });
        });
    });

    /* ---------- App-Symbol aus dem Logo zeichnen (512 × 512, weißer Grund) ---------- */
    function logoToPng(src, cb) {
        var img = new Image();
        img.onload = function () {
            var c = document.createElement('canvas');
            c.width = c.height = 512;
            var x = c.getContext('2d');
            x.fillStyle = '#ffffff';
            x.fillRect(0, 0, 512, 512);
            var w = img.naturalWidth || 512, h = img.naturalHeight || 512;
            var s = Math.min(410 / w, 410 / h);
            x.drawImage(img, (512 - w * s) / 2, (512 - h * s) / 2, w * s, h * s);
            try { cb(c.toDataURL('image/png')); } catch (e) { cb(''); }
        };
        img.onerror = function () { cb(''); };
        img.src = src;
    }
    var logoFile = $('input[name="logo"]');
    var logoPng = $('[data-logo-png]');
    if (logoFile && logoPng) {
        var pending = false, submitLater = false;
        logoFile.addEventListener('change', function () {
            logoPng.value = '';
            var f = logoFile.files && logoFile.files[0];
            if (!f || !window.FileReader) return;
            pending = true;
            var r = new FileReader();
            r.onload = function () {
                logoToPng(r.result, function (png) {
                    logoPng.value = png;
                    pending = false;
                    if (submitLater) { submitLater = false; logoFile.form.submit(); }
                });
            };
            r.onerror = function () { pending = false; };
            r.readAsDataURL(f);
        });
        logoFile.form.addEventListener('submit', function (ev) {
            if (pending) { ev.preventDefault(); submitLater = true; }
        });
    }
    // Logo aus einer älteren Version ohne App-Symbol: einmal still nachholen
    var miss = $('[data-appicon-missing]');
    if (miss && window.fetch && window.FormData) {
        logoToPng(miss.getAttribute('data-logo-src'), function (png) {
            if (!png) return;
            var fd = new FormData();
            fd.append('csrf', miss.getAttribute('data-csrf'));
            fd.append('do', 'appicon');
            fd.append('png', png);
            fetch(miss.getAttribute('data-post'), { method: 'POST', body: fd, credentials: 'same-origin' });
        });
    }

    /* ---------- Endlos-Scrollen mit Widerstand ----------
       Jedes Nachladen kostet eine Suche, darum soll es nicht aus Versehen passieren. Nachgeladen wird erst,
       wenn man ganz unten angekommen ist (die Seite scrollt nicht weiter) und dann bewusst weiterzieht:
       am Handy ein deutlicher Wisch nach oben, mit Mausrad oder Touchpad mehrere Rasten, mit der Tastatur mehrmals ↓ oder Leertaste.
       Schwung vom normalen Scrollen zählt nicht: Die ersten Bewegungen direkt nach dem Ankommen werden übergangen.
       Lässt man vorher los, läuft der Balken zurück. Der Knopf lädt sofort. */
    function sizeTiles(list) {
        list.forEach(function (a) {
            var w = parseInt(a.getAttribute('data-w'), 10), h = parseInt(a.getAttribute('data-h'), 10);
            if (w > 0 && h > 0) {
                var ratio = Math.max(.5, Math.min(2.6, w / h));
                a.style.flexGrow = String(ratio * 100);
                a.style.flexBasis = (ratio * (window.innerWidth < 640 ? 130 : 190)) + 'px';
            }
        });
    }
    function initMore(more) {
        if (!more || !window.fetch) return;
        var pull = $('.more__pull', more), bar = $('.more__bar i', more), btn = $('.more__btn', more);
        more.classList.add('is-pull');
        var busy = false;
        var PULL_WHEEL = 1400, PULL_TOUCH = 0.25, PULL_KEYS = 4;   // Mausrad in Pixeln, Wisch in Bildschirmhöhen, Tastendrücke
        var SETTLE = 450, IDLE = 700;                               // ms Ruhe nach dem Ankommen, ms bis der Balken zurückläuft
        var arrived = 0, acc = 0, idleT = 0, touchY = null, touchOk = false;
        function atBottom() {
            var doc = document.documentElement;
            return window.innerHeight + window.scrollY >= Math.max(doc.scrollHeight, body.scrollHeight) - 4;
        }
        function settled() { return arrived && Date.now() - arrived >= SETTLE; }
        function show(p) {
            if (bar) bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, p)).toFixed(3) + ')';
            more.classList.toggle('is-near', p > 0);
        }
        function reset() { acc = 0; show(0); }
        function add(p) {
            if (busy) return;
            acc = Math.min(1, acc + p);
            show(acc);
            clearTimeout(idleT);
            if (acc >= 1) { load(); return; }
            idleT = setTimeout(reset, IDLE);
        }
        function onScroll() {
            if (busy) return;
            if (atBottom()) { if (!arrived) arrived = Date.now(); }
            else { arrived = 0; reset(); }
        }
        function onWheel(ev) {
            if (busy || ev.deltaY <= 0) return;
            if (!atBottom()) { arrived = 0; return; }
            if (!arrived) arrived = Date.now();
            if (!settled()) { arrived = Date.now(); return; }   // noch Schwung vom Scrollen: Ruhezeit beginnt neu
            add((ev.deltaMode === 1 ? ev.deltaY * 40 : ev.deltaMode === 2 ? ev.deltaY * window.innerHeight : ev.deltaY) / PULL_WHEEL);
        }
        function onTouchStart(ev) {
            touchOk = !busy && atBottom() && settled() && ev.touches.length === 1;
            touchY = touchOk ? ev.touches[0].clientY : null;
        }
        function onTouchMove(ev) {
            if (!touchOk || touchY === null) return;
            var dy = touchY - ev.touches[0].clientY;   // Finger nach oben = weiterziehen
            acc = 0;
            add(Math.max(0, dy) / (window.innerHeight * PULL_TOUCH));
        }
        function onTouchEnd() {
            touchY = null;
            if (!busy && acc < 1) reset();
        }
        function onKey(ev) {
            if (busy || ev.altKey || ev.ctrlKey || ev.metaKey) return;
            var t = ev.target;
            if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
            if (['ArrowDown', 'PageDown', ' ', 'End'].indexOf(ev.key) < 0 || !atBottom()) return;
            if (!settled()) { if (!arrived) arrived = Date.now(); return; }
            add(1 / PULL_KEYS);
        }
        function stop() {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('wheel', onWheel);
            window.removeEventListener('touchstart', onTouchStart);
            window.removeEventListener('touchmove', onTouchMove);
            window.removeEventListener('touchend', onTouchEnd);
            window.removeEventListener('keydown', onKey);
        }
        function load() {
            if (busy) return;
            busy = true;
            clearTimeout(idleT);
            show(1);
            more.classList.remove('is-error');
            more.classList.add('is-busy');
            fetch(more.getAttribute('data-more'), { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.text(); })
                .then(function (html) {
                    stop();
                    var tpl = document.createElement('template');
                    tpl.innerHTML = html;
                    var next = tpl.content.querySelector('.more');
                    $$('.fav img', tpl.content).forEach(function (img) {
                        img.addEventListener('load', function () { if (img.naturalWidth > 1) img.classList.add('is-loaded'); });
                    });
                    if (more.hasAttribute('data-more-grid')) {
                        // Bilder: neue Kacheln ins Raster, der Rest (nächste Zugzone) ans Ende
                        var g = $('[data-grid]'), tiles = $$('.grid__item', tpl.content);
                        tiles.forEach(function (t) { g.appendChild(t); });
                        sizeTiles(tiles);
                    }
                    more.replaceWith(tpl.content);
                    if (next) initMore(next);
                })
                .catch(function () {
                    busy = false;
                    reset();
                    more.classList.remove('is-busy');
                    more.classList.add('is-error');
                });
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('wheel', onWheel, { passive: true });
        window.addEventListener('touchstart', onTouchStart, { passive: true });
        window.addEventListener('touchmove', onTouchMove, { passive: true });
        window.addEventListener('touchend', onTouchEnd, { passive: true });
        window.addEventListener('keydown', onKey);
        if (btn) btn.addEventListener('click', function (ev) { if (!plainClick(ev)) return; ev.preventDefault(); load(); });
        onScroll();
    }
    initMore($('.more[data-more]'));

    /* ---------- Bilder: Raster mit natürlichen Seitenverhältnissen, Vorschau im Großformat ---------- */
    var grid = $('[data-grid]');
    if (grid) {
        var tiles = $$('.grid__item', grid);
        sizeTiles(tiles);
        // „Bilder dieser Seite“: Die Maße kennt erst der Browser. Nach dem Laden bekommt jede Kachel ihr Seitenverhältnis,
        // winzige Bilder (Symbole, Zählpixel) fallen weg.
        if (grid.hasAttribute('data-grid-measure')) {
            tiles.forEach(function (a) {
                var im = $('img', a);
                if (!im) return;
                function fit() {
                    if (!im.naturalWidth) return;
                    if (im.naturalWidth < 160 && im.naturalHeight < 160) { a.remove(); return; }
                    a.setAttribute('data-w', im.naturalWidth);
                    a.setAttribute('data-h', im.naturalHeight);
                    a.setAttribute('data-size', im.naturalWidth + ' × ' + im.naturalHeight + ' px');
                    sizeTiles([a]);
                }
                if (im.complete) fit(); else im.addEventListener('load', fit);
            });
            $$('[data-pics-start]').forEach(function (b) {
                b.hidden = false;
                b.addEventListener('click', function () { var first = $('.grid__item', grid); if (first) first.click(); });
            });
        }

        var lb = $('[data-lightbox]');
        var cur = -1;
        var img = $('[data-lb-img]', lb);
        var fullBtn = $('[data-lb-full]', lb);
        var prevBtn = $('[data-lb-prev]', lb);
        var nextBtn = $('[data-lb-next]', lb);
        var fsApi = lb.requestFullscreen ? 'std' : (lb.webkitRequestFullscreen ? 'webkit' : '');

        function show(i) {
            tiles = $$('.grid__item', grid);
            if (i < 0 || i >= tiles.length) return;
            if (lb.hidden || layers.indexOf(hideBack) < 0) {
                // War die Großansicht über die Adresse (?view=…) geöffnet: erst zur Rasteradresse, damit „Zurück“ dort landet
                if (/[?&]view=/.test(location.search) && canPush) history.replaceState(null, '', lb.getAttribute('data-grid-url'));
                layerOpen(hideBack);
            }
            cur = i;
            var a = tiles[i];
            img.src = a.getAttribute('data-img');
            img.alt = a.getAttribute('data-title');
            $('[data-lb-title]', lb).textContent = a.getAttribute('data-title');
            $('[data-lb-host]', lb).textContent = a.getAttribute('data-host');
            $('[data-lb-size]', lb).textContent = a.getAttribute('data-size');
            $('[data-lb-cap]', lb).textContent = [a.getAttribute('data-host'), a.getAttribute('data-title')].filter(Boolean).join(' · ');
            $('[data-lb-count]', lb).textContent = (i + 1) + ' / ' + tiles.length;
            $('[data-lb-page]', lb).href = a.getAttribute('data-page') || a.href;
            // Server-Großansicht (ohne JavaScript geöffnet): deren großes Bild wird hier nicht mehr gebraucht
            var hiOld = $('[data-lb-hi]', lb);
            if (hiOld && hiOld.parentNode) hiOld.parentNode.removeChild(hiOld);
            prevBtn.hidden = i <= 0;
            nextBtn.hidden = i >= tiles.length - 1;
            var src = a.getAttribute('data-src');
            var srcA = $('[data-lb-src]', lb);
            srcA.hidden = !src;
            if (src) srcA.href = src;
            lb.hidden = false;
            body.style.overflow = 'hidden';
            themeDark(true);
            // Volle Auflösung über den eigenen Server nachladen, bis dahin bleibt das Vorschaubild stehen
            var full = a.getAttribute('data-full');
            lb.classList.remove('is-sharp');
            // Diashow: Die Sekunden zählen erst, wenn das Original scharf zu sehen ist (höchstens 15 Sekunden warten, falls es
            // nicht lädt, dann geht es mit der Vorschau weiter). Das nächste Original wird schon im Hintergrund geholt.
            var settled = false;
            function ready() {
                if (settled || cur !== i) return;
                settled = true;
                waiting = false;
                clearTimeout(sharpT);
                lb.classList.remove('is-loading');
                if (!playing) return;
                slideNext();
                var all = $$('.grid__item', grid), nx = all[(i + 1) % all.length], nf = nx && nx !== a ? nx.getAttribute('data-full') : '';
                if (nf) { var pre = new Image(); pre.src = nf; }
            }
            clearTimeout(sharpT);
            clearTimeout(slideT);
            waiting = !!full;
            if (full) {
                lb.classList.toggle('is-loading', playing);
                var hi = new Image();
                hi.onload = function () {
                    if (cur === i && hi.naturalWidth > 1) {
                        img.src = full;
                        lb.classList.add('is-sharp');
                        // Manche Dienste nennen keine Maße (z. B. Google über DataForSEO): dann zeigt das geladene Original sie
                        if (!a.getAttribute('data-size')) {
                            a.setAttribute('data-size', hi.naturalWidth + ' × ' + hi.naturalHeight + ' px');
                            $('[data-lb-size]', lb).textContent = a.getAttribute('data-size');
                            var fpx = $('[data-fpx]', a);
                            if (fpx) fpx.textContent = hi.naturalWidth + ' × ' + hi.naturalHeight;
                        }
                    }
                    ready();
                };
                hi.onerror = ready;
                hi.src = full;
                sharpT = setTimeout(ready, 15000);
            } else {
                ready();
            }
            wake();
        }
        var sharpT = 0, waiting = false;   // waiting: das Original des gezeigten Bildes lädt noch
        /* Diashow: läuft nur, wenn man sie startet. Nach dem letzten Bild geht es von vorne los. Sekunden werden im Browser gemerkt. */
        var playBtn = $('[data-lb-play]', lb), secsSel = $('[data-lb-secs]', lb), slideT = 0, playing = false;
        var store = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } };
        if (playBtn && secsSel) {
            playBtn.hidden = false;
            $('[data-lb-secs-wrap]', lb).hidden = false;
            secsSel.value = store('sm.slide') || '5';
            if (!secsSel.value) secsSel.value = '5';
            secsSel.addEventListener('change', function () { store('sm.slide', secsSel.value); if (playing && !waiting) slideNext(true); });
            playBtn.addEventListener('click', function () { slide(!playing); });
        }
        function slideNext(restart) {
            clearTimeout(slideT);
            if (!playing) return;
            slideT = setTimeout(function () {
                var n = $$('.grid__item', grid).length;
                if (!n || lb.hidden) { slide(false); return; }
                show(cur + 1 < n ? cur + 1 : 0);
            }, (parseInt(secsSel.value, 10) || 5) * 1000);
        }
        function slide(on) {
            playing = !!on && !!playBtn;
            if (!playBtn) return;
            lb.classList.toggle('is-playing', playing);
            playBtn.setAttribute('aria-pressed', playing ? 'true' : 'false');
            playBtn.setAttribute('aria-label', playBtn.getAttribute(playing ? 'data-label-off' : 'data-label-on'));
            playBtn.title = playBtn.getAttribute('aria-label');
            // Lädt das Original noch, startet die Uhr erst, wenn es da ist (siehe ready() in show)
            if (playing && waiting) lb.classList.add('is-loading');
            else if (playing) slideNext();
            else { clearTimeout(slideT); lb.classList.remove('is-loading'); }
        }

        function hide(fromBack) {
            slide(false);
            if (isFull()) exitFull();
            lb.hidden = true;
            body.style.overflow = '';
            themeDark(false);
            // Ohne Verlaufs-Eintrag (sehr alter Browser) und über die Adresse (?view=…) geöffnet: zurück zur Rasteradresse
            if (/[?&]view=/.test(location.search) && window.history && history.replaceState) history.replaceState(null, '', lb.getAttribute('data-grid-url'));
            if (fromBack !== true) layerClosed(hideBack);
            if (tiles[cur]) tiles[cur].focus();
        }
        function hideBack() { hide(true); }

        /* Statusleiste schwarz, solange die Vorschau offen ist: Als App auf dem Startbildschirm (iPad, iPhone) färbt das System
           den Streifen oben nach theme-color. Sonst bleibt dort beim Vollbild ein grauer oder weißer Rand. */
        function themeDark(on) {
            $$('meta[name="theme-color"]').forEach(function (m) {
                if (!m.hasAttribute('data-orig')) m.setAttribute('data-orig', m.getAttribute('content'));
                m.setAttribute('content', on ? '#000000' : m.getAttribute('data-orig'));
            });
        }

        /* Vollbild: Fullscreen-API des Browsers, ohne sie (iPhone, App auf dem Startbildschirm) ein randloses Ersatz-Vollbild per CSS */
        function nativeEl() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
        function isFull() { return lb.classList.contains('is-full'); }
        function sync() {
            var on = nativeEl() === lb || lb.classList.contains('is-pseudo');
            lb.classList.toggle('is-full', on);
            fullBtn.setAttribute('aria-label', fullBtn.getAttribute(on ? 'data-label-off' : 'data-label-on'));
            fullBtn.title = fullBtn.getAttribute('aria-label');
            wake();
        }
        function pseudo(on) { lb.classList.toggle('is-pseudo', on); sync(); }
        function enterFull() {
            if (fsApi === 'std') {
                var pr = lb.requestFullscreen({ navigationUI: 'hide' });
                if (pr && pr.catch) pr.catch(function () { pseudo(true); });
            } else if (fsApi === 'webkit') {
                lb.webkitRequestFullscreen();
                // Manche iPads melden die Funktion, tun als App vom Startbildschirm aber nichts: dann das Ersatz-Vollbild
                setTimeout(function () { if (nativeEl() !== lb && !isFull()) pseudo(true); }, 400);
            } else {
                pseudo(true);
            }
        }
        function exitFull() {
            if (nativeEl() === lb) {
                if (document.exitFullscreen) document.exitFullscreen(); else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
            }
            pseudo(false);
        }
        function toggleFull() { if (isFull()) exitFull(); else enterFull(); }
        document.addEventListener('fullscreenchange', sync);
        document.addEventListener('webkitfullscreenchange', sync);

        // Im Vollbild verschwinden Knöpfe und Mauszeiger nach kurzer Ruhe und kommen bei Bewegung wieder
        var idleT = 0;
        function wake() {
            lb.classList.remove('is-idle');
            clearTimeout(idleT);
            if (isFull()) idleT = setTimeout(function () { lb.classList.add('is-idle'); }, 2200);
        }
        lb.addEventListener('mousemove', wake);

        // Wischen zum Blättern
        var tx = null, ty = 0;
        lb.addEventListener('touchstart', function (ev) {
            wake();
            if (ev.touches.length === 1) { tx = ev.touches[0].clientX; ty = ev.touches[0].clientY; }
        }, { passive: true });
        lb.addEventListener('touchend', function (ev) {
            if (tx === null || !ev.changedTouches.length) return;
            var dx = ev.changedTouches[0].clientX - tx, dy = ev.changedTouches[0].clientY - ty;
            tx = null;
            if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) show(cur + (dx < 0 ? 1 : -1));
        }, { passive: true });

        grid.addEventListener('click', function (ev) {
            var a = ev.target.closest('.grid__item');
            if (!a || !plainClick(ev)) return;
            ev.preventDefault();
            show($$('.grid__item', grid).indexOf(a));
        });
        $('[data-lb-close]', lb).addEventListener('click', function (ev) { ev.preventDefault(); hide(); });
        fullBtn.addEventListener('click', toggleFull);
        prevBtn.addEventListener('click', function (ev) { ev.preventDefault(); show(cur - 1); });
        nextBtn.addEventListener('click', function (ev) { ev.preventDefault(); show(cur + 1); });
        lb.addEventListener('click', function (ev) { if (ev.target === lb) hide(); });
        img.addEventListener('dblclick', toggleFull);
        // Schon vom Server geöffnet (?view=N): mit dem passenden Bild weitermachen, Wischen und Pfeiltasten gehen dann auch
        if (lb.hasAttribute('data-view')) {
            var vt = $$('.grid__item', grid).filter(function (t) { return t.getAttribute('data-i') === lb.getAttribute('data-view'); })[0];
            if (vt) show($$('.grid__item', grid).indexOf(vt));
        }
        // „Diashow starten“ (Sammlungen, Bilder einer Seite): erstes Bild groß, Diashow an, Vollbild.
        // Mit ?show=1 (Knopf „Diashow“ in der Übersicht) geht es gleich nach dem Laden los, dann als randloses Ersatz-Vollbild.
        $$('[data-pics-show]').forEach(function (b) {
            function start(byUser) {
                if (!$$('.grid__item', grid).length) return;
                show(0);
                slide(true);
                if (byUser) enterFull(); else pseudo(true);
            }
            b.hidden = false;
            b.addEventListener('click', function () { start(true); });
            // Nicht auf alle Kacheln warten (bei vielen Bildern dauert das): gleich loslegen, das erste Original lädt die Großansicht selbst
            if (b.hasAttribute('data-auto')) setTimeout(function () { start(false); }, 300);
        });
        document.addEventListener('keydown', function (ev) {
            if (lb.hidden || ev.ctrlKey || ev.metaKey || ev.altKey || isTyping(ev.target)) return;
            if (document.querySelector('.overlay:not([hidden])')) return;
            if (ev.key === 'Escape') { ev.preventDefault(); if (isFull()) exitFull(); else hide(); }
            else if (ev.key === 'ArrowLeft') { ev.preventDefault(); show(cur - 1); }
            else if (ev.key === 'ArrowRight') { ev.preventDefault(); show(cur + 1); }
            else if (ev.key === 'f' || ev.key === 'F') { ev.preventDefault(); toggleFull(); }
            else if (ev.key === 's' || ev.key === 'S') { ev.preventDefault(); slide(!playing); }
        });
    }

    /* ==================== 1.2: Kopieren, Overlays, Tastatur, Werkzeuge ==================== */

    function isTyping(t) {
        return t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
    }
    function copyText(text, btn) {
        function done() {
            if (!btn) return;
            var old = btn.textContent;
            btn.textContent = btn.getAttribute('data-done') || '✓';
            setTimeout(function () { btn.textContent = old; }, 1400);
        }
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text); done(); }); }
        else { fallbackCopy(text); done(); }
    }
    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
        body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        ta.remove();
    }
    // Teilen über das Teilen-Menü des Geräts (Handy, iPad, Mac), nur wo der Browser es kann
    if (navigator.share) {
        var showShare = function (root) { $$('[data-share]', root).forEach(function (b) { b.hidden = false; }); };
        showShare(document);
        new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) showShare(n); }); }); })
            .observe(document.body, { childList: true, subtree: true });
        document.addEventListener('click', function (ev) {
            var b = ev.target.closest('[data-share]');
            if (!b) return;
            ev.preventDefault();
            navigator.share({ url: b.getAttribute('data-share'), title: b.getAttribute('data-share-title') || undefined }).catch(function () {});
        });
    }
    // Kopier-Knöpfe (auch in nachgeladenen Treffern)
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-copy-text]');
        if (b) { ev.preventDefault(); copyText(b.getAttribute('data-copy-text'), b); }
    });

    // Warnhinweis „Guthaben knapp“: für heute ausblenden
    $$('[data-warn-off]').forEach(function (b) {
        b.addEventListener('click', function () {
            var end = new Date(); end.setHours(23, 59, 59, 0);
            document.cookie = 'sm_warn_off=1; path=/; max-age=' + Math.max(60, Math.round((end - new Date()) / 1000)) + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            var bar = b.closest('[data-warnbar]');
            if (bar) bar.remove();
        });
    });

    /* ---------- Overlays: Tastenkürzel, QR-Code ---------- */
    var lastFocus = null;
    function openOverlay(o) {
        if (!o) return;
        lastFocus = document.activeElement;
        o.hidden = false;
        body.classList.add('has-overlay');
        var c = $('[data-overlay-close]', o);
        if (c) c.focus();
        layerOpen(overlayBack);
    }
    function overlayBack() { closeOverlays(true); }
    function closeOverlays(fromBack) {
        var any = false;
        $$('.overlay:not([hidden])').forEach(function (o) { o.hidden = true; any = true; });
        body.classList.remove('has-overlay');
        if (any && fromBack !== true) layerClosed(overlayBack);
        if (any && lastFocus && lastFocus.focus) lastFocus.focus();
        return any;
    }
    $$('.overlay').forEach(function (o) {
        o.addEventListener('click', function (ev) { if (ev.target === o || ev.target.closest('[data-overlay-close]')) closeOverlays(); });
    });
    $$('[data-keys-open]').forEach(function (b) { b.addEventListener('click', function () { openOverlay($('[data-keys]')); }); });
    var qrDlg = $('[data-qr-dialog]');
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-qr]');
        if (!b || !qrDlg) return;
        ev.preventDefault();
        $('[data-qr-img]', qrDlg).src = b.getAttribute('data-qr-src');
        $('[data-qr-img]', qrDlg).alt = b.getAttribute('data-qr');
        $('[data-qr-text]', qrDlg).textContent = b.getAttribute('data-qr');
        var d = b.closest('details'); if (d) d.removeAttribute('open');
        openOverlay(qrDlg);
    });

    /* ---------- Tastatur: Treffer mit ↑↓ / J K wählen, Enter öffnet, / sucht, ? hilft, Esc schließt ---------- */
    var cursor = -1;
    function results() { return $$('[data-res]').filter(function (el) { return el.offsetParent !== null; }); }
    function mark(i) {
        var list = results();
        if (!list.length) return;
        cursor = Math.max(0, Math.min(list.length - 1, i));
        list.forEach(function (el, n) { el.classList.toggle('is-kbd', n === cursor); });
        var el = list[cursor];
        var r = el.getBoundingClientRect();
        if (r.top < 90 || r.bottom > window.innerHeight - 20) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
    function linkOf(el) { return el.matches('a') ? el : $('[data-res-link]', el) || $('a', el); }
    document.addEventListener('keydown', function (ev) {
        if (ev.defaultPrevented || ev.altKey) return;
        var k = ev.key;
        if (k === 'Escape') {
            var acted = closeOverlays();
            $$('details[open]').forEach(function (d) { if (d.matches('.menu, .tools, .pop, .resmenu')) { d.removeAttribute('open'); acted = true; } });
            if (!acted && cursor >= 0 && !isTyping(ev.target)) { results().forEach(function (el) { el.classList.remove('is-kbd'); }); cursor = -1; }
            return;
        }
        if (isTyping(ev.target)) return;
        var lbOpen = document.querySelector('[data-lightbox]:not([hidden])');
        var ovOpen = document.querySelector('.overlay:not([hidden])');
        if (k === '?' ) { ev.preventDefault(); if (ovOpen) closeOverlays(); else openOverlay($('[data-keys]')); return; }
        if (ovOpen || lbOpen || ev.ctrlKey && k !== 'Enter' || ev.metaKey && k !== 'Enter') return;
        if (k === '/') {
            var input = $('[data-tools-find]') || $('form[data-search] input[name="q"]');
            if (input) { ev.preventDefault(); input.focus(); input.select(); }
            return;
        }
        if (!results().length) return;
        if (k === 'ArrowDown' || k === 'j' || k === 'J') { ev.preventDefault(); mark(cursor + 1); }
        else if (k === 'ArrowUp' || k === 'k' || k === 'K') { ev.preventDefault(); mark(cursor - 1); }
        else if (k === 'Enter' && cursor >= 0) {
            var el = results()[cursor];
            if (!el) return;
            ev.preventDefault();
            if (el.classList.contains('grid__item') && !(ev.ctrlKey || ev.metaKey)) { el.click(); return; }
            var a = linkOf(el);
            if (!a) return;
            if (ev.ctrlKey || ev.metaKey) window.open(a.href, '_blank', 'noopener,noreferrer');
            else { forceNewTab(a); loading(a.target !== '_blank'); a.click(); }
        }
        else if (k === 'ArrowRight' || k === 'ArrowLeft') {
            var p = $(k === 'ArrowRight' ? '.pager a[rel="next"]' : '.pager a[rel="prev"]');
            if (p) { ev.preventDefault(); loading(true); skeleton(p.href); location.href = p.href; }
        }
    });
    // Mit der Maus gewählt: dort weitermachen
    document.addEventListener('focusin', function (ev) {
        var r = ev.target.closest && ev.target.closest('[data-res]');
        if (r) { var i = results().indexOf(r); if (i >= 0) { cursor = i; results().forEach(function (el, n) { el.classList.toggle('is-kbd', n === i); }); } }
    });

    /* ---------- Zufall im Browser (Web Crypto) ---------- */
    function rnd(n) {
        if (n <= 1) return 0;
        var max = Math.floor(4294967296 / n) * n, buf = new Uint32Array(1), x;
        do { crypto.getRandomValues(buf); x = buf[0]; } while (x >= max);
        return x % n;
    }
    /* ---------- Einstellungen → Aussehen: Live-Vorschau und Farbmischer (aus „Kaufen“) ----------
       Rechnet die Farben genauso wie der Server (look.php), damit die Vorschau zeigt, was nach dem Speichern kommt. */
    var lookForm = $('[data-look]');
    if (lookForm) (function () {
        var PALS = JSON.parse(lookForm.getAttribute('data-pals') || '{}');
        var NAMES = JSON.parse(lookForm.getAttribute('data-names') || '{}');
        var prev = $('[data-look-prev]', lookForm);
        var hex2rgb = function (x) { return [1, 3, 5].map(function (i) { return parseInt(x.slice(i, i + 2), 16); }); };
        var rgb2hex = function (a) { return '#' + a.map(function (v) { return ('0' + Math.round(Math.max(0, Math.min(255, v))).toString(16)).slice(-2); }).join(''); };
        var mix = function (a, b, t) { var x = hex2rgb(a), y = hex2rgb(b); return rgb2hex(x.map(function (v, i) { return v + (y[i] - v) * t; })); };
        var lum = function (x) { var c = hex2rgb(x).map(function (v) { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
        var contrast = function (a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
        function hsl2hex(hsl) {
            var hh = hsl[0], s = hsl[1] / 100, l = hsl[2] / 100, a = s * Math.min(l, 1 - l);
            var f = function (n) { var k = (n + hh / 30) % 12; return 255 * (l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1))); };
            return rgb2hex([f(0), f(8), f(4)]);
        }
        function hex2hsl(x) {
            var c = hex2rgb(x).map(function (v) { return v / 255; }), r = c[0], g = c[1], b = c[2];
            var mx = Math.max(r, g, b), mn = Math.min(r, g, b), d = mx - mn, l = (mx + mn) / 2, hh = 0;
            if (d) hh = ((mx === r ? ((g - b) / d) % 6 : mx === g ? (b - r) / d + 2 : (r - g) / d + 4) * 60 + 360) % 360;
            return [Math.round(hh), Math.round((d ? d / (1 - Math.abs(2 * l - 1)) : 0) * 100), Math.round(l * 100)];
        }
        var shift = function (x, deg) { var h = hex2hsl(x); h[0] = (h[0] + deg + 360) % 360; return hsl2hex(h); };
        function readable(c, bg, toward, goal) {
            for (var t = 0; t <= 1.0001; t += .05) { var x = mix(c, toward, t); if (contrast(x, bg) >= (goal || 4.5)) return x; }
            return toward;
        }
        /** Wie smLookVars() in look.php */
        function vars(c) {
            var link = c.link || readable(c.acc, c.card, c.text), bg2 = mix(c.bg, c.text, .03), sf2 = mix(c.card, c.text, .06);
            return {
                '--bg': c.bg, '--bg-2': bg2, '--surface': c.card, '--surface-2': sf2,
                '--line': mix(c.text, c.bg, .82), '--line-2': mix(c.text, c.bg, .91), '--text': c.text, '--text-2': c.mut || mix(c.text, c.bg, .3),
                '--text-3': readable(readable(mix(c.text, c.bg, .45), bg2, c.text), sf2, c.text), '--link': link, '--accent': c.acc, '--accent-2': shift(c.acc, 35)
            };
        }
        // Welche Seite die Vorschau zeigt: zuletzt bearbeitet, am Anfang die, die gerade zu sehen ist
        var theme = root.getAttribute('data-theme');
        var side = theme === 'dark' || (theme === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        var sec = function (s) { return $('[data-side="' + s + '"]', lookForm); };
        var key = function (s) { return s === 'dark' ? 'pd' : 'pl'; };
        function ownCols(s) {
            var c = {};
            $$('input[type=color]', sec(s)).forEach(function (i) {
                var k = i.getAttribute('data-part'), box = i.parentNode.querySelector('input[type=checkbox]');
                if (!box || box.checked) c[k] = i.value.toLowerCase();
            });
            return c;
        }
        function sideCols(s) {
            var r = lookForm.querySelector('input[name="' + key(s) + '"]:checked'), id = r ? r.value : 'standard';
            if (id === 'eigen') return ownCols(s);
            var p = PALS[s][id] || PALS[s].standard, c = { bg: p.bg, card: p.card, text: p.text, acc: p.acc };
            if (p.link) c.link = p.link;
            return c;
        }
        function paint() {
            var c = sideCols(side), v = vars(c);
            Object.keys(v).forEach(function (k) { prev.style.setProperty(k, v[k]); });
            // Musterkarte „Eigenes“ geht mit
            ['light', 'dark'].forEach(function (s) {
                var o = ownCols(s), sw = $('[data-sw-own]', sec(s));
                if (sw && o.bg) { sw.style.setProperty('--sw-bg', o.bg); sw.style.setProperty('--sw-text', o.text); sw.style.setProperty('--sw-acc', o.acc); }
            });
            // Lesbarkeit prüfen (nur was selbst gewählt ist)
            ['light', 'dark'].forEach(function (s) {
                var w = $('.mixer__warn', sec(s)), o = ownCols(s), bad = [];
                if (!w || !o.bg) return;
                if (contrast(o.text, o.bg) < 4.5 || contrast(o.text, o.card) < 4.5) bad.push(NAMES.text);
                if (o.link && contrast(o.link, o.card) < 3.5) bad.push(NAMES.link);
                if (o.mut && contrast(o.mut, o.bg) < 3) bad.push(NAMES.mut);
                w.textContent = lookForm.getAttribute('data-warn').replace('%s', bad.join(', '));
                w.hidden = !bad.length;
            });
            // Schrift, Größen, Abstände
            var font = lookForm.querySelector('input[name=font]:checked');
            var fspan = font && $('.fontpick--' + font.value + ' span', lookForm);
            prev.style.fontFamily = fspan && font.value !== 'system' ? getComputedStyle(fspan).fontFamily : '';
            var num = function (n) { var i = lookForm.querySelector('input[name=' + n + ']'); return i ? +i.value : 100; };
            prev.style.setProperty('--ft', num('ft') / 100);
            prev.style.setProperty('--fd', num('fd') / 100);
            prev.style.setProperty('--lh', num('lh') / 100);
            // „Alles zusammen“ wirkt auf der Seite über zoom; die Seite selbst ist schon mit dem gespeicherten Wert gezoomt
            prev.style.zoom = num('fs') / (+prev.getAttribute('data-zoom') || 100);
            $$('[data-side-btn]', lookForm).forEach(function (b) { var on = b.getAttribute('data-side-btn') === side; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
            prev.classList.toggle('is-dark', side === 'dark');
            var gap = lookForm.querySelector('input[name=gap]:checked');
            prev.style.setProperty('--gap', gap ? { compact: .55, normal: 1, airy: 1.45 }[gap.value] : 1);
            $$('output[data-out]', lookForm).forEach(function (o) {
                var k = o.getAttribute('data-out'), v = num(k);
                o.textContent = k === 'lh' ? (v / 100).toFixed(2).replace('.', ',') : v + ' %';
            });
        }
        // Farbmischer je Seite: ein Teil ist aktiv, die Regler und der Farbcode bearbeiten ihn
        ['light', 'dark'].forEach(function (s) {
            var box = sec(s);
            if (!box) return;
            var js = $('.mixer__js', box);
            if (js) js.hidden = false;
            var active = $('input[type=color][data-part=acc]', box);
            var sl = $$('input[data-sl]', box), hexIn = $('.mixer__hex', box);
            function chooseOwn() { var r = box.querySelector('input[value=eigen]'); if (r) r.checked = true; side = s; }
            function sync() {
                $$('.mixer__part', box).forEach(function (p) { p.classList.toggle('is-active', p.contains(active)); });
                var hsl = hex2hsl(active.value);
                sl.forEach(function (r) { r.value = hsl[+r.getAttribute('data-sl')]; });
                hexIn.value = active.value;
                var sat = $('.sl--sat input', box), lig = $('.sl--lig input', box);
                if (sat) sat.style.setProperty('--sl-bg', 'linear-gradient(90deg,' + hsl2hex([hsl[0], 0, hsl[2]]) + ',' + hsl2hex([hsl[0], 100, hsl[2]]) + ')');
                if (lig) lig.style.setProperty('--sl-bg', 'linear-gradient(90deg,#000,' + hsl2hex([hsl[0], hsl[1], 50]) + ',#fff)');
            }
            function changed(own) {
                var b = active.parentNode.querySelector('input[type=checkbox]');
                if (b && own) b.checked = true;
                chooseOwn();
                sync();
                paint();
            }
            $$('input[type=color]', box).forEach(function (i) {
                i.addEventListener('focus', function () { active = i; sync(); });
                i.addEventListener('click', function () { active = i; sync(); });
                i.addEventListener('input', function () { active = i; changed(true); });
            });
            $$('.mixer__part', box).forEach(function (p) {
                p.addEventListener('pointerdown', function () { active = $('input[type=color]', p); sync(); });
            });
            $$('input[type=checkbox]', box).forEach(function (c) { c.addEventListener('change', function () { chooseOwn(); paint(); }); });
            sl.forEach(function (r) {
                r.addEventListener('input', function () {
                    var hsl = sl.map(function (x) { return +x.value; });
                    active.value = hsl2hex(hsl);
                    changed(true);
                });
            });
            hexIn.addEventListener('change', function () {
                var v = hexIn.value.trim().toLowerCase().replace(/^#/, '');
                if (/^[0-9a-f]{3}$/.test(v)) v = v.replace(/./g, '$&$&');
                if (/^[0-9a-f]{6}$/.test(v)) { active.value = '#' + v; changed(true); } else sync();
            });
            $('.mixer__from', box).addEventListener('change', function (ev) {
                var v = ev.target.value.split(':'), p = PALS[v[0]] && PALS[v[0]][v[1]];
                ev.target.value = '';
                if (!p) return;
                ['bg', 'card', 'text', 'acc'].forEach(function (k) { $('input[data-part=' + k + ']', box).value = p[k]; });
                var lk = $('input[data-part=link]', box), lb = lk.parentNode.querySelector('input[type=checkbox]');
                if (p.link) { lk.value = p.link; lb.checked = true; } else lb.checked = false;
                $('input[data-part=mut]', box).parentNode.querySelector('input[type=checkbox]').checked = false;
                chooseOwn(); sync(); paint();
            });
            // Abstimmen: Titel/Links und Nebentext wieder automatisch aus Akzent und Schrift, lesbar auf den Flächen
            $('[data-match]', box).addEventListener('click', function () {
                var o = ownCols(s);
                $('input[data-part=link]', box).value = readable(o.acc, o.card, o.text);
                $('input[data-part=mut]', box).value = mix(o.text, o.bg, .3);
                $$('input[type=checkbox]', box).forEach(function (c) { c.checked = false; });
                chooseOwn(); sync(); paint();
            });
            box.addEventListener('change', function (ev) { if (ev.target.name === key(s)) { side = s; paint(); } });
            sync();
        });
        lookForm.addEventListener('input', function (ev) { if (ev.target.type === 'range' && !ev.target.hasAttribute('data-sl')) paint(); });
        lookForm.addEventListener('change', function (ev) {
            if (ev.target.name === 'mode' && ev.target.value !== 'auto') side = ev.target.value;
            if (['font', 'gap', 'width', 'mode'].indexOf(ev.target.name) >= 0) paint();
        });
        // Vorschau zwischen hell und dunkel umschalten, egal was gerade auf dem Gerät aktiv ist
        var sideSeg = $('[data-prev-side]', lookForm);
        if (sideSeg) {
            sideSeg.hidden = false;
            $$('[data-side-btn]', sideSeg).forEach(function (b) {
                b.addEventListener('click', function () { side = b.getAttribute('data-side-btn'); paint(); });
            });
        }
        // Wer im Bereich „Dunkles Design“ etwas anfasst, sieht die dunkle Vorschau
        ['light', 'dark'].forEach(function (s) {
            var box = sec(s);
            if (!box) return;
            box.addEventListener('pointerdown', function () { if (side !== s) { side = s; paint(); } });
            box.addEventListener('focusin', function () { if (side !== s) { side = s; paint(); } });
        });
        paint();
    })();
    /* ---------- Login per Token hinter dem # (…/?a=login#token=…): per POST schicken, damit er nie in einem Server-Protokoll steht ---------- */
    var tokForm = $('[data-token-login]');
    if (tokForm && /^#token=/.test(location.hash)) {
        var tok = decodeURIComponent(location.hash.slice(7));
        try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
        if (tok) { tokForm.elements.token.value = tok; tokForm.submit(); }
    }

    /* ---------- Drucken: jeder Knopf mit data-print (Lesemodus, Jahreskalender …) ---------- */
    $$('[data-print]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.body.classList.remove('print-area');   // normale Seite drucken, nicht die Druckfläche der QR-Werkzeuge
            window.print();
        });
    });

    /* ---------- Rezept im Lesemodus: Portionen umrechnen (Zutaten, Ausdruck und PDF rechnen mit) ---------- */
    $$('[data-yield]').forEach(function (facts) {
        var base = parseFloat(facts.getAttribute('data-yield')), cur = base;
        var ings = $$('[data-ing]');
        if (!base || !ings.length) return;
        var de = (document.documentElement.lang || 'de') !== 'en';
        var frac = { '½': 0.5, '⅓': 1 / 3, '⅔': 2 / 3, '¼': 0.25, '¾': 0.75, '⅛': 0.125 };
        var numRe = /^(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?(?:\s*[½⅓⅔¼¾⅛])?|[½⅓⅔¼¾⅛])(\s*[-–]\s*(\d+(?:[.,]\d+)?))?/;
        function num(t) {
            t = t.trim();
            var m;
            if ((m = /^(\d+)\s+(\d+)\/(\d+)$/.exec(t))) return +m[1] + m[2] / m[3];
            if ((m = /^(\d+)\/(\d+)$/.exec(t))) return m[1] / m[2];
            if ((m = /^(\d+(?:[.,]\d+)?)?\s*([½⅓⅔¼¾⅛])$/.exec(t))) return (m[1] ? parseFloat(m[1].replace(',', '.')) : 0) + frac[m[2]];
            return parseFloat(t.replace(',', '.'));
        }
        function fmt(v) {
            if (v >= 20) v = Math.round(v);
            else if (v >= 3) v = Math.round(v * 2) / 2;
            else v = Math.round(v * 4) / 4;
            if (v === 0) v = 0.25;
            var i = Math.floor(v), r = v - i, sym = { 0.25: '¼', 0.5: '½', 0.75: '¾' }[r];
            if (sym) return (i ? i : '') + sym;
            return String(v).replace('.', de ? ',' : '.');
        }
        ings.forEach(function (li) { li.setAttribute('data-orig', li.textContent); });
        var factsOrig = facts.textContent;
        function apply() {
            var f = cur / base;
            ings.forEach(function (li) {
                var o = li.getAttribute('data-orig'), m = numRe.exec(o);
                if (!m || f === 1) { li.textContent = o; return; }
                var out = fmt(num(m[1]) * f) + (m[3] ? '–' + fmt(num(m[3]) * f) : '');
                li.textContent = out + o.slice(m[0].length);
            });
            facts.firstChild.textContent = factsOrig.replace(/\d+(?:[.,]\d+)?/, fmt(cur));
            val.textContent = fmt(cur);
            minus.disabled = cur <= 1;
        }
        var box = document.createElement('div');
        box.className = 'servings';
        box.innerHTML = '<span class="servings__label"></span><button type="button" class="iconbtn servings__btn">−</button><strong class="servings__val"></strong><button type="button" class="iconbtn servings__btn">+</button>';
        $('.servings__label', box).textContent = facts.getAttribute('data-label');
        var btns = $$('button', box), minus = btns[0], plus = btns[1], val = $('.servings__val', box);
        minus.setAttribute('aria-label', facts.getAttribute('data-minus'));
        plus.setAttribute('aria-label', facts.getAttribute('data-plus'));
        minus.addEventListener('click', function () { cur = Math.max(1, cur > base && cur - 1 < base ? base : cur - 1); apply(); });
        plus.addEventListener('click', function () { cur = cur < base && cur + 1 > base ? base : cur + 1; apply(); });
        facts.parentNode.insertBefore(box, facts.nextSibling);
        apply();
    });

    /* ---------- Lesemodus: Drucken und als PDF speichern (mit Vorschau, Bilder nach Wahl) ---------- */
    var readerDoc = $('[data-reader]');
    if (readerDoc) (function () {
        var data = JSON.parse(($('#reader-data') || {}).textContent || 'null');
        var panel = $('[data-pdfpanel]'), openBtn = $('[data-pdf-open]');
        if (!data || !panel || !openBtn || !window.HTMLCanvasElement) return;
        openBtn.hidden = false;
        var canvas = $('[data-pdf-canvas]', panel), pageLbl = $('[data-pdf-page]', panel);
        var imgs = {};       // Blocknummer -> { el, data, pw, ph, on }
        var page = 0, lay = null, ready = null;

        function bin(buf) {
            var u = new Uint8Array(buf), s = '';
            for (var i = 0; i < u.length; i += 8192) s += String.fromCharCode.apply(null, u.subarray(i, i + 8192));
            return s;
        }
        /** Bild als JPEG (höchstens 1400 Pixel breit). Kommt über den eigenen Server, die Leinwand bleibt also benutzbar. */
        function jpeg(el) {
            return new Promise(function (ok) {
                function go() {
                    if (!el.naturalWidth) return ok(null);
                    var sc = Math.min(1, 1400 / el.naturalWidth), c = document.createElement('canvas');
                    c.width = Math.round(el.naturalWidth * sc); c.height = Math.round(el.naturalHeight * sc);
                    var x = c.getContext('2d');
                    x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
                    try { x.drawImage(el, 0, 0, c.width, c.height); } catch (e) { return ok(null); }
                    c.toBlob(function (b) {
                        if (!b) return ok(null);
                        b.arrayBuffer().then(function (buf) { ok({ el: el, data: bin(buf), pw: c.width, ph: c.height, w: c.width, h: c.height }); }, function () { ok(null); });
                    }, 'image/jpeg', .85);
                }
                if (el.complete) go(); else { el.loading = 'eager'; el.addEventListener('load', go); el.addEventListener('error', function () { ok(null); }); }
            });
        }
        function prepare() {
            if (ready) return ready;
            var box = $('.pdfpanel__imgs', panel), jobs = [];
            data.blocks.forEach(function (b, i) {
                if (b.t !== 'img') return;
                var el = $('img[data-pdf-img="' + i + '"]', readerDoc);
                if (!el) return;
                jobs.push(jpeg(el).then(function (im) {
                    if (!im) return;
                    im.on = true;
                    imgs[i] = im;
                    var t = document.createElement('button');
                    t.type = 'button'; t.className = 'pdfpanel__img is-on';
                    t.setAttribute('aria-pressed', 'true');
                    var th = new Image(); th.src = el.src; th.alt = '';
                    t.appendChild(th);
                    t.addEventListener('click', function () { im.on = !im.on; t.classList.toggle('is-on', im.on); t.setAttribute('aria-pressed', String(im.on)); render(); });
                    box.appendChild(t);
                }));
            });
            ready = Promise.all(jobs).then(function () { $('[data-pdf-imgs]', panel).hidden = !Object.keys(imgs).length; });
            return ready;
        }
        var val = function (n) { var e = panel.querySelector('input[name=' + n + ']:checked') || panel.querySelector('input[name=' + n + ']'); return e ? e.value : ''; };
        function build() {
            // Text so, wie er gerade auf der Seite steht (z. B. nach dem Umrechnen der Portionen)
            var live = function (b, i) { var el = readerDoc.querySelector('[data-b="' + i + '"]'); return el ? { t: b.t, x: el.textContent, c: b.c } : b; };
            var blocks = data.blocks.map(function (b, i) { return b.t === 'img' ? (imgs[i] && imgs[i].on ? { t: 'img', img: imgs[i] } : null) : live(b, i); }).filter(Boolean);
            var tmpl = pageLbl.getAttribute('data-tmpl') || '%d / %d';
            return window.smPdfLayout({
                title: data.title, meta: data.meta, source: data.source, note: data.note, blocks: blocks,
                page: function (a, n) { return a + ' / ' + n; },
                opt: { font: val('pf'), size: +val('ps') / 100, space: +val('pl') / 100, cols: +val('pc'), margin: val('pm') }
            });
        }
        function render() {
            if (!window.smPdfLayout) return;
            lay = build();
            page = Math.min(page, lay.pages - 1);
            var w = Math.min(canvas.parentNode.clientWidth || 420, 520), dpr = window.devicePixelRatio || 1, sc = w / lay.width;
            canvas.width = Math.round(w * dpr); canvas.height = Math.round(lay.height * sc * dpr);
            canvas.style.width = w + 'px'; canvas.style.height = Math.round(lay.height * sc) + 'px';
            var ctx = canvas.getContext('2d');
            ctx.setTransform(sc * dpr, 0, 0, sc * dpr, 0, 0);
            lay.draw(ctx, page);
            pageLbl.textContent = (page + 1) + ' / ' + lay.pages;
        }
        openBtn.addEventListener('click', function () {
            panel.hidden = false;
            body.classList.add('has-overlay');
            prepare().then(render);
            render();
        });
        $('[data-pdf-close]', panel).addEventListener('click', function () { panel.hidden = true; body.classList.remove('has-overlay'); });
        panel.addEventListener('click', function (ev) { if (ev.target === panel) { panel.hidden = true; body.classList.remove('has-overlay'); } });
        $('[data-pdf-prev]', panel).addEventListener('click', function () { if (page > 0) { page--; render(); } });
        $('[data-pdf-next]', panel).addEventListener('click', function () { if (lay && page < lay.pages - 1) { page++; render(); } });
        panel.addEventListener('input', render);
        panel.addEventListener('change', render);
        $('[data-pdf-save]', panel).addEventListener('click', function () {
            prepare().then(function () {
                var l = build(), blob = new Blob([l.bytes()], { type: 'application/pdf' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = (data.title || 'artikel').replace(/[^\wäöüÄÖÜß -]+/g, '').trim().slice(0, 80).replace(/\s+/g, '-') + '.pdf';
                document.body.appendChild(a); a.click(); a.remove();
                setTimeout(function () { URL.revokeObjectURL(a.href); }, 30000);
            });
        });
    })();
    /* ---------- Einstellungen → Bangs: Suche während des Tippens, Bearbeiten ohne Neuladen ---------- */
    /* ---------- „Alle prüfen“: Portion für Portion, mit Fortschritt und Restzeit. Anhalten geht jederzeit, Geprüftes bleibt gespeichert. ---------- */
    var bCheck = $('form[data-bangcheck]');
    if (bCheck && window.fetch) (function () {
        var box = $('[data-bangcheck-box]'), bar = $('progress', box), text = $('p', box), btn = $('button', bCheck), label = btn.textContent, running = false, stop = false;
        function say(key, vals) { var i = 0; text.textContent = bCheck.getAttribute('data-' + key).replace(/%s/g, function () { return vals[i++]; }); }
        function dur(ms) { var s = Math.max(1, Math.round(ms / 1000)); return s < 90 ? s + ' s' : Math.round(s / 60) + ' min'; }
        function num(n) { return n.toLocaleString(document.documentElement.lang || 'de'); }
        function end(key, vals) { running = false; btn.textContent = label; btn.disabled = false; box.classList.remove('is-on'); say(key, vals || []); }
        bCheck.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (running) { stop = true; btn.disabled = true; return; }
            var t0 = Date.now(), since = 0, n = 0, bad = 0, empty = 0;
            running = true; stop = false; box.hidden = false; box.classList.add('is-on'); btn.textContent = bCheck.getAttribute('data-stop');
            bar.removeAttribute('value');
            say('start', []);
            (function step() {
                var fd = new FormData(bCheck);
                fd.append('json', '1');
                fd.append('since', since);
                fetch(bCheck.action, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (j) {
                    since = j.since; n += j.n; bad += j.bad; empty = j.n ? 0 : empty + 1;
                    bar.max = j.all; bar.value = j.all - j.left;
                    $('[data-bangcheck-line]').innerHTML = j.line;
                    if (j.err) { end('fail'); text.textContent = j.err; return; }
                    if (!j.left) { end('done', [dur(Date.now() - t0), num(n), num(bad)]); return; }
                    if (stop) { end('stopped'); return; }
                    if (empty > 2) { end('fail'); return; }
                    say('run', [num(j.all - j.left), num(j.all), dur((Date.now() - t0) / Math.max(1, n) * j.left)]);
                    step();
                }).catch(function () { end('fail'); });
            })();
        });
    })();

    var bangFind = $('[data-bangfind]');
    var bangRes = $('[data-bang-results]');
    if (bangFind && bangRes) (function () {
        var timer = 0, seq = 0;
        function load() {
            var p = new URLSearchParams(new FormData(bangFind));
            var url = bangRes.getAttribute('data-frag') + '&' + p.toString();
            var my = ++seq;
            bangRes.classList.add('is-busy');
            fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
                if (my !== seq) return;
                bangRes.innerHTML = html;
                bangRes.classList.remove('is-busy');
                // Adresse mitführen, damit Neuladen und Zurück dieselbe Suche zeigen
                if (window.history && history.replaceState) {
                    var u = new URL(location.href);
                    ['bq', 'bf', 'bl'].forEach(function (k) { var v = p.get(k); if (v) u.searchParams.set(k, v); else u.searchParams.delete(k); });
                    u.searchParams.delete('edit');
                    u.searchParams.delete('bp');
                    history.replaceState(null, '', u.pathname + u.search);
                }
            }).catch(function () { bangRes.classList.remove('is-busy'); });
        }
        bangFind.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 180); });
        bangFind.addEventListener('change', function (ev) { if (ev.target.tagName === 'SELECT') load(); });
        bangFind.addEventListener('submit', function (ev) { ev.preventDefault(); load(); });
        var bf = $('[data-bang-form]'), title = $('[data-bang-form-title]'), cancel = $('[data-bang-new]');
        function fill(b) {
            bf.elements.t.value = b ? b.t : '';
            bf.elements.n.value = b ? b.n : '';
            bf.elements.u.value = b ? b.u : '';
            bf.elements.orig.value = b ? b.t : '';
            title.textContent = title.getAttribute(b ? 'data-edit' : 'data-new');
            if (cancel) cancel.hidden = !b;
            $$('.bang.is-editing').forEach(function (r) { r.classList.remove('is-editing'); });
        }
        // Mehrfach löschen: Häkchen zählen, „alle auf dieser Seite“ markieren
        function picks() {
            var boxes = $$('.bang__pick', bangRes), on = boxes.filter(function (x) { return x.checked; }).length;
            var btn = $('[data-bang-bulk]', bangRes), cnt = $('[data-bang-count]', bangRes), all = $('[data-bang-all]', bangRes);
            if (btn) btn.disabled = !on;
            if (cnt) cnt.textContent = on ? '(' + on + ')' : '';
            if (all) { all.checked = on > 0 && on === boxes.length; all.indeterminate = on > 0 && on < boxes.length; }
        }
        bangRes.addEventListener('change', function (ev) {
            if (ev.target.matches('[data-bang-all]')) $$('.bang__pick', bangRes).forEach(function (x) { x.checked = ev.target.checked; });
            if (ev.target.matches('[data-bang-all], .bang__pick')) picks();
        });
        bangRes.addEventListener('click', function (ev) {
            var a = ev.target.closest('[data-bang-edit]');
            if (!a || !plainClick(ev)) return;
            ev.preventDefault();
            var row = a.closest('[data-bang]');
            fill(JSON.parse(row.getAttribute('data-bang')));
            row.classList.add('is-editing');
            bf.scrollIntoView({ behavior: 'smooth', block: 'center' });
            bf.elements.u.focus();
        });
        if (cancel) cancel.addEventListener('click', function (ev) { if (!plainClick(ev)) return; ev.preventDefault(); fill(null); });
    })();

    /* ---------- Videos hier abspielen (Einstellung „Videos hier abspielen“): Player erst beim Klick, YouTube ohne Cookies ---------- */
    var vp = $('[data-vplayer]');
    if (vp) {
        var vpFrame = $('[data-vp-frame]', vp);
        var vpClose = function () {
            if (vp.hidden) return;
            vp.hidden = true;
            if (vpWatch) { clearInterval(vpWatch.t); vpWatch = null; }
            clearTimeout(vpFallT);
            vpFrame.textContent = '';   // Rahmen weg, damit nichts weiterläuft
            body.style.overflow = '';
        };
        var vpCloseBtn = function () { vpClose(); layerClosed(vpClose); };

        /* Viele Kanäle (Musik, Sport, Sender) verbieten das Abspielen auf fremden Seiten. YouTube zeigt dann im Rahmen nur
           „Video nicht verfügbar“ mit einem Link, der zu YouTube führt (am Handy in die App). Der Player meldet das per
           postMessage (enablejsapi=1): Dann erscheint ein eigener Hinweis mit Knopf, und das Video wird im Browser gemerkt,
           damit es beim nächsten Mal gleich als „nur auf YouTube“ dasteht und direkt dort öffnet. */
        var YKEY = 'sm.ytonly2', YDAYS = 3 * 864e5, vpWatch = null, vpFallT = 0;
        try { localStorage.removeItem('sm.ytonly'); } catch (e) {}
        var ytId = function (src) { var m = /youtube(?:-nocookie)?\.com\/embed\/([A-Za-z0-9_-]{11})/.exec(src || ''); return m ? m[1] : ''; };
        // Gemerkt als [Kennung, Zeit]; nach 3 Tagen wird es wieder hier versucht (Sperren ändern sich, Fehlalarme verschwinden)
        var ytOnlyRaw = function () { try { var l = JSON.parse(localStorage.getItem(YKEY) || '[]'); return Array.isArray(l) ? l.filter(function (x) { return Array.isArray(x) && Date.now() - x[1] < YDAYS; }) : []; } catch (e) { return []; } };
        var ytOnly = function () { return ytOnlyRaw().map(function (x) { return x[0]; }); };
        var ytMark = function (el) {
            el.removeAttribute('data-embed');
            el.classList.add('is-ytonly');
            var where = $('.video__meta, .card__meta', el) || $('.video__title, .card__title', el);
            if (where && !$('.ytonly', el)) {
                var b = document.createElement('span');
                b.className = 'ytonly';
                b.textContent = vp.getAttribute('data-label-ytonly');
                where.appendChild(b);
            }
        };
        var ytScan = function () {
            var l = ytOnly();
            if (!l.length) return;
            $$('[data-embed]').forEach(function (el) { if (l.indexOf(ytId(el.getAttribute('data-embed'))) >= 0) ytMark(el); });
        };
        ytScan();
        // Endlos-Scrollen hängt neue Videos an: die auch prüfen
        if (window.MutationObserver) new MutationObserver(function () { ytScan(); }).observe(body, { childList: true, subtree: true });
        var vpBlocked = function (code, el, href) {
            var id = ytId(el.getAttribute('data-embed') || '');
            if ((code === 101 || code === 150 || code === 152 || code === 153) && id) {
                var l = ytOnlyRaw().filter(function (x) { return x[0] !== id; });
                l.unshift([id, Date.now()]);
                try { localStorage.setItem(YKEY, JSON.stringify(l.slice(0, 500))); } catch (e) {}
            }
            var box = document.createElement('div');
            box.className = 'vplayer__blocked';
            var p = document.createElement('p');
            p.textContent = vp.getAttribute(code === 100 ? 'data-label-gone' : (code === 101 || code === 150 || code === 152 || code === 153 ? 'data-label-blocked' : 'data-label-error')).replace('%s', String(code));
            var go = document.createElement('a');
            go.className = 'btn btn--primary';
            go.href = href;
            go.rel = 'noopener noreferrer';
            go.textContent = vp.getAttribute('data-label-go');
            box.appendChild(p);
            if (code !== 100) box.appendChild(go);
            vpFrame.textContent = '';
            vpFrame.appendChild(box);
            if (code === 101 || code === 150 || code === 152 || code === 153) ytMark(el);
            if (code === 100) return;
            // Weiter zum normalen YouTube (am Handy je nach Einstellung die App). Ersetzt den Verlaufseintrag des Players,
            // die Zurück-Taste führt also wieder zu den Treffern. Schließt man vorher, bleibt man hier.
            vpFallT = setTimeout(function () {
                if (vp.hidden) return;
                vp.hidden = true;
                vpFrame.textContent = '';
                body.style.overflow = '';
                var li = layers.indexOf(vpClose);
                if (li >= 0) layers.splice(li, 1);
                location.replace(href);
            }, 1800);
        };
        window.addEventListener('message', function (ev) {
            if (!vpWatch || !/^https:\/\/www\.youtube(-nocookie)?\.com$/.test(ev.origin)) return;
            var d;
            try { d = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data; } catch (e) { return; }
            if (!d || typeof d !== 'object') return;
            vpWatch.heard = true;
            if (d.event === 'onError') {
                var w = vpWatch, code = parseInt(d.info, 10) || 0, fr = $('iframe', vpFrame);
                clearInterval(w.t);
                // youtube-nocookie.com sperrt manches, was über youtube.com/embed läuft: einmal dort versuchen
                if (!w.alt && fr && /youtube-nocookie\.com/.test(fr.src) && [2, 5, 101, 150, 152, 153].indexOf(code) >= 0) {
                    w.alt = true; w.heard = false; w.n = 0;
                    var u = new URL(fr.src); u.host = 'www.youtube.com'; fr.src = u.toString();
                    w.t = setInterval(w.knock, 250);
                    return;
                }
                vpWatch = null;
                vpBlocked(code, w.el, w.href);
            }
            else if (d.event === 'onReady' || (d.event === 'infoDelivery' && d.info && d.info.playerState === 1)) { /* läuft */ }
        });
        document.addEventListener('click', function (ev) {
            var el = ev.target.closest ? ev.target.closest('[data-embed]') : null;
            if (!el || !plainClick(ev) || ev.target.closest('.resmenu, [data-resmenu]')) return;
            // Der Link des Videos selbst, nicht der erste im Eintrag (davor steht das Menü mit eigenen Links)
            var a = el.matches('a') ? el : ($('a[data-res-link]', el) || $('a[href]', el));
            if (!a || !a.contains(ev.target)) return;
            ev.preventDefault();
            var f = document.createElement('iframe');
            var src = el.getAttribute('data-embed');
            var yt = ytId(src) !== '';
            // YouTube: Rückmeldungen des Players (Fehler) an diese Seite, am iPhone im Rahmen abspielen statt sofort im Vollbild
            if (yt) src += '&enablejsapi=1&playsinline=1&origin=' + encodeURIComponent(location.origin);
            f.src = src;
            f.title = el.getAttribute('data-embed-title') || '';
            if (vpWatch) clearInterval(vpWatch.t);
            vpWatch = null;
            if (yt) {
                var w = vpWatch = { el: el, href: a.href, heard: false, n: 0, t: 0 };
                // Der Player hört erst zu, wenn man sich meldet. Bis er antwortet, kurz hintereinander anklopfen.
                var knock = function () {
                    if (w.heard || ++w.n > 40 || !f.contentWindow) { clearInterval(w.t); return; }
                    try { f.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), 'https://' + new URL(f.src).host); } catch (e) {}
                };
                w.knock = knock;
                f.addEventListener('load', knock);
                w.t = setInterval(knock, 250);
            }
            f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            f.setAttribute('allowfullscreen', '');
            f.referrerPolicy = 'strict-origin-when-cross-origin';
            vpFrame.textContent = '';
            vpFrame.appendChild(f);
            $('[data-vp-title]', vp).textContent = f.title;
            $('[data-vp-link]', vp).href = a.href;
            vp.hidden = false;
            body.style.overflow = 'hidden';
            layerOpen(vpClose);
        });
        var vpFull = function () {
            var fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            if (fsEl) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); return; }
            var go = vpFrame.requestFullscreen || vpFrame.webkitRequestFullscreen;
            if (go) go.call(vpFrame);
        };
        $('[data-vp-close]', vp).addEventListener('click', vpCloseBtn);
        $('[data-vp-full]', vp).addEventListener('click', vpFull);
        // iPhone kennt kein Vollbild für Seitenteile: Knopf weg, Vollbild gibt es dort über den Knopf im Player von YouTube
        if (!(document.fullscreenEnabled || document.webkitFullscreenEnabled)) $('[data-vp-full]', vp).hidden = true;
        vp.addEventListener('click', function (ev) { if (ev.target === vp) vpCloseBtn(); });
        document.addEventListener('keydown', function (ev) {
            if (vp.hidden || ev.ctrlKey || ev.metaKey || ev.altKey) return;
            // Esc beendet erst das Vollbild (macht der Browser selbst), dann den Player
            if (ev.key === 'Escape' && !(document.fullscreenElement || document.webkitFullscreenElement)) vpCloseBtn();
            else if (ev.key === 'f' || ev.key === 'F') { ev.preventDefault(); vpFull(); }
        });
    }

    /* ---------- Videos und Musik hier abspielen (?a=watch): YouTube über die offizielle Schnittstelle des eingebetteten Players ----------
       Der Player meldet per postMessage (enablejsapi=1) die Playlist, das aktuelle Video und Fehler. Gesteuert wird mit denselben
       Befehlen wie bei der IFrame-API von YouTube (playVideoAt, nextVideo, setShuffle …), ohne fremdes Skript auf dieser Seite.
       Gesperrte Videos in einer Playlist werden übersprungen, Zufall und Wiederholen bleiben gemerkt, ebenso die Stelle in der Playlist. */
    var wt = $('[data-watch]');

    /* ----- Leiste unter dem Bild (nach dem Vorbild von cryptbridge-v2, playerbar.js): Zeitleiste, 10 Sekunden zurück und vor, voriger und nächster Titel,
       Ton, Tempo, Optionen, Vollbild. P sind die Funktionen des jeweiligen Players (YouTube oder Vimeo), die Leiste kennt nur diese. ----- */
    function watchClock(s) {
        s = Math.max(0, Math.floor(s));
        var h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60, x = s % 60;
        return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (x < 10 ? '0' : '') + x;
    }
    function watchBar(P) {
        var bar = $('[data-wb]', wt), stage = $('[data-watch-stage]', wt);
        if (!bar || !stage) return { wake: function () {} };
        var g = function (k) { return $('[data-wb-' + k + ']', bar); };
        var seek = g('seek'), time = g('time'), play = g('play'), mute = g('mute'), vol = g('vol'), rate = g('rate'), prev = g('prev'), next = g('next'), opt = g('opt');
        var drag = false, volAt = 0, left = false, wakeT = 0, was = null;
        try { left = localStorage.getItem('sm.watchleft') === '1'; } catch (e) {}
        bar.hidden = false;
        // iPhone und iPad lassen Webseiten die Lautstärke nicht ändern, dort gelten die Tasten am Gerät
        if (/iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) vol.hidden = true;
        function paint() {
            var on = P.ready(), d = P.dur() || 0, t = drag ? d * seek.value / 1000 : Math.min(P.now(), d || Infinity);
            bar.classList.toggle('is-wait', !on);
            bar.classList.toggle('is-playing', on && P.playing());
            if (was !== P.playing()) { was = P.playing(); wake(); }
            if (!drag) seek.value = d ? Math.round(t / d * 1000) : 0;
            seek.disabled = !on || !d;
            seek.style.setProperty('--p', (d ? t / d * 100 : 0) + '%');
            seek.setAttribute('aria-valuetext', watchClock(t) + ' / ' + watchClock(d));
            var tx = d ? (left && !drag ? '−' + watchClock(d - t) : watchClock(t)) + ' / ' + watchClock(d) : watchClock(t || 0);
            if (time.textContent !== tx) time.textContent = tx;
            var m = P.muted();
            mute.setAttribute('aria-pressed', m ? 'true' : 'false');
            if (Date.now() - volAt > 800) vol.value = m ? 0 : P.vol();
            vol.style.setProperty('--p', vol.value + '%');
            var r = String(P.rate());
            if (document.activeElement !== rate && rate.value !== r && $('option[value="' + r + '"]', rate)) rate.value = r;
            prev.hidden = next.hidden = !P.hasList();
        }
        // Im Vollbild liegt die Leiste über dem Bild und geht nach ein paar Sekunden weg. Maus an den unteren Rand, eine Taste oder Pause holt sie zurück.
        function wake() {
            stage.classList.add('is-awake');
            clearTimeout(wakeT);
            wakeT = setTimeout(function () { if (P.playing()) stage.classList.remove('is-awake'); else wake(); }, 3000);
        }
        seek.addEventListener('input', function () { drag = true; paint(); });
        seek.addEventListener('change', function () { drag = false; P.seek((P.dur() || 0) * seek.value / 1000); seek.blur(); paint(); });
        vol.addEventListener('input', function () { volAt = Date.now(); P.setVol(parseInt(vol.value, 10)); paint(); });
        vol.addEventListener('change', function () { vol.blur(); });
        rate.addEventListener('change', function () { P.setRate(parseFloat(rate.value)); rate.blur(); });
        play.addEventListener('click', function () { P.toggle(); });
        mute.addEventListener('click', function () { P.mute(); paint(); });
        prev.addEventListener('click', function () { P.prev(); });
        next.addEventListener('click', function () { P.next(); });
        $$('[data-wb-jump]', bar).forEach(function (b) { b.addEventListener('click', function () { P.jump(parseInt(b.getAttribute('data-wb-jump'), 10)); paint(); }); });
        time.addEventListener('click', function () { left = !left; try { localStorage.setItem('sm.watchleft', left ? '1' : '0'); } catch (e) {} paint(); });
        if (opt) {
            document.addEventListener('click', function (ev) { if (opt.open && !opt.contains(ev.target)) opt.open = false; });
            window.addEventListener('blur', function () { opt.open = false; });   // Klick ins Video: das meldet der Browser nur so
            opt.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && opt.open) { opt.open = false; ev.stopPropagation(); $('summary', opt).focus(); } });
        }
        ['pointermove', 'pointerdown', 'keydown'].forEach(function (e) { (e === 'keydown' ? document : stage).addEventListener(e, wake, true); });
        document.addEventListener('fullscreenchange', wake);
        document.addEventListener('webkitfullscreenchange', wake);
        setInterval(paint, 250);
        paint();
        return { wake: wake };
    }

    /* ----- Eigene Playlist, gemischt (data-own-step): ein Titel pro Seite. Weiter geht es, wenn der Player das Ende meldet
       (YouTube über das Ereignis „smwatch“ aus dem Block darunter, Vimeo über seine postMessage-Schnittstelle), sonst mit „Weiter“.
       Zufall und Wiederholen teilen sich die Einstellung mit dem YouTube-Player (sm.watch). ----- */
    if (wt && wt.hasAttribute('data-own-step')) (function () {
        var base = wt.getAttribute('data-own-base'), i = parseInt(wt.getAttribute('data-own-i'), 10) || 0, n = parseInt(wt.getAttribute('data-own-n'), 10) || 1;
        var PREF = 'sm.watch', pref = { shuffle: false, loop: false };
        try { pref = JSON.parse(localStorage.getItem(PREF) || '') || pref; } catch (e) { /* nichts gemerkt */ }
        // Übersprungene hintereinander (nicht abspielbar): zählt mit, damit eine Liste voller gesperrter Titel nicht endlos kreist
        var skips = parseInt(new URL(location.href).searchParams.get('skip') || '0', 10) || 0;
        function url(k, skip) { return base + (k ? '&i=' + k : '') + (skip ? '&skip=' + skip : ''); }
        function nextIndex() {
            if (n < 2) return pref.loop ? 0 : -1;
            if (pref.shuffle) { var r = Math.floor(Math.random() * (n - 1)); return r >= i ? r + 1 : r; }
            return i + 1 < n ? i + 1 : (pref.loop ? 0 : -1);
        }
        function go(k, skip) { if (k >= 0) location.href = url(k, skip); }
        function next(skip) { go(nextIndex(), skip); }
        function prev() { go(i > 0 ? i - 1 : (pref.loop ? n - 1 : 0)); }
        var nextA = $('[data-own-go="next"]', wt), prevA = $('[data-own-go="prev"]', wt);
        if (nextA) nextA.addEventListener('click', function (ev) { ev.preventDefault(); next(); });
        if (prevA) prevA.addEventListener('click', function (ev) { ev.preventDefault(); prev(); });
        $$('[data-own-toggle]', wt).forEach(function (b) {
            var k = b.getAttribute('data-own-toggle');
            b.setAttribute('aria-pressed', pref[k] ? 'true' : 'false');
            b.addEventListener('click', function () {
                pref[k] = !pref[k];
                b.setAttribute('aria-pressed', pref[k] ? 'true' : 'false');
                try { localStorage.setItem(PREF, JSON.stringify(pref)); } catch (e) {}
            });
        });
        wt.addEventListener('smownupd', function (ev) { i = ev.detail.i; n = ev.detail.n; });
        wt.addEventListener('smwatch', function (ev) {
            if (ev.detail === 'end') next();
            else if (ev.detail === 'skip' && skips + 1 < n) next(skips + 1);
        });
        // Vimeo meldet das Ende, wenn man sich dafür anmeldet
        var fr = $('[data-watch-frame] iframe', wt), VIMEO = 'https://player.vimeo.com';
        if (fr && wt.getAttribute('data-own-svc') === 'vimeo') {
            var hello = function () { try { fr.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: 'finish' }), VIMEO); } catch (e) {} };
            fr.addEventListener('load', hello);
            window.addEventListener('message', function (ev) {
                if (ev.origin !== VIMEO || ev.source !== fr.contentWindow) return;
                var d;
                try { d = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data; } catch (e) { return; }
                if (d && d.event === 'ready') hello();
                if (d && d.event === 'finish') next();
            });
        }
        // N und P: nächster und voriger Titel der eigenen Playlist (vor den Tasten des YouTube-Players, außer in einer YouTube-Playlist als Titel)
        var sub = wt.getAttribute('data-own-sub') === '1';
        window.addEventListener('keydown', function (ev) {
            var t = ev.target, k = ev.key;
            if (sub || ev.altKey || ev.metaKey || ev.ctrlKey || (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable))) return;
            if (k === 'n' || k === 'N') next();
            else if (k === 'p' || k === 'P') prev();
            else return;
            ev.preventDefault();
            ev.stopPropagation();
        }, true);
        // Suche in der Liste
        var find = $('[data-own-find]', wt), items = $('[data-own-items]', wt);
        if (find && items) {
            find.addEventListener('input', function () {
                var q = find.value.trim().toLowerCase();
                $$('li', items).forEach(function (li) { li.hidden = q !== '' && li.textContent.toLowerCase().indexOf(q) < 0; });
            });
            var cur = $('.is-current', items);
            if (cur) items.scrollTop = cur.offsetTop - items.offsetTop - items.clientHeight / 3;
        }
    })();

    /* ----- Vimeo: dieselbe Leiste über die postMessage-Schnittstelle des Players. Was der Besitzer eines Videos abschaltet (z. B. das Tempo), bleibt aus. ----- */
    if (wt && wt.getAttribute('data-svc') === 'vimeo' && $('[data-wb]', wt)) (function () {
        var f = $('[data-watch-frame] iframe', wt), O = 'https://player.vimeo.com', stage = $('[data-watch-stage]', wt);
        var s = { heard: false, on: false, t: 0, at: 0, dur: 0, vol: 100, muted: false, rate: 1 }, tries = 0;
        function send(m, v) { var d = { method: m }; if (v !== undefined) d.value = v; try { f.contentWindow.postMessage(JSON.stringify(d), O); } catch (e) {} }
        function hello() {
            ['play', 'playing', 'pause', 'ended', 'timeupdate', 'volumechange', 'playbackratechange'].forEach(function (e) { send('addEventListener', e); });
            ['getDuration', 'getVolume', 'getMuted', 'getPaused'].forEach(function (m) { send(m); });
        }
        f.addEventListener('load', hello);
        var knock = setInterval(function () { if (s.heard || ++tries > 40) clearInterval(knock); else hello(); }, 500);
        window.addEventListener('message', function (ev) {
            if (ev.origin !== O || ev.source !== f.contentWindow) return;
            var d;
            try { d = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data; } catch (e) { return; }
            if (!d || typeof d !== 'object') return;
            if (d.event === 'ready') { hello(); return; }
            var v = d.data || {};
            if (d.event || d.method) s.heard = true;
            if (typeof v.seconds === 'number') { s.t = v.seconds; s.at = Date.now(); }
            if (typeof v.duration === 'number' && v.duration > 0) s.dur = v.duration;
            if (d.event === 'play' || d.event === 'playing') { s.on = true; s.at = Date.now(); }
            else if (d.event === 'pause' || d.event === 'ended') { s.t = now(); s.on = false; }
            else if (d.event === 'volumechange') { if (typeof v.volume === 'number') s.vol = Math.round(v.volume * 100); if (typeof v.muted === 'boolean') s.muted = v.muted; }
            else if (d.event === 'playbackratechange' && v.playbackRate) s.rate = v.playbackRate;
            else if (d.method === 'getDuration' && d.value > 0) s.dur = d.value;
            else if (d.method === 'getVolume' && typeof d.value === 'number') s.vol = Math.round(d.value * 100);
            else if (d.method === 'getMuted') s.muted = !!d.value;
            else if (d.method === 'getPaused') s.on = d.value === false;
        });
        function now() { return s.on ? Math.min(s.t + (Date.now() - s.at) / 1000 * s.rate, s.dur || Infinity) : s.t; }
        function seek(t) { t = Math.max(0, Math.min(t, (s.dur || t + 1) - 0.5)); s.t = t; s.at = Date.now(); send('setCurrentTime', t); return t; }
        function toggle() { send(s.on ? 'pause' : 'play'); }
        function setVol(v) { v = Math.max(0, Math.min(100, v)); s.vol = v; if (s.muted && v > 0) { s.muted = false; send('setMuted', false); } send('setVolume', v / 100); }
        function mute() { s.muted = !s.muted; send('setMuted', s.muted); }
        function step(w) { var a = $('[data-own-go="' + w + '"]', wt); if (a) a.click(); }
        function full() {
            if (document.fullscreenElement || document.webkitFullscreenElement) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); return; }
            var go = stage.requestFullscreen || stage.webkitRequestFullscreen;
            if (go) go.call(stage);
        }
        var fb = $('[data-watch-full]', wt);
        if (document.fullscreenEnabled || document.webkitFullscreenEnabled) fb.addEventListener('click', full); else fb.hidden = true;
        watchBar({
            ready: function () { return s.heard; }, playing: function () { return s.on; }, now: now, dur: function () { return s.dur; }, seek: seek,
            jump: function (d) { seek(now() + d); }, toggle: toggle, vol: function () { return s.vol; }, muted: function () { return s.muted; }, setVol: setVol, mute: mute,
            rate: function () { return s.rate; }, setRate: function (r) { s.rate = r; send('setPlaybackRate', r); },
            hasList: function () { return wt.hasAttribute('data-own-step'); }, prev: function () { step('prev'); }, next: function () { step('next'); }
        });
        document.addEventListener('keydown', function (ev) {
            var t = ev.target, k = ev.key;
            if (ev.altKey || ev.metaKey || ev.ctrlKey || (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable))) return;
            if (k === ' ' || k === 'k' || k === 'K') toggle();
            else if (k === 'ArrowLeft' || k === 'ArrowRight') seek(now() + (k === 'ArrowRight' ? 1 : -1) * (ev.shiftKey ? 10 : 30));
            else if (k === 'ArrowUp' || k === 'ArrowDown') setVol(s.vol + (k === 'ArrowUp' ? 10 : -10));
            else if (k === 'm' || k === 'M') mute();
            else if (k === 'f' || k === 'F') full();
            else return;
            ev.preventDefault();
            ev.stopPropagation();
        }, true);
    })();

    if (wt && wt.hasAttribute('data-api')) (function () {
        var f = $('[data-watch-frame] iframe', wt), itemsEl = $('[data-watch-items]', wt), YT = 'https://www.youtube-nocookie.com';
        var listId = wt.getAttribute('data-list'), PREF = 'sm.watch', SPOT = 'sm.watchpos';
        // Eigene Playlist (data-own): merken unter ihrer Nummer, Start an der gewählten Stelle (data-start)
        var spotKey = listId || wt.getAttribute('data-own') || '', startAt = parseInt(wt.getAttribute('data-start') || '0', 10) || 0;
        var ownStep = wt.hasAttribute('data-own-step');
        var st = { list: [], index: -1, id: '', heard: false, n: 0, errs: 0, applied: false };
        var info = {}, asked = {};
        var lab = function (k) { return wt.getAttribute('data-label-' + k) || ''; };
        var load = function (k, d) { try { return JSON.parse(localStorage.getItem(k) || '') || d; } catch (e) { return d; } };
        var save = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };
        var pref = load(PREF, { shuffle: false, loop: false });

        /* Diagnose (?…&debug=1 schaltet ein, &debug=0 aus, bleibt im Browser gemerkt): Protokoll unter dem Player zum Kopieren */
        var dbg = null, dbgBox = null, dbgT = 0;
        try {
            var dq = new URL(location.href).searchParams.get('debug');
            if (dq === '1') localStorage.setItem('sm.watchdebug', '1');
            if (dq === '0') localStorage.removeItem('sm.watchdebug');
            var dbgWant = localStorage.getItem('sm.watchdebug') === '1';
        } catch (e) {}
        function log(msg) {
            if (!dbg) return;
            var d = new Date();
            dbg.push(('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2) + ':' + ('0' + d.getSeconds()).slice(-2) + '.' + ('00' + d.getMilliseconds()).slice(-3) + ' ' + msg);
            if (dbg.length > 600) dbg.splice(0, dbg.length - 600);
            if (!dbgT) dbgT = setTimeout(function () { dbgT = 0; if (dbgBox) { dbgBox.value = dbg.join('\n'); dbgBox.scrollTop = dbgBox.scrollHeight; } }, 300);
        }
        // Auch per Knopf „Diagnose“ unter dem Player an und aus (bleibt gemerkt)
        var dbgOnce = false, dbgEl = null;
        function dbgStop() {
            dbg = null; dbgBox = null;
            if (dbgEl) { dbgEl.remove(); dbgEl = null; }
            try { localStorage.removeItem('sm.watchdebug'); } catch (e) {}
        }
        function dbgStart() {
            if (dbg) return;
            dbg = [];
            try { localStorage.setItem('sm.watchdebug', '1'); } catch (e) {}
            var dd = document.createElement('details'), ds = document.createElement('summary'), dc = document.createElement('button');
            dbgEl = dd;
            dd.className = 'watch__debug'; dd.open = true;
            ds.textContent = lab('debug') || 'Diagnose';
            dc.type = 'button'; dc.className = 'btn btn--small'; dc.textContent = lab('copylog') || 'Copy';
            dbgBox = document.createElement('textarea'); dbgBox.readOnly = true;
            dc.addEventListener('click', function () {
                dbgBox.value = dbg.join('\n'); dbgBox.select();
                var done = function () { dc.textContent = '✓'; setTimeout(function () { dc.textContent = lab('copylog') || 'Copy'; }, 1500); };
                if (navigator.clipboard) navigator.clipboard.writeText(dbgBox.value).then(done, function () { document.execCommand('copy'); done(); }); else { document.execCommand('copy'); done(); }
            });
            dd.appendChild(ds); dd.appendChild(dc); dd.appendChild(dbgBox);
            $('.watch__info', wt).appendChild(dd);
            var standalone = !!(window.matchMedia && (matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: fullscreen)').matches)) || navigator.standalone === true;
            log('Version ' + wt.getAttribute('data-version') + ' · ' + navigator.userAgent);
            log('App (PWA): ' + (standalone ? 'ja' : 'nein') + ' · Vollbild-API: ' + !!(document.fullscreenEnabled || document.webkitFullscreenEnabled) + ' · Liste: ' + (listId || wt.getAttribute('data-own') || '–'));
            try { if (navigator.getAutoplayPolicy) log('Autoplay-Regel: ' + navigator.getAutoplayPolicy('mediaelement')); } catch (e) {}
            if (typeof st.state === 'number') log('Zustand jetzt ' + st.state + (st.id ? ' · Video ' + st.id : ''));
            if (dbgOnce) return;
            dbgOnce = true;
            var ua = function () { return navigator.userActivation ? ' (Klick auf Seite: ' + (navigator.userActivation.hasBeenActive ? 'ja' : 'nein') + ')' : ''; };
            document.addEventListener('visibilitychange', function () { log('Seite ' + (document.hidden ? 'versteckt' : 'sichtbar')); });
            document.addEventListener('fullscreenchange', function () { var e = document.fullscreenElement; log('Vollbild ' + (e ? 'an: ' + (e.tagName === 'IFRAME' ? 'YouTube' : 'eigenes') : 'aus')); });
            window.addEventListener('blur', function () { log('Fenster ohne Fokus' + ua()); });
            window.addEventListener('focus', function () { log('Fenster mit Fokus' + ua()); });
        }
        if (dbgWant) dbgStart();
        var dbgBtn = $('[data-watch-dbg]', wt);
        if (dbgBtn) {
            var dbgMark = function () { dbgBtn.setAttribute('aria-pressed', dbg ? 'true' : 'false'); };
            dbgMark();
            dbgBtn.addEventListener('click', function () { if (dbg) dbgStop(); else dbgStart(); dbgMark(); });
        }
        /* Browser erlaubt kein automatisches Abspielen mit Ton (Firefox: „Audio blockieren“ ist Standard): dann kann kein Titel von selbst
           weiterlaufen, das darf keine Seite umgehen. Einmal erklären, wie man es für diese Seite erlaubt (wegklickbar, bleibt gemerkt). */
        var apHint = function () {
            var pol = '';
            try { if (navigator.getAutoplayPolicy) pol = navigator.getAutoplayPolicy('mediaelement'); } catch (e) {}
            if (!pol || pol === 'allowed' || load('sm.aphint', 0)) return;
            var box = document.createElement('div'), x = document.createElement('button'), p = document.createElement('p');
            box.className = 'watch__aphint';
            p.textContent = lab(/Firefox\//.test(navigator.userAgent) ? 'ap-firefox' : 'ap-other');
            x.type = 'button'; x.className = 'iconbtn'; x.textContent = '✕'; x.setAttribute('aria-label', lab('ap-close') || '✕');
            x.addEventListener('click', function () { box.remove(); save('sm.aphint', 1); });
            box.appendChild(p); box.appendChild(x);
            $('.watch__info', wt).insertBefore(box, $('.watch__info', wt).firstChild);
        };
        apHint();
        // Was der Server schon kennt (die ersten 15 aus dem Feed von YouTube)
        if (itemsEl) $$('[data-id]', itemsEl).forEach(function (b) {
            var img = $('img', b);
            // Ohne Titel (eigene Playlist, Titel beim Hinzufügen nicht bekommen): später beim eigenen Server nachfragen
            if (!$('.witem__title', b).textContent) return;
            info[b.getAttribute('data-id')] = { title: $('.witem__title', b).textContent, author: $('.witem__by', b).textContent, thumb: img ? img.getAttribute('src') : '' };
        });
        function send(func, args) {
            if (dbg) { var ja = args && args.length ? JSON.stringify(args) : ''; log('→ ' + func + (ja ? ' ' + (ja.length > 120 ? ja.slice(0, 117) + '…' : ja) : '')); }
            try { f.contentWindow.postMessage(JSON.stringify({ event: 'command', func: func, args: args || [], id: 1, channel: 'widget' }), YT); } catch (e) {}
        }
        // Der Player hört erst zu, wenn man sich meldet: kurz hintereinander anklopfen, bis er antwortet
        // Nach 15 Sekunden ohne Antwort weiter anklopfen, nur seltener (langsames Netz, Player lädt neu)
        var knock = function () {
            if (st.heard) { clearInterval(knockT); return; }
            if (++st.n === 60) { clearInterval(knockT); knockT = setInterval(knock, 2000); }
            hello();
        };
        function hello() { try { f.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), YT); } catch (e) {} }
        var knockT = setInterval(knock, 250);
        f.addEventListener('load', knock);

        function itemHtml(id, i) {
            var d = info[id] || {};
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'witem';
            b.setAttribute('data-i', String(i));
            b.setAttribute('data-id', id);
            b.innerHTML = '<span class="witem__n"></span><span class="witem__thumb"></span><span class="witem__text"><span class="witem__title"></span><span class="witem__by"></span></span>';
            $('.witem__n', b).textContent = String(i + 1);
            fill(b, d, i);
            var li = document.createElement('li');
            li.appendChild(b);
            return li;
        }
        function fill(b, d, i) {
            $('.witem__title', b).textContent = d.title || lab('video').replace('%s', String(i + 1));
            $('.witem__by', b).textContent = d.author || '';
            var th = $('.witem__thumb', b);
            if (d.thumb && !$('img', th)) {
                var img = document.createElement('img');
                img.alt = '';
                img.loading = 'lazy';
                img.referrerPolicy = 'no-referrer';
                img.src = d.thumb;
                th.appendChild(img);
            }
            if (d.ok === false) b.classList.add('is-blocked');
        }
        // Große YouTube-Playlists: der Player kennt nur 200 Titel, die ganze Liste kommt vom eigenen Server (st.full, st.off = Lage des Player-Ausschnitts)
        st.full = []; st.off = 0;
        // Eigene Playlist über 200 Titel: alle Video-IDs vom Server, der Player bekommt Ausschnitte (st.off = Lage des Ausschnitts)
        var ownAll = (wt.getAttribute('data-own-all') || '').split(',').filter(function (x) { return /^[A-Za-z0-9_-]{11}$/.test(x); });
        if (ownAll.length) { st.full = ownAll; st.off = parseInt(wt.getAttribute('data-own-off') || '0', 10) || 0; st.ownAll = true; }
        function vl() { return st.full.length > st.list.length ? st.full : st.list; }
        function ci() { return vl() === st.full ? st.off + st.index : st.index; }
        // Gleich beim Öffnen die ganze Liste holen, wie beim Hinzufügen (nicht auf den Player warten)
        // Klappt das nicht (Grenze erreicht, Netz weg), später noch einmal: ohne die ganze Liste ginge es nach Titel 200 nicht weiter
        var fullTry = 0;
        function fetchFull() {
            fetch(wt.getAttribute('data-titles').replace('titles=1', 'ytlist=' + encodeURIComponent(listId)), { credentials: 'same-origin', cache: fullTry ? 'no-store' : 'default' })
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (ids) {
                    if (!Array.isArray(ids) || !ids.length) throw 0;
                    if (ids.length <= st.list.length) return;
                    st.full = ids; st.off = st.list.length ? Math.max(0, ids.indexOf(st.list[0])) : 0;
                    render();
                }).catch(function () { if (++fullTry < 6) setTimeout(fetchFull, 30000 * fullTry); });
        }
        if (listId && !ownStep && itemsEl) setTimeout(fetchFull, 0);
        // An Stelle n der ganzen Liste springen, im selben Player (YouTube-Playlist über ihre Kennung, eigene über einen neuen Ausschnitt)
        function fullAt(n) {
            if (st.ownAll) { ownWin(n, 0); return; }
            send('loadPlaylist', [{ list: listId, listType: 'playlist', index: n }]);
        }
        // Eigene Playlist: Ausschnitt ab Stelle off in den Player, darin bei Nr. k anfangen
        function ownWin(off, k) {
            st.off = Math.max(0, Math.min(off, st.full.length - 1));
            send('loadPlaylist', [st.full.slice(st.off, st.off + 200), k || 0]);
        }
        // Einen Titel zurück, auch über den Anfang des Ausschnitts hinaus
        function prevSmart() {
            var c = ci();
            if (!pref.shuffle && st.index === 0 && vl() === st.full && c > 0) {
                if (st.ownAll) { var o = Math.max(0, c - 199); ownWin(o, c - 1 - o); }
                else fullAt(c - 1);
                return;
            }
            send('previousVideo');
        }
        function render() {
            if (!itemsEl) return;
            var wait = $('[data-watch-wait]', wt);
            if (wait) wait.remove();
            itemsEl.textContent = '';
            vl().forEach(function (id, i) { itemsEl.appendChild(itemHtml(id, i)); });
            mark(true);
            titles();
        }
        // Fehlende Titel in Päckchen zu 25 beim eigenen Server holen (der fragt YouTube und merkt sich die Antwort)
        function titles() {
            var need = vl().filter(function (id) { return !info[id] && !asked[id]; }).slice(0, 25);
            if (!need.length) return;
            need.forEach(function (id) { asked[id] = 1; });
            fetch(wt.getAttribute('data-titles') + '&titles=' + need.join(','), { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : {}; })
                .then(function (d) {
                    Object.keys(d || {}).forEach(function (id) {
                        info[id] = d[id];
                        $$('[data-id="' + id + '"]', itemsEl).forEach(function (b) { fill(b, d[id], parseInt(b.getAttribute('data-i'), 10)); });
                    });
                    if (st.id && info[st.id]) head();
                    resumeText();
                    setTimeout(titles, 150);
                })
                .catch(function () {});
        }
        function mark(scroll) {
            if (!itemsEl) return;
            var cur = null;
            $$('.witem', itemsEl).forEach(function (b) {
                var on = parseInt(b.getAttribute('data-i'), 10) === ci();
                b.classList.toggle('is-current', on);
                if (on) { b.setAttribute('aria-current', 'true'); cur = b; } else b.removeAttribute('aria-current');
            });
            // Nur die Liste scrollen, nie die ganze Seite
            if (cur && scroll !== false) itemsEl.scrollTop = cur.offsetTop - itemsEl.offsetTop - itemsEl.clientHeight / 3;
            var pos = $('[data-watch-pos]', wt);
            if (pos && st.list.length) pos.textContent = (ci() + 1) + ' / ' + vl().length;
        }
        function head() {
            var d = info[st.id] || {};
            if (d.title) {
                $('[data-watch-title]', wt).textContent = d.title;
                document.title = d.title + ' – ' + document.title.split(' – ').pop();
            }
            $('[data-watch-author]', wt).textContent = d.author || '';
            var page = 'https://www.youtube.com/watch?v=' + st.id + (listId ? '&list=' + listId : '');
            if (/music\.youtube\.com/.test(wt.getAttribute('data-page'))) page = page.replace('www.youtube.com', 'music.youtube.com');
            $('[data-watch-page]', wt).href = page;
            var cp = $('[data-watch-copy]', wt);
            if (cp) cp.setAttribute('data-copy-text', page);
            // „Zur Playlist“ nimmt immer das Video, das gerade läuft
            var pu = $('[data-pl-u]', wt);
            if (pu && !ownStep) {
                pu.value = 'https://www.youtube.com/watch?v=' + st.id;
                $('[data-pl-t]', wt).value = d.title || '';
                $('[data-pl-au]', wt).value = d.author || '';
            }
            // Ganze YouTube-Playlist anbieten
            var pa = $('[data-pl-all]', wt), pb = $('[data-pl-allbox]', wt);
            if (pa && pb && listId && !ownStep && st.list.length > 1) {
                pa.value = st.list.join(',');
                var yl = $('[data-pl-yl]', wt); if (yl) yl.value = listId;
                pb.hidden = false;
                var tx = $('[data-pl-alltxt]', wt);
                if (tx) tx.textContent = (document.documentElement.lang === 'en' ? 'Add whole YouTube playlist (' : 'Ganze YouTube-Playlist hinzufügen (') + vl().length + ')';
            }
        }
        function apply() {
            if (st.applied || !st.list.length) return;
            st.applied = true;
            if (pref.shuffle) send('setShuffle', [true]);
            if (pref.loop) send('setLoop', [true]);
            $$('[data-watch-toggle]', wt).forEach(function (b) { b.setAttribute('aria-pressed', pref[b.getAttribute('data-watch-toggle')] ? 'true' : 'false'); });
            // Eigene Playlist ab einer bestimmten Stelle
            if (startAt > 0 && startAt < st.list.length) { send('playVideoAt', [startAt]); startAt = 0; return; }
            // Nur Playlist ohne bestimmtes Video geöffnet: anbieten, wo es beim letzten Mal war
            var spot = load(SPOT, {})[spotKey];
            var rb = $('[data-watch-resume]', wt);
            if (rb && spot && !wt.getAttribute('data-vid') && spot.i > 0 && spot.i < vl().length && ci() <= 0) {
                st.resume = spot.i;
                resumeText();
                rb.hidden = false;
                rb.addEventListener('click', function () {
                    if (spot.i >= st.off && spot.i < st.off + st.list.length) send('playVideoAt', [spot.i - st.off]); else fullAt(spot.i);
                    rb.hidden = true;
                });
            }
        }
        // „Weiter bei Nr. 6: Titel“, der Titel kommt evtl. erst mit dem nächsten Päckchen
        function resumeText() {
            var rb = $('[data-watch-resume]', wt);
            if (!rb || st.resume === undefined) return;
            var d = info[vl()[st.resume]];
            rb.textContent = '▶ ' + lab('resume').replace('%s', String(st.resume + 1)) + (d && d.title ? ': ' + d.title : '');
        }
        function remember() {
            if (!spotKey || st.index < 0) return;
            var all = load(SPOT, {});
            all[spotKey] = { i: ci(), id: st.id, t: Date.now() };
            var keys = Object.keys(all).sort(function (a, b) { return all[b].t - all[a].t; });
            keys.slice(50).forEach(function (k) { delete all[k]; });
            save(SPOT, all);
        }
        /* youtube-nocookie.com sperrt manche Titel (oft Musik von Labels: Fehler 150, 152, 153), die auf youtube.com/embed laufen.
           Dann einmal auf youtube.com umsteigen, am selben Titel und an derselben Stelle der Playlist. Erst wenn es dort auch
           scheitert, gilt der Titel als gesperrt. */
        var altPending = null;
        function altHost(code) {
            if (YT !== 'https://www.youtube-nocookie.com' || [2, 5, 101, 150, 152, 153].indexOf(code) < 0) return false;
            log('Fehler ' + code + ' bei youtube-nocookie.com, nochmal über youtube.com');
            YT = 'https://www.youtube.com';
            var u = new URL(f.src);
            u.host = 'www.youtube.com';
            u.searchParams.set('autoplay', '1');
            u.searchParams.delete('start');
            if (st.ownAll) { var o = st.off, k = st.index; altPending = function () { ownWin(o, k); }; }
            else if (!listId && st.list.length > 1 && st.index > 0) { var x = st.index; altPending = function () { send('playVideoAt', [x]); }; }
            else if (st.id) u.pathname = '/embed/' + st.id;
            st.heard = false; st.n = 0; st.errs = 0;
            clearInterval(knockT); knockT = setInterval(knock, 250);
            f.src = u.toString();
            return true;
        }
        function blocked(code) {
            if (altHost(code)) return;
            var ytOnly = code === 101 || code === 150 || code === 152 || code === 153;
            var b = itemsEl && $('.witem[data-i="' + st.index + '"]', itemsEl);
            if (b) {
                b.classList.add('is-blocked');
                if (ytOnly && !$('.ytonly', b)) { var s = document.createElement('span'); s.className = 'ytonly'; s.textContent = lab('ytonly'); $('.witem__text', b).appendChild(s); }
            }
            // Eigene gemischte Playlist: der nächste Titel kommt auf einer neuen Seite
            if (ownStep) { toast(lab('skip')); setTimeout(function () { wt.dispatchEvent(new CustomEvent('smwatch', { detail: 'skip' })); }, 900); return; }
            // In einer Playlist einfach weiter, solange nicht alles hintereinander scheitert
            if (st.list.length > 1 && ++st.errs < 10) {
                toast(lab('skip'));
                setTimeout(nextSmart, 900);
                return;
            }
            var box = document.createElement('div');
            box.className = 'watch__blocked';
            var p = document.createElement('p');
            p.textContent = lab(code === 100 ? 'gone' : (ytOnly ? 'blocked' : 'error')).replace('%s', String(code));
            box.appendChild(p);
            if (code !== 100) {
                var go = document.createElement('a');
                go.className = 'btn btn--primary';
                go.href = $('[data-watch-page]', wt).href;
                go.rel = 'noopener noreferrer';
                go.textContent = lab('go');
                box.appendChild(go);
            }
            var old = $('.watch__blocked', wt);
            if (old) old.remove();
            $('[data-watch-frame]', wt).appendChild(box);
        }
        var toastT = 0;
        function toast(msg) {
            var t = $('.watch__toast', wt);
            if (!t) { t = document.createElement('p'); t.className = 'muted small watch__toast'; $('.watch__info', wt).appendChild(t); }
            t.textContent = msg;
            clearTimeout(toastT);
            toastT = setTimeout(function () { t.remove(); }, 3500);
        }
        window.addEventListener('message', function (ev) {
            if (ev.origin !== YT || ev.source !== f.contentWindow) return;
            var d;
            try { d = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data; } catch (e) { return; }
            if (!d || typeof d !== 'object') return;
            st.heard = true;
            if (altPending && d.event !== 'onError') { var ap = altPending; altPending = null; setTimeout(ap, 300); }
            if (d.event === 'infoDelivery' || d.event === 'initialDelivery' || d.event === 'onStateChange') st.lastMsg = Date.now();
            if (dbg) {
                var di = d.info, dl = [];
                if (di && typeof di === 'object') {
                    if (typeof di.playerState === 'number' && di.playerState !== st.state) dl.push('Zustand ' + di.playerState + ' (' + ({ '-1': 'nicht gestartet', 0: 'Ende', 1: 'läuft', 2: 'Pause', 3: 'lädt', 5: 'bereit' }[di.playerState] || '?') + ')');
                    if (typeof di.playlistIndex === 'number' && di.playlistIndex !== st.index) dl.push('Nr ' + di.playlistIndex);
                    if (di.videoData && di.videoData.video_id && di.videoData.video_id !== st.id) dl.push('Video ' + di.videoData.video_id);
                    if (Array.isArray(di.playlist) && di.playlist.length !== st.list.length) dl.push('Playlist ' + di.playlist.length);
                    if (typeof di.duration === 'number' && di.duration > 0 && Math.abs(di.duration - (st.dur || 0)) > 1) dl.push('Länge ' + Math.round(di.duration));
                    if (typeof di.muted === 'boolean' && di.muted !== st.muted) dl.push(di.muted ? 'stumm' : 'Ton an');
                }
                if (d.event === 'onStateChange' || d.event === 'apiInfoDelivery') dl = null;
                if (dl && (d.event !== 'infoDelivery' || dl.length)) log('← ' + d.event + (d.event === 'onError' ? ' ' + d.info : '') + (dl.length ? ' · ' + dl.join(' · ') : ''));
            }
            if (d.event === 'onError') { blocked(parseInt(d.info, 10) || 0); return; }
            var i = d.info;
            if (!i || typeof i !== 'object') return;
            if (Array.isArray(i.playlist) && i.playlist.length && i.playlist.join(',') !== st.list.join(',')) {
                st.list = i.playlist.filter(function (x) { return /^[A-Za-z0-9_-]{11}$/.test(x); }).slice(0, 500);
                if (st.full.length && !st.ownAll) st.off = Math.max(0, st.full.indexOf(st.list[0]));
                render();
                // Neuer Ausschnitt: Zufall und Wiederholen gelten wieder, und ggf. an die gewünschte Stelle darin
                if (st.applied) {
                    if (pref.shuffle) send('setShuffle', [true]);
                    if (pref.loop) send('setLoop', [true]);
                }
                apply();
            }
            var changed = false;
            if (typeof i.playlistIndex === 'number' && i.playlistIndex >= 0 && i.playlistIndex !== st.index) { st.index = i.playlistIndex; changed = true; }
            var vd = i.videoData;
            if (vd && typeof vd.video_id === 'string' && /^[A-Za-z0-9_-]{11}$/.test(vd.video_id) && vd.video_id !== st.id) {
                st.id = vd.video_id;
                if (vd.title) info[st.id] = { title: vd.title, author: vd.author || '', thumb: (info[st.id] || {}).thumb || '' };
                changed = true;
                var old = $('.watch__blocked', wt);
                if (old) old.remove();
            }
            // Läuft (Zustand 1): Fehlerzähler zurück
            if (i.playerState === 1) st.errs = 0;
            // Für die Tasten: Zeit, Länge, Lautstärke, Tempo, Zustand (die Zeit schätzen wir zwischen den Meldungen weiter)
            if (typeof i.currentTime === 'number') { st.time = i.currentTime; st.at = Date.now(); }
            if (typeof i.duration === 'number' && i.duration > 0) st.dur = i.duration;
            if (typeof i.volume === 'number') st.vol = i.volume;
            if (typeof i.muted === 'boolean') st.muted = i.muted;
            if (typeof i.playbackRate === 'number') st.rate = i.playbackRate;
            if (typeof i.playerState === 'number') {
                if (i.playerState !== st.state && st.state === 1) { st.time = now(); st.at = Date.now(); }
                if (i.playerState !== st.state) st.stateAt = Date.now();
                if (i.playerState === 0 && st.state !== 0) { st.state = 0; ended(); }
                // Läuft: ab jetzt passt der Wächter auf, ein Anhalten über Tasten oder Schlaftimer ist vorbei
                // (Schlaftimer eben abgelaufen und YouTube startet trotzdem den nächsten Titel: gleich wieder anhalten)
                if ((i.playerState === 1 || i.playerState === 3) && st.stopped && Date.now() < st.hold) send('pauseVideo');
                // Bildschirm aus oder App im Hintergrund: hält der Player gleich danach von selbst an, wieder anstoßen
                // (klappt je nach Handy und Browser, auf dem iPhone lässt das System es meist nicht zu)
                else if (i.playerState === 2 && st.state === 1 && document.hidden && Date.now() - hiddenAt < 2500 && !st.stopped) send('playVideo');
                else if (i.playerState === 1) { st.played = true; st.stopped = false; st.kick = 0; playBtnOff(); }
                st.state = i.playerState;
            }
            // Schlaftimer „Ende des Titels“: in einer Playlist beginnt gleich der nächste, den anhalten
            if (changed && sleep.end && sleep.id && st.id !== sleep.id) sleepNow();
            if (changed) { head(); mark(); remember(); spotOffer(); if (viz) viz.cover(); }
            spotSave();
        });

        /* ----- Wächter: nach dem Ende eines Titels geht es sicher weiter, im selben Player (bleibt also im Vollbild) -----
           YouTube springt in einer Playlist meist von selbst weiter, aber nicht immer: am Ende der 200 Titel, die der Player kennt,
           nach einem gesperrten Titel, wenn der nächste nur „bereit“ dasteht (Autoplay verweigert) oder die Meldung „Ende“ fehlt.
           Darum schauen wir nach dem Ende kurz zu und schieben nach, erst sanft (nächstes Video), dann deutlicher (an die Stelle springen). */
        var guardT = 0, hiddenAt = 0, frameEl = $('[data-watch-frame]', wt);
        document.addEventListener('visibilitychange', function () { if (document.hidden) hiddenAt = Date.now(); });
        st.lastMsg = 0; st.stateAt = Date.now(); st.played = false; st.stopped = false; st.hold = 0; st.kick = 0;
        // Weiter um einen Titel, auch über den Ausschnitt von 200 hinaus
        function nextSmart() {
            var c = ci();
            if (!pref.shuffle && st.index >= 0 && st.index >= st.list.length - 1 && vl() === st.full && c < st.full.length - 1) { fullAt(c + 1); return; }
            send('nextVideo');
        }
        // Ist das gerade zu Ende gegangene Video das letzte der ganzen Liste?
        function atLastOfAll() {
            if (pref.shuffle || pref.loop) return false;
            return st.index >= st.list.length - 1 && ci() >= vl().length - 1;
        }
        function ended() {
            clearTimeout(guardT); guardT = 0;
            // Schlaftimer „am Ende des Titels“ hält an
            if (sleep.end) { sleepNow(); return; }
            if (st.stopped) return;
            // Eigene gemischte Playlist: die macht auf der nächsten Seite weiter
            if (ownStep || st.list.length < 2) { wt.dispatchEvent(new CustomEvent('smwatch', { detail: 'end' })); return; }
            // Ende des Ausschnitts von 200: gleich an die nächste Stelle der ganzen Liste
            if (!pref.shuffle && st.index === st.list.length - 1 && vl() === st.full && ci() < st.full.length - 1) { fullAt(ci() + 1); }
            else if (pref.loop && !pref.shuffle && vl() === st.full && st.index === st.list.length - 1) { fullAt(0); }
            else if (atLastOfAll()) return;
            watchOver(st.id, st.index, 0);
        }
        // Nach dem Ende im Auge behalten: läuft nach ein paar Sekunden nichts Neues, nachhelfen.
        // Steht der nächste Titel schon da und startet nur nicht, verweigert meist der Browser das automatische Abspielen (normale Webseite,
        // installierte App darf es): zweimal anstoßen, dann einen großen Knopf im Bild zeigen. Dabei nie Titel überspringen.
        function watchOver(endId, endIdx, step) {
            clearTimeout(guardT);
            guardT = setTimeout(function () {
                guardT = 0;
                if (st.stopped || st.state === 2) return;
                var moved = (st.id && st.id !== endId) || st.index !== endIdx;
                if (moved && st.state === 1) return;
                if (moved) {
                    if (step >= 2) { log('Wächter: nächster Titel startet nicht, Knopf zeigen'); playBtn(function () { send('playVideo'); }); return; }
                    log('Wächter: nächster Titel steht da, anstoßen');
                    send('playVideo');
                } else {
                    if (step >= 5) { log('Wächter: kein Weiterkommen, Knopf zeigen'); playBtn(nextSmart); return; }
                    log('Wächter: kein neuer Titel nach dem Ende, Schritt ' + step);
                    if (step === 1 && !pref.shuffle && st.index >= 0 && st.index < st.list.length - 1) send('playVideoAt', [st.index + 1]);
                    else if (step >= 3 && (listId || st.ownAll) && !pref.shuffle && ci() + 1 < vl().length) fullAt(ci() + 1); // Player neu mit der Playlist ab der nächsten Stelle
                    else nextSmart();
                }
                watchOver(endId, endIdx, step + 1);
            }, step ? 3000 : 3500);
        }
        // Großer Knopf mitten im Bild (auch im Vollbild): ein Klick und es geht weiter
        var playEl = null;
        function playBtn(fn) {
            if (!playEl) {
                playEl = document.createElement('button');
                playEl.type = 'button';
                playEl.className = 'watch__play';
                playEl.innerHTML = '<b></b><span></span>';
                $('b', playEl).textContent = '▶ ' + (lab('play') || '▶');
                $('span', playEl).textContent = lab('play-hint');
                frameEl.appendChild(playEl);
            }
            playEl.hidden = false;
            playEl.onclick = function () { log('Klick auf „Weiter abspielen“'); playEl.hidden = true; st.errs = 0; st.kick = 0; fn(); };
        }
        function playBtnOff() { if (playEl && !playEl.hidden) playEl.hidden = true; }
        var helloAt = 0;
        setInterval(function () {
            var t = Date.now();
            if (!st.heard) return;
            // Der Player meldet sich beim Abspielen nicht mehr: neu anmelden (höchstens alle 15 Sekunden)
            if (st.state === 1 && t - st.lastMsg > 6000 && t - helloAt > 15000) { helloAt = t; log('Player schweigt, neu anmelden'); hello(); }
            if (!st.played || st.stopped || guardT) return;
            // Ende ohne Meldung: Zeit ist um, aber kein „Ende“ gekommen
            // (erst nachfragen und noch ein paar Sekunden warten, damit ein kurz hängender Player keinen Titel überspringt)
            if (st.state === 1 && st.dur > 0 && now() > st.dur + 4 && t - st.lastMsg > 4000) {
                if (!st.suspect) { st.suspect = t; hello(); return; }
                if (t - st.suspect < 5000) return;
                st.suspect = 0;
                log('Zeit um ohne Ende-Meldung'); st.state = 0; st.stateAt = t; ended(); return;
            }
            st.suspect = 0;
            // Titel geladen, aber er startet nicht: zweimal anstoßen, dann den Knopf (nicht überspringen)
            if ((st.state === -1 || st.state === 5) && t - st.stateAt > 6000 && st.kick < 3) {
                st.stateAt = t;
                if (++st.kick <= 2) { log('Titel startet nicht, anstoßen'); send('playVideo'); }
                else { log('Titel startet nicht, Knopf zeigen'); playBtn(function () { send('playVideo'); }); }
            }
        }, 1000);

        /* ----- Kleiner Media Player: Tasten, Anzeige im Bild, Schlaftimer, Weiterschauen ----- */
        st.time = 0; st.at = Date.now(); st.dur = 0; st.vol = 100; st.muted = false; st.rate = 1; st.state = -1;
        var osd = null, osdT = 0;
        function now() { return st.state === 1 ? st.time + (Date.now() - st.at) / 1000 * (st.rate || 1) : st.time; }
        var clock = watchClock;
        function show(txt) {
            if (!osd) { osd = document.createElement('div'); osd.className = 'watch__osd'; osd.setAttribute('aria-live', 'polite'); frameEl.appendChild(osd); }
            osd.textContent = txt;
            osd.classList.add('is-on');
            clearTimeout(osdT);
            osdT = setTimeout(function () { osd.classList.remove('is-on'); }, 900);
        }
        function seek(to) {
            if (st.dur) to = Math.min(to, st.dur - 0.5);
            to = Math.max(0, to);
            send('seekTo', [to, true]);
            st.time = to; st.at = Date.now();
            return to;
        }
        function volume(v) {
            v = Math.max(0, Math.min(100, Math.round(v)));
            if (st.muted && v > 0) { send('unMute'); st.muted = false; }
            send('setVolume', [v]);
            st.vol = v;
            show((v === 0 ? '🔇 ' : v < 50 ? '🔉 ' : '🔊 ') + v + ' %');
        }
        var RATES = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 1.75, 2];
        function full() {
            var on = document.fullscreenElement || document.webkitFullscreenElement;
            if (on) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); return; }
            var box = $('[data-watch-stage]', wt) || frameEl, go = box.requestFullscreen || box.webkitRequestFullscreen;   // mit der Leiste
            if (!go) return;
            // Echter Pegel: erst das geteilte Bild abschalten, sonst bleibt Chrome im Vollbild innerhalb des Tabs
            if (viz && viz.noVideo()) setTimeout(function () { go.call(box); }, 350); else go.call(box);
        }
        // Eigenes Vollbild (YouTube-Knopf ist mit fs=0 aus, denn YouTube verlässt sein Vollbild am Ende jedes Titels).
        // Kann der Browser kein Vollbild für Elemente (iPhone), bekommt der Player seinen eigenen Knopf zurück.
        var fullBtn = $('[data-watch-full]', wt);
        if (!(document.fullscreenEnabled || document.webkitFullscreenEnabled)) {
            if (fullBtn) fullBtn.hidden = true;
            if (/[?&]fs=0/.test(f.src)) f.src = f.src.replace(/([?&])fs=0&?/, '$1').replace(/[?&]$/, '');
        } else if (fullBtn) fullBtn.addEventListener('click', full);
        // Titel der eigenen gemischten Liste liegen auf eigenen Seiten, dort blättern die Verweise neben der Liste
        function own(w) { var a = ownStep && st.list.length < 2 && $('[data-own-go="' + w + '"]', wt); if (a) a.click(); return !!a; }
        function jump(d) { var to = seek(now() + d); show((d > 0 ? '⏩ +' : '⏪ −') + Math.abs(d) + ' s · ' + clock(to) + (st.dur ? ' / ' + clock(st.dur) : '')); }
        watchBar({
            ready: function () { return st.heard; }, playing: function () { return st.state === 1 || st.state === 3; },
            now: now, dur: function () { return st.dur; }, seek: seek, jump: jump,
            toggle: function () { if (st.state === 1) send('pauseVideo'); else { st.stopped = false; playBtnOff(); send('playVideo'); } },
            vol: function () { return st.vol; }, muted: function () { return st.muted; }, setVol: volume,
            mute: function () { send(st.muted ? 'unMute' : 'mute'); st.muted = !st.muted; },
            rate: function () { return st.rate; }, setRate: function (r) { st.rate = r; send('setPlaybackRate', [r]); },
            hasList: function () { return ownStep || st.list.length > 1; },
            prev: function () { st.errs = 0; if (!own('prev')) prevSmart(); }, next: function () { st.errs = 0; if (!own('next')) nextSmart(); }
        });

        /* ----- Visualizer und „Bild aus“ -----
           Den Ton gibt der eingebettete Player nicht heraus (fremde Seite), darum ist die Bewegung nachempfunden: ein Takt aus der
           Video-ID (84 bis 143 Schläge pro Minute), dazu Bass, Snare und Hi-Hat, an der Abspielzeit, läuft also nur, solange der Titel spielt.
           „Bild aus“ deckt das Video ab und macht den Player klein, dann lädt YouTube nur ein kleines Bild (spart Daten, nur Ton geht nicht). */
        var viz = (function () {
            var vBtn = $('[data-watch-viz]', wt), bBtn = $('[data-watch-blind]', wt), sel = $('[data-watch-vizstyle]', wt), selWrap = $('[data-watch-vizwrap]', wt);
            if (!vBtn || !bBtn || !frameEl) return null;
            var VP = 'sm.watchviz', p = load(VP, { on: false, blind: false, style: 'bars' });
            if (sel && !$('option[value="' + p.style + '"]', sel)) p.style = 'bars';
            var cover = document.createElement('div'), cimg = document.createElement('img'), ctxt = document.createElement('span');
            cover.className = 'watch__cover'; cimg.alt = ''; cimg.referrerPolicy = 'no-referrer'; ctxt.className = 'watch__covertxt';
            cover.appendChild(cimg); cover.appendChild(ctxt);
            var cv = document.createElement('canvas'), cx = cv.getContext('2d');
            cv.className = 'watch__viz';
            frameEl.appendChild(cover); frameEl.appendChild(cv);
            // Klick auf die Abdeckung: Pause und weiter
            cover.addEventListener('click', function () { if (st.state === 1) { send('pauseVideo'); show('⏸'); } else { send('playVideo'); show('▶'); } });
            var N = 48, lv = new Float32Array(N), pk = new Float32Array(N), gain = 0, raf = 0, stars = [], rings = [], parts = [], beats = 0, fwSeen = 0, tunPh = 0, wf = null, lastBeat = -1, W = 0, H = 0, dpr = 1;
            function hash(s) { var h = 2166136261; for (var i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619); } return h >>> 0; }
            function coverFill() {
                var d = info[st.id] || {};
                ctxt.textContent = (d.title || ($('[data-watch-title]', wt) || {}).textContent || '') + (d.author ? ' · ' + d.author : '');
                if (d.thumb && cimg.getAttribute('src') !== d.thumb) cimg.src = d.thumb;
                cimg.hidden = !d.thumb;
            }
            function mark() {
                vBtn.setAttribute('aria-pressed', p.on ? 'true' : 'false');
                bBtn.setAttribute('aria-pressed', p.blind ? 'true' : 'false');
                if (selWrap) selWrap.hidden = !p.on;
                if (sel) sel.value = p.style;
                wt.classList.toggle('watch--blind', !!p.blind);
                wt.classList.toggle('watch--viz', !!p.on);
                if (p.blind) coverFill();
                if (p.on && !raf) raf = requestAnimationFrame(frame);
                if (!p.on) { cx.clearRect(0, 0, cv.width, cv.height); realStop(); }
                realMark();
            }
            // Nachempfundenes Spektrum: 0 (Bass) bis 1 (Höhen)
            /* Echter Pegel (Chrome, Edge am Rechner): der Browser teilt den Ton dieses Tabs, nachdem man zugestimmt hat. Er bleibt im Browser,
               nichts geht raus. Endet das Teilen oder geht der Visualizer aus, läuft es wieder nachempfunden. */
            var real = null, rBtn = $('[data-watch-vizreal]', wt), ua = navigator.userAgent;
            var canReal = !!(navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia && (window.AudioContext || window.webkitAudioContext))
                && /Chrome\//.test(ua) && !/Mobile|Android|CriOS|EdgiOS/.test(ua);
            function realMark() { if (rBtn) { rBtn.hidden = !canReal || !p.on; rBtn.setAttribute('aria-pressed', real ? 'true' : 'false'); } }
            function realStop(msg) {
                if (!real) return;
                var r = real; real = null;
                r.stream.getTracks().forEach(function (tr) { try { tr.stop(); } catch (e) {} });
                try { r.ctx.close(); } catch (e) {}
                realMark(); log('Echter Pegel aus');
                if (msg) show(msg);
            }
            function realStart() {
                if (real || !canReal) return;
                navigator.mediaDevices.getDisplayMedia({
                    video: { frameRate: 1 },
                    audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false, suppressLocalAudioPlayback: false },
                    preferCurrentTab: true, selfBrowserSurface: 'include', surfaceSwitching: 'exclude', systemAudio: 'include'
                }).then(function (ms) {
                    var at = ms.getAudioTracks();
                    if (!at.length) { ms.getTracks().forEach(function (tr) { tr.stop(); }); show(lab('realnoaudio') || '🔇'); log('Geteilt ohne Ton'); return; }
                    var ctx = new (window.AudioContext || window.webkitAudioContext)(), an = ctx.createAnalyser();
                    an.fftSize = 2048; an.smoothingTimeConstant = 0.55; an.minDecibels = -85; an.maxDecibels = -22;
                    ctx.createMediaStreamSource(new MediaStream(at)).connect(an);
                    if (ctx.state === 'suspended' && ctx.resume) ctx.resume();
                    real = { stream: ms, ctx: ctx, an: an, buf: new Uint8Array(an.frequencyBinCount), avg: 0.2, kick: 0, beatAt: 0 };
                    at.forEach(function (tr) { tr.addEventListener('ended', function () { realStop('🎚 ✕'); }); });
                    realMark(); show('🎚 ' + (lab('realon') || '✓')); log('Echter Pegel an, ' + ctx.sampleRate + ' Hz');
                    // Nur der Ton wird gebraucht: geteiltes Bild gleich stoppen. Sonst zeigt Chrome Vollbild nur im Tab und in kleiner Auflösung.
                    realNoVideo();
                    setTimeout(function () { if (real) log('Ton nach Bild-Stopp: ' + at.map(function (tr) { return tr.readyState; }).join(',')); }, 1500);
                }, function (e) { log('Ton teilen abgelehnt: ' + (e && e.name)); show('🎚 ✕'); });
            }
            // Chrome zeigt Vollbild nur im Tab, solange der Tab mit Bild geteilt wird: Bild abschalten, der Ton läuft weiter
            function realNoVideo() {
                if (!real) return false;
                var vt = real.stream.getVideoTracks().filter(function (tr) { return tr.readyState === 'live'; });
                vt.forEach(function (tr) { try { tr.stop(); } catch (e) {} });
                if (vt.length) log('Geteiltes Bild aus (für Vollbild), Ton läuft weiter');
                return vt.length > 0;
            }
            function tickReal(t) {
                var r = real, an = r.an, buf = r.buf, hz = r.ctx.sampleRate / an.fftSize;
                an.getByteFrequencyData(buf);
                gain += (1 - gain) * 0.1;
                for (var k = 0; k < N; k++) {
                    var lo = Math.floor(40 * Math.pow(400, k / N) / hz), hi = Math.max(lo + 1, Math.floor(40 * Math.pow(400, (k + 1) / N) / hz)), m = 0;
                    for (var j = lo; j < hi && j < buf.length; j++) m = Math.max(m, buf[j]);
                    var v = Math.max(0, (m / 255 - 0.08) / 0.92);
                    lv[k] = v > lv[k] ? v : lv[k] * 0.86 + v * 0.14;
                    pk[k] = Math.max(lv[k], pk[k] - 0.012);
                }
                var bass = (lv[0] + lv[1] + lv[2] + lv[3] + lv[4] + lv[5]) / 6, now2 = Date.now();
                r.avg = r.avg * 0.97 + bass * 0.03;
                if (bass > r.avg * 1.22 && bass > 0.25 && now2 - r.beatAt > 280) { r.beatAt = now2; r.kick = 1; beats++; if (rings.length > 30) rings.shift(); rings.push({ r: 0, a: 0.9, h: (t * 20 + now2 / 50) % 360 }); }
                r.kick *= 0.88;
                return { kick: r.kick, t: t, hue: (t * 12) % 360, bass: bass, all: lv.reduce(function (s, v) { return s + v; }, 0) / N };
            }
            function tick(t) {
                if (real) return tickReal(t);
                var bpm = 84 + hash(st.id || 'x') % 60, b = t * bpm / 60, ph = b - Math.floor(b), bi = Math.floor(b);
                var kick = Math.exp(-ph * 7), snare = bi % 2 ? Math.exp(-ph * 9) : 0, hat = Math.exp(-((ph + 0.5) % 1) * 12);
                var bar = Math.floor(bi / 16), seed = hash((st.id || 'x') + bar) % 1000 / 1000, drive = 0.75 + 0.25 * Math.sin(bar * 1.7 + seed * 6);
                gain += ((st.state === 1 ? 1 : 0) - gain) * 0.06;
                for (var k = 0; k < N; k++) {
                    var x = k / (N - 1);
                    var n = 0.5 + 0.5 * Math.sin(t * (1.3 + k * 0.23) + k * 1.7) * Math.sin(t * (0.6 + k * 0.13) + k * 2.9 + seed * 9);
                    var v = (1 - x * 0.6) * (0.22 + 0.32 * n) + kick * Math.pow(1 - x, 2.2) * 0.62 + snare * Math.exp(-Math.pow((x - 0.45) / 0.18, 2)) * 0.4 + hat * Math.pow(x, 1.6) * 0.38;
                    v = Math.min(1, v * drive * gain * 1.2);
                    lv[k] = v > lv[k] ? lv[k] + (v - lv[k]) * 0.6 : lv[k] * 0.9 + v * 0.1;
                    pk[k] = Math.max(lv[k], pk[k] - 0.012);
                }
                if (bi !== lastBeat && st.state === 1) { lastBeat = bi; beats++; if (rings.length > 30) rings.shift(); rings.push({ r: 0, a: 0.9, h: (t * 20 + bi * 37) % 360 }); }
                return { kick: kick * gain, t: t, hue: (t * 12) % 360, bass: (lv[0] + lv[1] + lv[2] + lv[3]) / 4, all: lv.reduce(function (s, v) { return s + v; }, 0) / N };
            }
            function col(x, hue, l) { return 'hsl(' + Math.round(hue + x * 200) % 360 + ' 90% ' + (l || 58) + '%)'; }
            var draw = {
                bars: function (s, mh) {
                    var bw = W / N;
                    for (var k = 0; k < N; k++) {
                        var x = k / (N - 1), h = lv[k] * mh;
                        cx.fillStyle = col(x, s.hue); cx.fillRect(k * bw + bw * 0.15, H - h, bw * 0.7, h);
                        cx.fillStyle = 'rgba(255,255,255,.85)'; cx.fillRect(k * bw + bw * 0.15, H - pk[k] * mh - 3 * dpr, bw * 0.7, 2 * dpr);
                    }
                },
                led: function (s, mh) {
                    var cols = 24, rows = 16, bw = W / cols, rh = mh / rows;
                    for (var c = 0; c < cols; c++) {
                        var v = (lv[c * 2] + lv[c * 2 + 1]) / 2, on = Math.round(v * rows);
                        for (var r = 0; r < rows; r++) {
                            var q = r / (rows - 1);
                            cx.fillStyle = r < on ? (q > 0.8 ? '#ff3b30' : q > 0.55 ? '#ffcc00' : '#34c759') : 'rgba(255,255,255,.07)';
                            cx.fillRect(c * bw + bw * 0.12, H - (r + 1) * rh + rh * 0.15, bw * 0.76, rh * 0.7);
                        }
                    }
                },
                mirror: function (s, mh) {
                    var bw = W / (N * 2), mid = H - mh / 2 - (H - mh) / 2;
                    for (var k = 0; k < N; k++) {
                        var x = k / (N - 1), h = lv[k] * mh / 2;
                        cx.fillStyle = col(x, s.hue);
                        cx.fillRect(W / 2 + k * bw, mid - h, bw * 0.75, h * 2);
                        cx.fillRect(W / 2 - (k + 1) * bw + bw * 0.25, mid - h, bw * 0.75, h * 2);
                    }
                },
                wave: function (s, mh) {
                    var mid = H - mh / 2;
                    for (var w = 0; w < 3; w++) {
                        cx.beginPath();
                        for (var i = 0; i <= 120; i++) {
                            var x = i / 120, k = Math.min(N - 1, Math.floor(x * N)), a = lv[k] * mh * 0.45;
                            var y = mid + Math.sin(x * (6 + w * 3) * Math.PI + s.t * (2 + w) * (w % 2 ? -1 : 1)) * a * (1 - w * 0.25);
                            if (i) cx.lineTo(x * W, y); else cx.moveTo(0, y);
                        }
                        cx.strokeStyle = col(w / 3, s.hue, 62); cx.lineWidth = (3 - w * 0.7) * dpr; cx.globalAlpha = 1 - w * 0.25; cx.stroke();
                    }
                    cx.globalAlpha = 1;
                },
                circle: function (s, mh) {
                    var cxp = W / 2, cyp = H - mh / 2, r0 = mh * (0.16 + s.kick * 0.04), len = mh * 0.3;
                    cx.beginPath(); cx.arc(cxp, cyp, r0 * 0.9, 0, Math.PI * 2); cx.fillStyle = col(0, s.hue, 30 + s.kick * 25); cx.fill();
                    cx.lineWidth = Math.max(2, W / 300) * dpr / 1.5; cx.lineCap = 'round';
                    for (var k = 0; k < N * 2; k++) {
                        var j = k < N ? k : N * 2 - 1 - k, a = k / (N * 2) * Math.PI * 2 - Math.PI / 2, l = r0 + 4 * dpr + lv[j] * len;
                        cx.strokeStyle = col(j / (N - 1), s.hue);
                        cx.beginPath(); cx.moveTo(cxp + Math.cos(a) * r0, cyp + Math.sin(a) * r0); cx.lineTo(cxp + Math.cos(a) * l, cyp + Math.sin(a) * l); cx.stroke();
                    }
                },
                rings: function (s, mh) {
                    var cxp = W / 2, cyp = H - mh / 2, max = Math.hypot(W, mh) / 2;
                    for (var i = rings.length - 1; i >= 0; i--) {
                        var g = rings[i]; g.r += max * 0.012 * (1 + s.all); g.a *= 0.975;
                        if (g.r > max || g.a < 0.03) { rings.splice(i, 1); continue; }
                        cx.beginPath(); cx.arc(cxp, cyp, g.r, 0, Math.PI * 2);
                        cx.strokeStyle = 'hsl(' + Math.round(g.h) + ' 90% 60% / ' + g.a.toFixed(3) + ')'; cx.lineWidth = (2 + 6 * g.a) * dpr; cx.stroke();
                    }
                    cx.beginPath(); cx.arc(cxp, cyp, mh * (0.06 + s.bass * 0.12), 0, Math.PI * 2); cx.fillStyle = col(0.3, s.hue, 55); cx.fill();
                },
                stars: function (s, mh) {
                    var cxp = W / 2, cyp = H - mh / 2, sp = 0.004 + s.all * 0.03 + s.kick * 0.02;
                    while (stars.length < 220) stars.push({ x: Math.random() * 2 - 1, y: Math.random() * 2 - 1, z: Math.random() });
                    for (var i = 0; i < stars.length; i++) {
                        var o = stars[i], z0 = o.z; o.z -= sp * gain + 0.0005;
                        if (o.z <= 0.02) { o.x = Math.random() * 2 - 1; o.y = Math.random() * 2 - 1; o.z = 1; continue; }
                        var sx = cxp + o.x / o.z * W * 0.3, sy = cyp + o.y / o.z * mh * 0.3, px = cxp + o.x / z0 * W * 0.3, py = cyp + o.y / z0 * mh * 0.3;
                        if (sx < 0 || sx > W || sy < H - mh || sy > H) { o.z = 1; continue; }
                        cx.strokeStyle = col(i / stars.length, s.hue, 70 + s.kick * 20); cx.lineWidth = (1 - o.z) * 3 * dpr;
                        cx.beginPath(); cx.moveTo(px, py); cx.lineTo(sx, sy); cx.stroke();
                    }
                },
                hills: function (s, mh) {
                    for (var L = 2; L >= 0; L--) {
                        var sc = 0.55 + L * 0.22, top = H - mh * sc, g = cx.createLinearGradient(0, top, 0, H);
                        g.addColorStop(0, col(L / 3, s.hue + L * 95, 62)); g.addColorStop(1, col(L / 3 + 0.3, s.hue + L * 95, 22));
                        cx.globalAlpha = 0.55 + (2 - L) * 0.2; cx.fillStyle = g; cx.beginPath(); cx.moveTo(0, H);
                        var px = 0, py = H - lv[(L * 7) % N] * mh * sc;
                        cx.lineTo(px, py);
                        for (var k = 1; k < N; k++) {
                            var x = k / (N - 1) * W, y = H - lv[(k + L * 7) % N] * mh * sc;
                            cx.quadraticCurveTo(px, py, (px + x) / 2, (py + y) / 2); px = x; py = y;
                        }
                        cx.lineTo(W, py); cx.lineTo(W, H); cx.closePath(); cx.fill();
                    }
                    cx.globalAlpha = 1;
                },
                tunnel: function (s, mh) {
                    var cxp = W / 2, cyp = H - mh / 2, R = Math.hypot(W, mh) * 0.6, M = 16;
                    tunPh += 0.003 + s.all * 0.012 + s.kick * 0.006;
                    cx.lineJoin = 'round';
                    for (var i = 0; i < M; i++) {
                        var z = (i / M + tunPh) % 1, r = R * z * z, rot = s.t * 0.4 + z * 2.5, v = lv[Math.floor(z * (N - 1))];
                        cx.beginPath();
                        for (var e = 0; e <= 6; e++) { var a = rot + e / 6 * Math.PI * 2; cx[e ? 'lineTo' : 'moveTo'](cxp + Math.cos(a) * r, cyp + Math.sin(a) * r * 0.8); }
                        cx.strokeStyle = col(z, s.hue, 50 + v * 25); cx.globalAlpha = Math.min(1, z * 1.6); cx.lineWidth = (1 + v * 10) * z * dpr; cx.stroke();
                    }
                    cx.globalAlpha = 1;
                },
                fall: function (s, mh) {
                    var h = Math.round(mh), st2 = Math.max(1, Math.round(2 * dpr));
                    if (!wf || wf.width !== W || wf.height !== h) { wf = document.createElement('canvas'); wf.width = W; wf.height = h; }
                    var wx = wf.getContext('2d'), bw = W / N;
                    wx.drawImage(wf, 0, -st2);
                    for (var k = 0; k < N; k++) {
                        var v = lv[k];
                        wx.fillStyle = 'hsl(' + Math.round(250 - v * 250) + ' 100% ' + Math.round(8 + v * 52) + '%)';
                        wx.fillRect(Math.floor(k * bw), h - st2, Math.ceil(bw), st2);
                    }
                    cx.globalAlpha = 0.92; cx.drawImage(wf, 0, H - h); cx.globalAlpha = 1;
                },
                bloom: function (s, mh) {
                    var cxp = W / 2, cyp = H - mh / 2, r0 = mh * 0.08, sc = mh * 0.62;
                    cx.globalCompositeOperation = 'lighter';
                    for (var L = 0; L < 3; L++) {
                        var rot = s.t * 0.25 * (L % 2 ? -1 : 1) + L * 0.5, f = 1 - L * 0.22;
                        cx.beginPath();
                        for (var i = 0; i <= 240; i++) {
                            var a = i / 240 * Math.PI * 2, u = (a * 6 / (Math.PI * 2)) % 1, u2 = u < 0.5 ? u * 2 : (1 - u) * 2;
                            var r = r0 + lv[Math.floor(u2 * (N * 0.7)) + L * 3] * sc * f * (0.6 + 0.4 * Math.sin(u * Math.PI));
                            cx[i ? 'lineTo' : 'moveTo'](cxp + Math.cos(a + rot) * r, cyp + Math.sin(a + rot) * r);
                        }
                        cx.closePath(); cx.fillStyle = col(L / 3, s.hue + L * 70, 45); cx.globalAlpha = 0.45; cx.fill();
                        cx.strokeStyle = col(L / 3, s.hue + L * 70, 70); cx.globalAlpha = 0.8; cx.lineWidth = 1.5 * dpr; cx.stroke();
                    }
                    cx.globalAlpha = 1; cx.globalCompositeOperation = 'source-over';
                },
                fireworks: function (s, mh) {
                    if (beats !== fwSeen) {
                        fwSeen = beats;
                        var bx = W * (0.15 + Math.random() * 0.7), by = H - mh * (0.45 + Math.random() * 0.4), hu = Math.random() * 360, n = 60 + Math.round(s.all * 80);
                        for (var i = 0; i < n && parts.length < 600; i++) { var a = Math.random() * Math.PI * 2, v = (1 + Math.random() * 3) * dpr * (0.6 + s.bass); parts.push({ x: bx, y: by, vx: Math.cos(a) * v, vy: Math.sin(a) * v, l: 1, h: hu + Math.random() * 40 }); }
                    }
                    cx.globalCompositeOperation = 'lighter'; cx.lineCap = 'round';
                    for (var j = parts.length - 1; j >= 0; j--) {
                        var o = parts[j], ox = o.x, oy = o.y;
                        o.vx *= 0.975; o.vy = o.vy * 0.975 + 0.04 * dpr; o.x += o.vx; o.y += o.vy; o.l -= 0.011;
                        if (o.l <= 0 || o.y > H) { parts.splice(j, 1); continue; }
                        cx.strokeStyle = 'hsl(' + Math.round(o.h) + ' 100% 66% / ' + Math.min(1, o.l * 1.3).toFixed(2) + ')'; cx.lineWidth = 2.6 * dpr;
                        cx.beginPath(); cx.moveTo(ox - o.vx * 2, oy - o.vy * 2); cx.lineTo(o.x, o.y); cx.stroke();
                    }
                    cx.globalCompositeOperation = 'source-over';
                },
                laser: function (s, mh) {
                    var ox = W / 2, oy = H, sw = Math.sin(s.t * 0.7) * 0.18;
                    cx.globalCompositeOperation = 'lighter'; cx.lineCap = 'round';
                    for (var k = 0; k < N; k++) {
                        var j = k % 2 ? N - 1 - (k >> 1) : k >> 1, a = Math.PI + (k + 0.5) / N * Math.PI + sw * Math.sin(k), len = mh * (0.2 + lv[j] * 0.95) * (W > mh ? 1.3 : 1);
                        cx.strokeStyle = col(j / (N - 1), s.hue, 55); cx.globalAlpha = 0.35 + lv[j] * 0.65; cx.lineWidth = (1 + lv[j] * 3) * dpr;
                        cx.beginPath(); cx.moveTo(ox, oy); cx.lineTo(ox + Math.cos(a) * len, oy + Math.sin(a) * len); cx.stroke();
                    }
                    cx.globalAlpha = 1; cx.beginPath(); cx.arc(ox, oy, mh * (0.04 + s.kick * 0.05), 0, Math.PI * 2); cx.fillStyle = col(0, s.hue, 75); cx.fill();
                    cx.globalCompositeOperation = 'source-over';
                }
            };
            function frame() {
                raf = 0;
                if (!p.on) return;
                raf = requestAnimationFrame(frame);
                dpr = Math.min(2, window.devicePixelRatio || 1);
                var w = Math.round(frameEl.clientWidth * dpr), h = Math.round(frameEl.clientHeight * dpr);
                if (cv.width !== w || cv.height !== h) { cv.width = w; cv.height = h; }
                W = w; H = h;
                var s = tick(now());
                cx.clearRect(0, 0, W, H);
                // Über einem sichtbaren Video nur die untere Hälfte, bei „Bild aus“ fast alles
                (draw[p.style] || draw.bars)(s, H * (p.blind ? 0.86 : 0.5));
            }
            function setOn(v) { p.on = v; save(VP, p); mark(); show(v ? '〰 ' + (sel ? sel.options[sel.selectedIndex].text : '') : '〰 ✕'); }
            function setBlind(v) { p.blind = v; save(VP, p); mark(); show(v ? '🎧' : '🖼'); log('Bild ' + (v ? 'aus' : 'an')); }
            vBtn.addEventListener('click', function () { setOn(!p.on); });
            bBtn.addEventListener('click', function () { setBlind(!p.blind); });
            if (sel) sel.addEventListener('change', function () { p.style = sel.value; stars = []; rings = []; parts = []; wf = null; save(VP, p); });
            if (rBtn) rBtn.addEventListener('click', function () { if (real) realStop('🎚 ✕'); else realStart(); });
            mark();
            return { noVideo: realNoVideo, toggle: function () { setOn(!p.on); }, blind: function () { setBlind(!p.blind); }, cover: function () { if (p.blind) coverFill(); } };
        })();
        var keysBox = $('[data-watch-keys]', wt);
        // Capture: vor den allgemeinen Tasten der Seite (? = Übersicht, Pfeile = Treffer)
        document.addEventListener('keydown', function (ev) {
            var t = ev.target, k = ev.key;
            if (ev.altKey || ev.metaKey || (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable))) return;
            var big = ev.ctrlKey ? 5 : ev.shiftKey ? 10 : 30;
            var done = true;
            if (ev.ctrlKey && k !== 'ArrowLeft' && k !== 'ArrowRight') return;
            if (k === 'ArrowRight' || k === 'ArrowLeft') {
                var d = k === 'ArrowRight' ? big : -big;
                var to = seek(now() + d);
                show((d > 0 ? '⏩ +' : '⏪ −') + big + ' s · ' + clock(to) + (st.dur ? ' / ' + clock(st.dur) : ''));
            }
            else if (k === 'ArrowUp' || k === 'ArrowDown') volume((st.muted ? 0 : st.vol) + (k === 'ArrowUp' ? 1 : -1) * (ev.shiftKey ? 5 : 10));
            else if (k === ' ' || k === 'k' || k === 'K') {
                if (st.state === 1) { send('pauseVideo'); show('⏸'); } else { send('playVideo'); show('▶'); }
            }
            else if (k === 'm' || k === 'M') { send(st.muted ? 'unMute' : 'mute'); st.muted = !st.muted; show(st.muted ? '🔇' : '🔊 ' + st.vol + ' %'); }
            else if (k === 'n' || k === 'N') { st.errs = 0; nextSmart(); show('⏭'); }
            else if (k === 'p' || k === 'P') { st.errs = 0; prevSmart(); show('⏮'); }
            else if (k === 'f' || k === 'F') full();
            else if (/^[0-9]$/.test(k) && st.dur) { var p = seek(st.dur * parseInt(k, 10) / 10); show(k + '0 % · ' + clock(p)); }
            else if (k === '>' || k === '<') {
                var r = RATES.indexOf(st.rate || 1);
                r = Math.max(0, Math.min(RATES.length - 1, (r < 0 ? 3 : r) + (k === '>' ? 1 : -1)));
                st.rate = RATES[r];
                send('setPlaybackRate', [st.rate]);
                show(String(st.rate).replace('.', ',') + '×');
            }
            else if ((k === 'v' || k === 'V') && viz) viz.toggle();
            else if ((k === 'b' || k === 'B') && viz) viz.blind();
            else if (k === '?' && keysBox) keysBox.open = !keysBox.open;
            else done = false;
            if (done) { ev.preventDefault(); ev.stopPropagation(); }
        }, true);

        // Schlaftimer: Minuten oder „Ende des Titels“
        var sleep = { t: 0, end: false }, sleepSel = $('[data-watch-sleep]', wt);
        function sleepNow() {
            st.stopped = true; st.hold = Date.now() + 6000;
            clearTimeout(guardT); guardT = 0;
            send('pauseVideo');
            show('🌙');
            sleep.end = false;
            clearTimeout(sleep.t);
            if (sleepSel) sleepSel.value = '';
        }
        if (sleepSel) sleepSel.addEventListener('change', function () {
            clearTimeout(sleep.t);
            sleep.end = sleepSel.value === 'end';
            sleep.id = st.id;
            var min = parseInt(sleepSel.value, 10);
            if (min > 0) sleep.t = setTimeout(sleepNow, min * 60000);
            show(sleepSel.value ? '🌙 ' + sleepSel.options[sleepSel.selectedIndex].text : '🌙 ✕');
        });

        // Weiterschauen: bei Videos über 10 Minuten die Stelle merken (nur im Browser) und beim nächsten Mal anbieten
        var POS = 'sm.watchtime', posT = 0, offerBtn = $('[data-watch-spot]', wt);
        function spotSave() {
            if (!st.id || st.dur < 600 || st.state !== 1 || Date.now() - posT < 5000) return;
            posT = Date.now();
            var all = load(POS, {}), t = now();
            if (t > 60 && t < st.dur - 60) all[st.id] = { s: Math.floor(t), t: Date.now() };
            else delete all[st.id];
            var keys = Object.keys(all).sort(function (a, b) { return all[b].t - all[a].t; });
            keys.slice(100).forEach(function (x) { delete all[x]; });
            save(POS, all);
        }
        function spotOffer() {
            if (!offerBtn) return;
            offerBtn.hidden = true;
            var p = load(POS, {})[st.id];
            if (!p || p.s < 60) return;
            offerBtn.textContent = '▶ ' + lab('spot').replace('%s', clock(p.s));
            offerBtn.hidden = false;
            offerBtn.onclick = function () { seek(p.s); send('playVideo'); offerBtn.hidden = true; };
            setTimeout(function () { offerBtn.hidden = true; }, 20000);
        }

        // Suche in der Playlist
        var findIn = $('[data-watch-find]', wt);
        function filter() {
            if (!findIn || !itemsEl) return;
            var q = findIn.value.trim().toLowerCase();
            $$('li', itemsEl).forEach(function (li) { li.hidden = q !== '' && li.textContent.toLowerCase().indexOf(q) < 0; });
        }
        if (findIn) {
            findIn.addEventListener('input', filter);
            findIn.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && findIn.value) { findIn.value = ''; filter(); ev.stopPropagation(); } });
            new MutationObserver(filter).observe(itemsEl, { childList: true });
        }
        if (itemsEl) itemsEl.addEventListener('click', function (ev) {
            var b = ev.target.closest('.witem');
            if (!b) return;
            var n = parseInt(b.getAttribute('data-i'), 10);
            st.errs = 0;
            if (st.heard && vl() === st.full) {
                if (n >= st.off && n < st.off + st.list.length) send('playVideoAt', [n - st.off]); else fullAt(n);
                return;
            }
            if (st.heard && st.list.length) { send('playVideoAt', [n]); return; }
            // Player antwortet (noch) nicht: das Video mit der Playlist neu laden
            var u = new URL(f.src);
            u.pathname = '/embed/' + b.getAttribute('data-id');
            u.searchParams.set('index', String(n));
            u.searchParams.delete('start');
            f.src = u.toString();
        });
        $$('[data-watch-cmd]', wt).forEach(function (b) {
            b.addEventListener('click', function () {
                var c = b.getAttribute('data-watch-cmd');
                st.errs = 0;
                if (c === 'nextVideo') nextSmart(); else if (c === 'previousVideo') prevSmart(); else send(c);
            });
        });
        $$('[data-watch-toggle]', wt).forEach(function (b) {
            b.addEventListener('click', function () {
                var k = b.getAttribute('data-watch-toggle');
                pref[k] = !pref[k];
                b.setAttribute('aria-pressed', pref[k] ? 'true' : 'false');
                send(k === 'shuffle' ? 'setShuffle' : 'setLoop', [pref[k]]);
                save(PREF, pref);
            });
        });
    })();

    /* ---------- Google-Umleitungen (nur DataForSEO): Treffer, die noch über ?a=go laufen, im Hintergrund auflösen ----------
       Google bremst pro Trefferseite. Darum einer nach dem anderen, von oben nach unten. Was noch nicht geht, kommt später
       noch einmal dran (nach 20, 45 und 90 Sekunden). Ist das Ziel da, bekommen alle Links und Knöpfe des Treffers die echte Adresse. */
    if (window.fetch && window.URL) (function () {
        var waits = [0, 20000, 45000, 90000], tries = {}, queue = [], busy = false, scanT = 0;
        // Wie PHP (http_build_query) kodiert, damit auch eingebettete Adressen (Lesemodus, QR-Code, Prüfen) gefunden werden
        function enc(s) { return encodeURIComponent(s).replace(/[!'()*~]/g, function (c) { return '%' + c.charCodeAt(0).toString(16).toUpperCase(); }).replace(/%20/g, '+'); }
        function scan() {
            $$('a[href*="a=go&"]').forEach(function (a) {
                var u;
                try { u = new URL(a.href); } catch (e) { return; }
                if (u.origin !== location.origin || u.searchParams.get('a') !== 'go' || !u.searchParams.get('u')) return;
                if (tries[u.href] !== undefined) return;
                tries[u.href] = 0;
                queue.push(u.href);
            });
            next();
        }
        function swap(abs, to) {
            var u = new URL(abs), rel = u.pathname + u.search;
            var plain = [abs, rel], coded = [enc(abs), enc(rel)];
            ['href', 'data-share', 'data-copy-text', 'data-qr', 'data-qr-src'].forEach(function (n) {
                $$('[' + n + ']').forEach(function (el) {
                    var v = el.getAttribute(n), w = v;
                    if (plain.indexOf(v) >= 0) w = to;
                    else coded.forEach(function (c) { if (w.indexOf(c) >= 0) w = w.split(c).join(enc(to)); });
                    if (w !== v) el.setAttribute(n, w);
                });
            });
        }
        function next() {
            if (busy || !queue.length) return;
            if (document.hidden) { document.addEventListener('visibilitychange', next, { once: true }); return; }
            var abs = queue.shift();
            busy = true;
            fetch(abs + '&j=1', { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : {}; })
                .catch(function () { return {}; })
                .then(function (d) {
                    if (d && typeof d.url === 'string' && /^https?:\/\//i.test(d.url)) swap(abs, d.url);
                    else if (++tries[abs] < waits.length) setTimeout(function () { queue.push(abs); next(); }, waits[tries[abs]]);
                    busy = false;
                    setTimeout(next, 300);
                });
        }
        scan();
        // Endlos-Scrollen bringt neue Treffer
        if (window.MutationObserver && $('[data-res]')) new MutationObserver(function () { clearTimeout(scanT); scanT = setTimeout(scan, 400); })
            .observe(body, { childList: true, subtree: true });
    })();

    /* ---------- Eigene Playlist: Titel löschen und verschieben ohne Neuladen (die Stelle auf der Seite bleibt) ---------- */
    document.addEventListener('submit', function (ev) {
        var f = ev.target, b = ev.submitter;
        if (ev.defaultPrevented || !f.classList || !f.classList.contains('pl__itemacts') || !b || !window.fetch) return;
        var act = b.value, li = f.closest('li'), ol = li && li.parentNode;
        if (!li || ['itemdel', 'itemup', 'itemdown'].indexOf(act) < 0) return;
        ev.preventDefault();
        var fd = new FormData(f);
        fd.set('do', act);
        // Sofort umbauen, bei Fehler die Seite neu laden (dann stimmt sie wieder)
        if (act === 'itemdel') { li.style.transition = 'opacity .2s'; li.style.opacity = '0'; setTimeout(function () { ol.removeChild(li); renum(); }, 200); }
        else if (act === 'itemup' && li.previousElementSibling) ol.insertBefore(li, li.previousElementSibling);
        else if (act === 'itemdown' && li.nextElementSibling) ol.insertBefore(li.nextElementSibling, li);
        if (act !== 'itemdel') renum();
        if (typeof loading === 'function') setTimeout(function () { loading(false); }, 0);
        fetch(f.action, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw 0; })
            .catch(function () { location.reload(); });
        function renum() {
            var all = $$('.pl__item', ol);
            all.forEach(function (x, i) {
                var n = $('.witem__n', x); if (n) n.textContent = String(i + 1);
                var a = $('a.pl__play', x);
                if (a) { var u = new URL(a.href, location.href); if (i) u.searchParams.set('i', String(i)); else u.searchParams.delete('i'); a.href = u.pathname + u.search; }
                var up = $('[value=itemup]', x), dn = $('[value=itemdown]', x);
                if (up) up.disabled = i === 0;
                if (dn) dn.disabled = i === all.length - 1;
            });
            var sm = $('.pl__title small');
            if (sm) sm.textContent = sm.textContent.replace(/\d+/, String(all.length));
        }
    });

    /* ---------- Player-Ansicht einer eigenen Playlist: ✕ ↑ ↓ an jedem Titel, ohne Neuladen und ohne die Wiedergabe zu stören ---------- */
    (function () {
        var ow = $('[data-watch][data-own-ids]'), of = ow && $('[data-own-form]', ow);
        var list = ow && ($('[data-own-items]', ow) || $('[data-watch-items]', ow));
        if (!of || !list || !window.fetch) return;
        var ids = (ow.getAttribute('data-own-ids') || '').split(','), step = ow.hasAttribute('data-own-step'), gone = {};
        var lab = { del: 'Aus der Playlist nehmen', up: 'Nach oben', down: 'Nach unten' };
        if (document.documentElement.lang === 'en') lab = { del: 'Remove from playlist', up: 'Move up', down: 'Move down' };
        function pid(li) {
            if (li.hasAttribute('data-pid')) return li.getAttribute('data-pid');
            var b = $('.witem', li), k = b ? parseInt(b.getAttribute('data-i'), 10) : -1;
            return k >= 0 && k < ids.length ? ids[k] : '';
        }
        function vis() { return $$('li', list).filter(function (li) { return !li.hidden; }); }
        function btn(txt, act, title) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'iconbtn'; b.textContent = txt; b.title = title; b.setAttribute('aria-label', title); b.setAttribute('data-own-act', act);
            return b;
        }
        function decorate() {
            $$('li', list).forEach(function (li) {
                var p = pid(li);
                if (!p) return;
                if (gone[p]) { li.hidden = true; return; }
                if (li.classList.contains('has-acts')) return;
                var box = document.createElement('span');
                box.className = 'witem__acts';
                box.appendChild(btn('↑', 'itemup', lab.up)); box.appendChild(btn('↓', 'itemdown', lab.down)); box.appendChild(btn('✕', 'itemdel', lab.del));
                li.appendChild(box);
                li.classList.add('has-acts');
            });
        }
        function renum() {
            var v = vis(), cur = -1;
            v.forEach(function (li, k) {
                var n = $('.witem__n', li); if (n) n.textContent = String(k + 1);
                if ($('.witem.is-current', li)) cur = k;
                if (step) { var a = $('a.witem', li); if (a) { var u = new URL(a.href, location.href); if (k) u.searchParams.set('i', String(k)); else u.searchParams.delete('i'); a.href = u.pathname + u.search; } }
            });
            if (step) ow.dispatchEvent(new CustomEvent('smownupd', { detail: { i: Math.max(0, cur), n: v.length } }));
            return cur;
        }
        function save(act, p) {
            var fd = new FormData(of);
            fd.set('do', act); fd.set('item', p);
            return fetch(of.action, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; });
        }
        list.addEventListener('click', function (ev) {
            var b = ev.target.closest('[data-own-act]');
            if (!b) return;
            ev.preventDefault(); ev.stopPropagation();
            var li = b.closest('li'), p = pid(li), act = b.getAttribute('data-own-act'), v = vis(), k = v.indexOf(li);
            if (!p || k < 0) return;
            if (act === 'itemdel') {
                var wasCur = !!$('.witem.is-current', li);
                gone[p] = true; li.hidden = true;
                var cur = renum();
                var done = save(act, p);
                if (wasCur) {
                    if (step) done.then(function () { var nx = Math.min(k, vis().length - 1); if (nx >= 0) location.href = ow.getAttribute('data-own-base') + (nx ? '&i=' + nx : ''); });
                    else { var nb = $('[data-watch-cmd="nextVideo"]', ow); if (nb) nb.click(); }
                }
                done.catch(function () { location.reload(); });
                return;
            }
            var other = act === 'itemup' ? v[k - 1] : v[k + 1];
            if (!other) return;
            if (act === 'itemup') list.insertBefore(li, other); else list.insertBefore(other, li);
            renum();
            save(act, p).catch(function () { location.reload(); });
        }, true);
        // Der Player baut die Liste neu (YouTube): wieder Knöpfe dran, Gelöschte bleiben weg, läuft ein gelöschter Titel: weiter
        new MutationObserver(function () {
            decorate();
            if (!step) { var c = $('.witem.is-current', list), li = c && c.closest('li'); if (li && li.hidden) { var nb = $('[data-watch-cmd="nextVideo"]', ow); if (nb) nb.click(); } }
        }).observe(list, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
        decorate();
    })();

    /* ---------- Hintergrundarbeit (Bang-Liste aktualisieren, Erreichbarkeit prüfen): kurz nach dem Laden, ohne auf die Antwort zu warten ---------- */
    var tick = body.getAttribute('data-tick');
    if (tick && window.fetch) setTimeout(function () { fetch(tick, { credentials: 'same-origin', keepalive: true }).catch(function () {}); }, 2500);
})();
