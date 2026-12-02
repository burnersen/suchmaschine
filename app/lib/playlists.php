<?php
/* Suchmaschine – eigene Playlists im Konto (?a=playlists): Ordner beliebig tief verschachtelt, darin Playlists mit Videos und Musik
   von allen Diensten, die ?a=watch abspielen kann (YouTube, Vimeo, SoundCloud …). Gespeichert werden nur Adresse, Titel und Kanal.
   Abgespielt wird über ?a=watch&pl=<Nummer> (siehe smPageWatchList() in watch.php). */
defined('SM_VERSION') || exit;

const SM_PL_FOLDERS = 500;   // Ordner pro Konto
const SM_PL_LISTS = 1000;    // Playlists pro Konto
const SM_PL_ITEMS = 5000;    // Titel pro Playlist
const SM_PL_DEPTH = 10;      // so tief dürfen Ordner ineinander stecken

/** Name für Ordner und Playlists: Klartext, eine Zeile, höchstens 80 Zeichen ('' = ungültig) */
function smPlName($name): string
{
    $name = preg_replace('/\s+/u', ' ', smPlain(is_string($name) ? $name : ''));
    return trim(mb_substr((string)$name, 0, 80));
}

/** Alle Ordner des Kontos [id => ['id', 'parent', 'name']] */
function smPlFolders(int $uid): array
{
    $out = [];
    foreach (smQ('SELECT id, parent, name FROM pl_folders WHERE user_id = ?', [$uid])->fetchAll() as $r) {
        $out[(int)$r['id']] = ['id' => (int)$r['id'], 'parent' => (int)$r['parent'], 'name' => (string)$r['name']];
    }
    return $out;
}

/** Alle Playlists des Kontos mit Anzahl der Titel [id => ['id', 'folder', 'name', 'updated', 'n']] */
function smPlLists(int $uid): array
{
    $out = [];
    foreach (smQ('SELECT l.id, l.folder, l.name, l.updated, (SELECT COUNT(*) FROM pl_items i WHERE i.list_id = l.id) AS n FROM pl_lists l WHERE l.user_id = ?', [$uid])->fetchAll() as $r) {
        $out[(int)$r['id']] = ['id' => (int)$r['id'], 'folder' => (int)$r['folder'], 'name' => (string)$r['name'], 'updated' => (int)$r['updated'], 'n' => (int)$r['n']];
    }
    return $out;
}

/** Eine Playlist des Kontos oder null */
function smPlList(int $uid, int $id): ?array
{
    $r = $id > 0 ? smQ('SELECT id, folder, name, updated FROM pl_lists WHERE id = ? AND user_id = ?', [$id, $uid])->fetch() : false;
    return $r ? ['id' => (int)$r['id'], 'folder' => (int)$r['folder'], 'name' => (string)$r['name'], 'updated' => (int)$r['updated']] : null;
}

/** Titel einer Playlist in ihrer Reihenfolge */
function smPlItems(int $listId): array
{
    return array_map(function ($r) { return ['id' => (int)$r['id'], 'url' => (string)$r['url'], 'title' => (string)$r['title'], 'author' => (string)$r['author']]; },
        smQ('SELECT id, url, title, author FROM pl_items WHERE list_id = ? ORDER BY pos, id', [$listId])->fetchAll());
}

/** Weg von oben bis zum Ordner (Liste der Ordner, der gesuchte zuletzt). Hält auch bei kaputten Verweisen an. */
function smPlPath(array $folders, int $id): array
{
    $path = [];
    $seen = [];
    while ($id > 0 && isset($folders[$id]) && !isset($seen[$id])) {
        $seen[$id] = true;
        array_unshift($path, $folders[$id]);
        $id = $folders[$id]['parent'];
    }
    return $path;
}

/** „Arbeit / Lieder“ */
function smPlFolderLabel(array $folders, int $id): string
{
    return implode(' / ', array_column(smPlPath($folders, $id), 'name'));
}

/** Kennungen des Ordners und aller Ordner darunter */
function smPlSubtree(array $folders, int $id): array
{
    $out = [$id => true];
    do {
        $more = false;
        foreach ($folders as $f) if (!isset($out[$f['id']]) && isset($out[$f['parent']])) { $out[$f['id']] = true; $more = true; }
    } while ($more);
    return $out;
}

/** Wie tief der Teilbaum unter einem Ordner reicht (nur der Ordner selbst = 1) */
function smPlHeight(array $folders, int $id): int
{
    $h = 0;
    foreach (smPlSubtree($folders, $id) as $fid => $_) $h = max($h, count(smPlPath($folders, $fid)) - count(smPlPath($folders, $id)) + 1);
    return $h;
}

/** Auswahl für „in welchen Ordner?“: [id => „Arbeit / Lieder“], ganz oben 0. Ohne $skip und alles darunter (beim Verschieben eines Ordners). */
function smPlFolderOptions(array $folders, int $skip = 0): array
{
    $no = $skip > 0 ? smPlSubtree($folders, $skip) : [];
    $out = [];
    foreach ($folders as $f) if (!isset($no[$f['id']])) $out[$f['id']] = smPlFolderLabel($folders, $f['id']);
    uasort($out, 'strnatcasecmp');
    return [0 => t('Ganz oben (kein Ordner)')] + $out;
}

/** Auswahl aller Playlists: [id => „Arbeit / Lieder › Sitztanz“], nach Ordner und Name */
function smPlListOptions(array $folders, array $lists): array
{
    $out = [];
    foreach ($lists as $l) {
        $where = smPlFolderLabel($folders, $l['folder']);
        $out[$l['id']] = ($where !== '' ? $where . ' › ' : '') . $l['name'];
    }
    uasort($out, 'strnatcasecmp');
    return $out;
}

/** Nach Namen sortieren (natürlich, ohne Groß und Klein) */
function smPlSort(array $rows): array
{
    usort($rows, function ($a, $b) { return strnatcasecmp($a['name'], $b['name']) ?: $a['id'] <=> $b['id']; });
    return $rows;
}

/** Neuer Ordner. Liefert [id, Fehlertext]. */
function smPlFolderCreate(int $uid, int $parent, string $name): array
{
    $name = smPlName($name);
    if ($name === '') return [0, t('Bitte einen Namen eingeben.')];
    $folders = smPlFolders($uid);
    if ($parent !== 0 && !isset($folders[$parent])) return [0, t('Diesen Ordner gibt es nicht (mehr).')];
    if (count($folders) >= SM_PL_FOLDERS) return [0, t('Höchstens %d Ordner.', SM_PL_FOLDERS)];
    if (count(smPlPath($folders, $parent)) >= SM_PL_DEPTH) return [0, t('Ordner können höchstens %d Ebenen tief ineinander stecken.', SM_PL_DEPTH)];
    smQ('INSERT INTO pl_folders (user_id, parent, name, created) VALUES (?, ?, ?, ?)', [$uid, $parent, $name, time()]);
    return [(int)smDb()->lastInsertId(), ''];
}

/** Neue Playlist. Liefert [id, Fehlertext]. */
function smPlListCreate(int $uid, int $folder, string $name): array
{
    $name = smPlName($name);
    if ($name === '') return [0, t('Bitte einen Namen eingeben.')];
    if ($folder !== 0 && !isset(smPlFolders($uid)[$folder])) return [0, t('Diesen Ordner gibt es nicht (mehr).')];
    if ((int)smQ('SELECT COUNT(*) FROM pl_lists WHERE user_id = ?', [$uid])->fetchColumn() >= SM_PL_LISTS) return [0, t('Höchstens %d Playlists.', SM_PL_LISTS)];
    smQ('INSERT INTO pl_lists (user_id, folder, name, created, updated) VALUES (?, ?, ?, ?, ?)', [$uid, $folder, $name, time(), time()]);
    return [(int)smDb()->lastInsertId(), ''];
}

/** Ordner verschieben (nicht in sich selbst oder einen eigenen Unterordner). Fehlertext oder ''. */
function smPlFolderMove(int $uid, int $id, int $to): string
{
    $folders = smPlFolders($uid);
    if (!isset($folders[$id]) || ($to !== 0 && !isset($folders[$to]))) return t('Diesen Ordner gibt es nicht (mehr).');
    if (isset(smPlSubtree($folders, $id)[$to])) return t('Ein Ordner kann nicht in sich selbst oder einen seiner Unterordner.');
    if (count(smPlPath($folders, $to)) + smPlHeight($folders, $id) > SM_PL_DEPTH) return t('Ordner können höchstens %d Ebenen tief ineinander stecken.', SM_PL_DEPTH);
    smQ('UPDATE pl_folders SET parent = ? WHERE id = ? AND user_id = ?', [$to, $id, $uid]);
    return '';
}

/** Ordner löschen: Was drin ist (Ordner und Playlists), rutscht eine Ebene höher. Es geht also nichts verloren. */
function smPlFolderDelete(int $uid, int $id): void
{
    $f = smPlFolders($uid)[$id] ?? null;
    if (!$f) return;
    $pdo = smDb();
    $pdo->beginTransaction();
    smQ('UPDATE pl_folders SET parent = ? WHERE parent = ? AND user_id = ?', [$f['parent'], $id, $uid]);
    smQ('UPDATE pl_lists SET folder = ? WHERE folder = ? AND user_id = ?', [$f['parent'], $id, $uid]);
    smQ('DELETE FROM pl_folders WHERE id = ? AND user_id = ?', [$id, $uid]);
    $pdo->commit();
}

/** Playlist samt Titeln löschen */
function smPlListDelete(int $uid, int $id): void
{
    if (!smPlList($uid, $id)) return;
    smQ('DELETE FROM pl_items WHERE list_id = ?', [$id]);
    smQ('DELETE FROM pl_lists WHERE id = ? AND user_id = ?', [$id, $uid]);
}

/** Alles eines Kontos löschen (Konto wird gelöscht) */
function smPlDeleteUser(int $uid): void
{
    smQ('DELETE FROM pl_items WHERE list_id IN (SELECT id FROM pl_lists WHERE user_id = ?)', [$uid]);
    smQ('DELETE FROM pl_lists WHERE user_id = ?', [$uid]);
    smQ('DELETE FROM pl_folders WHERE user_id = ?', [$uid]);
}

/**
 * Titel ans Ende einer Playlist. Nur Links, die ?a=watch abspielen kann. Ohne Titel fragt der Server den Dienst (oEmbed).
 * Liefert Fehlertext oder ''.
 */
function smPlAdd(int $uid, int $listId, string $url, string $title = '', string $author = '', bool $lookup = true): string
{
    $url = trim($url);
    if (!preg_match('~^https?://~i', $url) && preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+/~i', $url)) $url = 'https://' . $url;
    $w = smWatchParse($url);
    if (!$w) return t('Diesen Link kann der Player nicht abspielen. Es gehen Links von YouTube, YouTube Music, Vimeo, Dailymotion, Twitch, SoundCloud, Spotify, Arte und PeerTube.');
    if (!smPlList($uid, $listId)) return t('Diese Playlist gibt es nicht (mehr).');
    $n = (int)smQ('SELECT COUNT(*) FROM pl_items WHERE list_id = ?', [$listId])->fetchColumn();
    if ($n >= SM_PL_ITEMS) return t('Höchstens %d Titel pro Playlist.', SM_PL_ITEMS);
    $title = mb_substr(smPlain($title), 0, 200);
    $author = mb_substr(smPlain($author), 0, 120);
    if ($title === '' && $lookup) {
        $info = smWatchOembed($w);
        $title = $info['title'];
        if ($author === '') $author = $info['author'];
    }
    $pos = (int)smQ('SELECT COALESCE(MAX(pos), 0) FROM pl_items WHERE list_id = ?', [$listId])->fetchColumn() + 1;
    smQ('INSERT INTO pl_items (list_id, pos, url, title, author, added) VALUES (?, ?, ?, ?, ?, ?)', [$listId, $pos, $url, $title, $author, time()]);
    smQ('UPDATE pl_lists SET updated = ? WHERE id = ?', [time(), $listId]);
    return '';
}

/** Gelöschte oder private YouTube-Videos still aus der Playlist nehmen. Liefert die übrigen Einträge. */
function smPlPrune(int $listId, array $items): array
{
    $byId = [];
    foreach ($items as $k => $it) {
        $w = smWatchParse((string)$it['url']);
        if ($w && in_array($w['svc'], ['youtube', 'ytmusic'], true) && $w['id'] !== '' && $w['list'] === '') $byId[$w['id']][] = $k;
    }
    if (!$byId) return $items;
    $gone = smWatchYtGone(array_keys($byId));
    if (!$gone) return $items;
    foreach ($gone as $id => $_) {
        foreach ($byId[$id] ?? [] as $k) {
            smQ('DELETE FROM pl_items WHERE id = ? AND list_id = ?', [$items[$k]['id'], $listId]);
            unset($items[$k]);
        }
    }
    return array_values($items);
}

/** Titel eine Stelle nach oben (-1) oder unten (+1) */
function smPlItemMove(int $listId, int $itemId, int $dir): void
{
    $ids = array_map('intval', smQ('SELECT id FROM pl_items WHERE list_id = ? ORDER BY pos, id', [$listId])->fetchAll(PDO::FETCH_COLUMN));
    $i = array_search($itemId, $ids, true);
    if ($i === false || !isset($ids[$i + $dir])) return;
    [$ids[$i], $ids[$i + $dir]] = [$ids[$i + $dir], $ids[$i]];
    $pdo = smDb();
    $pdo->beginTransaction();
    foreach ($ids as $p => $id) smQ('UPDATE pl_items SET pos = ? WHERE id = ?', [$p + 1, $id]);
    $pdo->commit();
}

/** Kleines Vorschaubild zu einem Titel ('' ohne): YouTube über den eigenen Bild-Proxy */
function smPlThumb(string $url): string
{
    $w = smWatchParse($url);
    return $w && $w['api'] && $w['id'] !== '' ? smWatchThumb($w['id']) : '';
}

/** Was im Menü „Zur Playlist“ steht: alle Playlists (zuletzt benutzte vorgewählt) und Ordner für eine neue */
function smPlPicker(int $uid): array
{
    $folders = smPlFolders($uid);
    $lists = smPlLists($uid);
    $last = 0;
    $at = -1;
    foreach ($lists as $l) if ($l['updated'] > $at) { $at = $l['updated']; $last = $l['id']; }
    return ['lists' => smPlListOptions($folders, $lists), 'folders' => smPlFolderOptions($folders), 'last' => $last];
}

/**
 * ?a=playlists
 *   ohne Angabe   oberste Ebene: Ordner und Playlists
 *   &f=Nummer     ein Ordner
 *   &id=Nummer    eine Playlist mit ihren Titeln
 *   &add=Link     „Zu welcher Playlist?“ (aus dem Menü eines Treffers), dazu &t=Titel, &au=Kanal, &back=Rücksprung
 */
function smPagePlaylists(array $me, bool $post = false): void
{
    $uid = (int)$me['id'];
    if ($post) smPlPost($uid);
    $folders = smPlFolders($uid);
    $lists = smPlLists($uid);
    $vars = ['me' => $me, 'prefs' => smPrefs($me), 'folders' => $folders, 'lists' => $lists, 'list' => null, 'items' => [], 'f' => 0, 'add' => '', 'picker' => null];
    if (isset($_GET['add'])) {
        $vars['add'] = trim((string)$_GET['add']);
        $vars['addTitle'] = mb_substr(smPlain((string)($_GET['t'] ?? '')), 0, 200);
        $vars['addAuthor'] = mb_substr(smPlain((string)($_GET['au'] ?? '')), 0, 120);
        $vars['back'] = smSafeNext((string)($_GET['back'] ?? ''));
        $vars['picker'] = smPlPicker($uid);
        $vars['title'] = t('Zur Playlist hinzufügen') . ' – ' . smSiteName();
    } elseif (isset($_GET['id'])) {
        $list = smPlList($uid, (int)$_GET['id']);
        if (!$list) {
            smFlash('error', t('Diese Playlist gibt es nicht (mehr).'));
            smRedirect(smUrl(['a' => 'playlists']));
        }
        $vars['list'] = $list;
        $vars['items'] = smPlPrune($list['id'], smPlItems($list['id']));
        $vars['f'] = $list['folder'];
        $vars['title'] = $list['name'] . ' – ' . smSiteName();
    } else {
        $f = (int)($_GET['f'] ?? 0);
        if ($f !== 0 && !isset($folders[$f])) smRedirect(smUrl(['a' => 'playlists']));
        $vars['f'] = $f;
        $vars['title'] = ($f ? $folders[$f]['name'] : t('Playlists')) . ' – ' . smSiteName();
    }
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    smRender('playlists', $vars);
}

/** Formulare von ?a=playlists und aus dem Menü „Zur Playlist“. Endet immer mit einer Weiterleitung. */
function smPlPost(int $uid): void
{
    $do = (string)($_POST['do'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $f = (int)($_POST['f'] ?? 0);
    $back = (string)($_POST['back'] ?? '');
    $toFolder = function (int $f): string { return smUrl(['a' => 'playlists', 'f' => $f ?: null]); };
    $toList = function (int $id): string { return smUrl(['a' => 'playlists', 'id' => $id]); };
    $err = function (string $e, string $to) { smFlash('error', $e); smRedirect($to); };

    switch ($do) {
        case 'newfolder':
            [$nid, $e] = smPlFolderCreate($uid, $f, (string)($_POST['name'] ?? ''));
            if ($e !== '') $err($e, $toFolder($f));
            smRedirect($toFolder($nid));
        case 'newlist':
            [$nid, $e] = smPlListCreate($uid, $f, (string)($_POST['name'] ?? ''));
            if ($e !== '') $err($e, $toFolder($f));
            smRedirect($toList($nid));
        case 'renfolder':
            $name = smPlName($_POST['name'] ?? '');
            if ($name !== '') smQ('UPDATE pl_folders SET name = ? WHERE id = ? AND user_id = ?', [$name, $id, $uid]);
            smRedirect($toFolder($id));
        case 'movefolder':
            $e = smPlFolderMove($uid, $id, (int)($_POST['to'] ?? 0));
            if ($e !== '') $err($e, $toFolder($id));
            smFlash('ok', t('Ordner verschoben.'));
            smRedirect($toFolder($id));
        case 'delfolder':
            $parent = smPlFolders($uid)[$id]['parent'] ?? 0;
            smPlFolderDelete($uid, $id);
            smFlash('ok', t('Ordner gelöscht. Was drin war, liegt jetzt eine Ebene höher.'));
            smRedirect($toFolder($parent));
        case 'renlist':
            $name = smPlName($_POST['name'] ?? '');
            if ($name !== '') smQ('UPDATE pl_lists SET name = ? WHERE id = ? AND user_id = ?', [$name, $id, $uid]);
            smRedirect($toList($id));
        case 'movelist':
            $to = (int)($_POST['to'] ?? 0);
            if ($to !== 0 && !isset(smPlFolders($uid)[$to])) $err(t('Diesen Ordner gibt es nicht (mehr).'), $toList($id));
            smQ('UPDATE pl_lists SET folder = ? WHERE id = ? AND user_id = ?', [$to, $id, $uid]);
            smFlash('ok', t('Playlist verschoben.'));
            smRedirect($toList($id));
        case 'dellist':
            $l = smPlList($uid, $id);
            smPlListDelete($uid, $id);
            smFlash('ok', t('Playlist gelöscht.'));
            smRedirect($toFolder($l['folder'] ?? 0));
        case 'add':
            // Aus dem Menü „Zur Playlist“: in eine vorhandene oder gleich in eine neue
            $url = (string)($_POST['u'] ?? '');
            $to = $back !== '' ? smSafeNext($back) : '';
            $newName = smPlName($_POST['newname'] ?? '');
            if ($newName !== '') {
                [$id, $e] = smPlListCreate($uid, $f, $newName);
                if ($e !== '') $err($e, $to ?: $toFolder($f));
            }
            // Ganze YouTube-Playlist: alle Video-IDs, die der Player gemeldet hat
            $all = !empty($_POST['allon']) ? array_values(array_unique(array_filter(explode(',', (string)($_POST['all'] ?? '')), function ($v) { return (bool)preg_match('/^[A-Za-z0-9_-]{11}$/', $v); }))) : [];
            // Vom Player kommen höchstens 200: die Playlist selbst vollständig holen
            $yl = (string)($_POST['yl'] ?? '');
            if ($all && preg_match('/^[A-Za-z0-9_-]{10,80}$/', $yl)) {
                $full = smWatchYtListIds($yl);
                if (count($full) > count($all)) $all = $full;
            }
            // Link mit YouTube-Playlist (aus der Suche, „Titel hinzufügen“, auch watch?v=…&list=…): in einzelne Titel auflösen. Mixe (RD…) nicht.
            if (!$all) {
                $u = trim($url);
                if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
                $w = smWatchParse($u);
                if ($w && in_array($w['svc'], ['youtube', 'ytmusic'], true) && $w['list'] !== '' && strpos($w['list'], 'RD') !== 0) $all = smWatchYtListIds($w['list']);
            }
            if (count($all) > 1) {
                $e = ''; $cnt = 0;
                foreach (array_slice($all, 0, SM_PL_ITEMS) as $v) {
                    $e = smPlAdd($uid, $id, 'https://www.youtube.com/watch?v=' . $v, '', '', false);
                    if ($e !== '') break;
                    $cnt++;
                }
                if ($cnt === 0 && $e !== '') $err($e, $to ?: ($id ? $toList($id) : $toFolder(0)));
                $l = smPlList($uid, $id);
                smFlash($e === '' ? 'ok' : 'error', t('%d Titel zu „%s“ hinzugefügt.', $cnt, $l['name'] ?? '') . ($e !== '' ? ' ' . $e : ''));
                smRedirect($to ?: $toList($id));
            }
            $e = smPlAdd($uid, $id, $url, (string)($_POST['t'] ?? ''), (string)($_POST['au'] ?? ''));
            if ($e !== '') $err($e, $to ?: ($id ? $toList($id) : $toFolder(0)));
            $l = smPlList($uid, $id);
            smFlash('ok', t('Zu „%s“ hinzugefügt.', $l['name'] ?? ''));
            smRedirect($to ?: $toList($id));
        case 'itemdel':
        case 'itemup':
        case 'itemdown':
            if (smPlList($uid, $id)) {
                $item = (int)($_POST['item'] ?? 0);
                if ($do === 'itemdel') smQ('DELETE FROM pl_items WHERE id = ? AND list_id = ?', [$item, $id]);
                else smPlItemMove($id, $item, $do === 'itemup' ? -1 : 1);
                smQ('UPDATE pl_lists SET updated = ? WHERE id = ?', [time(), $id]);
            }
            smRedirect($toList($id) . '#t' . (int)($_POST['item'] ?? 0));
    }
    smRedirect(smUrl(['a' => 'playlists']));
}
