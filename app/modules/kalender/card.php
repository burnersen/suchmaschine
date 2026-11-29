<?php defined('SM_VERSION') || exit;
/** Werkzeug „Kalenderwoche und Jahreskalender“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */
switch ($c['type']):
case 'week': ?>
        <p class="ia__label"><?= h($c['current'] ? t('Aktuelle Kalenderwoche') : t('Kalenderwoche')) ?></p>
        <p class="ia__big"><?= h(t('KW %d', $c['week'])) ?> <small class="muted"><?= (int)$c['year'] ?></small></p>
        <p><?= h(smLongDate($c['from'])) ?> – <?= h(smLongDate($c['to'])) ?></p>
        <p class="muted small"><?= h(t('Das Jahr %d hat %d Kalenderwochen (ISO 8601, Woche beginnt am Montag).', $c['year'], $c['weeks'])) ?>
            <a href="<?= h(smUrl(['q' => 'kw ' . ($c['week'] > 1 ? $c['week'] - 1 : 52) . ' ' . ($c['week'] > 1 ? $c['year'] : $c['year'] - 1)])) ?>">‹ <?= h(t('vorige')) ?></a>
            · <a href="<?= h(smUrl(['q' => 'kw ' . ($c['week'] < $c['weeks'] ? $c['week'] + 1 : 1) . ' ' . ($c['week'] < $c['weeks'] ? $c['year'] : $c['year'] + 1)])) ?>"><?= h(t('nächste')) ?> ›</a></p>
<?php break; case 'time': ?>
        <p class="ia__label"><?= h(t('Datum und Uhrzeit')) ?></p>
        <p class="ia__big" data-clock><?= h(date('H:i:s', $c['ts'])) ?></p>
        <p><?= h(smLongDate($c['ts'])) ?></p>
        <p class="muted small"><?= h(t('KW %d · Tag %d des Jahres · Zeitzone %s', (int)date('W', $c['ts']), (int)date('z', $c['ts']) + 1, date_default_timezone_get())) ?> · <?= h(t('Unix-Zeit')) ?> <code><?= (int)$c['ts'] ?></code></p>
<?php break; case 'yearcal': ?>
        <p class="ia__label"><?= h(t('Jahreskalender %d', $c['year'])) ?> · <?= h($c['state'] !== '' ? smStates()[$c['state']] : t('bundesweite Feiertage')) ?>
            <button type="button" class="btn btn--small" data-print><?= h(t('Drucken')) ?></button></p>
        <div class="yearcal">
<?php $wd = smLang() === 'de' ? ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] : ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']; $today = date('Y-m-d');
for ($mo = 1; $mo <= 12; $mo++): $first = mktime(0, 0, 0, $mo, 1, $c['year']); $dim = (int)date('t', $first); $off = (int)date('N', $first) - 1; ?>
            <table class="yearcal__m"><caption><?= h(smMonthName($mo)) ?></caption>
                <tr><th class="yearcal__kw"><?= h(t('KW')) ?></th><?php foreach ($wd as $w): ?><th><?= h($w) ?></th><?php endforeach; ?></tr>
<?php for ($cell = 0; $cell < $off + $dim; $cell += 7): ?>
                <tr><td class="yearcal__kw"><?= (int)date('W', mktime(0, 0, 0, $mo, max(1, $cell - $off + 1), $c['year'])) ?></td>
<?php for ($k = 0; $k < 7; $k++): $dd = $cell + $k - $off + 1; if ($dd < 1 || $dd > $dim): ?><td></td><?php else: $key = sprintf('%04d-%02d-%02d', $c['year'], $mo, $dd); $hn = $c['hol'][$key] ?? ''; ?>
                    <td class="<?= $k >= 5 ? 'is-we ' : '' ?><?= $hn !== '' ? 'is-hol ' : '' ?><?= $key === $today ? 'is-today' : '' ?>"<?= $hn !== '' ? ' title="' . h($hn) . '"' : '' ?>><?= $dd ?></td>
<?php endif; endfor; ?>
                </tr>
<?php endfor; ?>
            </table>
<?php endfor; ?>
        </div>
<?php break; endswitch; ?>
