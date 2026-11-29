<?php defined('SM_VERSION') || exit;
/** Werkzeug „Datumsrechner und Alter“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */
 $dm = $g('m', 'diff'); ?>
        <?= $form('datum', ' data-datemode') ?>
            <div class="seg seg--wrap">
<?php foreach (['diff' => t('Tage zwischen'), 'work' => t('Arbeitstage'), 'add' => t('Plus/minus'), 'weekday' => t('Wochentag'), 'age' => t('Alter')] as $k => $v): ?>
                <label><input type="radio" name="m" value="<?= $k ?>"<?= $k === $dm ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
            </div>
            <div class="form__row form__row--tool">
                <label class="field" data-dm="diff work add weekday age"><span data-dm-label data-l-age="<?= h(t('Geburtstag')) ?>" data-l-other="<?= h(t('Datum')) ?>"><?= h($dm === 'age' ? t('Geburtstag') : t('Datum')) ?></span><input type="date" name="d1" value="<?= h($g('d1', date('Y-m-d'))) ?>" required></label>
                <label class="field" data-dm="diff work"><span><?= h(t('bis')) ?></span><input type="date" name="d2" value="<?= h($g('d2')) ?>"></label>
                <label class="field" data-dm="add"><span><?= h(t('plus oder minus')) ?></span>
                    <span class="tool__inline"><?= $sel('sign', ['+' => '+', '-' => '−'], $g('sign', '+')) ?><input type="number" name="k" value="<?= h($g('k', '30')) ?>" min="0" max="99999"><?= $sel('u', ['tage' => t('Tage'), 'arbeitstage' => t('Arbeitstage'), 'wochen' => t('Wochen'), 'monate' => t('Monate'), 'jahre' => t('Jahre')], $g('u', 'tage')) ?></span></label>
                <label class="field" data-dm="work"><span><?= h(t('Feiertage von')) ?></span><?= $sel('st', ['' => t('nur bundesweite')] + smStates(), $state) ?></label>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Ausrechnen')) ?></button></div>
        </form>
<?php $result('datum'); ?>
        <p class="chips"><?= $ex($de ? 'arbeitstage zwischen 1.12.2026 und 31.12.2026 bayern' : 'workdays between 2026-12-01 and 2026-12-31') ?> <?= $ex($de ? 'heute + 10 arbeitstage' : 'today + 10 workdays') ?> <?= $ex($de ? 'wochentag 24.12.2027' : 'weekday 2027-12-24') ?> <?= $ex($de ? 'alter 12.05.1940' : 'age 1940-05-12') ?></p>
