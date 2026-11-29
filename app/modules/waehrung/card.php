<?php defined('SM_VERSION') || exit;
/** Werkzeug „Währungen“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Währungsrechner')) ?></p>
<?php if (!empty($c['error'])): ?>
        <p><?= h($c['error']) ?></p>
<?php else: ?>
        <p class="ia__expr"><?= h($nf($c['amount'])) ?> <?= h($c['from']) ?> =</p>
        <p class="ia__big"><output><?= h(smFmtNumber($c['result'], 2)) ?></output> <?= h($c['to']) ?></p>
        <p class="muted small">1 <?= h($c['from']) ?> = <?= h(smFmtNumber($c['rate'], 6)) ?> <?= h($c['to']) ?> · 1 <?= h($c['to']) ?> = <?= h(smFmtNumber(1 / $c['rate'], 6)) ?> <?= h($c['from']) ?>
            · <?= h(t('Referenzkurs der EZB vom %s, abgerufen %s. Wird einmal am Tag nach der Veröffentlichung der EZB (gegen 16 Uhr) neu geholt.', $c['date'] !== '' ? smDate((int)strtotime($c['date'])) : '?', !empty($c['fetched']) ? date(smLang() === 'de' ? 'd.m.Y, H:i' : 'Y-m-d H:i', $c['fetched']) . (smLang() === 'de' ? ' Uhr' : '') : '?')) ?></p>
<?php if (empty($inTools)): /* unter Werkzeuge steht das Formular schon über der Karte */ ?>
        <form class="ia__form" method="get" action="<?= h(smBase()) ?>">
            <input type="hidden" name="card" value="waehrung">
            <input type="text" inputmode="decimal" name="fx_a" value="<?= h($nf($c['amount'])) ?>" aria-label="<?= h(t('Betrag')) ?>">
            <select name="fx_f" aria-label="<?= h(t('Von')) ?>"><?php foreach ($c['list'] as $cc): ?><option<?= $cc === $c['from'] ? ' selected' : '' ?>><?= h($cc) ?></option><?php endforeach; ?></select>
            <span>→</span>
            <select name="fx_t" aria-label="<?= h(t('Nach')) ?>"><?php foreach ($c['list'] as $cc): ?><option<?= $cc === $c['to'] ? ' selected' : '' ?>><?= h($cc) ?></option><?php endforeach; ?></select>
            <button type="submit" class="btn btn--small"><?= h(t('Umrechnen')) ?></button>
        </form>
<?php endif; ?>
<?php endif; ?>
