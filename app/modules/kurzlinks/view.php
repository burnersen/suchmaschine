<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kurzlinks“: Formular und Liste ohne JavaScript (die App in kurzlinks.js ersetzt beides). Speichern und Löschen macht der Haken post in tool.php. */
$links = $me ? smShortList($me['id']) : [];
// Gerade angelegter Kurzlink (?new=…) wird in der Liste hervorgehoben
$new = preg_match('/^[A-Za-z0-9_-]{3,40}$/', $g('new')) ? $g('new') : ''; ?>
<?php if (!$me): ?>
        <p class="muted"><?= h(t('Kurzlinks kann man nach dem Anmelden anlegen.')) ?></p>
<?php elseif (smSetting('shortener') !== '1'): ?>
        <p class="muted"><?= h(t('Kurzlinks sind ausgeschaltet.')) ?></p>
<?php else: ?>
        <form method="post" action="<?= h(smToolUrl('kurzlinks')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="short_add">
            <label class="field"><span><?= h(t('Lange Adresse')) ?></span><input type="url" name="url" required maxlength="2000" placeholder="https://example.org/ein/sehr/langer/pfad" autocomplete="off" spellcheck="false"></label>
            <label class="field field--short"><span><?= h(t('Wunschname (optional)')) ?></span><input type="text" name="code" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,39}" autocomplete="off" spellcheck="false"></label>
            <label class="check"><input type="checkbox" name="strip" value="1" checked> <?= h(t('Tracking-Parameter entfernen (utm_…, fbclid …)')) ?></label>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Kurzlink erstellen')) ?></button></div>
        </form>
<?php if ($links): ?>
        <ul class="list shortlist">
<?php foreach ($links as $l): ?>
            <li class="list__row<?= $l['code'] === $new ? ' is-new' : '' ?>">
                <span class="list__main"><code class="copy" data-copy title="<?= h(t('Klicken zum Kopieren')) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h($l['short']) ?></code><br>
                    <small class="muted list__url"><?= h($l['title'] !== '' ? $l['title'] . ' · ' : '') ?><?= h($l['url']) ?> · <?= h(t('%d Aufrufe', $l['hits'])) ?> · <?= h(smDate($l['created'])) ?></small></span>
                <form method="post" action="<?= h(smToolUrl('kurzlinks')) ?>" data-confirm="<?= h(t('Kurzlink löschen?')) ?>"><?= smCsrfField($me) ?><input type="hidden" name="do" value="short_del"><input type="hidden" name="code" value="<?= h($l['code']) ?>">
                    <button type="submit" class="btn btn--small btn--danger"><?= h(t('Löschen')) ?></button></form>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
<?php endif; ?>
