/* Suchmaschine – Werkzeug „Passwort-Generator“: der kleine Generator in der Sofort-Antwort (Suche nach „passwort“).
   Läuft nur im Browser (Web Crypto), der Server sieht kein Passwort. Die große App des Werkzeugs steht in passwort.js. */
(function () {
'use strict';
var SM = window.SM, $ = SM.$, $$ = SM.$$, rnd = SM.rnd;

var WORDS = SM.lang === 'de' ? 'apfel abend acker adler ampel anker arena asche atlas auge bach bahn balkon ball band bank bart bauer baum beere berg besen biene birne blatt blitz blume boden boot brett brief brille brot bruder brunnen buch burg busch butter dach dame dampf decke delfin dorf drache dusche ecke eiche eimer eisen elch engel ente erbse erde esel eule fabel fackel faden falke farbe feder fee feld felsen fenster ferne fest feuer figur filz fisch flagge flasche fluss flur flut fohlen forelle frosch frucht fuchs funke gabel gans garten gast geige geld gipfel glas glocke gold gras gurke hafen hagel hahn hammer hand harfe hase haus hecke heft held hemd herbst herd herz heu himmel hirsch hof honig horn hose hund hut igel insel jacke jagd juwel kaffee kahn kakao kamel kamm kanal kanne kapelle karte kater katze kegel keller kerze kessel kiefer kino kirsche kiste klee knopf koch koffer kohle komet korb kraut krone kuchen kugel kurve lager lampe land laterne laub leder leiter lerche licht linde loewe luft mantel marmor maus meer mehl melone milch mond moos motor muehle muschel nadel nagel nebel nest netz nudel ofen oliven onkel orgel paket palme panda papier park pfeil pferd pflaume pilot pinsel pirat planet platz pony post puppe quelle rabe rad rahmen rakete rasen regen reh reise rinde ring rose rubin ruder saal sack saft salz sand sattel schaf schal schatz schiff schild schloss schnee schrank schuh schwan see segel seife seil sonne spiegel spinne stadt stall stein stern stiefel strand strauss stuhl sturm tafel tal tanne tasse taube teich teller tiger tisch tomate topf traum treppe tulpe turm ufer uhr vase vogel wagen wald wal wand wasser welle wiese wind winter wolke wolle wurm zange zaun zebra zelt ziege zimmer zitrone zucker zug zwerg'.split(' ') : 'acorn anchor apple arrow autumn badge bakery balloon bamboo banjo barrel basket beacon beaver bench berry bicycle biscuit blanket blossom bonfire bottle breeze brick bridge brook bubble bucket buffalo butter cabin cactus camel candle canoe canyon carpet carrot castle cedar cello chalk cherry chimney cinnamon circus cliff clover coconut comet copper coral cotton cradle crayon cricket crystal cupboard dagger daisy desert dolphin donkey dragon drum eagle easel ember engine falcon feather fern ferry fiddle finch flame flute forest fossil fountain fox galaxy garden garlic gazelle geyser ginger glacier globe goose granite grape gravel guitar hammer harbor harvest hazel hedge helmet heron hill honey horizon hornet iceberg igloo island ivory jacket jaguar jelly jungle kayak kettle kitten koala ladder lagoon lantern lemon lettuce library lily lizard lobster locket magnet mango maple marble meadow melon meteor mirror mitten monkey moose mountain muffin mushroom napkin needle nest nickel noodle novel oak oasis ocean olive onion orange orchard otter owl paddle palace panda paper parrot peach pebble pencil pepper piano pickle pigeon pillow pine planet plum pocket pony poppy potato prism puddle pumpkin puzzle quarry quill rabbit raccoon radish rainbow raven reef ribbon river robin rocket saddle salmon satchel saucer scarf seashell shadow sheep shelter shovel silver sketch sled snail spider sponge spruce squirrel stable stamp statue stone storm stream sunset swallow table tablet teapot thimble thunder tiger timber toast tomato tower trail tulip tunnel turtle umbrella valley velvet violin volcano wagon walnut walrus wander whale wheat willow window winter wizard yarn zebra zipper'.split(' ');
$$('[data-pwgen]').forEach(function (g) {
    if (!window.crypto || !crypto.getRandomValues) return;
    var out = $('[data-pw-out]', g), info = $('[data-pw-info]', g), bar = $('[data-pw-bar]', g);
    var len = $('[data-pw-len]', g), lenOut = $('[data-pw-len-out]', g), words = $('[data-pw-words]', g), wordsOut = $('[data-pw-words-out]', g);
    var SETS = { lower: 'abcdefghijklmnopqrstuvwxyz', upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', digits: '0123456789', symbols: '!#$%&*+-=?@^_~.,:;()[]{}' };
    function mode() { var m = $('[data-pw-mode]:checked', g); return m ? m.value : 'pw'; }
    function gen() {
        var pw = '', bits = 0;
        $('[data-pw-opts-pw]', g).hidden = mode() !== 'pw';
        $('[data-pw-opts-phrase]', g).hidden = mode() === 'pw';
        if (mode() === 'pw') {
            var noAmb = $('[data-pw-noambig]', g).checked, pools = [];
            $$('[data-pw-set]', g).forEach(function (c) {
                if (!c.checked) return;
                var set = SETS[c.getAttribute('data-pw-set')];
                if (noAmb) set = set.replace(/[lI1O0o|]/g, '');
                pools.push(set);
            });
            if (!pools.length) { pools = [SETS.lower]; $('[data-pw-set="lower"]', g).checked = true; }
            var all = pools.join(''), n = parseInt(len.value, 10), chars = [];
            lenOut.textContent = n;
            // Aus jeder gewählten Gruppe mindestens ein Zeichen, dann mischen
            pools.forEach(function (p) { if (chars.length < n) chars.push(p[rnd(p.length)]); });
            while (chars.length < n) chars.push(all[rnd(all.length)]);
            for (var i = chars.length - 1; i > 0; i--) { var j = rnd(i + 1), t = chars[i]; chars[i] = chars[j]; chars[j] = t; }
            pw = chars.join('');
            bits = n * Math.log2(all.length);
        } else {
            var w = parseInt(words.value, 10), cap = $('[data-pw-cap]', g).checked, num = $('[data-pw-num]', g).checked, sep = $('[data-pw-sep]', g).value, parts = [];
            wordsOut.textContent = w;
            for (var k = 0; k < w; k++) { var word = WORDS[rnd(WORDS.length)]; parts.push(cap ? word.charAt(0).toUpperCase() + word.slice(1) : word); }
            if (num) parts.splice(rnd(parts.length + 1), 0, String(rnd(100)));
            pw = parts.join(sep);
            bits = w * Math.log2(WORDS.length) + (num ? Math.log2(100) + Math.log2(w + 1) : 0);
        }
        out.value = pw;
        var b = Math.round(bits);
        var lvl = b < 50 ? 'weak' : (b < 80 ? 'ok' : 'strong');
        info.textContent = '≈ ' + b + ' ' + info.getAttribute('data-l-bits') + ' · ' + info.getAttribute('data-l-' + lvl);
        bar.style.width = Math.min(100, b / 1.28) + '%';
        bar.className = 'is-' + lvl;
    }
    g.addEventListener('input', gen);
    g.addEventListener('change', gen);
    $('[data-pw-new]', g).addEventListener('click', gen);
    $('[data-pw-copy]', g).addEventListener('click', function (ev) { SM.copy(out.value, ev.currentTarget); });
    out.addEventListener('focus', function () { out.select(); });
    gen();
});
})();
