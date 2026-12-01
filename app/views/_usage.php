<?php defined('SM_VERSION') || exit;
/** Verwaltung → Verbrauch: ein Bereich pro freigeschaltetem Suchdienst ($psub), seine Pläne wie im Dashboard (Requests laut Dashboard eintragbar), pro Konto, Verlauf */
$plans = array_filter(smPlansShown(), function ($pl) use ($psub) { return $pl['provider'] === $psub; });
$withKey = array_values(array_filter(array_keys($plans), function ($id) { return smPlanKey($id) !== ''; }));
$navAll = false;
require __DIR__ . '/_provnav.php';
?>
<?php if ($psub === ''): ?>
    <section class="panel"><p class="muted"><?= h(t('Kein Suchdienst freigeschaltet.')) ?> <a href="<?= h(smUrl(['a' => 'admin', 'tab' => 'providers'])) ?>"><?= h(t('Jetzt einrichten')) ?></a></p></section>
<?php elseif (!$withKey): ?>
    <section class="panel"><p class="muted"><?= h(t('Für %s ist noch kein Plan eingerichtet.', smProvName($psub))) ?> <a href="<?= h(smUrl(['a' => 'admin', 'tab' => 'providers', 'p' => $psub])) ?>"><?= h(t('Jetzt einrichten')) ?></a></p></section>
<?php else: ?>
    <form method="post" action="<?= h(smUrl(['a' => 'admin', 'tab' => 'usage', 'p' => $psub])) ?>" class="form" data-busy>
        <?= smCsrfField($me) ?><input type="hidden" name="do" value="plans">
        <button type="submit" class="sr" tabindex="-1" aria-hidden="true"><?= h(t('Speichern')) ?></button>
        <div class="usage">
<?php foreach ($withKey as $pid): $planEdit = false; require __DIR__ . '/_plan.php'; endforeach; ?>
        </div>
        <p class="muted small"><?= h(t('Die Dollar rechnet die Suchmaschine aus den Requests aus, so wie der Dienst (bei Brave hat jeder Plan 5 $ im Monat, bei Answers zählt der Durchschnittspreis der Antworten). Treffer aus dem Zwischenspeicher, Bangs, Sofort-Antworten und Suchen bei der Ausweich-Suchmaschine kosten nichts.')) ?></p>
        <div class="form__actions form__actions--sticky"><button type="submit" class="btn btn--primary"><?= h(t('Requests übernehmen')) ?></button></div>
    </form>

<?php if ($users): ?>
    <section class="panel">
        <h2><?= h(t('Pro Konto (laufender Monat)')) ?></h2>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th><?= h(t('Konto')) ?></th><?php foreach ($withKey as $id): ?><th><?= h(smProvName($plans[$id]['provider'], 'badge') . ' ' . $plans[$id]['plan']) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
<?php foreach ($users as $u): $qq = smQuotaOf((int)$u['id']); ?>
                <tr><td><?= h($u['name']) ?></td>
<?php foreach ($withKey as $id): $used = smUsageSum(smPlanCol($id), smPlanFrom($id), (int)$u['id']); ?>
                    <td><?= h(smNumF($used)) ?><?php if (smPlanIsSearch($id)): ?><?= isset($qq['lim'][$id]) ? ' <span class="muted">/ ' . (int)$qq['lim'][$id] . '</span>' : '' ?><?= $qq['allow'] !== null && !in_array($id, $qq['allow'], true) ? ' <span class="muted">' . h(t('(gesperrt)')) . '</span>' : '' ?><?php endif; ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
<?php endif; ?>
<?php endif; ?>

<?php if ($plans): ?>
    <section class="panel">
        <h2><?= h(t('Verlauf nach Kalendermonat (Requests)')) ?></h2>
<?php if (!$history): ?>
        <p class="muted"><?= h(t('Noch keine Requests.')) ?></p>
<?php else: ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th><?= h(t('Monat')) ?></th><?php foreach ($plans as $id => $pl): ?><th><?= h(smProvName($pl['provider'], 'badge') . ' ' . $pl['plan']) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
<?php foreach ($history as $m => $prov): ?>
                <tr><td><?= h($m) ?></td><?php foreach (array_keys($plans) as $id): ?><td><?= isset($prov[smPlanCol($id)]) ? h(smNumF($prov[smPlanCol($id)])) : '<span class="muted">–</span>' ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
            </tbody>
        </table>
        </div>
<?php endif; ?>
    </section>
<?php endif; ?>
