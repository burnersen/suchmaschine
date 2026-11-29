<?php defined('SM_VERSION') || exit;
/* Werkzeug „Link-Vorschau“: Funktionen des Moduls */

/** Link-Vorschau: Titel, Beschreibung, Open-Graph und Twitter, Bild und Icon als data:-Adresse (sonst blockiert die CSP fremde Bilder) */
function smLinkPreview(string $url): array
{
    $c = smNetChain($url, ['method' => 'GET', 'limit' => 786432, 'timeout' => 10, 'max' => 8]);
    $r = $c['last'] ?? [];
    $end = end($c['hops']);
    if (($r['status'] ?? 0) === 0) throw new RuntimeException(smNetErrText((string)($end['note'] ?? 'connect')));
    $html = (string)($r['body'] ?? '');
    if (!preg_match('~charset\s*=\s*["\']?utf-?8~i', (string)$r['type'] . substr($html, 0, 3000)) && !mb_check_encoding($html, 'UTF-8')) $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
    $head = preg_match('~<head\b.*?</head>~is', $html, $hm) ? $hm[0] : substr($html, 0, 200000);
    $meta = [];
    if (preg_match_all('~<meta\b[^>]*>~i', $head, $mm)) {
        foreach ($mm[0] as $tag) {
            $a = smHtmlAttrs($tag);
            $k = strtolower($a['property'] ?? $a['name'] ?? $a['itemprop'] ?? '');
            if ($k !== '' && isset($a['content']) && !isset($meta[$k])) $meta[$k] = mb_substr(trim(html_entity_decode($a['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 1000);
        }
    }
    $title = preg_match('~<title[^>]*>(.*?)</title>~is', $head, $tm) ? trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) : '';
    $links = [];
    if (preg_match_all('~<link\b[^>]*>~i', $head, $lm)) foreach ($lm[0] as $tag) { $a = smHtmlAttrs($tag); if (isset($a['rel'], $a['href'])) $links[] = $a; }
    $final = $c['final'];
    $icon = '';
    $canon = '';
    foreach ($links as $a) {
        $rel = strtolower($a['rel']);
        if ($canon === '' && $rel === 'canonical') $canon = smNetAbs($final, $a['href']);
        if ($icon === '' && preg_match('/(^|\s)(icon|apple-touch-icon)(\s|$)/', $rel)) $icon = smNetAbs($final, $a['href']);
    }
    if ($icon === '') $icon = smNetAbs($final, '/favicon.ico');
    $img = $meta['og:image'] ?? $meta['og:image:url'] ?? $meta['twitter:image'] ?? $meta['twitter:image:src'] ?? '';
    $out = [
        'final' => $final, 'status' => (int)$r['status'], 'title' => mb_substr($title, 0, 300),
        'desc' => $meta['description'] ?? '', 'site' => $meta['og:site_name'] ?? '', 'type' => $meta['og:type'] ?? '',
        'ogTitle' => $meta['og:title'] ?? '', 'ogDesc' => $meta['og:description'] ?? '', 'ogImage' => $img !== '' ? smNetAbs($final, $img) : '',
        'twCard' => $meta['twitter:card'] ?? '', 'twTitle' => $meta['twitter:title'] ?? '', 'twDesc' => $meta['twitter:description'] ?? '',
        'theme' => $meta['theme-color'] ?? '', 'canonical' => $canon, 'lang' => preg_match('~<html[^>]*\blang\s*=\s*["\']?([a-zA-Z-]{2,10})~i', $html, $lg) ? $lg[1] : '',
        'robots' => $meta['robots'] ?? '', 'meta' => $meta, 'image' => '', 'imageInfo' => '', 'icon' => '',
    ];
    if ($out['ogImage'] !== '') {
        [$out['image'], $out['imageInfo']] = smFetchImageData($out['ogImage'], 2500000);
    }
    [$out['icon']] = smFetchImageData($icon, 200000);
    return $out;
}

/** Attribute eines HTML-Tags als Liste (Namen klein) */
function smHtmlAttrs(string $tag): array
{
    $a = [];
    if (preg_match_all('~([a-zA-Z:_-]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))~', $tag, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) $a[strtolower($x[1])] = $x[3] !== '' ? $x[3] : ($x[4] !== '' ? $x[4] : ($x[5] ?? ''));
    }
    return $a;
}

/** Bild sicher holen und als data:-Adresse liefern: [data-URI oder '', Info] */
function smFetchImageData(string $url, int $max): array
{
    if (!preg_match('~^https?://~i', $url)) return ['', ''];
    $c = smNetChain($url, ['method' => 'GET', 'limit' => $max + 1, 'timeout' => 8, 'max' => 5, 'accept' => 'image/avif,image/webp,image/png,image/svg+xml,image/*;q=0.8']);
    $r = $c['last'] ?? [];
    $body = (string)($r['body'] ?? '');
    if (($r['status'] ?? 0) !== 200 || $body === '' || strlen($body) > $max) return ['', strlen($body) > $max ? t('Bild ist zu groß') : ''];
    $type = smSniffImage($body);
    if ($type === '') return ['', ''];
    $info = '';
    if ($type !== 'image/svg+xml' && function_exists('getimagesizefromstring')) {
        $sz = @getimagesizefromstring($body);
        if ($sz) $info = $sz[0] . ' × ' . $sz[1] . ' px';
    }
    $info .= ($info !== '' ? ' · ' : '') . smFmtNumber(round(strlen($body) / 1024)) . ' KB';
    return ['data:' . $type . ';base64,' . base64_encode($body), $info];
}

function smSniffImage(string $b): string
{
    if (strncmp($b, "\x89PNG", 4) === 0) return 'image/png';
    if (strncmp($b, "\xFF\xD8\xFF", 3) === 0) return 'image/jpeg';
    if (strncmp($b, 'GIF8', 4) === 0) return 'image/gif';
    if (strncmp($b, 'RIFF', 4) === 0 && substr($b, 8, 4) === 'WEBP') return 'image/webp';
    if (substr($b, 4, 8) === 'ftypavif') return 'image/avif';
    if (strncmp($b, "\0\0\1\0", 4) === 0) return 'image/x-icon';
    if (preg_match('~^\s*(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*<svg\b~is', substr($b, 0, 2000))) return 'image/svg+xml';
    return '';
}
