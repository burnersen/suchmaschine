<?php defined('SM_VERSION') || exit;
/** Werkzeug „Meine IP und was Seiten sehen“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */ ?>
        <?= $form('ip') ?>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('IP-Adresse zeigen')) ?></button></div>
        </form>
<?php $result('ip'); ?>
