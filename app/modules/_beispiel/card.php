<?php defined('SM_VERSION') || exit;
/** Werkzeug „Beispiel“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Text umgedreht')) ?></p>
        <p class="ia__big"><output><?= h($c['reversed']) ?></output>
            <button type="button" class="btn btn--small" data-copy-text="<?= h($c['reversed']) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></p>
        <p class="muted small"><?= h(t('%d Zeichen', mb_strlen($c['text']))) ?></p>
