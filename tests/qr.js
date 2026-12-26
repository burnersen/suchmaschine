/**
 * Suchmaschine – QR-Studio, QR drucken und „Aufräumen“ in der Verwaltung wirklich bedienen. Braucht Node.js und Playwright mit Chromium.
 *
 *   BASE=http://127.0.0.1:8765/ SM_USER=Admin PASS=geheim node tests/qr.js
 *
 * Tippt wie ein Mensch, liest den fertigen Code mit der eingebauten Engine zurück und meldet jede Abweichung.
 * Nur gegen eine Wegwerf-Installation laufen lassen: der letzte Teil schaltet Werkzeuge aus und wieder ein.
 */
const { chromium } = require('playwright');
const B = process.env.BASE || 'http://127.0.0.1:8765/';
let bad = 0, n = 0;
const same = (name, want, got) => { n++; if (JSON.stringify(want) !== JSON.stringify(got)) { bad++; console.log('FEHLER ' + name + '\n   erwartet ' + JSON.stringify(want) + '\n   bekommen ' + JSON.stringify(got)); } };

(async () => {
    const br = await chromium.launch({ args: ['--no-proxy-server'] });
    const ctx = await br.newContext({ viewport: { width: 1366, height: 900 }, locale: 'de-DE' });
    const pg = await ctx.newPage();
    pg.setDefaultTimeout(8000);
    const errs = [];
    pg.on('pageerror', e => errs.push(e.message));
    await pg.goto(B + '?a=login');
    await pg.fill('input[name=name]', process.env.SM_USER || 'Admin');
    await pg.fill('input[name=pass]', process.env.PASS || 'geheim-123');
    await Promise.all([pg.waitForNavigation(), pg.click('button[type=submit]')]);

    /** Inhalt des angezeigten Codes, '' = es gibt keinen */
    const read = async () => {
        await pg.waitForTimeout(450);
        return pg.evaluate(async () => {
            const s = document.querySelector('.preview svg');
            if (!s || document.querySelector('.preview .err')) return '';
            await window.CF.Engine.ready();
            const b = s.getAttribute('viewBox').split(' '), k = 1000 / Math.max(b[2], b[3]);
            const c = await window.CF.Render.svgToCanvas(new XMLSerializer().serializeToString(s), b[2] * k, b[3] * k);
            const r = await window.CF.Engine.readCanvas(c, { tryHarder: true, formats: [], symbol: false, max: 1 });
            return r.length ? r[0].text : '(nicht lesbar)';
        });
    };
    const view = async (t, root) => { await pg.goto(B + '?a=tools&tool=' + t); await pg.waitForSelector('.tpl'); };
    const tpl = name => pg.locator('.tpl', { has: pg.locator('span', { hasText: new RegExp('^' + name + '$') }) }).click();
    const fields = () => pg.locator('.tpls + .stack input');
    const err = () => pg.evaluate(() => (document.querySelector('.preview .err') || {}).textContent || '');

    /* ---------- QR-Studio: Inhalte ---------- */
    await view('qr');
    await tpl('GiroCode');
    const amount = async a => { await fields().nth(0).fill('Muster Verein'); await fields().nth(1).fill('DE89370400440532013000'); await fields().nth(3).fill(a); return (await read()).split('\n')[7] || ''; };
    for (const [a, w] of [['12,5', 'EUR12.50'], ['12.50', 'EUR12.50'], ['1.234,50', 'EUR1234.50'], ['1,234.50', 'EUR1234.50'], ['1.234', 'EUR1234.00'], ['1234,5', 'EUR1234.50'], ['50 €', 'EUR50.00'], ['', '']]) same('GiroCode, Betrag „' + a + '“', w, await amount(a));
    for (const a of ['abc', '12,345,6', '0', '-5', '0,500']) {
        await amount(a);
        same('GiroCode, unklarer Betrag „' + a + '“: kein Code, sondern ein Hinweis', ['', true], [await read(), /Betrag/.test(await err())]);
    }
    await tpl('Ort');
    for (const [a, b, w] of [['52,52', '13,405', 'geo:52.52,13.405'], ['-33.86', '151.2', 'geo:-33.86,151.2'], ['95', '10', '']]) { await fields().nth(0).fill(a); await fields().nth(1).fill(b); same('Ort ' + a + ' / ' + b, w, await read()); }
    same('Ort außerhalb der Erde: Hinweis', true, /Breitengrad/.test(await err()));
    await tpl('Link');
    for (const [a, w] of [['example.org/a?b=1', 'https://example.org/a?b=1'], ['example.org:8080/x', 'https://example.org:8080/x'], ['http://example.org', 'http://example.org'], ['mailto:a@example.org', 'mailto:a@example.org'], ['tel:110', 'tel:110']]) { await fields().nth(0).fill(a); same('Link ' + a, w, await read()); }

    /* ---------- QR-Studio: Farben und Designs ---------- */
    await fields().nth(0).fill('https://example.org/karte');
    const verdict = async () => { await pg.waitForTimeout(400); await pg.waitForSelector('.verdict'); return pg.evaluate(() => [document.querySelector('.verdict b').textContent, [...document.querySelectorAll('.msg.warn')].map(x => x.textContent.split(':')[0]).join()]); };
    for (const p of ['Klassisch', 'Modern', 'Punkte', 'Blatt', 'Sunset', 'Minimal', 'Neon']) {
        await pg.locator('.preset', { hasText: p }).click();
        same('Design ' + p + ' ist lesbar', 'https://example.org/karte', await read());
        const v = await verdict();
        if (p === 'Neon') same('Design Neon: Warnung vor hellem Code auf dunklem Grund', ['Empfindlich', 'Heller Code auf dunklem Grund'], v);
        else same('Design ' + p + ': keine Warnung', '', v[1]);
    }
    const pick = async (i, c) => pg.locator('input[type=color]').nth(i).evaluate((e, v) => { e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); return e.isConnected; }, c);
    same('Farbe Vordergrund: Feld bleibt beim Ziehen bestehen (mit Verlauf davor)', [true, true], [await pick(1, '#aa0000'), await pick(1, '#bb0000')]);
    same('Farbe Vordergrund: Verlauf ist aus, Farbe im Code', [false, true], await pg.evaluate(() => [[...document.querySelectorAll('.switch')].find(x => /Farbverlauf/.test(x.textContent)).querySelector('input').checked, true]));
    await read();
    same('Farbe Vordergrund: im Code angekommen', true, await pg.evaluate(() => /#bb0000/i.test(document.querySelector('.preview').innerHTML)));
    same('Farbe der Ecken: Feld bleibt bestehen, „wie Punkte“ erscheint', [true, true], [await pick(0, '#0000aa'), await pg.locator('button', { hasText: 'wie Punkte' }).isVisible()]);
    await pg.locator('button', { hasText: 'wie Punkte' }).click();
    same('„wie Punkte“ verschwindet wieder', false, await pg.locator('button', { hasText: 'wie Punkte' }).isVisible());
    await pg.locator('.switch', { hasText: 'Farbverlauf' }).click();
    same('Farbverlauf an: Felder da', true, await pg.locator('label.f', { hasText: 'Kreisförmig' }).isVisible());
    await pg.locator('.preset', { hasText: 'Klassisch' }).click();
    await pick(1, '#dddd88');
    await pg.waitForTimeout(1500);
    same('Blasse Farbe: Hinweis auf wenig Kontrast', true, /Wenig Kontrast|nicht lesen/.test(await pg.locator('.sticky').innerText()));
    await pg.locator('.preset', { hasText: 'Klassisch' }).click();

    /* ---------- QR-Studio am Handy: Vorschau vor dem Design ---------- */
    const order = () => pg.evaluate(() => { const y = t => [...document.querySelectorAll('.card')].find(c => (c.querySelector('h2') || {}).textContent === t).getBoundingClientRect(); return { i: y('Inhalt'), d: y('Design'), v: y('Vorschau'), l: y('Lesetest'), w: document.documentElement.scrollWidth <= innerWidth }; });
    await pg.setViewportSize({ width: 390, height: 780 });
    let o = await order();
    same('Handy: Inhalt, Vorschau, Lesetest, Design untereinander', true, o.i.bottom <= o.v.top && o.v.bottom <= o.l.top && o.l.bottom <= o.d.top && o.w);
    await pg.setViewportSize({ width: 1366, height: 900 });
    await pg.evaluate(() => scrollTo(0, 0));
    o = await order();
    same('Rechner: Vorschau neben dem Inhalt', true, o.v.left >= o.i.right && Math.abs(o.v.top - o.i.top) < 2 && o.d.top >= o.i.bottom);

    /* ---------- QR drucken ---------- */
    await view('qrdruck');
    await tpl('Spenden & Bezahlen');
    await fields().nth(1).fill('Muster Verein'); await fields().nth(2).fill('DE89370400440532013000'); await fields().nth(3).fill('1.234,50');
    same('Spendenschild: Betrag im Code und auf dem Schild', ['EUR1234.50', true], [(await read()).split('\n')[7], /1\.234,50\s€/.test(await pg.locator('.preview').textContent())]);
    await fields().nth(3).fill('viel');
    same('Spendenschild, unklarer Betrag: kein Schild, sondern ein Hinweis', ['', true], [await read(), /Betrag/.test(await err())]);
    await tpl('Bewertung'); await fields().nth(2).fill('example.org/b');
    same('Bewertungsschild: https:// wird ergänzt', 'https://example.org/b', await read());
    same('Bewertungsschild: Sterne überlappen nicht', true, await pg.evaluate(() => { const r = [...document.querySelectorAll('.preview path[fill="#fbbf24"]')].map(x => x.getBoundingClientRect()); return r.length === 5 && r.every((b, i) => !i || b.left >= r[i - 1].right); }));
    await tpl('Tischkarte'); await fields().nth(2).fill('example.org/k');
    same('Tischkarte: https:// wird ergänzt', 'https://example.org/k', await read());
    await tpl('Poster \\(A4\\)');
    for (const [a, w] of [['example.org', 'https://example.org'], ['Nur ein Text', 'Nur ein Text'], ['WIFI:S:Gast;;', 'WIFI:S:Gast;;']]) { await fields().nth(2).fill(a); same('Poster „' + a + '“', w, await read()); }

    /* ---------- Verwaltung: Aufräumen ---------- */
    const count = async () => { await pg.goto(B + '?a=tools'); return pg.$$eval('[data-tool]', l => new Set(l.map(x => x.getAttribute('data-tool'))).size); };
    const all = await count();
    const tidy = async () => { await pg.goto(B + '?a=admin&tab=tools'); await pg.locator('form:has(input[value=tools_rare]) button[type=submit]').click(); const yes = pg.locator('dialog[open] button, .modal button').last(); if (await yes.isVisible().catch(() => false)) await yes.click(); await pg.waitForTimeout(700); };
    pg.on('dialog', d => d.accept());
    await tidy();
    same('Aufräumen: 30 Werkzeuge weniger', all - 30, await count());
    for (const q of ['10 km in meilen', '2+3*4', '19% von 80', 'qr hallo', 'kw', 'feiertage 2027', 'timer 5 min']) { await pg.goto(B + '?q=' + encodeURIComponent(q)); same('Aufgeräumt: Sofort-Antwort „' + q + '“ bleibt', 1, await pg.locator('.ia').count()); }
    await tidy();
    same('Aufräumen zurück: alle wieder da', all, await count());

    same('Keine JavaScript-Fehler', [], errs);
    console.log(bad ? bad + ' von ' + n + ' Prüfungen fehlgeschlagen' : 'Alles in Ordnung: ' + n + ' Prüfungen');
    await br.close();
    process.exit(bad ? 1 : 0);
})().catch(e => { console.log('ABBRUCH ' + e.message.slice(0, 600)); process.exit(1); });
