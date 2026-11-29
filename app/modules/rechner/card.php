<?php defined('SM_VERSION') || exit;
/** Werkzeug „Rechner“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Rechner')) ?></p>
        <p class="ia__expr"><?= h($c['expr']) ?> =</p>
        <p class="ia__big"><output><?= h($c['result']) ?></output>
<?php if ($c['value'] !== ''): ?> <button type="button" class="btn btn--small" data-copy-text="<?= h($c['result']) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button><?php endif; ?></p>
        <p class="ia__hint muted small"><?= h(t('Grundrechenarten, Klammern, Potenzen (^), Wurzel (sqrt), Prozent: „200 + 19%“, „15% von 80“. Komma und Punkt gehen beide.')) ?></p>
