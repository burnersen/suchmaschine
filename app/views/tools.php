<?php defined('SM_VERSION') || exit;
/**
 * Werkzeuge: Übersicht und Rahmen um ein einzelnes Werkzeug. Das Werkzeug selbst kommt aus seinem Ordner app/modules/<id>/:
 * view.php ist das Formular (oder der Ersatz ohne JavaScript), die Browser-App hängt sich in <div data-cf-app> ein.
 * $tool = gerade benutztes Werkzeug, $info = sein Manifest, $allowed = darf der Besucher es benutzen,
 * $card = Ergebnis als Sofort-Antwort (oder null), $toolErr = Fehlertext
 *
 * Helfer für die view.php der Module:
 *   $g('feld', 'vorgabe')        Feld aus der Adresse
 *   $form('id', ' attribut')     öffnet das Formular des Werkzeugs (GET), schließen mit </form>
 *   $sel('name', [wert => text], $aktuell)   Auswahlliste
 *   $result('id')                zeigt Ergebnis oder Fehler an dieser Stelle
 *   $ex('200 + 19%')             Beispiel zum Anklicken (sucht danach)
 */
$de = smLang() === 'de';
$g = function (string $k, string $def = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : $def; };
$ex = function (string $q) { return '<a class="chip" href="' . h(smUrl(['q' => $q])) . '"><code>' . h($q) . '</code></a>'; };
// Ergebnis in der Karte des Werkzeugs
$result = function (string $id) use ($tool, $card, $toolErr, $me, $prefs) {
    if ($tool !== $id) return;
    if ($toolErr !== '') { echo '<div class="alert alert--error tool__err">' . h($toolErr) . '</div>'; return; }
    if (!$card) return;
    $instant = $card;
    $q = (string)($_GET['ia'] ?? '');
    $inTools = true;
    $toolId = $id;
    require __DIR__ . '/_instant.php';
};
$form = function (string $id, string $extra = '') { return '<form method="get" action="' . h(smBase()) . '" class="form tool__form"' . $extra . '><input type="hidden" name="a" value="tools"><input type="hidden" name="tool" value="' . h($id) . '">'; };
$sel = function (string $name, array $opts, string $cur) {
    $s = '<select name="' . h($name) . '">';
    foreach ($opts as $k => $v) $s .= '<option value="' . h((string)$k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . h($v) . '</option>';
    return $s . '</select>';
};
$state = $g('st', (string)($me['prefs']['state'] ?? ''));
$needLogin = $info && !$allowed;
$count = smToolCount($me);   // was dieser Besucher benutzen kann, so wie bei „ohne Internet“
$more = count(smTools()) - $count;
$offcopy = !empty($offcopy);
$offTools = $offTools ?? [];
// Beispiele für den Hinweis „läuft auch ohne Internet“: bekannte Werkzeuge zuerst, nur was es hier wirklich gibt
$offEx = implode(', ', array_map(function ($m) { return t($m['name']); }, array_slice(array_merge(array_filter(['video' => $offTools['video'] ?? null, 'rechner' => $offTools['rechner'] ?? null, 'qr' => $offTools['qr'] ?? null]), $offTools), 0, 3)));
?>
<main class="page page--tools"<?= $offcopy ? ' data-offcopy' : '' ?><?php if (!empty($me) && !$offcopy): ?> data-tools-favs="<?= h(json_encode(smCleanToolFavs($me['prefs']['tool_favs'] ?? []))) ?>" data-tools-fav-post="<?= h(smUrl(['a' => 'tools', 'fav' => 1])) ?>" data-csrf="<?= h($me['csrf']) ?>"<?php endif; ?>>
<?php if ($tool === ''): ?>
    <div class="tools__head">
        <h1 class="page__title"><?= h(t('Werkzeuge')) ?></h1>
        <label class="tools__find"><span class="visually-hidden"><?= h(t('Werkzeug finden')) ?></span>
            <input type="search" placeholder="<?= h(t('Werkzeug finden … (Taste /)')) ?>" autocomplete="off" spellcheck="false" data-tools-find aria-label="<?= h(t('Werkzeug finden')) ?>"></label>
    </div>
<?php if ($offcopy): ?>
    <div class="alert tools__offnote" role="status"><?= h(t('Gerade ohne Internet: Die %d Werkzeuge, die nur im Browser laufen, kannst du trotzdem benutzen. Die anderen sind ausgegraut.', count($offTools))) ?></div>
<?php else: ?>
    <p class="tools__stat"><span><strong><?= $count ?></strong> <?= h(t('Werkzeuge')) ?></span><?php if ($offTools): ?> <span>📲 <strong><?= count($offTools) ?></strong> <?= h(t('auch ohne Internet')) ?></span><?php endif; ?><?php if ($more > 0): ?> <span>🔒 <strong><?= $more ?></strong> <?= h(t('weitere nach dem Anmelden')) ?></span><?php endif; ?></p>
<?php endif; ?>
    <nav class="tools__jump" data-tools-jump aria-label="<?= h(t('Gruppen')) ?>">
<?php $gi = 0; foreach (smToolGroups() as $gname => $items): $gi++; ?>
        <a class="chip" href="#gruppe-<?= $gi ?>"><?= h(t($gname)) ?> <small><?= count($items) ?></small></a>
<?php endforeach; ?>
    </nav>
    <section class="tools__pinned" data-tools-pinned hidden>
        <h2 class="tools__group"><?= h(t('Favoriten')) ?></h2>
        <div class="toolgrid" data-tools-pinned-list></div>
    </section>
    <section class="tools__pinned" data-tools-recent hidden>
        <h2 class="tools__group"><?= h(t('Zuletzt benutzt')) ?></h2>
        <div class="toolgrid toolgrid--small" data-tools-recent-list></div>
    </section>
    <p class="muted tools__none" data-tools-none hidden><?= h(t('Kein Werkzeug gefunden. Vielleicht hilft die normale Suche?')) ?></p>
<?php $gi = 0; foreach (smToolGroups() as $gname => $items): $gi++; ?>
    <section class="tools__sec" data-tools-sec id="gruppe-<?= $gi ?>">
    <h2 class="tools__group"><?= h(t($gname)) ?></h2>
    <div class="toolgrid">
<?php foreach ($items as $id => $m): $name = t($m['name']); $desc = t($m['desc']); ?>
        <a class="toolcard" id="<?= $id ?>" href="<?= h(smToolUrl($id)) ?>" data-tool="<?= $id ?>"<?= isset($offTools[$id]) ? ' data-off' : '' ?> data-kw="<?= h(mb_strtolower($name . ' ' . $desc . ' ' . $m['kw'])) ?>"><span class="toolcard__ico" aria-hidden="true"><?= h($m['icon']) ?></span>
            <span class="toolcard__text"><strong><?= h($name) ?><?php if ($m['new']): ?> <span class="toolcard__new"><?= h(t('neu')) ?></span><?php endif; ?><?php if (!smToolAllowed($id, $me)): ?> <span class="toolcard__lock" title="<?= h(t('nach dem Anmelden')) ?>">🔒</span><?php endif; ?></strong><small><?= h($desc) ?></small></span></a>
<?php endforeach; ?>
    </div>
    </section>
<?php endforeach; ?>
<?php if ($offTools && !$offcopy): ?>
    <p class="muted small tools__offhint" data-offhint data-app-text="<?= h(t('Als App gespeichert: %d Werkzeuge liegen auf diesem Gerät und laufen auch ohne Internet, zum Beispiel %s.', count($offTools), $offEx)) ?>">📲 <span><?= h(t('Tipp: Speicherst du die Seite als App auf dem Startbildschirm (PWA), laufen %d Werkzeuge auch ohne Internet, zum Beispiel %s.', count($offTools), $offEx)) ?></span></p>
<?php endif; ?>
    <p class="muted small tools__foot"><?= h(t('Alle Werkzeuge laufen ohne Suchdienst und ohne Guthaben. Mit ☆ heftest du sie oben an.')) ?> <a href="<?= h(smUrl(['a' => 'help'])) ?>#sofort"><?= h(t('Alle Sofort-Antworten in der Hilfe')) ?></a> · <?= h(t('Abkürzungen im Suchfeld: !qr, !scan, !pw, !kurz, !notiz, !json …')) ?></p>
<?php else: $id = $tool; $gname = $info['group']; $ico = h($info['icon']); $name = t($info['name']); $desc = t($info['desc']); ?>
    <nav class="crumbs" aria-label="<?= h(t('Brotkrumen')) ?>"><a href="<?= h(smUrl(['a' => 'tools'])) ?>" data-tools-back>← <?= h(t('Alle Werkzeuge')) ?></a> <span aria-hidden="true">·</span> <span><?= h(t($gname)) ?></span></nav>
    <section class="panel tool tool--single<?= $isApp ? ' tool--app' : '' ?>" id="<?= $id ?>" data-tool-page="<?= $id ?>">
        <div class="tool__top">
            <h1 class="tool__title"><span aria-hidden="true"><?= $ico ?></span> <?= h($name) ?></h1>
            <button type="button" class="iconbtn tool__pin" data-tool-pin="<?= $id ?>" title="<?= h(t('Als Favorit anheften')) ?>" aria-label="<?= h(t('Als Favorit anheften')) ?>" data-on="<?= h(t('Favorit entfernen')) ?>" data-off="<?= h(t('Als Favorit anheften')) ?>">☆</button>
        </div>
        <p class="muted small tool__desc"><?= h($desc) ?></p>
<?php if ($needLogin): ?>
        <div class="alert"><?= h(t('Dieses Werkzeug ist nur nach dem Anmelden verfügbar.')) ?>
            <p><a class="btn btn--primary btn--small" href="<?= h(smUrl(['a' => 'login', 'next' => smSelf()])) ?>"><?= h(t('Anmelden')) ?></a></p></div>
<?php elseif ($isApp): ?>
        <div class="cf tool__app" data-cf-app="<?= $id ?>" data-tool="<?= $id ?>"><p class="muted small tool__loading"><span class="spinner"></span> <?= h(t('Wird geladen …')) ?></p></div>
        <noscript><p class="alert alert--error"><?= h(t('Dieses Werkzeug läuft im Browser und braucht JavaScript.')) ?></p></noscript>
<?php endif; ?>
<?php if (!$needLogin): ?>
        <div class="tool__fallback"<?= $isApp ? ' data-cf-fallback' : '' ?>>
<?php if ($info['has']['view']) { smModuleLib($id); require smModulePath($id, 'view.php'); } ?>
        </div>
<?php endif; ?>
    </section>
<?php $sib = array_diff_key(smToolGroups()[$gname], [$id => 1]); ?>
    <nav class="toolmore" aria-label="<?= h(t('Weitere Werkzeuge')) ?>">
<?php if ($sib): ?>
        <span class="toolmore__label"><?= h(t('Mehr dazu:')) ?></span>
<?php foreach ($sib as $sid => $sm): ?>
        <a class="chip" href="<?= h(smToolUrl($sid)) ?>"><span aria-hidden="true"><?= h($sm['icon']) ?></span> <?= h(t($sm['name'])) ?></a>
<?php endforeach; ?>
<?php endif; ?>
        <a class="chip chip--all" href="<?= h(smUrl(['a' => 'tools'])) ?>"><?= h(t('Alle Werkzeuge')) ?></a>
    </nav>
<?php endif; ?>
</main>
