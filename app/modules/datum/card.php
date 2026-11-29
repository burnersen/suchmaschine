<?php defined('SM_VERSION') || exit;
/** Werkzeug „Datumsrechner und Alter“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
<?php if ($c['mode'] === 'diff'): ?>
        <p class="ia__label"><?= h(t('Datumsrechner')) ?></p>
        <p class="ia__big"><?= h(t('%s Tage', smFmtNumber(abs($c['days'])))) ?></p>
        <p><?= h(smLongDate($c['a'])) ?> → <?= h(smLongDate($c['b'])) ?></p>
        <p class="muted small"><?= h(t('Das sind %d Wochen und %d Tage, davon %d Werktage (Montag bis Freitag, ohne Feiertage). Der Endtag zählt nicht mit.', $c['weeks'], $c['rest'], $c['work'])) ?></p>
<?php elseif ($c['mode'] === 'add'): ?>
        <p class="ia__label"><?= h(t('Datumsrechner')) ?></p>
        <p class="ia__big"><?= h(smLongDate($c['b'])) ?></p>
        <p class="muted small"><?= h(smDate($c['a'])) ?> <?= h($c['sign']) ?> <?= h($c['n'] . ' ' . ['day' => t('Tage'), 'week' => t('Wochen'), 'month' => t('Monate'), 'year' => t('Jahre')][$c['unit']]) ?>
            · <?= h($c['days'] === 0 ? t('das ist heute') : ($c['days'] > 0 ? t('in %d Tagen', $c['days']) : t('vor %d Tagen', -$c['days']))) ?> · <?= h(t('KW %d', (int)date('W', $c['b']))) ?></p>
<?php elseif ($c['mode'] === 'weekday'): ?>
        <p class="ia__label"><?= h(t('Wochentag')) ?></p>
        <p class="ia__big"><?= h(smLongDate($c['a'])) ?></p>
        <p class="muted small"><?= h(t('KW %d', $c['kw'])) ?> · <?= h(t('%d. Tag des Jahres, noch %d Tage bis Jahresende', $c['doy'], $c['left'])) ?>
            · <?= h($c['days'] === 0 ? t('das ist heute') : ($c['days'] > 0 ? t('in %d Tagen', $c['days']) : t('vor %d Tagen', -$c['days']))) ?><?php if ($c['holiday'] !== ''): ?> · <strong><?= h($c['holiday']) ?></strong><?php endif; ?></p>
<?php elseif ($c['mode'] === 'work'): ?>
        <p class="ia__label"><?= h(t('Arbeitstage')) ?> · <?= h($c['state'] !== '' ? smStates()[$c['state']] : t('nur bundesweite Feiertage')) ?></p>
        <p class="ia__big"><?= h(t('%s Arbeitstage', smFmtNumber($c['work']))) ?></p>
        <p><?= h(smLongDate($c['a'])) ?> → <?= h(smLongDate($c['b'])) ?></p>
        <p class="muted small"><?= h(t('Montag bis Freitag, ohne gesetzliche Feiertage, Anfangs- und Endtag zählen mit. Insgesamt %d Kalendertage.', $c['days'])) ?></p>
<?php if ($c['hol']): ?>
        <p class="muted small"><?= h(t('Feiertage an Werktagen:')) ?> <?= h(implode(', ', array_map(function ($x) { return $x[1] . ' (' . smDate($x[0]) . ')'; }, $c['hol']))) ?></p>
<?php endif; ?>
<?php elseif ($c['mode'] === 'addwork'): ?>
        <p class="ia__label"><?= h(t('Datumsrechner')) ?> · <?= h($c['state'] !== '' ? smStates()[$c['state']] : t('nur bundesweite Feiertage')) ?></p>
        <p class="ia__big"><?= h(smLongDate($c['b'])) ?></p>
        <p class="muted small"><?= h(smDate($c['a'])) ?> <?= h($c['sign']) ?> <?= h(t('%d Arbeitstage', $c['n'])) ?>
            · <?= h($c['days'] === 0 ? t('das ist heute') : ($c['days'] > 0 ? t('in %d Tagen', $c['days']) : t('vor %d Tagen', -$c['days']))) ?> · <?= h(t('KW %d', (int)date('W', $c['b']))) ?></p>
<?php else: ?>
        <p class="ia__label"><?= h(t('Alter')) ?></p>
        <p class="ia__big"><?= h(t('%d Jahre', $c['years'])) ?></p>
        <p><?= h(t('Geboren am %s', smLongDate($c['a']))) ?></p>
        <p class="muted small"><?= h($c['until'] === 0 ? t('Heute ist der Geburtstag! Herzlichen Glückwunsch zum %d.', $c['years']) : t('Nächster Geburtstag: %s, in %d Tagen (wird %d)', smLongDate($c['next']), $c['until'], $c['turns'])) ?>
            · <?= h(t('%s Tage auf der Welt', smFmtNumber($c['lived']))) ?></p>
<?php endif; ?>
