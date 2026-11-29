<?php defined('SM_VERSION') || exit;
/** Werkzeug „Einheiten“: Formular ohne JavaScript (die App in einheiten.js ersetzt es). Helfer wie $form, $g, $result erklärt app/modules/README.md. */
    $units = [];
    $gn = ['len' => t('Länge'), 'mass' => t('Gewicht'), 'temp' => t('Temperatur'), 'vol' => t('Volumen'), 'area' => t('Fläche'), 'speed' => t('Geschwindigkeit'), 'time' => t('Zeit'), 'data' => t('Datenmengen')];
    $seen = [];
    foreach (smUnits() as $k => [$grp, , $show]) { if (isset($seen[$grp . $show])) continue; $seen[$grp . $show] = 1; $units[$grp][$k] = $show; }
    $ufrom = $g('from', 'km'); $uto = $g('to', 'mi'); ?>
        <?= $form('einheiten') ?>
            <div class="form__row form__row--tool">
                <label class="field"><span><?= h(t('Wert')) ?></span><input type="text" name="n" value="<?= h($g('n', '1')) ?>" inputmode="decimal" required></label>
<?php foreach (['from' => [t('von'), $ufrom], 'to' => [t('in'), $uto]] as $fn => [$lab, $cur]): ?>
                <label class="field"><span><?= h($lab) ?></span><select name="<?= $fn ?>">
<?php foreach ($gn as $grp => $gl): if (empty($units[$grp])) continue; ?>
                    <optgroup label="<?= h($gl) ?>"><?php foreach ($units[$grp] as $k => $show): ?><option value="<?= h($k) ?>"<?= $k === $cur ? ' selected' : '' ?>><?= h($show) ?></option><?php endforeach; ?></optgroup>
<?php endforeach; ?>
                </select></label>
<?php endforeach; ?>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Umrechnen')) ?></button></div>
        </form>
<?php $result('einheiten'); ?>
