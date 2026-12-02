<?php defined('SM_VERSION') || exit;
/** „Zur Playlist“: in eine vorhandene Playlist oder gleich in eine neue (mit Ordner). Helfer: $me, $plPick (smPlPicker), $plUrl, $plTitle, $plAuthor, $plBack */
$plHas = (bool)$plPick['lists'];
?>
<form class="form pladd" method="post" action="<?= h(smUrl(['a' => 'playlists'])) ?>"><?= smCsrfField($me) ?>
    <input type="hidden" name="do" value="add">
    <input type="hidden" name="u" value="<?= h($plUrl) ?>" data-pl-u>
    <input type="hidden" name="t" value="<?= h($plTitle) ?>" data-pl-t>
    <input type="hidden" name="au" value="<?= h($plAuthor) ?>" data-pl-au>
    <input type="hidden" name="all" value="" data-pl-all><input type="hidden" name="yl" value="" data-pl-yl>
    <label class="check" data-pl-allbox hidden><input type="checkbox" name="allon" value="1" checked> <span data-pl-alltxt><?= h(t('Ganze YouTube-Playlist hinzufügen')) ?></span></label>
    <input type="hidden" name="back" value="<?= h($plBack) ?>">
<?php if ($plHas): ?>
    <div class="pladd__row">
        <label class="field"><span><?= h(t('In die Playlist')) ?></span>
            <select name="id">
<?php foreach ($plPick['lists'] as $lid => $label): ?>
                <option value="<?= (int)$lid ?>"<?= $lid === $plPick['last'] ? ' selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?>
            </select></label>
        <button type="submit" class="btn btn--primary"><?= h(t('Hinzufügen')) ?></button>
    </div>
<?php endif; ?>
    <fieldset class="field pladd__new">
        <legend><?= h($plHas ? t('Oder in eine neue Playlist') : t('Neue Playlist')) ?></legend>
        <div class="pladd__row">
            <input type="text" name="newname" maxlength="80" placeholder="<?= h(t('Name, z. B. Sitztanz')) ?>" aria-label="<?= h(t('Name der neuen Playlist')) ?>"<?= $plHas ? '' : ' required' ?>>
            <select name="f" aria-label="<?= h(t('Im Ordner')) ?>">
<?php foreach ($plPick['folders'] as $fid => $label): ?>
                <option value="<?= (int)$fid ?>"><?= h($fid ? '📁 ' . $label : $label) ?></option>
<?php endforeach; ?>
            </select>
            <button type="submit" class="btn<?= $plHas ? '' : ' btn--primary' ?>"><?= h(t('Anlegen und hinzufügen')) ?></button>
        </div>
    </fieldset>
</form>
