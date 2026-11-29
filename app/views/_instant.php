<?php defined('SM_VERSION') || exit;
/**
 * Sofort-Antwort über der Seite. Kostet kein Guthaben. Darunter: trotzdem im Web suchen.
 * Den Inhalt zeichnet die card.php des Moduls, das die Antwort erkannt hat (app/modules/<id>/card.php).
 * Dort gibt es: $c = die Antwort, $q = die Anfrage, $me, $inTools = steht unter dem Formular des Werkzeugs, $nf = Zahl hübsch ausgeben
 */
$c = $instant;
$web = smUrl(['q' => $q, 'web' => '1']);
$nf = function (float $v): string { return smFmtNumber($v); };
?>
    <section class="ia ia--<?= h($c['type']) ?>" aria-live="polite">
<?php if (isset($c['module']) && !empty(smModules()[$c['module']]['has']['card'])): smModuleLib($c['module']); require smModulePath($c['module'], 'card.php'); else: switch ($c['type']):
case 'qr': ?>
        <p class="ia__label"><?= h(t('QR-Code')) ?></p>
        <div class="ia__qr"><img src="<?= h(smUrl(['a' => 'qr', 'd' => $c['text']])) ?>" alt="<?= h(t('QR-Code für %s', $c['text'])) ?>" width="220" height="220"></div>
        <p class="ia__qrtext"><?= h(mb_substr($c['text'], 0, 200)) ?></p>
        <p><a class="btn btn--small" href="<?= h(smUrl(['a' => 'qr', 'd' => $c['text'], 'dl' => '1'])) ?>" download="qr-code.svg"><?= h(t('Als SVG herunterladen')) ?></a>
            <a class="btn btn--small btn--ghost" href="<?= h(smToolUrl('qr', ['qr' => $c['text']])) ?>"><?= h(t('Bearbeiten')) ?></a></p>
        <p class="muted small"><?= h(t('Wird auf diesem Server erzeugt, kein fremder Dienst sieht den Inhalt.')) ?></p>
<?php break; case 'short': ?>
        <p class="ia__label"><?= h(t('Kurzlink')) ?></p>
<?php if (!$me): ?>
        <p><?= h(t('Kurzlinks kann man nach dem Anmelden anlegen.')) ?></p>
<?php elseif (smSetting('shortener') !== '1'): ?>
        <p><?= h(t('Kurzlinks sind ausgeschaltet.')) ?></p>
<?php elseif ($c['url'] === ''): ?>
        <p><?= h(t('Bitte eine vollständige Adresse eingeben, z. B. https://example.org/seite.')) ?></p>
<?php else: ?>
        <p class="ia__expr"><?= h($c['url']) ?></p>
        <form method="post" action="<?= h(smUrl(['a' => 'tools'])) ?>" class="ia__form"><?= smCsrfField($me) ?><input type="hidden" name="do" value="short_add"><input type="hidden" name="url" value="<?= h($c['url']) ?>">
            <button type="submit" class="btn btn--primary"><?= h(t('Kurzlink erstellen')) ?></button></form>
<?php endif; ?>
<?php break; endswitch; endif; ?>
<?php if (empty($inTools)): ?>
        <p class="ia__web"><a href="<?= h($web) ?>" data-load><?= h(t('Trotzdem im Web suchen')) ?> →</a></p>
<?php endif; ?>
    </section>
