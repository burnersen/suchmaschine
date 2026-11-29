<?php defined('SM_VERSION') || exit;
/** Werkzeug „Countdown“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Countdown bis %s', $c['label'])) ?></p>
        <p class="ia__big" data-countdown data-ts="<?= (int)$c['ts'] ?>" data-l-days="<?= h(t('Tage')) ?>" data-l-done="<?= h(t('Geschafft!')) ?>"><?= h(t('%d Tage', max(0, (int)ceil(($c['ts'] - time()) / 86400)))) ?></p>
        <p><?= h(smLongDate($c['ts'])) ?></p>
