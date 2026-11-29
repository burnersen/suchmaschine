<?php
/* Suchmaschine – Seite Lesemodus (ohne Werbung lesen) */
defined('SM_VERSION') || exit;

/**
 * ?a=read&u=…: Lesemodus. Nur mit Konto. Nichts wird gespeichert, die Quelle steht immer dabei, Paywalls werden nicht umgangen.
 * Höchstens 60 Seiten pro Stunde und Konto, damit niemand die Suchmaschine zum Abgrasen fremder Seiten benutzt.
 */
function smPageRead(array $me, bool $post): void
{
    $u = trim((string)($_GET['u'] ?? $_POST['u'] ?? ''));
    $u = smLink($u);
    if ($u === '' || strlen($u) > 2000) smRedirect(smBase());
    // Vom Lesezeichen hochgeladene Seite (nur für das Konto, das sie geschickt hat, und nur zu dieser Adresse)
    $h = is_string($_GET['h'] ?? null) && preg_match('/^[a-f0-9]{24}$/', $_GET['h']) ? $_GET['h'] : '';
    $html = null;
    if ($h !== '') {
        $up = smCacheGet('readin|' . $h);
        if ($up && (int)($up['uid'] ?? 0) === (int)$me['id'] && ($up['u'] ?? '') === $u) $html = (string)$up['h'];
        else $h = '';
    }
    $view = ($_GET['v'] ?? '') === 'all' ? 'all' : '';
    $k = hash('sha256', 'read|' . $me['id'] . '|' . date('YmdH'));
    $row = smQ('SELECT fails FROM throttle WHERE k = ?', [$k])->fetch();
    $err = '';
    $r = null;
    if ($row && (int)$row['fails'] >= 60) {
        $err = t('Für diese Stunde sind genug Seiten im Lesemodus geöffnet worden. Bitte später wieder.');
    } else {
        smQ('INSERT INTO throttle (k, fails, last) VALUES (?, 1, ?) ON CONFLICT(k) DO UPDATE SET fails = fails + 1, last = excluded.last', [$k, time()]);
        $r = smReadPage($u, $html);
        if ($html !== null) $r['url'] = $u;
    }
    if ($r && $r['ok'] && $view === 'all' && !empty($r['alt'])) {
        $r['blocks'] = $r['alt'];
        $r['kind'] = 'article';
        $r['was_recipe'] = true;
    }
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    smRender('read', ['me' => $me, 'prefs' => smPrefs($me), 'u' => $u, 'r' => $r, 'error' => $err, 'view' => $view, 'h' => $h,
                      'title' => ($r['title'] ?? '') !== '' ? $r['title'] . ' – ' . t('Lesemodus') : t('Lesemodus')]);
}

/**
 * ?a=readin (POST vom Lesezeichen „Lesen & Drucken“): die Seite, die der Browser schon geladen hat. Erlaubt nur mit dem
 * persönlichen Schlüssel eines Kontos, höchstens 3 MB und 60 Seiten pro Stunde. Liegt 30 Minuten im Zwischenspeicher,
 * dann weiter zum Lesemodus (dort zählt wieder die normale Anmeldung).
 */
function smServeReadIn(): void
{
    $uid = smReadKeyUser(is_string($_POST['k'] ?? null) ? $_POST['k'] : '');
    $u = smLink(is_string($_POST['u'] ?? null) ? trim($_POST['u']) : '');
    $html = is_string($_POST['html'] ?? null) ? $_POST['html'] : '';
    if ($uid === 0 || !smQ('SELECT 1 FROM users WHERE id = ?', [$uid])->fetchColumn() || $u === '' || strlen($u) > 2000) {
        http_response_code(403);
        exit;
    }
    if ($html === '' || strlen($html) > 3200000) smRedirect(smUrl(['a' => 'read', 'u' => $u]));
    $k = hash('sha256', 'readin|' . $uid . '|' . date('YmdH'));
    $row = smQ('SELECT fails FROM throttle WHERE k = ?', [$k])->fetch();
    if ($row && (int)$row['fails'] >= 60) smRedirect(smUrl(['a' => 'read', 'u' => $u]));
    smQ('INSERT INTO throttle (k, fails, last) VALUES (?, 1, ?) ON CONFLICT(k) DO UPDATE SET fails = fails + 1, last = excluded.last', [$k, time()]);
    if (!mb_check_encoding($html, 'UTF-8')) $html = (string)mb_convert_encoding($html, 'UTF-8', 'UTF-8');
    $tok = bin2hex(random_bytes(12));
    smCacheSet('readin|' . $tok, ['uid' => $uid, 'u' => $u, 'h' => $html], 1800);
    smRedirect(smUrl(['a' => 'read', 'u' => $u, 'h' => $tok]));
}

/* ---------- „Bilder dieser Seite groß“ ---------- */

/** Adresse einer Archiv-Kopie bei web.archive.org (unveränderte Fassung der Seite, ohne die Leiste des Archivs) */
function smArchiveUrl(string $u): string
{
    return 'https://web.archive.org/web/2id_/' . $u;
}

/** Ist das eine Archiv-Adresse aus smArchiveUrl()? Dann die ursprüngliche Adresse, sonst ''. */
function smArchiveOrig(string $u): string
{
    return preg_match('~^https://web\.archive\.org/web/\d+(?:id_)?/(https?://.+)$~i', $u, $m) ? $m[1] : '';
}

/**
 * Sammelt die Bilder einer Seite in der größten Fassung, die sie verrät: <img> (srcset, nachgeladene per data-src), <picture>,
 * Links direkt auf Bilddateien und das Vorschaubild für soziale Netze. Kleine Symbole, Logos und Zählpixel fallen weg.
 * Liefert höchstens $max Einträge ['src', 'title', 'w', 'h'].
 */
function smPicsExtract(string $html, string $base, int $max = 150): array
{
    if (!mb_check_encoding($html, 'UTF-8')) {
        $cs = preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', $html, $m) ? $m[1] : 'Windows-1252';
        $html = (string)@mb_convert_encoding($html, 'UTF-8', $cs);
    }
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $xp = new DOMXPath($doc);
    $out = [];
    // Link auf eine Bilddatei? Seiten über ein Bild (bei Wikis „Datei:Name.jpg“) sind keine.
    $isImgLink = function (string $href): bool {
        return (bool)preg_match('~\.(jpe?g|png|webp|gif)(\?|#|$)~i', $href) && !preg_match('~/[^/?#]*:[^/?#]*$~', (string)parse_url($href, PHP_URL_PATH));
    };
    $add = function (string $src, string $title, int $w = 0, int $h = 0) use (&$out, $base, $max): void {
        $src = trim($src);
        if ($src === '' || strpos($src, 'data:') === 0 || count($out) >= $max) return;
        $src = smResolveUrl($base, $src);
        if (!preg_match('~^https?://~i', $src) || strlen($src) > 2000) return;
        if (preg_match('~\.svg(\?|#|$)~i', $src)) return;
        // Wikipedia und Wikimedia Commons: aus der Vorschau (…/thumb/a/ab/Name.jpg/960px-Name.jpg) das Original machen
        if (preg_match('~^https://(?:upload|thumb)\.wikimedia\.org(/wikipedia/[^/?#]+)/thumb/([^?#]+\.(?:jpe?g|png|gif|webp))/[^/?#]+(?:[?#].*)?$~i', $src, $wm)) $src = 'https://upload.wikimedia.org' . $wm[1] . '/' . $wm[2];
        // Dieselbe Datei in mehreren Größen nur einmal (Größenangaben in der Adresse zählen nicht mit)
        $key = preg_replace('~([?&](w|h|width|height|size|resize|fit|quality|q)=[^&#]*)|(-\d{2,4}x\d{2,4}(?=\.\w{3,4}$))~i', '', $src);
        if (isset($out[$key])) return;
        $out[$key] = ['src' => $src, 'title' => mb_substr(smPlain($title), 0, 200), 'w' => $w, 'h' => $h];
    };
    $largest = function (string $srcset): string {
        $best = '';
        $bw = -1.0;
        foreach (explode(',', $srcset) as $part) {
            if (!preg_match('~^\s*(\S+)(?:\s+([\d.]+)([wx]))?\s*$~', $part, $m)) continue;
            $v = isset($m[2]) ? (float)$m[2] * (($m[3] ?? '') === 'x' ? 1000 : 1) : 0.0;
            if ($v > $bw) { $bw = $v; $best = $m[1]; }
        }
        return $best;
    };
    $pageTitle = '';
    if ($n = $xp->query('//title')->item(0)) $pageTitle = trim((string)$n->nodeValue);
    foreach ($xp->query('//meta[@property="og:image" or @property="og:image:secure_url" or @name="twitter:image"]/@content') as $a) $add((string)$a->nodeValue, $pageTitle);
    foreach ($xp->query('//img') as $im) {
        /** @var DOMElement $im */
        $w = (int)$im->getAttribute('width');
        $h = (int)$im->getAttribute('height');
        if (($w > 0 && $w < 120) || ($h > 0 && $h < 80)) continue;
        $src = '';
        // <picture>: die größte Quelle der umgebenden <source>-Angaben
        // (Der HTML-Leser kennt <picture> und <source> nicht und verschachtelt sie teils anders: darum bis zu drei Ebenen nach oben suchen.)
        $pic = null;
        for ($up = $im->parentNode, $lv = 0; $up instanceof DOMElement && $lv < 3; $up = $up->parentNode, $lv++) {
            if (strtolower($up->nodeName) === 'picture') { $pic = $up; break; }
        }
        if ($pic) {
            foreach ($xp->query('.//source', $pic) as $so) {
                /** @var DOMElement $so */
                if (preg_match('~image/(avif|jxl)~i', $so->getAttribute('type'))) continue;   // nicht jeder Browser zeigt das
                $src = $largest($so->getAttribute('srcset') ?: $so->getAttribute('data-srcset'));
                if ($src !== '') break;
            }
        }
        foreach (['srcset', 'data-srcset', 'data-lazy-srcset'] as $a) {
            if ($src === '') $src = $largest($im->getAttribute($a));
        }
        foreach (['data-src', 'data-lazy-src', 'data-original', 'data-full', 'data-zoom-src', 'src'] as $a) {
            if ($src !== '') break;
            $v = trim($im->getAttribute($a));
            if ($v !== '' && strpos($v, 'data:') !== 0) $src = $v;
        }
        if ($src === '') continue;
        if (preg_match('~(pixel|spacer|tracking|logo|icon|avatar|badge|emoji|gravatar|sprite|1x1)~i', $src . ' ' . $im->getAttribute('class'))) continue;
        if (preg_match('~[?&](w|width)=(\d+)~i', $src, $mw) && (int)$mw[2] < 160) continue;
        // Führt das Bild als Link zu einer größeren Bilddatei, zählt die
        $a = $im->parentNode;
        if ($a instanceof DOMElement && strtolower($a->nodeName) === 'a' && $isImgLink($a->getAttribute('href'))) $src = $a->getAttribute('href');
        $add($src, $im->getAttribute('alt') ?: $im->getAttribute('title'), $w >= 300 ? $w : 0, $w >= 300 ? $h : 0);
    }
    foreach ($xp->query('//a[@href]') as $a) {
        /** @var DOMElement $a */
        if ($isImgLink($a->getAttribute('href'))) $add($a->getAttribute('href'), $a->getAttribute('title') ?: trim((string)$a->textContent));
    }
    return [array_values($out), smPlain($pageTitle)];
}

/**
 * ?a=pics: Bilder groß in der eigenen Großansicht (Vollbild, Diashow, Wischen).
 *   ohne Angabe   Übersicht: Link einfügen, gespeicherte Sammlungen
 *   &u=Adresse    alle Bilder einer Seite (der Server holt die Seite)
 *   &set=Kennung  eine Sammlung (vom Lesezeichen „Bilder groß“ geschickt oder aus einer Seite gemerkt)
 * Nur mit Konto, die Bilder kommen über den eigenen Server (Bild-Proxy). Seitenabrufe zählen zum Stundenlimit des Lesemodus.
 */
function smPagePics(array $me, bool $post = false): void
{
    $uid = (int)$me['id'];
    if ($post) {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'del') {
            smQ('DELETE FROM picsets WHERE id = ? AND user_id = ?', [(string)($_POST['set'] ?? ''), $uid]);
            smFlash('ok', t('Sammlung gelöscht.'));
            smRedirect(smUrl(['a' => 'pics']));
        }
        if ($do === 'rename' && ($set = smPicsetGet($uid, (string)($_POST['set'] ?? '')))) {
            $nt = trim(mb_substr(smPlain((string)($_POST['title'] ?? '')), 0, 120));
            if ($nt !== '') smQ('UPDATE picsets SET title = ? WHERE id = ? AND user_id = ?', [$nt, $set['id'], $uid]);
            smRedirect(smUrl(['a' => 'pics', 'set' => $set['id']]));
        }
        if ($do === 'drop' && ($set = smPicsetGet($uid, (string)($_POST['set'] ?? '')))) {
            // Ein einzelnes Bild aus der Sammlung nehmen (z. B. vor einer Diashow aussortieren)
            $list = $set['list'];
            $i = (int)($_POST['i'] ?? -1);
            if (isset($list[$i])) {
                array_splice($list, $i, 1);
                if ($list) smQ('UPDATE picsets SET data = ?, n = ? WHERE id = ? AND user_id = ?', [json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), count($list), $set['id'], $uid]);
                else smQ('DELETE FROM picsets WHERE id = ? AND user_id = ?', [$set['id'], $uid]);
            }
            smRedirect($list ? smUrl(['a' => 'pics', 'set' => $set['id'], 'edit' => '1']) : smUrl(['a' => 'pics']));
        }
        if ($do === 'save') {
            // Die Bilder der gerade gezeigten Seite als Sammlung merken (aus dem Zwischenspeicher, ohne neuen Abruf)
            $u = smLink(trim((string)($_POST['u'] ?? '')));
            $hit = $u !== '' ? smCacheGet('pics|' . $uid . '|' . $u) : null;
            $id = $hit ? smPicsetCreate($uid, (string)$hit['t'], $u, array_map(function ($im) use ($u) { return ['u' => $im['src'], 't' => $im['title'], 'p' => $u]; }, $hit['imgs'])) : '';
            if ($id !== '') { smFlash('ok', t('Als Sammlung gemerkt.')); smRedirect(smUrl(['a' => 'pics', 'set' => $id])); }
            smRedirect(smUrl(['a' => 'pics', 'u' => $u ?: null]));
        }
        smRedirect(smUrl(['a' => 'pics']));
    }
    $u = trim((string)($_GET['u'] ?? ''));
    // Eingefügt ohne https:// (aus dem Eingabefeld): ergänzen
    if ($u !== '' && !preg_match('~^https?://~i', $u) && preg_match('~^[a-z0-9äöüß.-]+\.[a-z]{2,}(/|$)~iu', $u)) $u = 'https://' . $u;
    $u = smLink($u);
    if (strlen($u) > 2000) $u = '';
    $setId = is_string($_GET['set'] ?? null) ? $_GET['set'] : '';
    $vars = ['me' => $me, 'prefs' => smPrefs($me), 'u' => $u, 'imgs' => [], 'error' => '', 'ptitle' => '', 'set' => null, 'sets' => [],
             'edit' => ($_GET['edit'] ?? '') === '1',
             'iview' => isset($_GET['view']) && is_string($_GET['view']) && ctype_digit($_GET['view']) ? (int)$_GET['view'] : -1];
    $title = t('Bilder groß');
    if (!smImgProxyOn()) {
        $vars['error'] = t('Dafür muss „Bilder in voller Auflösung über diesen Server laden“ eingeschaltet sein (Verwaltung → Einstellungen).');
    } elseif ($setId !== '') {
        $set = smPicsetGet($uid, $setId);
        if (!$set) smRedirect(smUrl(['a' => 'pics']));
        $vars['set'] = $set;
        $vars['ptitle'] = $set['title'];
        $title = $set['title'];
        foreach ($set['list'] as $it) {
            $full = smImgProxyUrl($it['u']);
            if ($full === '') continue;
            $page = $it['p'] !== '' ? $it['p'] : ($set['src'] !== '' ? $set['src'] : $it['u']);
            $vars['imgs'][] = ['title' => $it['t'], 'page' => $page, 'src' => $it['u'], 'thumb' => ($it['th'] !== '' ? smImgProxyUrl($it['th']) : '') ?: $full,
                               'host' => smHost((string)parse_url($page, PHP_URL_HOST)), 'w' => 0, 'h' => 0, 'tw' => 0, 'th' => 0, 'favicon' => ''];
        }
    } elseif ($u !== '') {
        // Die Liste liegt kurz im Zwischenspeicher: Blättern in der Großansicht ohne JavaScript holt die Seite nicht jedes Mal neu
        $ck = 'pics|' . $uid . '|' . $u;
        $hit = smCacheGet($ck);
        if (!$hit) {
            $k = hash('sha256', 'read|' . $uid . '|' . date('YmdH'));
            $row = smQ('SELECT fails FROM throttle WHERE k = ?', [$k])->fetch();
            if ($row && (int)$row['fails'] >= 60) {
                $vars['error'] = t('Für diese Stunde sind genug Seiten im Lesemodus geöffnet worden. Bitte später wieder.');
            } else {
                smQ('INSERT INTO throttle (k, fails, last) VALUES (?, 1, ?) ON CONFLICT(k) DO UPDATE SET fails = fails + 1, last = excluded.last', [$k, time()]);
                try {
                    $r = smSafeGet($u, ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.1'], SM_READ_MAX);
                    if ($r['status'] !== 200) {
                        $vars['error'] = in_array($r['status'], [401, 402, 403], true) ? t('Die Seite lässt den Abruf durch den Server nicht zu.') : t('Die Seite konnte nicht geladen werden.');
                    } elseif (strpos($r['type'], 'image/') === 0) {
                        $hit = ['imgs' => [['src' => $r['url'], 'title' => '', 'w' => 0, 'h' => 0]], 't' => ''];
                    } else {
                        [$list, $pt] = smPicsExtract($r['body'], $r['url']);
                        $hit = ['imgs' => $list, 't' => $pt];
                    }
                } catch (Throwable $e) {
                    $vars['error'] = t('Die Seite konnte nicht geladen werden.');
                }
                if ($hit) smCacheSet($ck, $hit, 900);
            }
        }
        if ($hit) {
            $host = smHost((string)parse_url($u, PHP_URL_HOST));
            foreach ($hit['imgs'] as $im) {
                $px = smImgProxyUrl($im['src']);
                if ($px === '') continue;
                $vars['imgs'][] = ['title' => $im['title'], 'page' => $u, 'src' => $im['src'], 'thumb' => $px, 'host' => $host,
                                   'w' => (int)$im['w'], 'h' => (int)$im['h'], 'tw' => 0, 'th' => 0, 'favicon' => ''];
            }
            $vars['ptitle'] = (string)$hit['t'];
        }
        $title = t('Bilder dieser Seite');
    } else {
        $vars['sets'] = smPicsets($uid);
    }
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    smRender('pics', $vars + ['title' => $title . ' – ' . smSiteName()]);
}

/* ---------- Lesezeichen für den Browser: „Bilder groß“ und „Lesen & Drucken“, mit persönlichem Schlüssel des Kontos ---------- */

/**
 * Lesezeichen „Bilder groß“ (app/assets/bookmarklet.js) als javascript:-Adresse. Für Bildersuchen anderer Suchmaschinen:
 * sammelt dort die Originalbilder und zeigt sie randlos im Vollbild. Kommentare fallen weg, sonst bleibt der Code lesbar.
 */
function smBookmarklet(?array $me = null): string
{
    $js = (string)file_get_contents(SM_APP . '/assets/bookmarklet.js');
    $js = preg_replace('~/\*.*?\*/~s', '', $js);
    $js = preg_replace('~^\s+|\s+$~m', '', $js);
    $js = preg_replace('~\n+~', "\n", trim($js));
    $texts = ['none' => t('Auf dieser Seite habe ich keine großen Bilder gefunden.'), 'prev' => t('Vorheriges Bild'), 'next' => t('Nächstes Bild'),
              'close' => t('Schließen'), 'full' => t('Vollbild (Taste F)'), 'open' => t('Bild in Originalgröße'),
              'broken' => t('Dieses Bild lässt die Seite nicht laden. Weiter mit dem Pfeil.'),
              'play' => t('Diashow starten (Taste S)'), 'stop' => t('Diashow anhalten (Taste S)'), 'secs' => t('Sekunden pro Bild'),
              'grid' => t('Übersicht (Taste G)'), 'send' => t('An meine App')];
    // Mit Konto: Knopf „An meine App“, der die Bildadressen mit dem persönlichen Schlüssel als Sammlung ins Konto schickt
    $send = $me ? ['url' => smOrigin() . '?a=picsin', 'k' => smReadKey((int)$me['id'])] : null;
    $js = str_replace('__SM_SEND__', json_encode($send, JSON_UNESCAPED_SLASHES), $js);
    $js = str_replace('__SM_TEXTS__', json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $js);
    return 'javascript:' . rawurlencode($js);
}

/** Persönlicher Schlüssel, mit dem das Lesezeichen „Lesen & Drucken“ eine Seite hochladen darf („Konto.Signatur“) */
function smReadKey(int $uid): string
{
    return $uid . '.' . substr(hash_hmac('sha256', 'readin|' . $uid, smImgSecret()), 0, 32);
}

/** Konto zu einem Schlüssel aus smReadKey() oder 0 */
function smReadKeyUser(string $k): int
{
    if (!preg_match('/^(\d{1,9})\.([a-f0-9]{32})$/', $k, $m)) return 0;
    return hash_equals(smReadKey((int)$m[1]), $k) ? (int)$m[1] : 0;
}

/**
 * Lesezeichen „Lesen & Drucken“. Mit Konto schickt es die Seite mit, die der Browser schon geladen hat (so klappt es auch bei
 * Seiten, die Server aussperren, z. B. Chefkoch). Skripte, Stile und Grafiken bleiben dabei weg, die strukturierten Daten
 * (Rezepte) bleiben. Klappt das Hochladen nicht, holt der Server die Seite selbst. Ohne Konto: nur die Adresse.
 */
function smReadBookmarklet(?array $me = null): string
{
    $o = json_encode(smOrigin(), JSON_UNESCAPED_SLASHES);
    $go = 'function go(){location.href=' . $o . '+"?a=read&u="+encodeURIComponent(location.href)}';
    if (!$me) return 'javascript:' . rawurlencode('(function(){' . $go . 'go()})()');
    $js = '(function(){' . $go . 'try{var d=document.documentElement.cloneNode(true);'
        . 'd.querySelectorAll(\'script:not([type="application/ld+json"]),style,svg,noscript,iframe,template,link\').forEach(function(e){e.remove()});'
        . 'var h="<!DOCTYPE html>"+d.outerHTML;if(h.length>3e6)h=h.slice(0,3e6);'
        . 'var f=document.createElement("form");f.method="post";f.action=' . $o . '+"?a=readin";f.acceptCharset="UTF-8";f.style.display="none";'
        . '[["u",location.href],["k",' . json_encode(smReadKey((int)$me['id'])) . '],["html",h]].forEach(function(p){var i=document.createElement("textarea");i.name=p[0];i.value=p[1];f.appendChild(i)});'
        . 'document.body.appendChild(f);f.submit();setTimeout(go,4000)}catch(e){go()}})()';
    return 'javascript:' . rawurlencode($js);
}
