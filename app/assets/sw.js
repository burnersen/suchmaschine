/* Suchmaschine – Service Worker der App (Handy, Startbildschirm). Bewusst klein gehalten:
   1. Ohne Netz kommt die eigene Seite „Keine Verbindung“ statt der Fehlerseite des Browsers.
   2. Aussehen, Skripte, Schriften und Symbole (Adressen mit Versionsnummer, die sich nie ändern) liegen auf dem Gerät,
      die App startet dadurch schneller.
   3. Installierte App: Werkzeuge, die ganz im Browser laufen ('offline' => true im Manifest), liegen samt ihren Dateien
      auf dem Gerät und gehen auch ohne Internet. Abgelegt wird eine eigene Fassung der Seiten ohne Persönliches (?off=1).
   Suchen, Treffer, Einstellungen und alles Persönliche gehen immer direkt zum Server und werden hier nie gespeichert.
   __SM_…__ ersetzt der Server beim Ausliefern (app/lib/serve.php). */
'use strict';

var CACHE = 'sm-__SM_VERSION__';
var OFFLINE = '__SM_OFFLINE__';
var FIRST = __SM_FIRST__;
var OFFCACHE = 'sm-off-__SM_VERSION__';   // Offline-Paket der Werkzeuge
var OFFMETA = 'sm-off-meta';              // Merkzettel im Offline-Paket: Kennung und Inhalt

self.addEventListener('install', function (ev) {
    ev.waitUntil(caches.open(CACHE).then(function (c) {
        // Die Offline-Seite ist Pflicht, der Rest darf einzeln fehlschlagen
        return c.add(new Request(OFFLINE, { credentials: 'omit', cache: 'reload' })).then(function () {
            return Promise.all(FIRST.map(function (u) { return c.add(u).catch(function () {}); }));
        });
    }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (ev) {
    ev.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.map(function (k) { return k !== CACHE && k !== OFFCACHE && k.indexOf('sm-') === 0 ? caches.delete(k) : null; }));
    }).then(function () { return self.clients.claim(); }));
});

/* Dateien, die sich unter ihrer Adresse nie ändern: ?a=asset|font|look|logo|appicon mit Versionsangabe (v=…) */
function isStatic(url) {
    var a = url.searchParams.get('a');
    return ['asset', 'font', 'look', 'logo', 'appicon'].indexOf(a) >= 0 && url.searchParams.has('v');
}

self.addEventListener('fetch', function (ev) {
    var req = ev.request;
    if (req.method !== 'GET') return;
    var url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (req.mode === 'navigate') {
        // Seiten immer frisch vom Server. Ohne Netz: das Werkzeug aus dem Offline-Paket, sonst die Seite „Keine Verbindung“
        ev.respondWith(fetch(req).catch(function () {
            return offPage(url).then(function (r) {
                return r || caches.match(OFFLINE).then(function (o) { return o || Response.error(); });
            });
        }));
        return;
    }
    // Druckformat der QR-Werkzeuge: frisch vom Server, ohne Netz das zuletzt benutzte
    if (url.searchParams.get('a') === 'printcss') {
        ev.respondWith(fetch(req).then(function (res) {
            if (res.ok) { var copy = res.clone(); caches.open(CACHE).then(function (c) { c.put(req, copy); }); }
            return res;
        }).catch(function () {
            return caches.match(req).then(function (r) { return r || Response.error(); });
        }));
        return;
    }
    if (isStatic(url)) {
        ev.respondWith(caches.match(req).then(function (hit) {
            if (hit) return hit;
            return fetch(req).then(function (res) {
                if (res.ok && /immutable/.test(res.headers.get('Cache-Control') || '')) {
                    var copy = res.clone();
                    caches.open(CACHE).then(function (c) { c.put(req, copy); });
                }
                return res;
            });
        }));
        return;
    }
    // Das Logo im Stylesheet hat keine Versionsangabe: frisch vom Server, ohne Netz aus dem Vorrat
    if (url.searchParams.get('a') === 'asset') {
        ev.respondWith(fetch(req).catch(function () {
            return caches.match(req).then(function (r) { return r || Response.error(); });
        }));
    }
});

/* ---------- Offline-Paket der Werkzeuge ----------
   Jede Seite meldet die Kennung des Pakets (data-offkey, app.js). Weicht sie vom Abgelegten ab oder fehlt etwas, holt der
   Service Worker die Liste (?a=tools&offpack=1) und gleicht ab. Neu angelegt wird das Paket nur in der installierten App
   (install), danach hält jede Seite es aktuell: Abmelden oder ein ausgeschaltetes Werkzeug nimmt Seiten wieder weg. */

/** Schlüssel einer abgelegten Seite: '' = Übersicht, sonst die id des Werkzeugs */
function offKey(t) { return new URL('?sm-off=' + encodeURIComponent(t || '_'), self.registration.scope).href; }

function offPage(url) {
    if (url.searchParams.get('a') !== 'tools') return Promise.resolve(null);
    var t = url.searchParams.get('tool') || '';
    return caches.open(OFFCACHE).then(function (c) { return c.match(offKey(t)); }).then(function (r) { return r || null; });
}

var syncing = null;
self.addEventListener('message', function (ev) {
    var d = ev.data || {};
    if (d.type !== 'offsync' || typeof d.key !== 'string') return;
    if (!syncing) syncing = offSync(d).catch(function () {}).then(function (n) { syncing = null; return n; });
    ev.waitUntil(syncing.then(function (n) {
        if (n && ev.source) ev.source.postMessage({ type: 'offready', count: n });
    }));
});

function offSync(d) {
    if (d.key === 'none') return caches.delete(OFFCACHE).then(function () { return 0; });
    var c;
    return caches.open(OFFCACHE).then(function (cache) {
        c = cache;
        return c.match(offMetaKey()).then(function (r) { return r ? r.json() : null; });
    }).then(function (meta) {
        if (!meta && !d.install) return 0;
        if (meta && meta.key === d.key) {
            // Gleiche Kennung: nur prüfen, ob der Browser nichts weggeräumt hat
            return c.keys().then(function (reqs) {
                var have = {};
                reqs.forEach(function (r) { have[r.url] = 1; });
                return meta.keys.every(function (k) { return have[k]; }) ? 0 : offFill(c, d.url);
            });
        }
        return offFill(c, d.url);
    });
}

function offFill(c, packUrl) {
    var opts = { credentials: 'same-origin', redirect: 'error', cache: 'no-store' };
    return fetch(new URL(packUrl, self.registration.scope).href, opts).then(function (res) {
        if (!res.ok) throw new Error('pack');
        return res.json();
    }).then(function (pack) {
        if (pack.key === 'none' || !pack.pages || !pack.pages.length) return caches.delete(OFFCACHE).then(function () { return 0; });
        var want = [];
        // Dateien: haben Versionsangabe und ändern sich nie, was schon da ist, bleibt
        var jobs = pack.files.map(function (u) {
            var abs = new URL(u, self.registration.scope).href;
            want.push(abs);
            return function () {
                return c.match(abs).then(function (hit) {
                    if (hit) return;
                    return caches.match(abs).then(function (old) {
                        if (old) return c.put(abs, old);
                        return fetch(abs, { credentials: 'same-origin' }).then(function (r) { if (r.ok) return c.put(abs, r); });
                    });
                }).catch(function () {});
            };
        });
        // Seiten: immer frisch, abgelegt unter einem eigenen Schlüssel
        pack.pages.forEach(function (p) {
            var k = offKey(p.t);
            want.push(k);
            jobs.push(function () {
                return fetch(new URL(p.u, self.registration.scope).href, opts).then(function (r) {
                    if (r.ok) return c.put(k, r);
                }).catch(function () {});
            });
        });
        return offRun(jobs, 4).then(function () {
            return c.keys();
        }).then(function (reqs) {
            // Was nicht mehr zum Paket gehört, kommt weg (abgemeldet, Werkzeug ausgeschaltet)
            return Promise.all(reqs.map(function (r) { return want.indexOf(r.url) < 0 && r.url !== offMetaKey() ? c.delete(r) : null; }));
        }).then(function () {
            return c.keys();
        }).then(function (reqs) {
            var have = {};
            reqs.forEach(function (r) { have[r.url] = 1; });
            var keys = want.filter(function (k) { return have[k]; });
            return c.put(offMetaKey(), new Response(JSON.stringify({ key: pack.key, keys: keys }), { headers: { 'Content-Type': 'application/json' } }))
                .then(function () { return pack.pages.length - 1; });
        });
    });
}

/** Schlüssel des Merkzettels */
function offMetaKey() { return new URL('?' + OFFMETA, self.registration.scope).href; }

/** Aufgaben nacheinander abarbeiten, höchstens n gleichzeitig (schont Handy und Server) */
function offRun(jobs, n) {
    var i = 0;
    function next() { return i < jobs.length ? jobs[i++]().then(next) : Promise.resolve(); }
    var workers = [];
    for (var k = 0; k < n; k++) workers.push(next());
    return Promise.all(workers);
}
