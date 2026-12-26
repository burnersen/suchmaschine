<?php defined('SM_VERSION') || exit;
/**
 * Verwaltung → Werkzeuge: Wer darf welches Werkzeug benutzen? Öffentlich (jeder), nur mit Konto oder aus.
 * Die Empfehlung kommt aus dem Manifest des Werkzeugs (app/modules/<id>/manifest.php: 'access', 'advice', 'account'),
 * gespeichert werden nur die Abweichungen davon (Einstellung tool_access, siehe smToolAccessSave() in app/lib/modules.php).
 */
$labels = ['public' => t('Öffentlich'), 'login' => t('Mit Konto'), 'off' => t('Aus')];
$groups = [];
$sum = ['public' => 0, 'login' => 0, 'off' => 0];
foreach (smModules() as $id => $m) {
    $groups[$m['group']][$id] = $m;
    $sum[smToolAccess($id)]++;
}
$changed = smToolAccessMap();
$rare = array_filter(smModules(), function ($m) { return !empty($m['rare']); });
$rareOn = array_filter(array_keys($rare), function ($id) { return smToolAccess($id) !== 'off'; });
?>
<?php if ($rare): ?>
    <form method="post" action="<?= h($aurl('tools')) ?>" class="form"<?php if ($rareOn): ?> data-confirm="<?= h(t('%d selten gebrauchte Werkzeuge ausschalten? Gelöscht wird nichts, hier lassen sie sich jederzeit wieder einschalten.', count($rare))) ?>"<?php endif; ?>>
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="tools_rare"><input type="hidden" name="off" value="<?= $rareOn ? '1' : '0' ?>">
        <section class="panel">
            <h2><?= h(t('Aufräumen')) ?></h2>
            <p class="muted small"><?= h($rareOn ? t('Blendet aus, was im Alltag kaum jemand braucht. Rechner, Umrechnen, Wetter und die anderen Sofort-Antworten im Suchfeld bleiben.') : t('Die selten gebrauchten Werkzeuge sind ausgeschaltet.')) ?></p>
            <details><summary><?= h(t('Welche sind das?')) ?></summary><p class="muted small"><?= h(implode(', ', array_map(function ($m) { return t($m['name']); }, $rare))) ?></p></details>
            <div class="form__actions"><button type="submit" class="btn"><?= h($rareOn ? t('%d selten gebrauchte ausschalten', count($rare)) : t('%d selten gebrauchte wieder einschalten', count($rare))) ?></button></div>
        </section>
    </form>
<?php endif; ?>
    <form method="post" action="<?= h($aurl('tools')) ?>" class="form" data-busy>
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="tools">
        <section class="panel">
            <h2><?= h(t('Wer darf welches Werkzeug benutzen?')) ?></h2>
            <p class="muted small"><?= h(t('„Öffentlich“ heißt: jeder Besucher, auch ohne Anmeldung. „Mit Konto“ heißt: erst nach dem Anmelden. „Aus“ nimmt das Werkzeug für alle weg, samt Kürzel und Sofort-Antwort im Suchfeld. Vorausgewählt ist meine Empfehlung, du kannst alles umstellen.')) ?></p>
<?php if (smSetting('public') !== '1'): ?>
            <div class="alert"><?= h(t('Deine Suchmaschine ist gerade insgesamt nur mit Anmeldung nutzbar (Verwaltung → Einstellungen). Gäste sehen darum kein Werkzeug, egal was hier steht.')) ?></div>
<?php endif; ?>
            <p class="toolacc__sum"><span class="chip"><?= h(t('%d öffentlich', $sum['public'])) ?></span> <span class="chip"><?= h(t('%d nur mit Konto', $sum['login'])) ?></span> <span class="chip"><?= h(t('%d aus', $sum['off'])) ?></span></p>
<?php foreach ($groups as $gname => $items): ?>
            <h3 class="form__sub"><?= h(t($gname)) ?></h3>
            <ul class="toolacc">
<?php foreach ($items as $id => $m): $cur = smToolAccess($id); $rec = $m['access']; ?>
                <li class="toolacc__card<?= isset($changed[$id]) ? ' is-changed' : '' ?>">
                    <span class="toolacc__ico" aria-hidden="true"><?= h($m['icon']) ?></span>
                    <span class="toolacc__main"><a href="<?= h(smToolUrl($id)) ?>"><strong><?= h(t($m['name'])) ?></strong></a>
                        <small class="muted"><?php if ($m['account']): ?><?= h(t('Braucht immer ein Konto')) ?><?php elseif (isset($changed[$id])): ?><em><?= h($rec === 'login' ? t('Von dir geändert (empfohlen: mit Konto)') : t('Von dir geändert (empfohlen: öffentlich)')) ?></em><?php else: ?><?= h(t('Wie empfohlen')) ?><?php endif; ?></small>
                    </span>
<?php if ($m['advice'] !== ''): ?>
                    <details class="toolacc__why"><summary aria-label="<?= h(t('Warum diese Empfehlung? %s', t($m['name']))) ?>" title="<?= h(t('Warum?')) ?>">i</summary><p class="muted"><?= h(t($m['advice'])) ?></p></details>
<?php endif; ?>
                    <span class="seg toolacc__seg" role="radiogroup" aria-label="<?= h(t('Zugang zu %s', t($m['name']))) ?>">
<?php foreach ($labels as $k => $lab): $no = $k === 'public' && $m['account']; // braucht ein Konto: „Öffentlich“ steht ausgegraut da, damit alle Umschalter gleich aussehen ?>
                        <label<?= $no ? ' class="is-no" title="' . h(t('Braucht immer ein Konto')) . '"' : '' ?>><input type="radio"<?= $no ? ' disabled' : '' ?> name="access[<?= h($id) ?>]" value="<?= $k ?>"<?= $cur === $k ? ' checked' : '' ?>><span><?= h($lab) ?></span></label>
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
