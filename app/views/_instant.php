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
<?php smModuleLib($c['module']); require smModulePath($c['module'], 'card.php'); ?>
<?php if (empty($inTools)): ?>
        <p class="ia__web"><a href="<?= h($web) ?>" data-load><?= h(t('Trotzdem im Web suchen')) ?> →</a></p>
<?php endif; ?>
    </section>
