<?php defined('SM_VERSION') || exit;
/** Werkzeug „Beispiel“: Formular ohne JavaScript (die App in beispiel.js ersetzt es). Helfer: $form, $g, $sel, $result, $ex */ ?>
        <?= $form('beispiel') ?>
            <label class="field"><span><?= h(t('Text')) ?></span><input type="text" name="text" value="<?= h($g('text')) ?>" maxlength="200"></label>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Umdrehen')) ?></button></div>
        </form>
<?php $result('beispiel'); ?>
        <p class="chips"><?= $ex(smLang() === 'de' ? 'umdrehen hallo welt' : 'reverse hello world') ?></p>
