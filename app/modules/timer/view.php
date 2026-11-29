<?php defined('SM_VERSION') || exit;
/** Werkzeug „Timer und Stoppuhr“: Formular ohne JavaScript (die App in timer.js ersetzt es). Helfer wie $form, $g, $result erklärt app/modules/README.md. */ ?>
        <?= $form('timer') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Minuten')) ?></span><input type="number" name="min" value="<?= h($g('min', '5')) ?>" min="0" max="5999" step="any"></label>
            </div>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Timer stellen')) ?></button>
                <button type="submit" class="btn" name="watch" value="1"><?= h(t('Stoppuhr')) ?></button>
            </div>
        </form>
<?php $result('timer'); ?>
