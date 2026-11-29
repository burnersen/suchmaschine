<?php defined('SM_VERSION') || exit;
/** Werkzeug „Rechner“: Formular ohne JavaScript (die App in rechner.js ersetzt es). Helfer wie $form, $g, $result, $ex erklärt app/modules/README.md. */ ?>
        <?= $form('rechner', ' data-calc') ?>
            <label class="field"><span><?= h(t('Rechnung')) ?></span><input type="text" name="x" value="<?= h($g('x')) ?>" inputmode="decimal" autocomplete="off" spellcheck="false" placeholder="(12,5 + 7) * 3" data-calc-in></label>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Ausrechnen')) ?></button></div>
        </form>
<?php $result('rechner'); ?>
        <p class="chips"><?= $ex('200 + 19%') ?> <?= $ex($de ? '15% von 80' : '15% of 80') ?> <?= $ex('sqrt 2') ?> <?= $ex('2^10') ?></p>
