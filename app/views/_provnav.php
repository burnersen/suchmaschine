<?php defined('SM_VERSION') || exit;
/** Unterreiter unter Verwaltung → Suchdienste und → Verbrauch: ein Bereich pro freigeschaltetem Dienst ($tab, $psub, $navAll = mit „Übersicht“) */
$navItems = !empty($navAll) ? ['' => t('Übersicht')] : [];
foreach (smProvEnabled() as $sid) $navItems[$sid] = smProvName($sid, 'badge');
?>
<?php if ($navItems): ?>
    <div class="scope" role="group" aria-label="<?= h(t('Bereich')) ?>">
        <nav class="seg seg--links">
<?php foreach ($navItems as $k => $v): ?>
            <a href="<?= h(smUrl(['a' => 'admin', 'tab' => $tab, 'p' => $k !== '' ? $k : null])) ?>"<?= $k === $psub ? ' class="is-on" aria-current="page"' : '' ?>><?= h($v) ?></a>
<?php endforeach; ?>
        </nav>
    </div>
<?php endif; ?>
