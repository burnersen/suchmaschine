<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kalenderwoche und Jahreskalender“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */ ?>
        <?= $form('kalender') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Kalenderwoche (leer = aktuelle)')) ?></span><input type="number" name="w" value="<?= h($g('w')) ?>" min="1" max="53"></label>
                <label class="field"><span><?= h(t('Jahr')) ?></span><input type="number" name="y" value="<?= h($g('y', date('Y'))) ?>" min="1970" max="2100"></label>
            </div>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Kalenderwoche zeigen')) ?></button>
                <button type="submit" class="btn" name="year" value="1"><?= h(t('Jahreskalender')) ?></button>
                <a class="btn" href="<?= h(smToolUrl('kalender', ['now' => '1'])) ?>"><?= h(t('Datum und Uhrzeit')) ?></a>
            </div>
        </form>
<?php $result('kalender'); ?>
