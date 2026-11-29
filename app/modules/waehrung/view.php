<?php defined('SM_VERSION') || exit;
/** Werkzeug „Währungen“: Formular ohne JavaScript (die App in waehrung.js ersetzt es). Helfer wie $form, $g, $sel, $result erklärt app/modules/README.md. */
    $fx = smFxRates();
    $codes = array_keys($fx['rates']);
    $codes[] = 'EUR';
    sort($codes); ?>
        <?= $form('waehrung') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Betrag')) ?></span><input type="text" name="n" value="<?= h($g('n', '100')) ?>" inputmode="decimal" required></label>
<?php if (count($codes) > 1): ?>
                <label class="field"><span><?= h(t('von')) ?></span><?= $sel('from', array_combine($codes, $codes), strtoupper($g('from', 'EUR'))) ?></label>
                <label class="field"><span><?= h(t('in')) ?></span><?= $sel('to', array_combine($codes, $codes), strtoupper($g('to', 'USD'))) ?></label>
<?php else: ?>
                <label class="field"><span><?= h(t('von')) ?></span><input type="text" name="from" value="<?= h($g('from', 'EUR')) ?>" maxlength="3"></label>
                <label class="field"><span><?= h(t('in')) ?></span><input type="text" name="to" value="<?= h($g('to', 'USD')) ?>" maxlength="3"></label>
<?php endif; ?>
            </div>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Umrechnen')) ?></button>
                <button type="submit" class="btn" name="fx_refresh" value="1" title="<?= h(t('Holt sofort den neuesten Stand der EZB')) ?>"><?= h(t('Kurse jetzt abrufen')) ?></button>
            </div>
        </form>
<?php $result('waehrung'); ?>
