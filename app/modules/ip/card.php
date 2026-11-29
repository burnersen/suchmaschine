<?php defined('SM_VERSION') || exit;
/** Werkzeug „Meine IP und was Seiten sehen“: Sofort-Antwort. $c = die Antwort aus instant.php, dazu $q, $me, $inTools, $nf (siehe app/views/_instant.php) */ ?>
        <p class="ia__label"><?= h(t('Deine IP-Adresse')) ?></p>
        <p class="ia__big"><output><?= h($c['ip']) ?></output> <button type="button" class="btn btn--small" data-copy-text="<?= h($c['ip']) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></p>
        <p class="muted small"><?= h($c['v6'] ? 'IPv6' : 'IPv4') ?> · <?= h(t('So sieht dieser Server dich. Hinter einem VPN, Proxy oder Mobilfunk-NAT ist das deren Adresse.')) ?></p>
<?php $other = $c['v6'] ? 'IPv4' : 'IPv6'; $src = smIpOtherSources($c['v6']); ?>
        <div class="ipother" data-ip-other data-own="<?= h($src['own']) ?>" data-ext="<?= h($src['ext']) ?>" data-fail="<?= h(t('Keine %s gefunden. Vermutlich hat dein Anschluss gerade keine.', $other)) ?>" hidden>
            <p class="ia__label"><?= h(t('Deine %s-Adresse', $other)) ?></p>
            <p class="ia__big" data-ip-out hidden><output></output> <button type="button" class="btn btn--small" data-copy-text="" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></p>
            <p class="muted small" data-ip-msg></p>
            <p data-ip-ask hidden><button type="button" class="btn btn--small" data-ip-go><?= h(t('%s auch anzeigen', $other)) ?></button>
                <small class="muted"><?= h(t('Fragt dafür einmal ipify.org. Der Dienst sieht dabei deine Adresse.')) ?></small></p>
        </div>
