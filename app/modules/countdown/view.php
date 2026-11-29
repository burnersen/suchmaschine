<?php defined('SM_VERSION') || exit;
/** Werkzeug „Countdown“: Formular ohne JavaScript (die App in countdown.js ersetzt es). Helfer wie $form, $g, $sel, $result erklärt app/modules/README.md. */ ?>
        <?= $form('countdown') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Datum')) ?></span><input type="date" name="d" value="<?= h($g('d')) ?>"></label>
                <label class="field"><span><?= h(t('oder')) ?></span><?= $sel('named', ['' => '…', 'weihnachten' => t('Heiligabend'), 'silvester' => t('Silvester'), 'neujahr' => t('Neujahr'), 'ostern' => t('Ostern'), 'nikolaus' => t('Nikolaus'), 'valentinstag' => t('Valentinstag'), 'halloween' => 'Halloween'], $g('named')) ?></label>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Countdown starten')) ?></button></div>
        </form>
<?php $result('countdown'); ?>
