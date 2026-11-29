<?php defined('SM_VERSION') || exit;
/** Werkzeug „Feiertage und Brückentage“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */
 $fm = $g('m', 'list'); ?>
        <?= $form('feiertage') ?>
            <div class="seg">
<?php foreach (['list' => t('Feiertage'), 'bridge' => t('Brückentage')] as $k => $v): ?>
                <label><input type="radio" name="m" value="<?= $k ?>"<?= $k === $fm ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
            </div>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Jahr')) ?></span><input type="number" name="y" value="<?= h($g('y', date('Y'))) ?>" min="1995" max="2100"></label>
                <label class="field"><span><?= h(t('Bundesland')) ?></span><?= $sel('st', ['' => t('alle Bundesländer')] + smStates(), $state) ?></label>
            </div>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Zeigen')) ?></button>
                <a class="btn" href="<?= h(smToolUrl('feiertage', ['ics' => '1', 'y' => $g('y', date('Y')), 'st' => $state])) ?>" download><?= h(t('Als Kalenderdatei (.ics)')) ?></a>
            </div>
        </form>
<?php $result('feiertage'); ?>
        <p class="chips"><?= $ex($de ? 'feiertage 2027 bayern' : 'holidays 2027 bavaria') ?> <?= $ex($de ? 'brückentage 2027 nrw' : 'bridge days 2027 nrw') ?></p>
