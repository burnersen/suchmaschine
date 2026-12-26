<?php
/* Suchmaschine – Suchdienst Perplexity Search API (https://docs.perplexity.ai): Webtreffer aus Perplexitys eigenem Index, ohne KI-Text.
   Zwei Stufen: schnell (search_type fast, 0,1 Cent) und gründlich (web, 0,5 Cent). Abgerechnet wird pro erfolgreicher Suche vom Guthaben.
   Nur Web: Die Bildersuche liefert höchstens 10 Bilder zum fünffachen Preis, News gibt es nicht. Die anderen Reiter
   übernimmt ein zweiter freigeschalteter Dienst (smProvForKind() in app/lib/providers.php).
   Aufbau eines Suchdienstes: siehe app/providers/README.md */
defined('SM_VERSION') || exit;

const SM_PPLX_API = 'https://api.perplexity.ai/';
const SM_PPLX_PRICE = ['fast' => 0.001, 'deep' => 0.005];   // Dollar pro Suche

/** Beschreibung des Dienstes (Felder: siehe app/providers/README.md) */
function smProvider_perplexity(): array
{
    return [
        'name' => 'Perplexity Search', 'badge' => 'Perplexity', 'limit' => 2000, 'cost' => 1, 'unit' => t('Suchen'),
        'kinds' => ['web'],
        'site' => 'https://console.perplexity.ai', 'key_hint' => 'pplx-…',
        'key_help' => t('Im Dashboard von Perplexity unter „API Keys“ einen Key erzeugen (beginnt mit pplx-) und hier einfügen. Er wird vor dem Speichern mit einer Suche geprüft (0,1 Cent).'),
        'request' => 'smPplxRequest', 'normalize' => 'smPplxNormalize',
        'timeout' => 6,
        'engines' => ['fast' => 'Perplexity', 'deep' => t('Perplexity (gründlich)')],
        'engines_help' => t('Schnell kostet 0,1 Cent pro Suche, gründlich 0,5 Cent.'),
        'admin' => 'smPplxAdmin', 'admin_save' => 'smPplxAdminSave',
        'plans' => [
            'perplexity' => ['plan' => 'Search API', 'name' => t('Suche'), 'price' => SM_PPLX_PRICE['fast'], 'limit' => 2000, 'credit' => 0.0, 'real' => true,
                             'balance' => 'smPplxBalance', 'balance_own' => true,
                             'desc' => t('Webtreffer aus Perplexitys eigenem Index, bis zu 20 auf einmal. Schnell kostet 0,1 Cent pro Suche, gründlich 0,5 Cent, bezahlt wird vom Guthaben bei Perplexity. Bilder, News und Videos holt ein anderer freigeschalteter Dienst, zum Beispiel Brave.')],
        ],
    ];
}

/** Verwaltung → Suchdienste → Perplexity: Standard für alle Konten */
function smPplxAdmin(array $me): void
{
    $cur = smProvEngineFor(null, 'perplexity');
    ?>
        <section class="panel">
            <h2><?= h(t('Suche bei Perplexity')) ?></h2>
            <fieldset class="field"><legend><?= h(t('Standard für „Alle“')) ?></legend>
                <div class="seg">
<?php foreach (['fast' => t('Schnell'), 'deep' => t('Gründlich')] as $k => $v): ?>
                    <label><input type="radio" name="pplx_engine" value="<?= h($k) ?>"<?= $k === $cur ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
                <small class="muted"><?= h(t('Jedes Konto kann unter Einstellungen und beim Suchen in der Filterleiste selbst wählen. Perplexity kennt kein SafeSearch: Wer das braucht, sucht besser bei einem anderen Dienst.')) ?></small>
            </fieldset>
            <label class="field field--short"><span><?= h(t('Guthaben jetzt (Dollar)')) ?></span>
                <input type="text" name="pplx_credit" inputmode="decimal" autocomplete="off" placeholder="<?= h(($bal = smPplxBalance()) ? number_format($bal['balance'], 2, smLang() === 'de' ? ',' : '.', '') : '10') ?>">
                <small class="muted"><?= h(t('Perplexity verrät das Guthaben nicht über die Schnittstelle. Trag hier einmal ein, was dort im Dashboard steht, ab dann rechnet die Suchmaschine jede Suche selbst ab. Nach dem Aufladen einfach neu eintragen, leer = weiterrechnen.')) ?></small></label>
        </section>
    <?php
}

function smPplxAdminSave(): string
{
    $e = (string)($_POST['pplx_engine'] ?? '');
    if (isset(smProvEngines('perplexity')[$e])) smProvSet('perplexity', 'engine', $e);
    $c = str_replace([' ', "\u{a0}", '$', ','], ['', '', '', '.'], trim(is_string($_POST['pplx_credit'] ?? null) ? $_POST['pplx_credit'] : ''));
    if ($c === '') return '';
    if (!preg_match('/^\d{1,6}(\.\d+)?$/', $c)) return t('Das Guthaben muss eine Zahl sein, z. B. 9,50.');
    smProvSet('perplexity', 'credit', json_encode(['b' => (float)$c, 'at' => time(), 'd' => date('Y-m-d'), 't' => 0.0]));
    return '';
}

/* ---------- Guthaben: selbst mitgerechnet, Perplexity hat dafür keine Schnittstelle ---------- */

/** ['balance' => Dollar, 'today' => heute ausgegeben, 'at' => wann eingetragen] oder null, wenn noch nichts eingetragen ist */
function smPplxBalance(): ?array
{
    $c = json_decode(smProvGet('perplexity', 'credit'), true);
    if (!is_array($c) || !isset($c['b'])) return null;
    return ['balance' => max(0.0, (float)$c['b']), 'today' => ($c['d'] ?? '') === date('Y-m-d') ? (float)($c['t'] ?? 0) : 0.0, 'at' => (int)($c['at'] ?? 0)];
}

/** Eine bezahlte Suche: Kosten des Monats zählen und vom eingetragenen Guthaben abziehen */
function smPplxSpend(float $usd): void
{
    smPlanAddCost('perplexity', $usd);
    if (!($b = smPplxBalance())) return;
    smProvSet('perplexity', 'credit', json_encode(['b' => round(max(0.0, $b['balance'] - $usd), 5), 'at' => $b['at'], 'd' => date('Y-m-d'), 't' => round($b['today'] + $usd, 5)]));
}

/** Welche Stufe gilt: fast (auch ohne Angabe, z. B. beim Prüfen des Keys) oder deep */
function smPplxMode(array $p): string
{
    return ($p['engine'] ?? '') === 'deep' ? 'deep' : 'fast';
}

/**
 * site:… und -site:… aus der Suche nehmen (auch „site:a OR site:b“ aus den Linsen), Perplexity will Domains als eigene Liste.
 * Liefert [Suche ohne die Operatoren, Domains (Ausschlüsse mit „-“ davor)]. Beides mischen geht dort nicht, dann zählt „nur diese“.
 */
function smPplxSites(string $q): array
{
    $only = $not = [];
    $re = '(-?)site:(?:https?://)?(\.?[\p{L}\p{N}][\p{L}\p{N}.-]*)(?:/\S*)?';
    $rest = preg_replace_callback('~(?<=^|[\s(])' . $re . '(?=$|[\s)])(?:\s+OR(?=\s+-?site:))?~iu', function ($m) use (&$only, &$not) {
        $d = mb_strtolower(rtrim($m[2], '.'));
        if (strpos($d, '.') === false) $d = '.' . $d;   // site:de meint die Endung
        if ($m[1] === '') $only[] = $d; else $not[] = '-' . $d;
        return ' ';
    }, $q);
    if (!is_string($rest) || (!$only && !$not)) return [$q, []];
    $rest = trim((string)preg_replace(['/\(\s*\)/', '/\s+/u'], ' ', $rest));
    $list = array_slice(array_values(array_unique($only ?: $not)), 0, 20);
    return [$rest !== '' ? $rest : trim(implode(' ', $only)), $list];
}

/** Baut die Anfrage. $p: siehe smSearchParams() */
function smPplxRequest(array $p, string $key): array
{
    [$q, $sites] = smPplxSites($p['q']);
    $b = ['query' => $q !== '' ? $q : $p['q'], 'search_type' => smPplxMode($p) === 'deep' ? 'web' : 'fast',
          'max_results' => 20,              // kostet so viel wie weniger, Blättern kann Perplexity nicht
          'max_tokens_per_page' => 200];    // nur kurze Textauszüge
    if ($p['country'] !== '' && $p['country'] !== 'ALL') $b['country'] = $p['country'];
    // Sprache nur, wenn sie ausdrücklich gewählt ist: Der Filter ist hart, sonst fehlen z. B. englische Seiten ganz
    if (($p['lr'] ?? '') !== '' && isset(smSearchLangs()[$p['lr']])) $b['search_language_filter'] = [$p['lr'] === 'jp' ? 'ja' : substr($p['lr'], 0, 2)];
    if ($sites) $b['search_domain_filter'] = $sites;
    if (($p['from'] ?? '') !== '' || ($p['to'] ?? '') !== '') {
        if ($p['from'] !== '') $b['search_after_date_filter'] = date('m/d/Y', (int)strtotime($p['from']));
        if ($p['to'] !== '') $b['search_before_date_filter'] = date('m/d/Y', (int)strtotime($p['to']));
    } elseif (isset(['ph' => 1, 'pd' => 1, 'pw' => 1, 'pm' => 1, 'py' => 1][$p['fresh']])) {
        $b['search_recency_filter'] = ['ph' => 'hour', 'pd' => 'day', 'pw' => 'week', 'pm' => 'month', 'py' => 'year'][$p['fresh']];
    }
    return ['url' => smProvBase('perplexity', SM_PPLX_API) . 'search', 'method' => 'POST',
            'headers' => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $key],
            'body' => json_encode($b, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
}

/** Titel ohne vorangestellte Brotkrume: aus „www.zeit.de · thema · klimawandelKlimawandel: News“ wird „Klimawandel: News“ */
function smPplxTitle(string $t, string $url): string
{
    if (!preg_match('/^www\.\S+( · \S+)* · (.+)$/u', $t, $m)) return $t;
    $segs = array_filter(explode('/', rawurldecode((string)parse_url($url, PHP_URL_PATH))), 'strlen');
    foreach ($segs as $s) $segs[] = (string)preg_replace('/\.[a-z]{2,5}$/i', '', $s);   // array-sortieren.htm
    usort($segs, function ($a, $b) { return strlen($b) <=> strlen($a); });
    foreach ($segs as $s) {
        if ($s !== '' && stripos($m[2], $s) === 0 && strlen($m[2]) > strlen($s)) return trim(substr($m[2], strlen($s)));
    }
    return $t;
}

/** Textauszug ohne Markdown (Überschriften, Links, Tabellen, Fettschrift) und ohne den Seitentitel am Anfang, auf Trefferlänge gekürzt */
function smPplxText(string $s, string $title = ''): string
{
    // Der Auszug besteht aus Bruchstücken, dazwischen „...“. Zeilen, die nur den Titel wiederholen, sagen nichts Neues.
    $key = function (string $x): string { return mb_strtolower((string)preg_replace('/[^\p{L}\p{N}]+/u', '', $x)); };
    $tk = $key($title);
    $lines = [];
    foreach (preg_split('/\R/u', $s) ?: [] as $l) {
        $k = $key($l);
        if ($k === '' || ($tk !== '' && mb_strlen($k) < mb_strlen($tk) + 40 && (strpos($k, $tk) === 0 || strpos($tk, $k) === 0))) {
            if ($k === '' && $lines && preg_match('/^\s*(\.\.\.|…)\s*$/u', $l) && end($lines) !== '…') $lines[] = '…';
            continue;
        }
        $lines[] = $l;
    }
    while ($lines && end($lines) === '…') array_pop($lines);
    $s = implode("\n", $lines);
    $s = preg_replace(['~!\[[^\]]*\]\([^)]*\)~u', '~\[([^\]]*)\]\([^)]*\)~u', '~\s*\|[\s|:-]*~u', '~(?<!\S)#{1,6}\s+|^\s*[-*+>]\s+~mu', '~[*_`]{2,}|`~u'], [' ', '$1', ' ', '', ''], $s) ?? $s;
    $s = trim((string)preg_replace('/\s+/u', ' ', smPlain($s)));
    if (mb_strlen($s) <= 300) return $s;
    $cut = mb_substr($s, 0, 300);
    return rtrim((string)preg_replace('/\s+\S*$/u', '', $cut), ' ,;:.…') . ' …';
}

/** Antwort vereinheitlichen. Den Preis der Suche merken (für die Karte unter Suchdienste/Verbrauch). */
function smPplxNormalize(array $p, array $d): array
{
    if (!is_array($d['results'] ?? null)) throw new SmSearchError(t('%s hat unverständlich geantwortet.', 'Perplexity'));
    smPplxSpend(SM_PPLX_PRICE[smPplxMode($p)]);
    $web = $order = $seen = [];
    foreach ($p['page'] > 1 ? [] : $d['results'] as $r) {   // alles kommt auf Seite 1, weitere gibt es nicht
        if (!is_array($r) || ($u = smLink($r['url'] ?? '')) === '' || isset($seen[$u])) continue;
        $seen[$u] = true;
        $title = smPplxTitle(smPlain((string)($r['title'] ?? '')), $u);
        $order[] = ['web', count($web)];
        $web[] = [
            'title'   => $title !== '' ? $title : $u,
            'url'     => $u,
            'desc'    => smPplxText((string)($r['snippet'] ?? ''), $title),
            'host'    => smHost((string)parse_url($u, PHP_URL_HOST)),
            'site'    => '', 'path' => '', 'favicon' => '', 'age' => '',
            'ts'      => smParseTime($r['date'] ?? ''),   // nicht last_updated: das ist nur der letzte Besuch von Perplexity
            'thumb'   => '', 'links' => [],
        ];
    }
    return ['results' => $web, 'news' => [], 'videos' => [], 'faq' => [], 'discussions' => [], 'infobox' => null,
            'order' => $order, 'more' => false, 'altered' => null];
}
