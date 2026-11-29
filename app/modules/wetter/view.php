<?php defined('SM_VERSION') || exit;
/** Werkzeug „Wetter“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */ ?>
        <?= $form('wetter') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Ort')) ?></span><input type="text" name="ort" value="<?= h($g('ort', (string)($me['prefs']['city'] ?? ''))) ?>" maxlength="60" placeholder="<?= h(t('z. B. Berlin')) ?>"></label>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Wetter zeigen')) ?></button></div>
        </form>
<?php $result('wetter'); ?>
