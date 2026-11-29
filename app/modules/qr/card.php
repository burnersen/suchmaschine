<?php defined('SM_VERSION') || exit;
/** Werkzeug „QR-Studio“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('QR-Code')) ?></p>
        <div class="ia__qr"><img src="<?= h(smUrl(['a' => 'qr', 'd' => $c['text']])) ?>" alt="<?= h(t('QR-Code für %s', $c['text'])) ?>" width="220" height="220"></div>
        <p class="ia__qrtext"><?= h(mb_substr($c['text'], 0, 200)) ?></p>
        <p><a class="btn btn--small" href="<?= h(smUrl(['a' => 'qr', 'd' => $c['text'], 'dl' => '1'])) ?>" download="qr-code.svg"><?= h(t('Als SVG herunterladen')) ?></a>
            <a class="btn btn--small btn--ghost" href="<?= h(smToolUrl('qr', ['qr' => $c['text']])) ?>"><?= h(t('Bearbeiten')) ?></a></p>
        <p class="muted small"><?= h(t('Wird auf diesem Server erzeugt, kein fremder Dienst sieht den Inhalt.')) ?></p>
