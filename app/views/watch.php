<?php defined('SM_VERSION') || exit;
/** Video oder Musik hier abspielen: Player des Dienstes, bei YouTube-Playlists eine eigene Liste zum Auswählen (gesteuert in app.js) */
$yt = $w['api'];
$own = $own ?? null;
$native = $own && $own['native'];        // eigene Playlist, nur YouTube: ein Player mit der ganzen Liste
$step = $own && !$own['native'];         // eigene Playlist, gemischt: ein Titel pro Seite
$hasList = ($yt && $w['list'] !== '') || $own;
$origin = (string)preg_replace('~^(https?://[^/]+).*$~', '$1', smOrigin());
// YouTube: eigenes Vollbild statt dem von YouTube (das verlässt YouTube am Ende jedes Titels), app.js nimmt fs=0 wieder raus, wo es kein Vollbild für Elemente gibt (iPhone)
$src = $w['embed'] . ($yt ? '&fs=0&origin=' . rawurlencode($origin) : '');
$heading = $info['title'] !== '' ? $info['title'] : $svcName;
$ico = function (string $d): string { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $d . '"/></svg>'; };
?>
<main class="watch<?= $hasList ? ' watch--list' : '' ?><?= $w['audio'] ? ' watch--audio' : '' ?>" data-watch<?= $yt ? ' data-api' : '' ?>
      data-list="<?= h($hasList ? $w['list'] : '') ?>" data-vid="<?= h($w['id']) ?>" data-page="<?= h($w['page']) ?>"<?php if ($own): ?> data-own="pl<?= $own['id'] ?>" data-own-ids="<?= h(implode(',', array_map(function ($it) { return (int)$it['id']; }, $own['items']))) ?>"<?php endif; ?>
<?php if ($native): ?>      data-start="<?= $own['i'] - $own['off'] ?>"<?php if ($own['all']): ?> data-own-all="<?= h(implode(',', $own['all'])) ?>" data-own-off="<?= $own['off'] ?>"<?php endif; ?>

<?php elseif ($step): ?>      data-own-step data-own-base="<?= h($own['base']) ?>" data-own-i="<?= $own['i'] ?>" data-own-n="<?= $own['n'] ?>" data-own-svc="<?= h($own['items'][$own['i']]['w']['svc']) ?>" data-own-sub="<?= $w['list'] !== '' ? '1' : '' ?>"
<?php endif; ?>
      data-titles="<?= h(smUrl(['a' => 'watch', 'titles' => '1'])) ?>"
      data-label-blocked="<?= h(t('Dieses Video lässt sich nur bei YouTube abspielen, der Kanal hat es auf anderen Seiten gesperrt.')) ?>"
      data-label-stuck="<?= h(t('Es geht nicht von selbst weiter. Tippe auf „Weiter“ oder drücke N.')) ?>"
      data-label-realon="<?= h(t('echter Pegel')) ?>" data-label-realnoaudio="<?= h(t('Ohne Ton geteilt: beim Teilen den Haken bei „Audio teilen“ setzen.')) ?>"
      data-label-debug="<?= h(t('Diagnose')) ?>" data-label-copylog="<?= h(t('Protokoll kopieren')) ?>" data-version="<?= h(SM_VERSION) ?>"
      data-label-ap-firefox="<?= h(t('Firefox spielt hier nur stumm von selbst ab, darum startet der nächste Titel nicht. So geht es: links neben der Adresse auf das Symbol klicken (Schloss oder durchgestrichenes Play), bei „Automatische Wiedergabe“ „Audio und Video erlauben“ wählen, Seite neu laden.')) ?>"
      data-label-ap-other="<?= h(t('Dein Browser spielt hier nur stumm von selbst ab, darum startet der nächste Titel nicht. Erlaube in den Einstellungen der Seite (Symbol links neben der Adresse) die automatische Wiedergabe mit Ton und lade die Seite neu.')) ?>"
      data-label-ap-close="<?= h(t('Hinweis ausblenden')) ?>"
      data-label-play="<?= h(t('Weiter abspielen')) ?>" data-label-play-hint="<?= h(t('Der Browser hat das automatische Abspielen gestoppt.')) ?>"
      data-label-gone="<?= h(t('Dieses Video gibt es nicht mehr oder es ist privat.')) ?>"
      data-label-error="<?= h(t('YouTube hat das Video hier nicht geladen (Fehler %s).')) ?>"
      data-label-skip="<?= h(t('Nicht abspielbar, weiter mit dem nächsten …')) ?>"
      data-label-ytonly="<?= h(t('nur auf YouTube')) ?>" data-label-video="<?= h(t('Video %s')) ?>"
      data-label-go="<?= h(t('Bei YouTube ansehen')) ?> ↗" data-label-resume="<?= h(t('Weiter bei Nr. %s')) ?>" data-label-spot="<?= h(t('Weiter bei %s')) ?>">
    <div class="watch__main">
        <div class="watch__frame" data-watch-frame>
            <iframe src="<?= h($src) ?>" title="<?= h($heading) ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write"
                    allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </div>
        <div class="watch__info">
            <h1 class="watch__title" data-watch-title><?= h($heading) ?></h1>
            <p class="watch__meta"><span data-watch-author><?= h($info['author']) ?></span><span class="watch__svc"><?= h($svcName) ?></span></p>
            <div class="watch__acts">
                <a class="btn btn--small" href="<?= h($w['page']) ?>" target="_blank" rel="noopener noreferrer" data-watch-page><?= h(t('Bei %s ansehen', $svcName)) ?> ↗</a>
                <button type="button" class="btn btn--small" data-copy-text="<?= h($w['page']) ?>" data-done="<?= h(t('Kopiert')) ?>" data-watch-copy><?= h(t('Link kopieren')) ?></button>
                <a class="btn btn--small" href="<?= h(smBase()) ?>" data-load><?= h(t('Neue Suche')) ?></a>
<?php if ($own): ?>
                <form hidden method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>" data-own-form><?= smCsrfField($me) ?><input type="hidden" name="id" value="<?= (int)$own['id'] ?>"></form>
<?php endif; ?>
<?php if (!empty($plPick)): ?>
                <details class="watch__pl">
                    <summary class="btn btn--small">➕ <?= h(t('Zur Playlist')) ?></summary>
                    <div class="watch__plbox">
<?php $plUrl = $yt && $w['id'] !== '' ? 'https://www.youtube.com/watch?v=' . $w['id'] : $w['page'];
      if ($native) $plUrl = 'https://www.youtube.com/watch?v=' . $own['items'][$own['i']]['w']['id'];
      elseif ($step) $plUrl = $own['items'][$own['i']]['url'];
      $plTitle = $info['title']; $plAuthor = $info['author']; $plBack = smSelf(); require __DIR__ . '/_pladd.php'; ?>
                        <a class="small" href="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= h(t('Meine Playlists')) ?> →</a>
                    </div>
                </details>
<?php endif; ?>
<?php if ($yt): ?>
                <button type="button" class="btn btn--small" data-watch-full title="<?= h(t('Vollbild (Taste F)')) ?>">⛶ <?= h(t('Vollbild')) ?></button>
                <label class="watch__sleep" title="<?= h(t('Schlaftimer')) ?>"><span aria-hidden="true">🌙</span><span class="sr"><?= h(t('Schlaftimer')) ?></span>
                    <select data-watch-sleep>
                        <option value=""><?= h(t('Schlaftimer aus')) ?></option>
<?php foreach ([15, 30, 45, 60, 90] as $m): ?>
                        <option value="<?= $m ?>"><?= h(t('in %s Minuten', (string)$m)) ?></option>
<?php endforeach; ?>
                        <option value="end"><?= h(t('am Ende des Titels')) ?></option>
                    </select></label>
                <button type="button" class="btn btn--small" data-watch-viz aria-pressed="false" title="<?= h(t('Bewegte Grafik zur Musik (Taste V)')) ?>">〰 <?= h(t('Visualizer')) ?></button>
                <label class="watch__sleep" data-watch-vizwrap hidden><span class="sr"><?= h(t('Stil')) ?></span>
                    <select data-watch-vizstyle>
<?php foreach (['bars' => t('Balken'), 'led' => t('Pegel (LED)'), 'mirror' => t('Spiegel'), 'wave' => t('Welle'), 'circle' => t('Kreis'), 'rings' => t('Ringe'), 'stars' => t('Sternenflug'), 'hills' => t('Berge'), 'tunnel' => t('Tunnel'), 'fall' => t('Wasserfall'), 'bloom' => t('Blüte'), 'fireworks' => t('Feuerwerk'), 'laser' => t('Laser')] as $k => $v): ?>
                        <option value="<?= $k ?>"><?= h($v) ?></option>
<?php endforeach; ?>
                    </select></label>
                <button type="button" class="btn btn--small" data-watch-vizreal aria-pressed="false" hidden title="<?= h(t('Echter Pegel: Der Browser fragt, ob er den Ton dieses Tabs teilen darf. Haken bei „Audio teilen“ setzen. Der Ton bleibt in deinem Browser.')) ?>">🎚 <?= h(t('Echt')) ?></button>
                <button type="button" class="btn btn--small" data-watch-blind aria-pressed="false" title="<?= h(t('Nur hören: Bild aus, YouTube lädt dann nur ein kleines Bild (Taste B)')) ?>">🎧 <?= h(t('Bild aus')) ?></button>
                <button type="button" class="btn btn--small" data-watch-dbg aria-pressed="false" title="<?= h(t('Protokoll für die Fehlersuche unter dem Player')) ?>">🐞 <?= h(t('Diagnose')) ?></button>
<?php endif; ?>
            </div>
<?php if ($yt): ?>
            <button type="button" class="btn btn--small watch__spot" data-watch-spot hidden></button>
            <details class="watch__keys" data-watch-keys>
                <summary><?= h(t('Tasten')) ?> <kbd>?</kbd></summary>
                <dl>
                    <dt><kbd>←</kbd> <kbd>→</kbd></dt><dd><?= h(t('30 Sekunden zurück und vor')) ?></dd>
                    <dt><kbd>Shift</kbd> + <kbd>←</kbd> <kbd>→</kbd></dt><dd><?= h(t('10 Sekunden')) ?></dd>
                    <dt><kbd>Strg</kbd> + <kbd>←</kbd> <kbd>→</kbd></dt><dd><?= h(t('5 Sekunden')) ?></dd>
                    <dt><kbd>↑</kbd> <kbd>↓</kbd></dt><dd><?= h(t('lauter und leiser (mit Shift in kleinen Schritten)')) ?></dd>
                    <dt><kbd>Leertaste</kbd> <kbd>K</kbd></dt><dd><?= h(t('Pause und weiter')) ?></dd>
                    <dt><kbd>M</kbd></dt><dd><?= h(t('stumm')) ?></dd>
                    <dt><kbd>N</kbd> <kbd>P</kbd></dt><dd><?= h(t('nächstes und vorheriges Video')) ?></dd>
                    <dt><kbd>0</kbd> … <kbd>9</kbd></dt><dd><?= h(t('an die Stelle 0 % bis 90 %')) ?></dd>
                    <dt><kbd>&lt;</kbd> <kbd>&gt;</kbd></dt><dd><?= h(t('langsamer und schneller')) ?></dd>
                    <dt><kbd>F</kbd></dt><dd><?= h(t('Vollbild')) ?></dd>
                    <dt><kbd>V</kbd></dt><dd><?= h(t('Visualizer an und aus')) ?></dd>
                    <dt><kbd>B</kbd></dt><dd><?= h(t('Bild aus und wieder an')) ?></dd>
                </dl>
                <p class="muted small"><?= h(t('Nach einem Klick ins Video gelten die Tasten von YouTube. Ein Klick neben das Video, und diese hier gelten wieder.')) ?></p>
            </details>
<?php endif; ?>
<?php if ($w['svc'] === 'spotify'): ?>
            <p class="muted small"><?= h(t('Spotify spielt ganze Titel nur, wenn du in diesem Browser bei Spotify angemeldet bist, sonst 30 Sekunden.')) ?></p>
<?php endif; ?>
        </div>
    </div>
<?php if ($step): ?>
<?php $nextI = $own['i'] + 1 < $own['n'] ? $own['i'] + 1 : -1; ?>
    <aside class="watch__side" aria-label="<?= h(t('Playlist')) ?>">
        <div class="watch__head">
            <div class="watch__htext"><a href="<?= h(smUrl(['a' => 'playlists', 'id' => $own['id']])) ?>"><strong><?= h($own['name']) ?></strong></a>
                <span class="muted small"><?= h(implode(' · ', array_filter([($own['i'] + 1) . ' / ' . $own['n'], $own['path']]))) ?></span></div>
            <div class="watch__ctl">
                <a class="iconbtn" data-own-go="prev" href="<?= h($own['base'] . '&i=' . max(0, $own['i'] - 1)) ?>" title="<?= h(t('Zurück (Taste P)')) ?>" aria-label="<?= h(t('Zurück (Taste P)')) ?>"><?= $ico('M6 5v14M19 5 9 12l10 7z') ?></a>
                <a class="iconbtn" data-own-go="next" href="<?= h($own['base'] . '&i=' . max(0, $nextI)) ?>" title="<?= h(t('Weiter (Taste N)')) ?>" aria-label="<?= h(t('Weiter (Taste N)')) ?>"><?= $ico('M18 5v14M5 5l10 7-10 7z') ?></a>
                <button type="button" class="iconbtn" data-own-toggle="shuffle" aria-pressed="false" title="<?= h(t('Zufällige Reihenfolge')) ?>" aria-label="<?= h(t('Zufällige Reihenfolge')) ?>"><?= $ico('M4 7h3c5 0 5 10 10 10h3M4 17h3c2 0 3-1.5 4-3.5M13 9.5C14 8 15 7 17 7h3M17 4l3 3-3 3M17 14l3 3-3 3') ?></button>
                <button type="button" class="iconbtn" data-own-toggle="loop" aria-pressed="false" title="<?= h(t('Playlist wiederholen')) ?>" aria-label="<?= h(t('Playlist wiederholen')) ?>"><?= $ico('M17 3l3 3-3 3M20 6H8a4 4 0 0 0-4 4v1M7 21l-3-3 3-3M4 18h12a4 4 0 0 0 4-4v-1') ?></button>
            </div>
        </div>
        <input type="search" class="watch__find" data-own-find placeholder="<?= h(t('In der Playlist suchen')) ?>" aria-label="<?= h(t('In der Playlist suchen')) ?>" autocomplete="off">
        <ol class="watch__items" data-own-items>
<?php foreach ($own['items'] as $k => $it): ?>
            <li data-pid="<?= (int)$it['id'] ?>"><a class="witem<?= $k === $own['i'] ? ' is-current' : '' ?>" href="<?= h($own['base'] . ($k ? '&i=' . $k : '')) ?>"<?= $k === $own['i'] ? ' aria-current="true"' : '' ?>>
                <span class="witem__n"><?= $k + 1 ?></span>
                <span class="witem__thumb"><?php if ($it['thumb'] !== ''): ?><img src="<?= h($it['thumb']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="pl__svc"><?= h(mb_substr(smWatchNames()[$it['w']['svc']] ?? '?', 0, 2)) ?></span><?php endif; ?></span>
                <span class="witem__text"><span class="witem__title"><?= h($it['title'] !== '' ? $it['title'] : $it['url']) ?></span><span class="witem__by"><?= h(implode(' · ', array_filter([$it['author'], smWatchNames()[$it['w']['svc']] ?? '']))) ?></span></span>
            </a></li>
<?php endforeach; ?>
        </ol>
    </aside>
<?php elseif ($hasList): ?>
<?php if ($native) $items = array_map(function ($it) { return ['id' => $it['w']['id'], 'title' => $it['title'], 'author' => $it['author'], 'thumb' => $it['thumb']]; }, $own['items']); ?>
    <aside class="watch__side" aria-label="<?= h(t('Playlist')) ?>">
        <div class="watch__head">
            <div class="watch__htext"><?php if ($native): ?><a href="<?= h(smUrl(['a' => 'playlists', 'id' => $own['id']])) ?>"><strong><?= h($own['name']) ?></strong></a><?php else: ?><strong><?= h($listTitle !== '' ? $listTitle : t('Playlist')) ?></strong><?php endif; ?>
                <span class="muted small" data-watch-pos><?= $items ? h(t('%s Videos', (string)count($items))) : '' ?></span></div>
            <div class="watch__ctl">
                <button type="button" class="iconbtn" data-watch-cmd="previousVideo" title="<?= h(t('Zurück (Taste P)')) ?>" aria-label="<?= h(t('Zurück (Taste P)')) ?>"><?= $ico('M6 5v14M19 5 9 12l10 7z') ?></button>
                <button type="button" class="iconbtn" data-watch-cmd="nextVideo" title="<?= h(t('Weiter (Taste N)')) ?>" aria-label="<?= h(t('Weiter (Taste N)')) ?>"><?= $ico('M18 5v14M5 5l10 7-10 7z') ?></button>
                <button type="button" class="iconbtn" data-watch-toggle="shuffle" aria-pressed="false" title="<?= h(t('Zufällige Reihenfolge')) ?>" aria-label="<?= h(t('Zufällige Reihenfolge')) ?>"><?= $ico('M4 7h3c5 0 5 10 10 10h3M4 17h3c2 0 3-1.5 4-3.5M13 9.5C14 8 15 7 17 7h3M17 4l3 3-3 3M17 14l3 3-3 3') ?></button>
                <button type="button" class="iconbtn" data-watch-toggle="loop" aria-pressed="false" title="<?= h(t('Playlist wiederholen')) ?>" aria-label="<?= h(t('Playlist wiederholen')) ?>"><?= $ico('M17 3l3 3-3 3M20 6H8a4 4 0 0 0-4 4v1M7 21l-3-3 3-3M4 18h12a4 4 0 0 0 4-4v-1') ?></button>
            </div>
        </div>
        <input type="search" class="watch__find" data-watch-find placeholder="<?= h(t('In der Playlist suchen')) ?>" aria-label="<?= h(t('In der Playlist suchen')) ?>" autocomplete="off">
        <button type="button" class="btn btn--small watch__resume" data-watch-resume hidden></button>
        <ol class="watch__items" data-watch-items>
<?php foreach ($items as $i => $it): ?>
            <li><button type="button" class="witem" data-i="<?= $i ?>" data-id="<?= h($it['id']) ?>">
                <span class="witem__n"><?= $i + 1 ?></span>
                <span class="witem__thumb"><?php if ($it['thumb'] !== ''): ?><img src="<?= h($it['thumb']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?></span>
                <span class="witem__text"><span class="witem__title"><?= h($it['title']) ?></span><span class="witem__by"><?= h($it['author']) ?></span></span>
            </button></li>
<?php endforeach; ?>
        </ol>
<?php if (!$items): ?>
        <p class="muted small watch__wait" data-watch-wait><?= h(t('Die Liste kommt, sobald der Player geladen ist …')) ?></p>
<?php endif; ?>
    </aside>
<?php endif; ?>
</main>
