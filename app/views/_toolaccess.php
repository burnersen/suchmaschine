<?php defined('SM_VERSION') || exit;
/**
 * Verwaltung → Werkzeuge: Wer darf welches Werkzeug benutzen? Öffentlich (jeder), nur mit Konto oder aus.
 * Die Empfehlung kommt aus dem Manifest des Werkzeugs (app/modules/<id>/manifest.php: 'access', 'advice', 'account'),
 * gespeichert werden nur die Abweichungen davon (Einstellung tool_access, siehe smToolAccessSave() in app/lib/modules.php).
 */
$labels = ['public' => t('Öffentlich'), 'login' => t('Nur mit Konto'), 'off' => t('Aus')];
$groups = [];
$sum = ['public' => 0, 'login' => 0, 'off' => 0];
foreach (smModules() as $id => $m) {
    $groups[$m['group']][$id] = $m;
    $sum[smToolAccess($id)]++;
}
$changed = smToolAccessMap();
?>
    <form method="post" action="<?= h($aurl('tools')) ?>" class="form" data-busy>
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="tools">
        <section class="panel">
            <h2><?= h(t('Wer darf welches Werkzeug benutzen?')) ?></h2>
            <p class="muted small"><?= h(t('„Öffentlich“ heißt: jeder Besucher, auch ohne Anmeldung. „Nur mit Konto“ heißt: erst nach dem Anmelden. „Aus“ nimmt das Werkzeug für alle weg, samt Kürzel und Sofort-Antwort im Suchfeld. Vorausgewählt ist meine Empfehlung, du kannst alles umstellen.')) ?></p>
<?php if (smSetting('public') !== '1'): ?>
            <div class="alert"><?= h(t('Deine Suchmaschine ist gerade insgesamt nur mit Anmeldung nutzbar (Verwaltung → Einstellungen). Gäste sehen darum kein Werkzeug, egal was hier steht.')) ?></div>
<?php endif; ?>
            <p class="toolacc__sum"><span class="chip"><?= h(t('%d öffentlich', $sum['public'])) ?></span> <span class="chip"><?= h(t('%d nur mit Konto', $sum['login'])) ?></span> <span class="chip"><?= h(t('%d aus', $sum['off'])) ?></span></p>
<?php foreach ($groups as $gname => $items): ?>
            <h3 class="form__sub"><?= h(t($gname)) ?></h3>
            <ul class="list toolacc">
<?php foreach ($items as $id => $m): $cur = smToolAccess($id); $rec = $m['access']; ?>
                <li class="list__row toolacc__row<?= isset($changed[$id]) ? ' is-changed' : '' ?>">
                    <span class="toolacc__ico" aria-hidden="true"><?= h($m['icon']) ?></span>
                    <span class="list__main toolacc__main"><a href="<?= h(smToolUrl($id)) ?>"><strong><?= h(t($m['name'])) ?></strong></a>
                        <small class="toolacc__rec"><?= h($m['account'] ? t('Braucht immer ein Konto') : ($rec === 'login' ? t('Empfehlung: nur mit Konto') : t('Empfehlung: öffentlich'))) ?><?php if (isset($changed[$id])): ?> · <em><?= h(t('von dir geändert')) ?></em><?php endif; ?></small>
<?php if ($m['advice'] !== ''): ?>
                        <small class="muted"><?= h(t($m['advice'])) ?></small>
<?php endif; ?>
                    </span>
                    <span class="seg toolacc__seg" role="radiogroup" aria-label="<?= h(t('Zugang zu %s', t($m['name']))) ?>">
<?php foreach ($labels as $k => $lab): if ($k === 'public' && $m['account']) continue; ?>
                        <label><input type="radio" name="access[<?= h($id) ?>]" value="<?= $k ?>"<?= $cur === $k ? ' checked' : '' ?>><span><?= h($lab) ?></span></label>
<?php endforeach; ?>
                    </span>
                </li>
<?php endforeach; ?>
            </ul>
<?php endforeach; ?>
            <div class="form__actions form__actions--sticky"><button type="submit" class="btn btn--primary"><?= h(t('Speichern')) ?></button></div>
            <p class="muted small"><?= h(t('Gemerkt wird nur, was du anders einstellst als empfohlen. Kommt mit einem Update ein neues Werkzeug dazu, gilt dafür zunächst die Empfehlung.')) ?></p>
        </section>
    </form>
<?php if ($changed): ?>
    <form method="post" action="<?= h($aurl('tools')) ?>" class="form" data-confirm="<?= h(t('Alle Werkzeuge auf die Empfehlung zurückstellen?')) ?>">
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="tools_reset">
        <button type="submit" class="btn btn--small"><?= h(t('Alles auf Empfehlung zurückstellen')) ?></button>
    </form>
<?php endif; ?>
