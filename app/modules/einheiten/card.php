<?php defined('SM_VERSION') || exit;
/** Werkzeug „Einheiten“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Einheiten umrechnen')) ?></p>
        <p class="ia__expr"><?= h($nf($c['value'])) ?> <?= h($c['from']) ?> =</p>
        <p class="ia__big"><output><?= h(smFmtNumber($c['result'], abs($c['result']) >= 100 ? 3 : 6)) ?></output> <?= h($c['to']) ?></p>
        <p class="ia__hint muted small"><?= h(t('Länge, Gewicht, Temperatur, Datenmengen, Volumen, Fläche, Geschwindigkeit und Zeit, z. B. „5 kg in lb“, „20 °C in F“, „1 GiB in MB“.')) ?></p>
