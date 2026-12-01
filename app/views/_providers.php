<?php defined('SM_VERSION') || exit;
/**
 * Verwaltung → Suchdienste. $psub = '': Übersicht (welche Dienste freigeschaltet sind, Standard, Ausweich-Suchmaschine).
 * $psub = Id eines Dienstes: sein eigener Bereich mit allen Einstellungen (Pläne wie im Dashboard des Dienstes, dazu was der Dienst mitbringt).
 */
$aurl = function (string $t) { return smUrl(['a' => 'admin', 'tab' => $t]); };
$provAll = smProviders();
$provOn = smProvEnabled();
$provDef = smProvDefault();
$navAll = true;
require __DIR__ . '/_provnav.php';
?>
    <form method="post" action="<?= h(smUrl(['a' => 'admin', 'tab' => 'providers', 'p' => $psub !== '' ? $psub : null])) ?>" class="form" data-busy>
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="providers"><input type="hidden" name="psub" value="<?= h($psub) ?>">
        <button type="submit" class="sr" tabindex="-1" aria-hidden="true"><?= h(t('Speichern')) ?></button>
<?php if ($psub === ''): ?>
        <section class="panel">
            <h2><?= h(t('Suchdienste auswählen')) ?></h2>
            <p class="muted small"><?= h(t('Nur freigeschaltete Dienste werden genutzt und unter Suchdienste und Verbrauch angezeigt. Gezählt wird für jeden Dienst getrennt, die Zahlen bleiben auch beim Abschalten erhalten. Sind mehrere freigeschaltet, sucht jedes Konto beim Standard und kann in seinen Einstellungen einen anderen wählen. Ist keiner freigeschaltet oder kann der Dienst gerade nicht, geht die Suche zur Ausweich-Suchmaschine unten.')) ?></p>
            <input type="hidden" name="prov_form" value="1">
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th><?= h(t('Dienst')) ?></th><th><?= h(t('Freigeschaltet')) ?></th><th><?= h(t('Standard')) ?></th><th><?= h(t('Kann')) ?></th></tr></thead>
                <tbody>
<?php foreach ($provAll as $sid => $pd): ?>
                <tr><td><?= h($pd['name']) ?><?php if ($pd['site'] !== ''): ?> <a class="muted small" href="<?= h($pd['site']) ?>" target="_blank" rel="noopener noreferrer">↗</a><?php endif; ?></td>
                    <td><input type="checkbox" name="prov_on[]" value="<?= h($sid) ?>"<?= in_array($sid, $provOn, true) ? ' checked' : '' ?> aria-label="<?= h(t('%s freigeschaltet', $pd['name'])) ?>"></td>
                    <td><input type="radio" name="prov_default" value="<?= h($sid) ?>"<?= $sid === $provDef ? ' checked' : '' ?> aria-label="<?= h(t('%s als Standard', $pd['name'])) ?>"></td>
                    <td class="small"><?= h(implode(', ', array_map(function ($k) { return smTabs()[$k] ?? $k; }, $pd['kinds']))) ?></td></tr>
<?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>
<?php if (!$provOn): ?>
        <div class="alert"><?= h(t('Kein Suchdienst freigeschaltet: Jede Suche landet direkt bei der Ausweich-Suchmaschine unten.')) ?></div>
<?php endif; ?>
<?php foreach ($provOn as $sid): if (smPlanKey($sid) !== '') continue; ?>
        <div class="alert"><?= h(t('Noch kein Key für %s.', $provAll[$sid]['name'])) ?> <a href="<?= h(smUrl(['a' => 'admin', 'tab' => 'providers', 'p' => $sid])) ?>"><?= h(t('Jetzt einrichten')) ?></a></div>
<?php endforeach; ?>
        <section class="panel">
            <h2><?= h(t('Ausweich-Suchmaschine')) ?></h2>
<?php $fbCur = smSetting('fallback_url'); $fbDefault = false; require __DIR__ . '/_fallback.php'; ?>
            <label class="field field--short"><span><?= h(t('Warnhinweis für Administratoren ab (%)')) ?></span><input type="number" name="warn_pct" min="10" max="100" value="<?= (int)smSetting('warn_pct') ?>"></label>
        </section>
<?php else: $pd = $provAll[$psub]; ?>
<?php if (smPlanKey($psub) === ''): ?>
        <div class="alert"><?= h(t('Noch kein Key für %s. Bis dahin landet jede Suche direkt bei der Ausweich-Suchmaschine.', $pd['name'])) ?><?php if ($pd['site'] !== ''): ?> <?= h(t('Einen Key bekommst du hier:')) ?> <a href="<?= h($pd['site']) ?>" target="_blank" rel="noopener noreferrer"><?= h(parse_url($pd['site'], PHP_URL_HOST)) ?></a><?php endif; ?></div>
<?php endif; ?>
<?php foreach (smPlansShown() as $pid => $plx): if ($plx['provider'] !== $psub) continue; $planEdit = true; require __DIR__ . '/_plan.php'; endforeach; ?>
<?php if (!empty($pd['admin'])) $pd['admin']($me); ?>
<?php endif; ?>
        <div class="form__actions form__actions--sticky"><button type="submit" class="btn btn--primary"><?= h(t('Speichern')) ?></button></div>
    </form>
