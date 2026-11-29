<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kurzlinks“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Kurzlink')) ?></p>
<?php if (!$me): ?>
        <p><?= h(t('Kurzlinks kann man nach dem Anmelden anlegen.')) ?></p>
<?php elseif (smSetting('shortener') !== '1'): ?>
        <p><?= h(t('Kurzlinks sind ausgeschaltet.')) ?></p>
<?php elseif ($c['url'] === ''): ?>
        <p><?= h(t('Bitte eine vollständige Adresse eingeben, z. B. https://example.org/seite.')) ?></p>
<?php else: ?>
        <p class="ia__expr"><?= h($c['url']) ?></p>
        <form method="post" action="<?= h(smToolUrl('kurzlinks')) ?>" class="ia__form"><?= smCsrfField($me) ?><input type="hidden" name="do" value="short_add"><input type="hidden" name="url" value="<?= h($c['url']) ?>">
            <button type="submit" class="btn btn--primary"><?= h(t('Kurzlink erstellen')) ?></button></form>
<?php endif; ?>
