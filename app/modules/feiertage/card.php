<?php defined('SM_VERSION') || exit;
/** Werkzeug „Feiertage und Brückentage“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */
switch ($c['type']):
case 'bridges': ?>
        <p class="ia__label"><?= h(t('Brückentage %d', $c['year'])) ?> · <?= h($c['state'] !== '' ? smStates()[$c['state']] : t('nur bundesweite Feiertage')) ?></p>
<?php if (!$c['list']): ?>
        <p><?= h(t('Keine lohnenden Brückentage gefunden.')) ?></p>
<?php else: ?>
        <table class="table ia__table">
            <tr><th><?= h(t('Zeitraum')) ?></th><th><?= h(t('Urlaub')) ?></th><th><?= h(t('Frei')) ?></th></tr>
<?php foreach ($c['list'] as $b): ?>
            <tr<?= $b['to'] < mktime(0, 0, 0) ? ' class="is-past"' : '' ?>><td><strong><?= h(smDate($b['from'])) ?> – <?= h(smDate($b['to'])) ?></strong><br><small class="muted"><?= h(implode(', ', $b['names'])) ?> · <?= h(t('Urlaub nehmen: %s', implode(', ', array_map(function ($t) { return smShortDay($t) . ' ' . date(smLang() === 'de' ? 'j.n.' : 'n/j', $t); }, $b['days'])))) ?></small></td>
                <td><?= h(t('%d Tage', $b['vacation'])) ?></td><td><strong><?= h(t('%d Tage', $b['total'])) ?></strong></td></tr>
<?php endforeach; ?>
        </table>
<?php endif; ?>
        <p class="muted small"><?= h(t('Gerechnet mit Montag bis Freitag als Arbeitstage und den gesetzlichen Feiertagen. Schulferien sind nicht berücksichtigt.')) ?></p>
<?php break; case 'holidays': ?>
        <p class="ia__label"><?= h(t('Feiertage %d', $c['year'])) ?> · <?= h($c['state'] !== '' ? smStates()[$c['state']] : t('alle Bundesländer')) ?></p>
<?php if ($c['next']): ?>        <p><?= h(t('Nächster Feiertag: %s, %s', $c['next']['name'], smLongDate($c['next']['ts']))) ?> <span class="muted">(<?= h(t('in %d Tagen', max(0, smDayDiff(mktime(0, 0, 0), $c['next']['ts'])))) ?>)</span></p><?php endif; ?>
        <table class="table ia__table">
<?php foreach ($c['list'] as $hd): ?>
            <tr<?= $hd['ts'] < mktime(0, 0, 0) ? ' class="is-past"' : '' ?>><td><?= h(smLongDate($hd['ts'])) ?></td><td><strong><?= h($hd['name']) ?></strong>
<?php if ($c['state'] === '' && $hd['where'] !== ''): ?><br><small class="muted"><?= h(t('nur in: %s', $hd['where'])) ?></small><?php endif; ?>
<?php if ($hd['note'] !== ''): ?><br><small class="muted"><?= h($hd['note']) ?></small><?php endif; ?></td></tr>
<?php endforeach; ?>
        </table>
        <p class="muted small"><?= h(t('Gesetzliche Feiertage, ohne Gewähr. Regionale Besonderheiten (z. B. Augsburger Friedensfest) fehlen.')) ?></p>
<?php break; endswitch; ?>
