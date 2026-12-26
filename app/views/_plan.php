<?php defined('SM_VERSION') || exit;
/**
 * Karte eines Plans, aufgebaut wie im Dashboard des Dienstes (z. B. Brave). $pid = Plan, $planEdit = true: mit API-Key, Limit, An/Aus
 * (Verwaltung → Suchdienste), false: nur Zahlen und „Requests laut Dashboard“ (Verwaltung → Verbrauch).
 */
$pl = smPlans()[$pid];
$pd = smProviders()[$pl['provider']];
$pSearch = smPlanIsSearch($pid);
$pk = smPlanKey($pid);
$ps = smPlanStats($pid);
$pon = smPlanOn($pid);
$pp = smPlanPausedUntil($pid);
$money = function (float $v, int $dec = 2) { return '$' . number_format($v, $dec, smLang() === 'de' ? ',' : '.', ''); };
$pShared = !$pSearch && !empty(smExtras()[$pid]['shared_key']);
$pLive = !empty($pl['balance']) || !empty($pl['real']);
?>
        <section class="panel plan" id="p-<?= h($pid) ?>">
            <div class="plan__head">
                <h2><?= h($pl['plan']) ?> <small class="muted"><?= h($pl['name']) ?> · <?= h($pd['badge']) ?></small></h2>
<?php if ($pk !== ''): ?>
                <span class="pill <?= !$pon ? 'pill--off' : ($ps['stop'] || $pp ? 'pill--warn' : 'pill--ok') ?>"><?= h(!$pon ? t('ausgeschaltet') : ($ps['stop'] ? t('Limit erreicht') : ($pp ? t('pausiert bis %s', date('H:i', $pp)) : t('aktiv')))) ?></span>
<?php else: ?>
                <span class="pill pill--off"><?= h(t('kein Key')) ?></span>
<?php endif; ?>
<?php if ($pd['site'] !== ''): ?>
                <a class="btn btn--ghost btn--small plan__dash" href="<?= h($pd['site']) ?>" target="_blank" rel="noopener noreferrer"><?= h(t('Dashboard')) ?> ↗</a>
<?php endif; ?>
            </div>
<?php if ($planEdit && $pl['desc'] !== ''): ?>            <p class="muted small"><?= h($pl['desc']) ?></p>
<?php endif; ?>
<?php if ($pk !== ''): ?>
            <dl class="plan__stats">
                <div class="plan__row"><dt><?= h(t('Requests')) ?></dt><dd><span class="plan__num"><?= h(smNumF($ps['requests'])) ?></span></dd>
                    <progress class="meter<?= $ps['stop'] ? ' meter--warn' : '' ?>" max="<?= max(1, $ps['limit']) ?>" value="<?= $ps['limit'] > 0 ? min($ps['requests'], $ps['limit']) : 0 ?>"></progress>
                    <small class="muted"><?= h($ps['limit'] > 0 ? t('Bremse bei %s Requests, noch %s', smNumF($ps['limit']), smNumF($ps['left'])) : t('ohne Bremse')) ?></small></div>
<?php if ($ps['live']): ?>
                <div class="plan__row"><dt><?= h(t('Guthaben bei %s', $pd['badge'])) ?></dt><dd><span class="plan__num"><?= h($money($ps['live']['balance'], 3)) ?></span></dd>
                    <small class="muted"><?= h(!empty($pl['balance_own']) ? t('Selbst mitgerechnet seit %s. Heute ausgegeben: %s', smDate((int)$ps['live']['at']), $money($ps['live']['today'], 3)) : t('Stand %s Uhr, direkt vom Dienst. Heute ausgegeben: %s', date('H:i', (int)$ps['live']['at']), $money($ps['live']['today'], 3))) ?></small></div>
<?php elseif (!empty($pl['balance'])): ?>
                <div class="plan__row"><dt><?= h(t('Guthaben bei %s', $pd['badge'])) ?></dt><dd><span class="plan__num">–</span></dd>
                    <small class="muted"><?= h(!empty($pl['balance_own']) ? t('Noch nicht eingetragen (Verwaltung → Suchdienste → %s).', $pd['badge']) : t('Gerade nicht abrufbar.')) ?></small></div>
<?php endif; ?>
<?php if (!empty($pl['real'])): ?>
                <div class="plan__row"><dt><?= h(t('Kosten diesen Monat')) ?></dt><dd><span class="plan__num"><?= h($money($ps['exact'], 3)) ?></span></dd>
                    <small class="muted"><?= h(t('Echter Preis aus jeder Antwort, über die Suchmaschine.')) ?></small></div>
<?php elseif ($ps['credit'] > 0): ?>
                <div class="plan__row"><dt><?= h(t('Credits remaining')) ?></dt><dd><span class="plan__num"><?= h($money($ps['remaining'])) ?></span></dd></div>
                <div class="plan__row"><dt><?= h(t('Credits used this month')) ?></dt><dd><span class="plan__pct"><?= (int)$ps['pct'] ?> %</span> <span class="plan__num"><?= h($money($ps['used'])) ?> / <?= h($money($ps['credit'])) ?></span></dd>
                    <progress class="meter<?= $ps['pct'] >= 90 ? ' meter--warn' : '' ?>" max="100" value="<?= (int)$ps['pct'] ?>"></progress></div>
<?php else: ?>
                <div class="plan__row"><dt><?= h(t('Kosten diesen Monat')) ?></dt><dd><span class="plan__num"><?= h($money($ps['used'])) ?></span></dd></div>
<?php endif; ?>
            </dl>
            <p class="plan__outlook small"><span><?= h(t('Burn rate')) ?> <strong><?= h($money($ps['burn'])) ?><?= h(t('/Tag')) ?></strong></span>
                <span><?= h(t('Runway')) ?> <strong><?= $ps['runway'] === null ? '–' : h(t('~%d Tage', min(999, $ps['runway']))) ?></strong></span>
                <span><?= h(t('Reset am %s', smDate($ps['reset']))) ?></span></p>
            <div class="form__row">
<?php if (!$pLive): ?>
                <label class="field field--short"><span><?= h(t('Requests laut Dashboard')) ?></span>
                    <input type="text" inputmode="numeric" name="preq[<?= h($pid) ?>]" value="" placeholder="<?= h(t('jetzt: %s', smNumF($ps['requests']))) ?>" autocomplete="off">
                    <small class="muted"><?= h(t('Zahl bei „%s“ → „Requests“ im Dashboard. Leer = nichts ändern.', $pl['plan'])) ?></small></label>
<?php endif; ?>
<?php if ($planEdit): ?>
                <label class="field field--short"><span><?= h(t('Limit (Requests pro Monat)')) ?></span>
                    <input type="number" name="plimit[<?= h($pid) ?>]" min="0" value="<?= (int)$ps['limit'] ?>">
                    <small class="muted"><?= h(t('Vorschlag: %s. Darüber hält die Suchmaschine an, bevor es Geld kostet. 0 = ohne Grenze.', smNumF((float)$pl['limit']))) ?></small></label>
<?php endif; ?>
            </div>
<?php endif; ?>
<?php if ($planEdit && $pShared): ?>
            <p class="muted small"><?= h($pk !== '' ? t('Nutzt den Zugang der Suche von %s, kein eigener Key nötig.', $pd['badge']) : t('Nutzt den Zugang der Suche von %s. Erst dort den Zugang eintragen.', $pd['badge'])) ?></p>
<?php if ($pk !== ''): ?>
            <div class="plan__acts">
                <input type="hidden" name="pshown[<?= h($pid) ?>]" value="1">
                <label class="switch"><input type="checkbox" name="pon[<?= h($pid) ?>]" value="1"<?= $pon ? ' checked' : '' ?>><span class="switch__ui"></span><span><?= h(t('Eingeschaltet')) ?></span></label>
            </div>
<?php endif; ?>
<?php elseif ($planEdit): ?>
            <div class="form__row">
                <label class="field"><span><?= h(t('API-Key für %s', $pl['plan'])) ?><?= $pk !== '' ? ' <small class="muted">(' . h(mb_substr($pk, 0, 4) . '…' . mb_substr($pk, -4)) . ')</small>' : '' ?></span>
                    <input type="password" name="pkey[<?= h($pid) ?>]" autocomplete="off" spellcheck="false" placeholder="<?= h($pk !== '' ? t('neuer Key, leer = behalten') : ($pd['key_hint'] !== '' ? $pd['key_hint'] : '')) ?>" data-reveal>
                    <small class="muted"><?= h(!empty($pd['key_help']) ? $pd['key_help'] : t('Im Dashboard von %s den Plan „%s“ wählen und dort einen Key anlegen. Er wird vor dem Speichern geprüft.', $pd['badge'], $pl['plan'])) ?></small></label>
<?php if ($pSearch): $cMax = (int)($pd['cache_minutes'] ?? 0); ?>
                <label class="field field--short"><span><?= h($cMax > 0 ? t('Zwischenspeicher (Minuten)') : t('Zwischenspeicher (Stunden)')) ?></span>
                    <input type="number" name="cache[<?= h($pid) ?>]" min="0" max="<?= $cMax > 0 ? $cMax : 168 ?>" value="<?= (int)smProvGet($pid, 'cache') ?>">
                    <small class="muted"><?= h($cMax > 0 ? t('Gleiche Suchen in dieser Zeit kosten nichts. %s erlaubt höchstens %d.', $pd['badge'], $cMax) : t('Gleiche Suchen in dieser Zeit kosten nichts.')) ?></small></label>
<?php endif; ?>
            </div>
<?php if ($pk !== ''): ?>
            <div class="plan__acts">
                <input type="hidden" name="pshown[<?= h($pid) ?>]" value="1">
                <label class="switch"><input type="checkbox" name="pon[<?= h($pid) ?>]" value="1"<?= $pon ? ' checked' : '' ?>><span class="switch__ui"></span><span><?= h(t('Eingeschaltet')) ?></span></label>
                <button type="submit" class="btn btn--small btn--danger" name="pdel" value="<?= h($pid) ?>" data-confirm-btn="<?= h(t('Den API-Key für %s wirklich entfernen?', $pl['plan'])) ?>"><?= h(t('Key entfernen')) ?></button>
            </div>
<?php endif; ?>
<?php endif; ?>
        </section>
