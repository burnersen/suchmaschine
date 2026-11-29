<?php defined('SM_VERSION') || exit;
/** Werkzeug „Würfel, Münze, Lotto“: Formular des Werkzeugs (läuft auch ohne JavaScript). Helfer wie $form, $g, $sel, $result, $ex erklärt app/modules/README.md. */ ?>
        <?= $form('zufall') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Würfel')) ?></span><span class="tool__inline"><input type="number" name="dn" value="<?= h($g('dn', '1')) ?>" min="1" max="20"> × W <input type="number" name="df" value="<?= h($g('df', '6')) ?>" min="2" max="1000"></span></label>
                <label class="field"><span><?= h(t('Zufallszahl von … bis')) ?></span><span class="tool__inline"><input type="number" name="ra" value="<?= h($g('ra', '1')) ?>"> – <input type="number" name="rb" value="<?= h($g('rb', '100')) ?>"></span></label>
            </div>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary" name="z" value="dice"><?= h(t('Würfeln')) ?></button>
                <button type="submit" class="btn" name="z" value="random"><?= h(t('Zufallszahl')) ?></button>
                <button type="submit" class="btn" name="z" value="coin"><?= h(t('Münze werfen')) ?></button>
                <button type="submit" class="btn" name="z" value="lotto"><?= h(t('Lotto 6 aus 49')) ?></button>
                <button type="submit" class="btn" name="z" value="euro"><?= h(t('Eurojackpot')) ?></button>
                <button type="submit" class="btn" name="z" value="card"><?= h(t('Karte ziehen')) ?></button>
                <button type="submit" class="btn" name="z" value="yesno"><?= h(t('Ja oder nein?')) ?></button>
            </div>
        </form>
<?php $result('zufall'); ?>
        <p class="muted small"><?= h(t('Echter Zufall vom Server (kryptografisch sicher).')) ?></p>
