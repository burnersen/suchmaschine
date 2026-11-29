<?php defined('SM_VERSION') || exit;
/** Werkzeug „Würfel, Münze, Lotto“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */
switch ($c['type']):
case 'coin': ?>
        <p class="ia__label"><?= h(t('Münzwurf')) ?></p>
        <p class="ia__big ia__coin" data-coin data-heads="<?= h(t('Kopf')) ?>" data-tails="<?= h(t('Zahl')) ?>"><?= h($c['heads'] ? t('Kopf') : t('Zahl')) ?></p>
        <p><button type="button" class="btn btn--small" data-reroll="coin"><?= h(t('Nochmal werfen')) ?></button></p>
<?php break; case 'dice': ?>
        <p class="ia__label"><?= h(t('Würfel')) ?> <small class="muted"><?= (int)$c['n'] ?> × W<?= (int)$c['faces'] ?></small></p>
        <p class="ia__dice" data-dice data-n="<?= (int)$c['n'] ?>" data-faces="<?= (int)$c['faces'] ?>"><?php foreach ($c['rolls'] as $r): ?><span class="die"><?= (int)$r ?></span><?php endforeach; ?></p>
<?php if ($c['n'] > 1): ?><p><?= h(t('Summe')) ?>: <strong data-dice-sum><?= (int)$c['sum'] ?></strong></p><?php endif; ?>
        <p><button type="button" class="btn btn--small" data-reroll="dice"><?= h(t('Nochmal würfeln')) ?></button> <span class="muted small"><?= h(t('Auch: „würfel 3“, „2w20“, „3d6“')) ?></span></p>
<?php break; case 'random': ?>
        <p class="ia__label"><?= h(t('Zufallszahl von %d bis %d', $c['min'], $c['max'])) ?></p>
        <p class="ia__big" data-random data-min="<?= (int)$c['min'] ?>" data-max="<?= (int)$c['max'] ?>"><?= (int)$c['value'] ?></p>
        <p><button type="button" class="btn btn--small" data-reroll="random"><?= h(t('Neue Zahl')) ?></button> <span class="muted small"><?= h(t('Auch: „zufallszahl 1-6“, „random 10 to 20“')) ?></span></p>
<?php break; case 'lotto': ?>
        <p class="ia__label"><?= h($c['game'] === 'euro' ? t('Eurojackpot: 5 aus 50 und 2 aus 12') : t('Lotto 6 aus 49 mit Superzahl')) ?></p>
        <p class="ia__dice ia__balls"><?php foreach ($c['main'] as $n): ?><span class="ball"><?= (int)$n ?></span><?php endforeach; ?>
            <?php foreach ($c['extra'] as $n): ?><span class="ball ball--extra" title="<?= h($c['game'] === 'euro' ? t('Eurozahl') : t('Superzahl')) ?>"><?= (int)$n ?></span><?php endforeach; ?></p>
        <p><a class="btn btn--small" href="<?= h(!empty($inTools) ? smToolUrl('zufall', ['z' => $c['game'] === 'euro' ? 'euro' : 'lotto']) : smUrl(['q' => $q])) ?>"><?= h(t('Neue Zahlen')) ?></a>
            <span class="muted small"><?= h(t('Zufällig gezogen, ohne Gewähr auf Gewinn.')) ?></span></p>
<?php break; case 'card': ?>
        <p class="ia__label"><?= h(t('Gezogene Karte')) ?></p>
        <p class="ia__playcard<?= $c['red'] ? ' is-red' : '' ?>"><span><?= h($c['rank']) ?></span><span><?= h($c['suit']) ?></span></p>
        <p><a class="btn btn--small" href="<?= h(!empty($inTools) ? smToolUrl('zufall', ['z' => 'card']) : smUrl(['q' => $q])) ?>"><?= h(t('Neue Karte')) ?></a></p>
<?php break; case 'yesno': ?>
        <p class="ia__label"><?= h(t('Ja oder nein?')) ?></p>
        <p class="ia__big"><?= h($c['yes'] ? t('Ja!') : t('Nein!')) ?></p>
        <p><a class="btn btn--small" href="<?= h(!empty($inTools) ? smToolUrl('zufall', ['z' => 'yesno']) : smUrl(['q' => $q])) ?>"><?= h(t('Nochmal fragen')) ?></a></p>
<?php break; endswitch; ?>
