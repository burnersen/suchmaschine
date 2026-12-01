<?php defined('SM_VERSION') || exit;
/** Eigene Playlists: Ordner (beliebig tief) und Playlists, eine Playlist mit ihren Titeln, „Zu welcher Playlist?“ */
$names = smWatchNames();
$crumbs = smPlPath($folders, $f);
$folderUrl = function (int $id): string { return smUrl(['a' => 'playlists', 'f' => $id ?: null]); };
$count = function (int $id) use ($folders, $lists): string {
    $nf = count(array_filter($folders, function ($x) use ($id) { return $x['parent'] === $id; }));
    $nl = count(array_filter($lists, function ($x) use ($id) { return $x['folder'] === $id; }));
    return implode(' · ', array_filter([$nf ? t('%d Ordner', $nf) : '', $nl === 1 ? t('1 Playlist') : ($nl ? t('%d Playlists', $nl) : '')])) ?: t('leer');
};
?>
<main class="page pl">
<?php if ($picker !== null): ?>
    <nav class="crumbs" aria-label="<?= h(t('Brotkrumen')) ?>"><a href="<?= h($back) ?>">← <?= h(t('Zurück')) ?></a></nav>
    <h1 class="page__title"><?= h(t('Zur Playlist hinzufügen')) ?></h1>
<?php $aw = smWatchParse($add); ?>
<?php if (!$aw): ?>
    <div class="alert alert--error"><?= h(t('Diesen Link kann der Player nicht abspielen. Es gehen Links von YouTube, YouTube Music, Vimeo, Dailymotion, Twitch, SoundCloud, Spotify, Arte und PeerTube.')) ?></div>
<?php else: ?>
    <p class="pl__what"><strong><?= h($addTitle !== '' ? $addTitle : smHost((string)parse_url($add, PHP_URL_HOST))) ?></strong><br>
        <small class="muted"><?= h(implode(' · ', array_filter([$addAuthor, $names[$aw['svc']] ?? '']))) ?></small></p>
<?php $plPick = $picker; $plUrl = $add; $plTitle = $addTitle; $plAuthor = $addAuthor; $plBack = $back; require __DIR__ . '/_pladd.php'; ?>
<?php endif; ?>

<?php elseif ($list !== null): ?>
    <nav class="crumbs" aria-label="<?= h(t('Brotkrumen')) ?>">
        <a href="<?= h($folderUrl(0)) ?>" data-load><?= h(t('Playlists')) ?></a>
<?php foreach ($crumbs as $c): ?>
        <span aria-hidden="true">›</span> <a href="<?= h($folderUrl($c['id'])) ?>" data-load><?= h($c['name']) ?></a>
<?php endforeach; ?>
    </nav>
    <h1 class="page__title pl__title">🎵 <?= h($list['name']) ?> <small class="muted"><?= h(count($items) === 1 ? t('1 Titel') : t('%d Titel', count($items))) ?></small></h1>
    <div class="pl__acts">
<?php if ($items): ?>
        <a class="btn btn--primary" href="<?= h(smUrl(['a' => 'watch', 'pl' => $list['id']])) ?>">▶ <?= h(t('Abspielen')) ?></a>
<?php endif; ?>
        <details class="pl__edit">
            <summary class="btn"><?= h(t('Bearbeiten')) ?></summary>
            <div class="pl__editbox">
                <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $list['id'] ?>">
                    <label class="field"><span><?= h(t('Name')) ?></span><input type="text" name="name" maxlength="80" value="<?= h($list['name']) ?>" required></label>
                    <button type="submit" name="do" value="renlist" class="btn"><?= h(t('Umbenennen')) ?></button></form>
                <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $list['id'] ?>">
                    <label class="field"><span><?= h(t('Liegt im Ordner')) ?></span><select name="to">
<?php foreach (smPlFolderOptions($folders) as $fid => $label): ?>
                        <option value="<?= (int)$fid ?>"<?= $fid === $list['folder'] ? ' selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?>
                    </select></label>
                    <button type="submit" name="do" value="movelist" class="btn"><?= h(t('Verschieben')) ?></button></form>
                <form method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>" data-confirm="<?= h(t('Die Playlist „%s“ mit allen Titeln löschen?', $list['name'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $list['id'] ?>">
                    <button type="submit" name="do" value="dellist" class="btn btn--danger"><?= h(t('Playlist löschen')) ?></button></form>
            </div>
        </details>
    </div>

    <form class="pladd__row pl__addlink" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?>
        <input type="hidden" name="do" value="add"><input type="hidden" name="id" value="<?= $list['id'] ?>">
        <label class="field"><span><?= h(t('Link hinzufügen')) ?></span>
            <input type="url" name="u" inputmode="url" autocapitalize="off" autocomplete="off" spellcheck="false" placeholder="https://www.youtube.com/watch?v=…" required></label>
        <button type="submit" class="btn"><?= h(t('Hinzufügen')) ?></button>
    </form>
    <p class="muted small"><?= h(t('Links von YouTube, YouTube Music, Vimeo, Dailymotion, Twitch, SoundCloud, Spotify, Arte und PeerTube. Schneller geht es mit „Zur Playlist“ im Player oder im Menü ⋮ eines Videos in den Suchergebnissen.')) ?></p>

<?php if (!$items): ?>
    <p class="muted"><?= h(t('Noch leer.')) ?></p>
<?php else: ?>
    <ol class="pl__items">
<?php foreach ($items as $n => $it): $iw = smWatchParse($it['url']); $th = smPlThumb($it['url']); ?>
        <li class="pl__item" id="t<?= $it['id'] ?>">
            <a class="witem pl__play" href="<?= h(smUrl(['a' => 'watch', 'pl' => $list['id'], 'i' => $n ?: null])) ?>" title="<?= h(t('Ab hier abspielen')) ?>">
                <span class="witem__n"><?= $n + 1 ?></span>
                <span class="witem__thumb"><?php if ($th !== ''): ?><img src="<?= h($th) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="pl__svc"><?= h(mb_substr($names[$iw['svc'] ?? ''] ?? '?', 0, 2)) ?></span><?php endif; ?></span>
                <span class="witem__text"><span class="witem__title"><?= h($it['title'] !== '' ? $it['title'] : $it['url']) ?></span>
                    <span class="witem__by"><?= h(implode(' · ', array_filter([$it['author'], $names[$iw['svc'] ?? ''] ?? '']))) ?></span></span>
            </a>
            <form class="pl__itemacts" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?>
                <input type="hidden" name="id" value="<?= $list['id'] ?>"><input type="hidden" name="item" value="<?= $it['id'] ?>">
                <button type="submit" name="do" value="itemup" class="iconbtn" title="<?= h(t('Nach oben')) ?>" aria-label="<?= h(t('Nach oben')) ?>"<?= $n === 0 ? ' disabled' : '' ?>>↑</button>
                <button type="submit" name="do" value="itemdown" class="iconbtn" title="<?= h(t('Nach unten')) ?>" aria-label="<?= h(t('Nach unten')) ?>"<?= $n === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
                <button type="submit" name="do" value="itemdel" class="iconbtn" title="<?= h(t('Aus der Playlist nehmen')) ?>" aria-label="<?= h(t('Aus der Playlist nehmen')) ?>">✕</button>
            </form>
        </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php else: ?>
    <nav class="crumbs" aria-label="<?= h(t('Brotkrumen')) ?>">
<?php if ($f): ?>
        <a href="<?= h($folderUrl(0)) ?>" data-load><?= h(t('Playlists')) ?></a>
<?php foreach (array_slice($crumbs, 0, -1) as $c): ?>
        <span aria-hidden="true">›</span> <a href="<?= h($folderUrl($c['id'])) ?>" data-load><?= h($c['name']) ?></a>
<?php endforeach; ?>
<?php endif; ?>
    </nav>
    <h1 class="page__title pl__title"><?= $f ? '📁 ' . h($folders[$f]['name']) : h(t('Meine Playlists')) ?></h1>
<?php if (!$f): ?>
    <p class="muted"><?= h(t('Deine eigenen Playlists, in Ordnern so tief sortiert, wie du magst. Gespielt wird im Player der Suchmaschine, ohne zu YouTube zu wechseln.')) ?></p>
<?php endif; ?>
<?php
$subF = smPlSort(array_values(array_filter($folders, function ($x) use ($f) { return $x['parent'] === $f; })));
$subL = smPlSort(array_values(array_filter($lists, function ($x) use ($f) { return $x['folder'] === $f; })));
?>
<?php if (!$subF && !$subL): ?>
    <p class="muted"><?= h($f ? t('Dieser Ordner ist leer.') : t('Noch keine Playlists. Lege unten eine an oder tippe im Player auf „Zur Playlist“.')) ?></p>
<?php else: ?>
    <ul class="pl__rows">
<?php foreach ($subF as $x): ?>
        <li><a class="pl__row" href="<?= h($folderUrl($x['id'])) ?>" data-load><span class="pl__ico" aria-hidden="true">📁</span>
            <span class="pl__name"><strong><?= h($x['name']) ?></strong><small class="muted"><?= h($count($x['id'])) ?></small></span></a></li>
<?php endforeach; ?>
<?php foreach ($subL as $x): ?>
        <li><a class="pl__row" href="<?= h(smUrl(['a' => 'playlists', 'id' => $x['id']])) ?>" data-load><span class="pl__ico" aria-hidden="true">🎵</span>
            <span class="pl__name"><strong><?= h($x['name']) ?></strong><small class="muted"><?= h($x['n'] === 1 ? t('1 Titel') : t('%d Titel', $x['n'])) ?></small></span></a>
<?php if ($x['n']): ?>
            <a class="btn btn--small btn--primary pl__go" href="<?= h(smUrl(['a' => 'watch', 'pl' => $x['id']])) ?>" aria-label="<?= h(t('„%s“ abspielen', $x['name'])) ?>">▶</a>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>

    <div class="pl__new">
        <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="f" value="<?= $f ?>">
            <label class="field"><span><?= h(t('Neue Playlist')) ?></span><input type="text" name="name" maxlength="80" placeholder="<?= h(t('z. B. Sitztanz')) ?>" required></label>
            <button type="submit" name="do" value="newlist" class="btn btn--primary"><?= h(t('Anlegen')) ?></button></form>
        <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="f" value="<?= $f ?>">
            <label class="field"><span><?= h($f ? t('Neuer Unterordner') : t('Neuer Ordner')) ?></span><input type="text" name="name" maxlength="80" placeholder="<?= h(t('z. B. Arbeit')) ?>" required></label>
            <button type="submit" name="do" value="newfolder" class="btn"><?= h(t('Anlegen')) ?></button></form>
    </div>

<?php if ($f): ?>
    <details class="pl__edit">
        <summary class="btn btn--small"><?= h(t('Ordner bearbeiten')) ?></summary>
        <div class="pl__editbox">
            <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $f ?>">
                <label class="field"><span><?= h(t('Name')) ?></span><input type="text" name="name" maxlength="80" value="<?= h($folders[$f]['name']) ?>" required></label>
                <button type="submit" name="do" value="renfolder" class="btn"><?= h(t('Umbenennen')) ?></button></form>
            <form class="pladd__row" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $f ?>">
                <label class="field"><span><?= h(t('Liegt in')) ?></span><select name="to">
<?php foreach (smPlFolderOptions($folders, $f) as $fid => $label): ?>
                    <option value="<?= (int)$fid ?>"<?= $fid === $folders[$f]['parent'] ? ' selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?>
                </select></label>
                <button type="submit" name="do" value="movefolder" class="btn"><?= h(t('Verschieben')) ?></button></form>
            <form method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>" data-confirm="<?= h(t('Den Ordner „%s“ löschen? Was drin ist, bleibt erhalten und rutscht eine Ebene höher.', $folders[$f]['name'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= $f ?>">
                <button type="submit" name="do" value="delfolder" class="btn btn--danger"><?= h(t('Ordner löschen')) ?></button></form>
        </div>
    </details>
<?php endif; ?>
<?php endif; ?>
</main>
