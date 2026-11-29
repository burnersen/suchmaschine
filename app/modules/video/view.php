<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Video“: Ersatz ohne JavaScript. Schneiden und Komprimieren brauchen die App (video.js),
 * einen direkten Video-Link abspielen geht auch so. Helfer: $form, $g
 */
$vdUrl = trim($g('u'));
// http-Links auf https umstellen, „example.org/film.mp4“ ergänzen: Fremde Videos darf die Seite nur über https laden
if (preg_match('~^http://~i', $vdUrl)) $vdUrl = 'https://' . substr($vdUrl, 7);
elseif ($vdUrl !== '' && !preg_match('~^[a-z][a-z0-9+.-]*:~i', $vdUrl) && preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?/~i', $vdUrl)) $vdUrl = 'https://' . $vdUrl;
$vdOk = (bool)preg_match('~^https://[^\s"\'<>]{4,2000}$~i', $vdUrl) && filter_var($vdUrl, FILTER_VALIDATE_URL) !== false;
?>
        <?= $form('video') ?>
            <label class="field"><span><?= h(t('Direkter Link zu einer Videodatei')) ?></span><input type="url" name="u" value="<?= h($vdUrl) ?>" maxlength="2000" placeholder="https://…/video.mp4"></label>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Abspielen')) ?></button></div>
        </form>
<?php if ($vdUrl !== '' && !$vdOk): ?>
        <div class="alert alert--error tool__err"><?= h(t('Bitte einen vollständigen Link eingeben, der mit https:// beginnt.')) ?></div>
<?php elseif ($vdOk): ?>
        <video class="vd-plain" src="<?= h($vdUrl) ?>" controls playsinline preload="none"></video>
<?php endif; ?>
        <p class="muted small"><?= h(t('Zum Schneiden und Komprimieren braucht dieses Werkzeug JavaScript. Alles läuft im Browser, kein Video wird hochgeladen.')) ?></p>
