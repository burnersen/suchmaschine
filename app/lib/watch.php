<?php
/* Suchmaschine – Videos und Musik hier abspielen (?a=watch&u=…): Link von YouTube, YouTube Music, Vimeo, Dailymotion, Twitch,
   SoundCloud, Spotify, Arte oder PeerTube ins Suchfeld (oder übers Teilen-Menü) → eigene Seite mit dem offiziellen Player des Dienstes.
   YouTube ohne Cookies (youtube-nocookie.com), Playlists mit eigener Liste zum Auswählen, Vor/Zurück, Zufall und Wiederholen.
   Gesteuert wird nur über die offizielle Schnittstelle des eingebetteten Players (postMessage), Werbung entscheidet der Dienst. */
defined('SM_VERSION') || exit;

/** Namen der Dienste (für Titel und „Bei … ansehen“) */
function smWatchNames(): array
{
    return ['youtube' => 'YouTube', 'ytmusic' => 'YouTube Music', 'vimeo' => 'Vimeo', 'dailymotion' => 'Dailymotion', 'twitch' => 'Twitch',
            'soundcloud' => 'SoundCloud', 'spotify' => 'Spotify', 'arte' => 'Arte', 'peertube' => 'PeerTube'];
}

/** Zeitangabe aus YouTube-Links (t=90, t=90s, t=1m30s, t=1h2m3s) in Sekunden */
function smWatchTime(string $t): int
{
    if (preg_match('/^\d{1,6}s?$/', $t)) return (int)$t;
    if (!preg_match('/^(?:(\d{1,3})h)?(?:(\d{1,4})m)?(?:(\d{1,6})s)?$/', $t, $m) || $t === '') return 0;
    return (int)($m[1] ?? 0) * 3600 + (int)($m[2] ?? 0) * 60 + (int)($m[3] ?? 0);
}

/**
 * Lässt sich der Link hier abspielen? Liefert null oder
 * ['svc', 'id' (Video), 'list' (Playlist), 'start' (Sekunden), 'embed' (Adresse des Players), 'frame' (Herkunft für die CSP),
 *  'page' (Seite beim Dienst), 'audio' (nur Ton, niedriger Player), 'api' (YouTube: per postMessage steuerbar)].
 */
function smWatchParse(string $url): ?array
{
    $url = trim($url);
    if (!preg_match('~^https?://~i', $url) || strlen($url) > 2000) return null;
    $p = parse_url($url);
    if (!$p || isset($p['user']) || isset($p['pass'])) return null;
    $host = strtolower((string)($p['host'] ?? ''));
    $bare = preg_replace('/^(www\.|m\.)/', '', $host);
    $path = (string)($p['path'] ?? '/');
    parse_str((string)($p['query'] ?? ''), $q);
    $s = function (string $k) use ($q): string { return is_string($q[$k] ?? null) ? $q[$k] : ''; };
    $out = ['svc' => '', 'id' => '', 'list' => '', 'start' => 0, 'embed' => '', 'frame' => '', 'page' => $url, 'audio' => false, 'api' => false];

    // YouTube und YouTube Music
    if (in_array($bare, ['youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
        $id = $s('v');
        if ($bare === 'youtu.be') $id = substr($path, 1, 11);
        elseif ($id === '' && preg_match('~^/(shorts|embed|live|v)/([A-Za-z0-9_-]{11})(/|$)~', $path, $m)) $id = $m[2];
        $list = $s('list');
        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) $id = '';
        if (!preg_match('/^[A-Za-z0-9_-]{10,80}$/', $list)) $list = '';
        if ($id === '' && $list === '') return null;
        $start = smWatchTime($s('t') !== '' ? $s('t') : $s('start'));
        $music = $bare === 'music.youtube.com';
        $qs = ['autoplay' => 1, 'rel' => 0, 'playsinline' => 1, 'enablejsapi' => 1, 'list' => $list ?: null, 'start' => $start ?: null];
        $embed = 'https://www.youtube-nocookie.com/embed/' . ($id !== '' ? $id : 'videoseries') . '?' . http_build_query(array_filter($qs, function ($v) { return $v !== null; }));
        $page = ($music ? 'https://music.youtube.com/' : 'https://www.youtube.com/') . ($id !== '' ? 'watch?' . http_build_query(array_filter(['v' => $id, 'list' => $list ?: null])) : 'playlist?list=' . $list);
        return ['svc' => $music ? 'ytmusic' : 'youtube', 'id' => $id, 'list' => $list, 'start' => $start, 'embed' => $embed,
                'frame' => 'https://www.youtube-nocookie.com', 'page' => $page, 'api' => true] + $out;
    }
    // Vimeo (auch nicht gelistete Videos mit Kennung: vimeo.com/123/abcdef)
    if ($bare === 'vimeo.com' || $host === 'player.vimeo.com') {
        if (!preg_match('~^/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/|album/\d+/video/)?(\d{4,12})(?:/([0-9a-f]{6,20}))?/?$~i', $path, $m)) return null;
        $h = ($m[2] ?? '') ?: (preg_match('/^[0-9a-f]{6,20}$/i', $s('h')) ? $s('h') : '');
        return ['svc' => 'vimeo', 'id' => $m[1], 'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?' . http_build_query(array_filter(['h' => $h ?: null, 'dnt' => 1, 'autoplay' => 1])),
                'frame' => 'https://player.vimeo.com', 'page' => 'https://vimeo.com/' . $m[1] . ($h !== '' ? '/' . $h : '')] + $out;
    }
    // Dailymotion (Videos und Playlists)
    if ($bare === 'dailymotion.com' || $bare === 'dai.ly') {
        if ($bare === 'dai.ly' && preg_match('~^/([a-z0-9]{5,12})$~i', $path, $m)) $kind = 'video';
        elseif (preg_match('~^/(video|playlist)/([a-z0-9]{5,12})~i', $path, $m)) { $kind = strtolower($m[1]); $m[1] = $m[2]; }
        else return null;
        return ['svc' => 'dailymotion', 'id' => $kind === 'video' ? $m[1] : '', 'list' => $kind === 'playlist' ? $m[1] : '',
                'embed' => 'https://geo.dailymotion.com/player.html?' . $kind . '=' . $m[1], 'frame' => 'https://geo.dailymotion.com',
                'page' => 'https://www.dailymotion.com/' . $kind . '/' . $m[1]] + $out;
    }
    // Twitch: Kanal (live), Video, Clip. Twitch verlangt den Namen der einbettenden Seite (parent).
    if ($bare === 'twitch.tv' || $host === 'clips.twitch.tv') {
        $parent = (string)parse_url(smOrigin(), PHP_URL_HOST);
        if ($host === 'clips.twitch.tv' && preg_match('~^/([\w-]{4,100})$~', $path, $m)) $clip = $m[1];
        elseif (preg_match('~^/[\w]{2,25}/clip/([\w-]{4,100})~', $path, $m)) $clip = $m[1];
        if (!empty($clip)) return ['svc' => 'twitch', 'id' => $clip, 'embed' => 'https://clips.twitch.tv/embed?' . http_build_query(['clip' => $clip, 'parent' => $parent, 'autoplay' => 'true']),
                                   'frame' => 'https://clips.twitch.tv'] + $out;
        if (preg_match('~^/videos/(\d{5,14})~', $path, $m)) $pq = ['video' => 'v' . $m[1]];
        elseif (preg_match('~^/([a-z0-9_]{3,25})/?$~i', $path, $m) && !in_array(strtolower($m[1]), ['directory', 'videos', 'settings', 'subscriptions', 'inventory', 'wallet', 'search', 'downloads', 'jobs', 'p', 'login', 'signup'], true)) $pq = ['channel' => strtolower($m[1])];
        else return null;
        return ['svc' => 'twitch', 'id' => reset($pq), 'embed' => 'https://player.twitch.tv/?' . http_build_query($pq + ['parent' => $parent, 'autoplay' => 'true']),
                'frame' => 'https://player.twitch.tv'] + $out;
    }
    // SoundCloud: Titel und Sets (Playlists) im eigenen Player von SoundCloud mit Titelliste
    if ($bare === 'soundcloud.com' || $host === 'on.soundcloud.com') {
        if (!preg_match('~^/[\w-]+/(sets/)?[\w-]+/?$~', $path) && $host !== 'on.soundcloud.com') return null;
        $clean = 'https://' . $host . $path;
        return ['svc' => 'soundcloud', 'list' => strpos($path, '/sets/') !== false ? $path : '', 'audio' => strpos($path, '/sets/') === false,
                'embed' => 'https://w.soundcloud.com/player/?' . http_build_query(['url' => $clean, 'auto_play' => 'true', 'visual' => 'true', 'show_comments' => 'false']),
                'frame' => 'https://w.soundcloud.com', 'page' => $clean] + $out;
    }
    // Spotify: ohne Anmeldung bei Spotify im Browser nur 30 Sekunden pro Titel (macht Spotify so)
    if ($host === 'open.spotify.com') {
        if (!preg_match('~^(?:/intl-[a-z-]+)?/(track|album|playlist|episode|show|artist)/([A-Za-z0-9]{22})~', $path, $m)) return null;
        return ['svc' => 'spotify', 'id' => $m[1] === 'track' || $m[1] === 'episode' ? $m[2] : '', 'list' => $m[1] === 'track' || $m[1] === 'episode' ? '' : $m[2],
                'audio' => true, 'embed' => 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2], 'frame' => 'https://open.spotify.com',
                'page' => 'https://open.spotify.com/' . $m[1] . '/' . $m[2]] + $out;
    }
    // Arte (Mediathek)
    if ($bare === 'arte.tv' && preg_match('~^/(de|fr|en|es|pl|it)/videos/(\d{6}-\d{3}-[A-Z])/~', $path, $m)) {
        return ['svc' => 'arte', 'id' => $m[2], 'embed' => 'https://www.arte.tv/embeds/' . $m[1] . '/' . $m[2] . '?autoplay=true', 'frame' => 'https://www.arte.tv'] + $out;
    }
    // PeerTube (jede Instanz): /w/<kurze Id>, /videos/watch/<UUID>, Playlists /w/p/… und /videos/watch/playlist/…
    $idRe = '([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}|[1-9A-HJ-NP-Za-km-z]{22})';
    if (preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $host) && empty($p['port'])) {
        if (preg_match('~^/(?:w/p|videos/watch/playlist)/' . $idRe . '/?$~', $path, $m)) {
            return ['svc' => 'peertube', 'list' => $m[1], 'embed' => 'https://' . $host . '/video-playlists/embed/' . $m[1] . '?autoplay=1', 'frame' => 'https://' . $host] + $out;
        }
        if (preg_match('~^/(?:w|videos/watch)/' . $idRe . '/?$~', $path, $m)) {
            return ['svc' => 'peertube', 'id' => $m[1], 'embed' => 'https://' . $host . '/videos/embed/' . $m[1] . '?autoplay=1', 'frame' => 'https://' . $host] + $out;
        }
    }
    return null;
}

/** Titel und Kanal über oEmbed des Dienstes (öffentlich, gemerkt). Liefert ['title', 'author'] oder leere Felder. */
function smWatchOembed(array $w): array
{
    $ep = ['youtube' => 'https://www.youtube.com/oembed', 'ytmusic' => 'https://www.youtube.com/oembed', 'vimeo' => 'https://vimeo.com/api/oembed.json',
           'dailymotion' => 'https://www.dailymotion.com/services/oembed', 'soundcloud' => 'https://soundcloud.com/oembed', 'spotify' => 'https://open.spotify.com/oembed'][$w['svc']] ?? '';
    $page = $w['page'];
    // YouTube kennt Music-Adressen nicht. Ohne Video: Titel der Playlist
    if ($w['api']) $page = 'https://www.youtube.com/' . ($w['id'] !== '' ? 'watch?v=' . $w['id'] : 'playlist?list=' . $w['list']);
    $d = $ep !== '' ? smFetchJson($ep . '?' . http_build_query(['url' => $page, 'format' => 'json']), 86400, 4) : null;
    return ['title' => mb_substr(smPlain((string)($d['title'] ?? '')), 0, 200), 'author' => mb_substr(smPlain((string)($d['author_name'] ?? '')), 0, 120)];
}

/** Die ersten Videos einer YouTube-Playlist aus dem öffentlichen Feed (höchstens 15, mehr gibt YouTube dort nicht her). [[id, title, author], …] */
function smWatchYtFeed(string $list): array
{
    if (!preg_match('/^PL[A-Za-z0-9_-]{8,80}$|^(UU|OL|FL)[A-Za-z0-9_-]{8,80}$/', $list)) return [];   // Mixe (RD…) haben keinen Feed
    $ck = 'ytfeed|' . $list;
    if (($hit = smCacheGet($ck)) !== null) return $hit['items'] ?? [];
    $r = smNetOnce('https://www.youtube.com/feeds/videos.xml?playlist_id=' . $list, ['limit' => 400000, 'timeout' => 4]);
    $items = [];
    if ($r['status'] === 200 && preg_match_all('~<entry>.*?<yt:videoId>([A-Za-z0-9_-]{11})</yt:videoId>.*?<title>([^<]*)</title>.*?<name>([^<]*)</name>~s', $r['body'], $mm, PREG_SET_ORDER)) {
        foreach ($mm as $m) $items[] = [$m[1], mb_substr(html_entity_decode($m[2], ENT_QUOTES | ENT_XML1, 'UTF-8'), 0, 200), mb_substr(html_entity_decode($m[3], ENT_QUOTES | ENT_XML1, 'UTF-8'), 0, 120)];
    }
    smCacheSet($ck, ['items' => $items], $items ? 3600 : 600);
    return $items;
}

/** Alle Video-IDs einer YouTube-Playlist (Seite der Playlist, sonst Feed). Reihenfolge wie bei YouTube. */
function smWatchYtListIds(string $list): array
{
    if (!preg_match('/^[A-Za-z0-9_-]{10,80}$/', $list)) return [];
    $ck = 'ytlistids4|' . $list;
    if (($hit = smCacheGet($ck)) !== null) return $hit['ids'] ?? [];
    // Wie die YouTube-Webseite beim Scrollen: erst die Playlist (auch nicht überall verfügbare Videos), dann Stück für Stück weiter
    $ctx = ['client' => ['clientName' => 'WEB', 'clientVersion' => '2.20261130.09.00', 'hl' => 'de', 'gl' => 'DE']];
    $ask = function (array $body): string {
        $r = smHttpMulti(['b' => ['url' => 'https://www.youtube.com/youtubei/v1/browse?prettyPrint=false', 'method' => 'POST',
                                  'body' => json_encode($body), 'headers' => ['Content-Type: application/json']]], 20)['b'] ?? [];
        return ($r['status'] ?? 0) === 200 ? (string)$r['body'] : '';
    };
    $byIdx = []; $dead = [];
    $body = $ask(['context' => $ctx, 'browseId' => 'VL' . $list, 'params' => 'wgYCCAA=']);
    for ($round = 0; $body !== '' && $round < 60 && count($byIdx) < 5000; $round++) {
        if (preg_match_all('~"watchEndpoint":\{"videoId":"([A-Za-z0-9_-]{11})","playlistId":"' . preg_quote($list, '~') . '","index":(\d+)~', $body, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $m) $byIdx[(int)$m[2]] = $m[1];
        }
        // Gelöschte und private Videos haben kein Abzeichen mit der Laufzeit: gar nicht erst übernehmen
        foreach (array_slice(explode('"lockupViewModel":{', $body), 1) as $chunk) {
            if (strpos($chunk, 'thumbnailBadgeViewModel') === false && preg_match('~"playlistId":"' . preg_quote($list, '~') . '","index":(\d+)~', $chunk, $dm)) $dead[(int)$dm[1]] = true;
        }
        if (!preg_match('~"continuationCommand":\{"token":"([^"]+)"~', $body, $tm)) break;
        $body = $ask(['context' => $ctx, 'continuation' => $tm[1]]);
    }
    $byIdx = array_diff_key($byIdx, $dead);
    ksort($byIdx);
    $ids = array_values(array_unique($byIdx));
    if (!$ids) $ids = array_map(function ($it) { return $it[0]; }, smWatchYtFeed($list));
    smCacheSet($ck, ['ids' => $ids], $ids ? 3600 : 300);
    return $ids;
}

/**
 * Welche YouTube-Videos gibt es nicht mehr (gelöscht oder privat)? oEmbed antwortet dann mit 400, 403 oder 404
 * (401 heißt nur „nicht einbettbar“, das Video gibt es noch). Gemerkt: vorhanden 14 Tage, weg 30 Tage.
 * Höchstens $max neue Abfragen pro Aufruf. Liefert [id => true] für die, die weg sind.
 */
function smWatchYtGone(array $ids, int $max = 150): array
{
    $gone = []; $ask = [];
    foreach (array_unique($ids) as $id) {
        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) continue;
        $c = smCacheGet('ytgone|' . $id);
        if ($c !== null) { if (!empty($c['gone'])) $gone[$id] = true; continue; }
        if (count($ask) < $max) $ask[$id] = ['url' => 'https://www.youtube.com/oembed?' . http_build_query(['url' => 'https://www.youtube.com/watch?v=' . $id, 'format' => 'json']), 'method' => 'GET', 'headers' => ['Accept: application/json']];
    }
    if (!$ask) return $gone;
    $res = [];
    foreach (array_chunk($ask, 50, true) as $part) $res += smHttpMulti($part, 6);
    $dead = [];
    foreach ($res as $id => $r) {
        $st = (int)($r['status'] ?? 0);
        if ($st === 200 || $st === 401) smCacheSet('ytgone|' . $id, ['gone' => false], 14 * 86400);
        elseif (in_array($st, [400, 403, 404], true)) $dead[] = $id;
    }
    // Sicherung: meldet YouTube gerade alles als weg (Störung, Sperre), nichts glauben
    if (count($dead) >= 5 && count($dead) === count($res)) return $gone;
    foreach ($dead as $id) { smCacheSet('ytgone|' . $id, ['gone' => true], 30 * 86400); $gone[$id] = true; }
    return $gone;
}

/** Vorschaubild eines YouTube-Videos über den eigenen Bild-Proxy ('' ohne Proxy) */
function smWatchThumb(string $id): string
{
    return smImgExt('https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg');
}

/** ?a=watch&titles=id,id,…: Titel, Kanal und Vorschaubild für die Liste (YouTube, je höchstens 25, gemerkt 30 Tage) */
function smServeWatchTitles(?array $me): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, max-age=3600');
    $ids = array_slice(array_values(array_unique(array_filter(explode(',', (string)($_GET['titles'] ?? '')), function ($id) { return (bool)preg_match('/^[A-Za-z0-9_-]{11}$/', $id); }))), 0, 25);
    $out = [];
    $ask = [];
    foreach ($ids as $id) {
        $c = smCacheGet('ytinfo|' . $id);
        if ($c !== null) $out[$id] = $c;
        else $ask[$id] = ['url' => 'https://www.youtube.com/oembed?' . http_build_query(['url' => 'https://www.youtube.com/watch?v=' . $id, 'format' => 'json']), 'method' => 'GET', 'headers' => ['Accept: application/json']];
    }
    if ($ask && smRateOk('watchtitles', 60, 60, $me)) {
        foreach (smHttpMulti($ask, 5) as $id => $r) {
            $d = $r['status'] === 200 ? json_decode($r['body'], true) : null;
            // 401/403: Video nicht einbettbar oder privat. Trotzdem merken, damit nicht ständig nachgefragt wird.
            $info = ['title' => mb_substr(smPlain((string)($d['title'] ?? '')), 0, 200), 'author' => mb_substr(smPlain((string)($d['author_name'] ?? '')), 0, 120), 'ok' => is_array($d)];
            if ($r['status'] !== 0 && $r['status'] < 500) smCacheSet('ytinfo|' . $id, $info, is_array($d) ? 30 * 86400 : 86400);
            $out[$id] = $info;
        }
    }
    foreach ($out as $id => $info) $out[$id]['thumb'] = smWatchThumb($id);
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Seite ?a=watch&u=<Link> */
function smPageWatch(?array $me): void
{
    if (isset($_GET['titles'])) smServeWatchTitles($me);
    // Ganze YouTube-Playlist (der Player selbst meldet höchstens 200 Titel)
    if (isset($_GET['ytlist'])) {
        header('Content-Type: application/json; charset=utf-8');
        $l = (string)$_GET['ytlist'];
        $ids = [];
        if (preg_match('/^[A-Za-z0-9_-]{10,80}$/', $l)) {
            // Schon im Zwischenspeicher: kostet nichts, zählt nicht mit (zwei Geräte am selben Konto teilen sich die Grenze)
            $hit = smCacheGet('ytlistids4|' . $l);
            if ($hit !== null && !empty($hit['ids'])) $ids = $hit['ids'];
            elseif (smRateOk('watchytlist', 60, 600, $me)) $ids = smWatchYtListIds($l);
        }
        // Eine leere Antwort (Grenze erreicht, YouTube hakt) darf der Browser nicht eine Stunde lang behalten, sonst bleibt die Playlist bei Titel 200 stehen
        header($ids ? 'Cache-Control: private, max-age=3600' : 'Cache-Control: no-store');
        echo json_encode($ids);
        exit;
    }
    if (isset($_GET['pl']) && $me) {
        smPageWatchList($me);
        return;
    }
    $u = trim((string)($_GET['u'] ?? ''));
    $w = smWatchParse($u);
    if ($w === null) smRedirect($u !== '' ? smUrl(['q' => $u, 'web' => '1']) : smBase());
    $GLOBALS['sm_csp_frames'] = [$w['frame']];
    $info = smWatchOembed($w);
    $items = [];
    $listTitle = '';
    if ($w['api'] && $w['list'] !== '') {
        $listTitle = $w['id'] === '' ? $info['title'] : smWatchOembed(['id' => ''] + $w)['title'];
        foreach (smWatchYtFeed($w['list']) as [$id, $title, $author]) $items[] = ['id' => $id, 'title' => $title, 'author' => $author, 'thumb' => smWatchThumb($id)];
    }
    $name = smWatchNames()[$w['svc']] ?? $w['svc'];
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    smRender('watch', ['me' => $me, 'prefs' => smPrefs($me), 'w' => $w, 'info' => $info, 'items' => $items, 'listTitle' => $listTitle, 'svcName' => $name,
                       'own' => null, 'plPick' => $me ? smPlPicker((int)$me['id']) : null,
                       'title' => ($info['title'] !== '' ? $info['title'] : $name) . ' – ' . smSiteName()]);
}

/**
 * Eigene Playlist abspielen: ?a=watch&pl=<Nummer>[&i=<Stelle ab 0>]
 * Nur YouTube-Videos (bis 200): ein einziger YouTube-Player mit der ganzen Liste, wie bei einer Playlist von YouTube
 * (Vor, Zurück, Zufall, Wiederholen, gesperrte überspringen, ohne neu zu laden).
 * Gemischt (Vimeo, SoundCloud, YouTube-Playlists …): ein Titel pro Seite, die Liste daneben, am Ende geht es von selbst weiter,
 * wo der Player das meldet (YouTube, Vimeo), sonst mit „Weiter“.
 */
function smPageWatchList(array $me): void
{
    $uid = (int)$me['id'];
    $pl = smPlList($uid, (int)$_GET['pl']);
    if (!$pl) {
        smFlash('error', t('Diese Playlist gibt es nicht (mehr).'));
        smRedirect(smUrl(['a' => 'playlists']));
    }
    $items = [];
    foreach (smPlPrune($pl['id'], smPlItems($pl['id'])) as $r) {
        $w = smWatchParse($r['url']);
        if ($w) $items[] = $r + ['w' => $w, 'thumb' => $w['api'] && $w['id'] !== '' ? smWatchThumb($w['id']) : ''];
    }
    if (!$items) {
        smFlash('error', t('Die Playlist ist noch leer.'));
        smRedirect(smUrl(['a' => 'playlists', 'id' => $pl['id']]));
    }
    $n = count($items);
    $i = max(0, min($n - 1, (int)($_GET['i'] ?? 0)));
    // Nur YouTube-Videos (auch mit Playlist-Anhang im Link, gespielt wird das Video): ein einziger Player für die ganze Liste,
    // er bleibt beim Weiterspringen stehen (Vollbild bleibt an). Der Player kennt höchstens 200 Titel: bei größeren Listen bekommt
    // er einen Ausschnitt, app.js lädt den nächsten Ausschnitt in denselben Player (data-own-all, data-own-off).
    $native = !array_filter($items, function ($it) { return !$it['w']['api'] || $it['w']['id'] === ''; });
    $off = 0;
    if ($native) {
        $ids = array_map(function ($it) { return $it['w']['id']; }, $items);
        if ($n > 200) $off = max(0, min($i - 20, $n - 200));
        $win = array_slice($ids, $off, 200);
        // Ein Player für alles: erstes Video in der Adresse, die übrigen als playlist=… (so beschreibt es YouTube)
        $qs = ['autoplay' => $i === $off ? 1 : 0, 'rel' => 0, 'playsinline' => 1, 'enablejsapi' => 1, 'playlist' => count($win) > 1 ? implode(',', array_slice($win, 1)) : null];
        $w = ['embed' => 'https://www.youtube-nocookie.com/embed/' . $win[0] . '?' . http_build_query(array_filter($qs, function ($v) { return $v !== null; })),
              'id' => $i > 0 ? $ids[$i] : '', 'list' => '', 'start' => 0, 'page' => 'https://www.youtube.com/watch?v=' . $ids[$i]] + $items[0]['w'];
    } else {
        $w = $items[$i]['w'];
    }
    $cur = $items[$i];
    $info = ['title' => $cur['title'], 'author' => $cur['author']];
    if ($info['title'] === '') $info = smWatchOembed($cur['w']);
    $GLOBALS['sm_csp_frames'] = [$w['frame']];
    $name = smWatchNames()[$cur['w']['svc']] ?? $cur['w']['svc'];
    $own = ['id' => $pl['id'], 'name' => $pl['name'], 'native' => $native, 'off' => $off, 'all' => $native && $n > 200 ? $ids : [], 'i' => $i, 'n' => $n, 'items' => $items,
            'base' => smUrl(['a' => 'watch', 'pl' => $pl['id']]), 'path' => smPlFolderLabel(smPlFolders($uid), $pl['folder'])];
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    smRender('watch', ['me' => $me, 'prefs' => smPrefs($me), 'w' => $w, 'info' => $info, 'items' => [], 'listTitle' => $pl['name'], 'svcName' => $name,
                       'own' => $own, 'plPick' => smPlPicker($uid), 'title' => ($info['title'] !== '' ? $info['title'] : $pl['name']) . ' – ' . smSiteName()]);
}
