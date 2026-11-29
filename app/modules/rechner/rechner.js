/* Suchmaschine – Werkzeug „Rechner“ */
(function () {
'use strict';
const CF = window.CF;
const { el, fill, btn, T, input } = CF;
const { DE, fmt, two } = CF.Calc;

const FUNCS = {
    sqrt: Math.sqrt, wurzel: Math.sqrt, cbrt: Math.cbrt, abs: Math.abs, exp: Math.exp, ln: Math.log, log: Math.log10, lg: Math.log10, log2: Math.log2,
    round: Math.round, floor: Math.floor, ceil: Math.ceil, sign: Math.sign,
};
const TRIG = { sin: Math.sin, cos: Math.cos, tan: Math.tan, asin: Math.asin, acos: Math.acos, atan: Math.atan, sinh: Math.sinh, cosh: Math.cosh, tanh: Math.tanh };
function fact(n) { if (n < 0 || n !== Math.floor(n)) return gamma(n + 1); if (n > 170) return Infinity; let r = 1; for (let i = 2; i <= n; i++) r *= i; return r; }
function gamma(z) { if (z < .5) return Math.PI / (Math.sin(Math.PI * z) * gamma(1 - z)); z -= 1; const g = 7, c = [.99999999999980993, 676.5203681218851, -1259.1392167224028, 771.32342877765313, -176.61502916214059, 12.507343278686905, -.13857109526572012, 9.9843695780195716e-6, 1.5056327351493116e-7]; let x = c[0]; for (let i = 1; i < g + 2; i++) x += c[i] / (z + i); const t = z + g + .5; return Math.sqrt(2 * Math.PI) * Math.pow(t, z + .5) * Math.exp(-t) * x; }

function evaluate(src, env) {
    let s = String(src).replace(/×/g, '*').replace(/÷/g, '/').replace(/−/g, '-').replace(/π/g, 'pi').replace(/√/g, 'sqrt').trim();
    // „15% von 80“, „15 % of 80“
    s = s.replace(/([\d.,]+)\s*%\s*(von|of)\s*/gi, '($1/100)*');
    // Dezimalkomma: „3,5“ → 3.5 (Komma als Trenner nur in Funktionen mit mehreren Argumenten gibt es hier nicht)
    s = s.replace(/(\d)\.(?=\d{3}(\D|$))/g, DE ? '$1' : '$1.').replace(/(\d),(\d)/g, '$1.$2');
    let i = 0;
    const peek = () => s[i];
    const ws = () => { while (s[i] === ' ') i++; };
    const err = m => { const e = new Error(m); throw e; };
    function primary() {
        ws();
        const c = peek();
        if (c === '(') { i++; const v = expr(); ws(); if (s[i] !== ')') err(T('Klammer fehlt')); i++; return { v }; }
        if (c === '-') { i++; const p = power(); return { v: -p.v }; }
        if (c === '+') { i++; return power(); }
        const m = /^(\d*\.?\d+(?:e[+-]?\d+)?)/i.exec(s.slice(i));
        if (m) { i += m[1].length; return { v: parseFloat(m[1]) }; }
        const w = /^([a-zäöü_][a-zäöü0-9_]*)/i.exec(s.slice(i));
        if (w) {
            const name = w[1].toLowerCase();
            i += w[1].length;
            if (name === 'pi') return { v: Math.PI };
            if (name === 'e') return { v: Math.E };
            if (name === 'tau') return { v: 2 * Math.PI };
            if (name === 'ans') return { v: env.ans || 0 };
            if (env.vars && env.vars[name] !== undefined) return { v: env.vars[name] };
            const f = FUNCS[name] || TRIG[name];
            if (!f) err(T('Unbekannt: %s', name));
            ws();
            const arg = s[i] === '(' ? primary().v : power().v;
            if (TRIG[name]) {
                if (/^a/.test(name) && !/h$/.test(name)) return { v: env.deg ? f(arg) * 180 / Math.PI : f(arg) };
                return { v: f(env.deg && !/h$/.test(name) ? arg * Math.PI / 180 : arg) };
            }
            return { v: f(arg) };
        }
        err(c ? T('Unerwartetes Zeichen: %s', c) : T('Rechnung unvollständig'));
    }
    function postfix() {
        let p = primary();
        for (;;) {
            ws();
            if (s[i] === '!') { i++; p = { v: fact(p.v) }; continue; }
            if (s[i] === '%') { i++; p = { v: p.v / 100, pct: true }; continue; }
            return p;
        }
    }
    function power() {
        const b = postfix();
        ws();
        if (s[i] === '^' || (s[i] === '*' && s[i + 1] === '*')) { i += s[i] === '^' ? 1 : 2; const e = power(); return { v: Math.pow(b.v, e.v) }; }
        return b;
    }
    function term() {
        let a = power();
        for (;;) {
            ws();
            const c = s[i];
            if (c === '*' || c === '/' || c === ':') { i++; const b = power(); a = { v: c === '*' ? a.v * b.v : a.v / b.v }; continue; }
            if (c && /[a-z(]/i.test(c) && c !== 'm') { const b = power(); a = { v: a.v * b.v }; continue; }   // 2pi, 3(4+5)
            if (s.slice(i, i + 3) === 'mod') { i += 3; const b = power(); a = { v: ((a.v % b.v) + b.v) % b.v }; continue; }
            return a;
        }
    }
    function expr() {
        let a = term();
        for (;;) {
            ws();
            const c = s[i];
            if (c !== '+' && c !== '-') return a.v;
            i++;
            const b = term();
            // „200 + 19%“: Prozent vom linken Wert
            const bv = b.pct ? a.v * b.v : b.v;
            a = { v: c === '+' ? a.v + bv : a.v - bv };
        }
    }
    if (!s) return NaN;
    const v = expr();
    ws();
    if (i < s.length) err(T('Unerwartetes Zeichen: %s', s[i]));
    return v;
}
CF.calc = evaluate;

CF.views.rechner = {
    mount(root, params) {
        const env = { ans: CF.ls.get('calc.ans', 0), deg: CF.ls.get('calc.deg', true) };
        let hist = CF.ls.get('calc.hist', []);
        const inp = input({ class: 'in big mono calc-in', value: params.x || '', placeholder: '(12,5 + 7) * 3', autocomplete: 'off', spellcheck: 'false', inputmode: 'decimal' });
        const res = el('div', { class: 'calc-res' });
        const histBox = el('div', { class: 'stack' });
        function live() {
            const v = inp.value.trim();
            if (!v) { fill(res, el('span', { class: 'faint', text: '0' })); return null; }
            try { const r = evaluate(v, env); fill(res, el('span', { text: '= ' + fmt(r) })); return r; } catch (e) { fill(res, el('span', { class: 'faint small', text: e.message })); return null; }
        }
        function commit() {
            const r = live();
            if (r === null || !isFinite(r)) return;
            env.ans = r;
            CF.ls.set('calc.ans', r);
            hist = [{ e: inp.value.trim(), r }].concat(hist.filter(h => h.e !== inp.value.trim())).slice(0, 30);
            CF.ls.set('calc.hist', hist);
            renderHist();
            inp.value = String(fmt(r)).replace(/\s/g, '');
            CF.focus(inp, true);
        }
        function renderHist() {
            fill(histBox, hist.length ? [hist.map(h => el('button', { type: 'button', class: 'calc-h', onclick: () => { inp.value = h.e; live(); CF.focus(inp); } }, el('span', { class: 'mono', text: h.e }), el('b', { class: 'mono', text: '= ' + fmt(h.r) }))),
                btn(T('Verlauf löschen'), 'btn-ghost btn-sm', () => { hist = []; CF.ls.set('calc.hist', []); renderHist(); }, 'trash')] : el('p', { class: 'small muted', text: T('Noch nichts gerechnet. Enter speichert eine Rechnung im Verlauf.') }));
        }
        const put = k => {
            const st = inp.selectionStart == null ? inp.value.length : inp.selectionStart, en = inp.selectionEnd == null ? st : inp.selectionEnd;
            if (k === 'C') inp.value = '';
            else if (k === '⌫') { inp.value = inp.value.slice(0, Math.max(0, st - 1)) + inp.value.slice(en); }
            else if (k === '=') { commit(); return; }
            else { inp.value = inp.value.slice(0, st) + k + inp.value.slice(en); const p = st + k.length; setTimeout(() => inp.setSelectionRange(p, p), 0); }
            live();
            CF.focus(inp);   // am Handy keine Tastatur, nur weil eine Taste des Rechners gedrückt wurde
        };
        const key = (k, cls, label) => el('button', { type: 'button', class: 'calc-k ' + (cls || ''), onclick: () => put(k), text: label || k });
        const sci = [['sin(', 'sin'], ['cos(', 'cos'], ['tan(', 'tan'], ['ln(', 'ln'], ['log(', 'log'], ['sqrt(', '√'], ['^', 'xʸ'], ['^2', 'x²'], ['!', 'n!'], ['pi', 'π'], ['e', 'e'], ['ans', 'Ans'], ['asin(', 'sin⁻¹'], ['acos(', 'cos⁻¹'], ['atan(', 'tan⁻¹']];
        const pad = el('div', { class: 'calc-pad' },
            ['7', '8', '9', '/', '(', '4', '5', '6', '*', ')', '1', '2', '3', '-', '%', '0', DE ? ',' : '.', '⌫', '+', 'C'].map(k => key(k, /[\/*\-+%()]/.test(k) ? 'op' : k === 'C' || k === '⌫' ? 'clr' : '', { '/': '÷', '*': '×', '-': '−' }[k])),
            key('=', 'eq'));
        const sciPad = el('div', { class: 'calc-pad calc-pad--sci' }, sci.map(([k, l]) => key(k, 'fn', l)));
        const degSeg = CF.seg([['deg', T('Grad')], ['rad', 'Rad']], env.deg ? 'deg' : 'rad', v => { env.deg = v === 'deg'; CF.ls.set('calc.deg', env.deg); live(); });
        inp.addEventListener('input', live);
        inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); commit(); } else if (e.key === 'Escape') { inp.value = ''; live(); } });
        fill(root, two(
            [el('div', { class: 'calc-screen' }, inp, res), el('div', { class: 'row between' }, degSeg, el('span', { class: 'tiny faint', text: T('Enter = ausrechnen und merken') })), pad, el('details', { class: 'adv', open: CF.ls.get('calc.sci', false) ? true : null, ontoggle: e => CF.ls.set('calc.sci', e.target.open) }, el('summary', {}, T('Wissenschaftlich')), sciPad)],
            [CF.card(T('Verlauf'), 'history', histBox), CF.card(T('Beispiele'), 'sparkles', el('div', { class: 'chips' }, ['200 + 19%', DE ? '15% von 80' : '15% of 80', '2^10', 'sqrt(2)', '5!', 'sin(30)', '(1+0,05)^10', '17 mod 5'].map(x => el('button', { type: 'button', class: 'chip mono', text: x, onclick: () => { inp.value = x; live(); } }))))]));
        renderHist();
        live();
        setTimeout(() => CF.focus(inp), 30);
    },
};
})();
