<?php defined('SM_VERSION') || exit;
/** Aus dem Teilen-Menü des Geräts: Was soll mit der geteilten Adresse passieren? */
$host = smHost((string)parse_url($u, PHP_URL_HOST));
// Video oder Musik, die der eigene Player kann (YouTube, Vimeo, SoundCloud …): „Abspielen“ steht ganz oben
$watch = $me ? smWatchParse($u) : null;
?>
<main class="page page--narrow share">
    <h1 class="page__title"><?= h(!empty($pasted) ? t('Link') : t('Geteilter Link')) ?></h1>
    <p class="share__url"><strong><?= h($host) ?></strong><br><small class="muted"><?= h(mb_strimwidth($u, 0, 140, '…')) ?></small></p>
    <div class="share__acts">
<?php if ($watch): ?>
        <a class="btn btn--primary btn--wide" href="<?= h(smUrl(['a' => 'watch', 'u' => $u])) ?>">▶ <?= h(t('Abspielen')) ?></a>
        <a class="btn btn--wide" href="<?= h(smUrl(['a' => 'playlists', 'add' => $u, 'back' => smUrl(['a' => 'watch', 'u' => $u])])) ?>">➕ <?= h(t('Zur Playlist hinzufügen')) ?></a>
<?php endif; ?>
<?php // Direkter Link zu einer Videodatei: im Video-Werkzeug abspielen oder schneiden (das stellt http selbst auf https um)
$isVideo = (bool)preg_match('~\.(mp4|m4v|mov|webm|mkv)$~i', (string)parse_url($u, PHP_URL_PATH)) && smToolInfo('video') && smToolAllowed('video', $me);
if ($isVideo): ?>
        <a class="btn btn--primary btn--wide" href="<?= h(smToolUrl('video', ['u' => $u])) ?>">🎬 <?= h(t('Video abspielen oder schneiden')) ?></a>
<?php endif; ?>
<?php if ($me): ?>
        <a class="btn<?= $isVideo || $watch ? '' : ' btn--primary' ?> btn--wide" href="<?= h(smUrl(['a' => 'read', 'u' => $u])) ?>">📖 <?= h(t('Ohne Werbung lesen und drucken')) ?></a>
<?php if (smImgProxyOn()): ?>
        <a class="btn btn--wide" href="<?= h(smUrl(['a' => 'pics', 'u' => $u])) ?>">🖼️ <?= h(t('Bilder dieser Seite groß ansehen')) ?></a>
<?php endif; ?>
<?php else: ?>
        <a class="btn<?= $isVideo ? '' : ' btn--primary' ?> btn--wide" href="<?= h(smUrl(['a' => 'login', 'next' => smUrl(['a' => 'read', 'u' => $u])])) ?>">📖 <?= h(t('Anmelden und ohne Werbung lesen')) ?></a>
<?php endif; ?>
<?php if (smToolInfo('kurzlinks')): ?>
        <a class="btn btn--wide" href="<?= h(smToolUrl('kurzlinks', ['url' => $u])) ?>">🔗 <?= h(t('Kurzlink machen')) ?></a>
<?php endif; ?>
        <a class="btn btn--wide" href="<?= h($u) ?>" rel="noopener noreferrer">↗ <?= h(t('Seite öffnen')) ?></a>
<?php if (!empty($pasted)): ?>
        <a class="btn btn--wide" href="<?= h(smUrl(['q' => $u, 'web' => '1'])) ?>" data-load>🔎 <?= h(t('Danach suchen')) ?></a>
<?php endif; ?>
    </div>
</main>
