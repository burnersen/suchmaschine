<?php defined('SM_VERSION') || exit; $vEmbed = !empty($prefs['embed']) ? smVideoEmbed($v['url']) : ''; ?>
        <article class="video has-menu" data-res<?= $vEmbed !== '' ? ' data-embed="' . h($vEmbed) . '" data-embed-title="' . h($v['title']) . '"' : '' ?>>
<?php $r = $v + ['rank' => 0]; if ($v['host'] !== '') require __DIR__ . '/_resmenu.php'; ?>
            <a class="video__link" href="<?= h($v['url']) ?>"<?= $rel . $target ?> data-res-link>
<?php if (!empty($prefs['thumbs_v'])): ?>
                <span class="card__thumb video__thumb"><?php if ($v['thumb']): ?><img src="<?= h($v['thumb']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
                    <span class="play" aria-hidden="true"></span><?php if ($v['duration']): ?><span class="dur"><?= h($v['duration']) ?></span><?php endif; ?></span>
<?php endif; ?>
                <span class="video__body">
                    <span class="video__title"><?= smHl($v['title']) ?></span>
                    <span class="video__meta"><?php $fav = $v['favicon']; $host = $v['host']; require __DIR__ . '/_fav.php'; ?><?= h(implode(' · ', array_filter([$v['host'], $v['creator'], $v['views'] ? t('%s Aufrufe', smNum($v['views'])) : '', $v['age'], empty($prefs['thumbs_v']) ? $v['duration'] : '']))) ?></span>
                    <span class="video__desc"><?= smHl($v['desc']) ?></span>
                </span>
            </a>
        </article>
