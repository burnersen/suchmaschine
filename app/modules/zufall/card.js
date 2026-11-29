/* Suchmaschine – Werkzeug „Würfel, Münze, Lotto“: Knöpfe „Nochmal werfen“, „Nochmal würfeln“, „Neue Zahl“ in der Sofort-Antwort. Zufall aus dem Browser (Web Crypto) */
(function () {
'use strict';
var SM = window.SM, $ = SM.$, $$ = SM.$$, rnd = SM.rnd;

$$('[data-reroll]').forEach(function (b) {
    b.addEventListener('click', function () {
        var box = b.closest('.ia');
        var kind = b.getAttribute('data-reroll');
        if (kind === 'coin') { var c = $('[data-coin]', box); c.textContent = rnd(2) ? c.getAttribute('data-heads') : c.getAttribute('data-tails'); c.classList.remove('is-anim'); void c.offsetWidth; c.classList.add('is-anim'); }
        if (kind === 'random') { var r = $('[data-random]', box), mi = parseInt(r.getAttribute('data-min'), 10), ma = parseInt(r.getAttribute('data-max'), 10); r.textContent = mi + rnd(ma - mi + 1); }
        if (kind === 'dice') {
            var d = $('[data-dice]', box), n = parseInt(d.getAttribute('data-n'), 10), f = parseInt(d.getAttribute('data-faces'), 10), sum = 0;
            d.innerHTML = '';
            for (var i = 0; i < n; i++) { var v = 1 + rnd(f); sum += v; var s = document.createElement('span'); s.className = 'die is-anim'; s.textContent = v; d.appendChild(s); }
            var sm = $('[data-dice-sum]', box); if (sm) sm.textContent = sum;
        }
    });
});
})();
