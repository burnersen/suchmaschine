<?php defined('SM_VERSION') || exit;
/** Werkzeug „QR-Studio“: Ersatz ohne JavaScript. Zeigt den Code zu ?qr=… als Bild, erzeugt vom Server (?a=qr, app/lib/qr.php). */
$qr = mb_substr($g('qr'), 0, SM_QR_MAX);
if ($qr !== ''): ?>
        <div class="ia__qr"><img src="<?= h(smUrl(['a' => 'qr', 'd' => $qr])) ?>" alt="<?= h(t('QR-Code für %s', $qr)) ?>" width="240" height="240"></div>
<?php endif; ?>
