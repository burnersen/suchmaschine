<?php defined('SM_VERSION') || exit;
$surl = function (string $t, array $more = []) { return smUrl(['a' => 'settings', 'tab' => $t !== 'search' ? $t : null] + $more); };
$lists = smDomainLists($me);
?>
<main class="page">
    <h1 class="page__title"><?= h(t('Einstellungen')) ?></h1>
    <p class="muted small page__lead"><?= h(t('Alles hier gilt nur für dein Konto. Andere Konten sehen deine Listen, Bangs und Linsen nicht.')) ?><?php if ($me['is_admin']): ?> <?= h(t('Den Standard für alle legst du in der Verwaltung fest.')) ?><?php endif; ?></p>

    <nav class="subnav">
<?php foreach (smSettingsTabs() as $k => $v): ?>
        <a href="<?= h($surl($k)) ?>"<?= $k === $tab ? ' class="is-active" aria-current="page"' : '' ?>><?= h($v) ?></a>
<?php endforeach; ?>
    </nav>

<?php if ($tab === 'search'): ?>
    <section class="panel">
        <h2><?= h(t('Suche')) ?></h2>
        <form method="post" action="<?= h($surl('search')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="prefs">
<?php $pvChoices = smProvChoices((int)$me['id']); if (count($pvChoices) > 1): $pvNow = smProvFor($me); ?>
            <fieldset class="field"><legend><?= h(t('Suchdienst')) ?></legend>
                <div class="seg">
<?php foreach ($pvChoices as $k): ?>
                    <label><input type="radio" name="provider" value="<?= h($k) ?>"<?= $k === $pvNow ? ' checked' : '' ?>><span><?= h(smProvName($k)) ?></span></label>
<?php endforeach; ?>
                </div>
                <small class="muted"><?= h(t('Bei welchem Dienst du suchst. Was er kann (Reiter wie Bilder oder News, Vorschläge, KI-Antwort), zeigt die Suche dann passend an. Standard ist %s.', smProvName(smProvDefault()))) ?></small>
            </fieldset>
<?php endif; ?>
            <div class="form__row">
                <label class="field"><span><?= h(t('Region')) ?></span>
                    <select name="country"><?php foreach (smCountries() as $k => $v): ?><option value="<?= h($k) ?>"<?= $k === $prefs['country'] ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
                <label class="field"><span><?= h(t('Sprache der Ergebnisse')) ?></span>
                    <select name="search_lang"><?php foreach (smSearchLangs() as $k => $v): ?><option value="<?= h($k) ?>"<?= $k === $prefs['search_lang'] ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
            </div>
            <fieldset class="field"><legend><?= h(t('SafeSearch')) ?></legend>
                <div class="seg">
<?php foreach (['strict' => t('Streng'), 'moderate' => t('Mittel'), 'off' => t('Aus')] as $k => $v): ?>
                    <label><input type="radio" name="safesearch" value="<?= $k ?>"<?= $k === $prefs['safesearch'] ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset class="field"><legend><?= h(t('Weitere Treffer')) ?></legend>
                <div class="seg">
<?php foreach (['pages' => t('Seitenweise'), 'endless' => t('Endlos scrollen')] as $k => $v): ?>
                    <label><input type="radio" name="scroll" value="<?= $k ?>"<?= $k === $prefs['scroll'] ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
            </fieldset>
            <div id="sort"></div>
<?php $sp = $prefs; require __DIR__ . '/_sortprefs.php'; ?>
<?php if (smExFor('suggest', $me) || smExFor('spell', $me) || smExFor('answer', $me)): ?>
            <h3 class="form__sub" id="extras"><?= h(t('Hilfen von Brave')) ?></h3>
<?php if (smExFor('suggest', $me)): ?>
            <label class="switch"><input type="checkbox" name="x_suggest" value="1"<?= $prefs['x_suggest'] !== 'off' ? ' checked' : '' ?>><span class="switch__ui"></span>
                <span><?= h(t('Suchvorschläge beim Tippen')) ?><br><small class="muted"><?= h(t('Brave schlägt passende Suchen vor, unter deinen eigenen letzten Suchen.')) ?></small></span></label>
<?php else: ?><input type="hidden" name="x_suggest" value="<?= $prefs['x_suggest'] !== 'off' ? '1' : '' ?>"><?php endif; ?>
<?php if (smExFor('spell', $me)): ?>
            <label class="switch"><input type="checkbox" name="x_spell" value="1"<?= $prefs['x_spell'] !== 'off' ? ' checked' : '' ?>><span class="switch__ui"></span>
                <span><?= h(t('Rechtschreibhilfe („Meintest du …?“)')) ?><br><small class="muted"><?= h(t('Zeigt über den Treffern eine korrigierte Schreibweise, wenn du dich vertippt hast.')) ?></small></span></label>
<?php else: ?><input type="hidden" name="x_spell" value="<?= $prefs['x_spell'] !== 'off' ? '1' : '' ?>"><?php endif; ?>
<?php if (smExFor('answer', $me)): ?>
            <fieldset class="field"><legend><?= h(t('KI-Antwort von Brave')) ?></legend>
                <div class="seg">
<?php foreach (['off' => t('Aus'), 'button' => t('Auf Knopfdruck'), 'auto' => t('Automatisch')] as $k => $v): ?>
                    <label><input type="radio" name="x_answer" value="<?= $k ?>"<?= $k === $prefs['x_answer'] ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
<?php endforeach; ?>
                </div>
                <small class="muted"><?= h(t('Eine kurze Antwort zur Suche über den Treffern. Sie braucht ein paar Sekunden und kostet bei Brave Guthaben, darum ist „Auf Knopfdruck“ voreingestellt. „Automatisch“ holt sie bei jeder neuen Suche auf „Alle“, die Treffer warten nicht darauf.')) ?></small>
            </fieldset>
<?php else: ?><input type="hidden" name="x_answer" value="<?= h($prefs['x_answer']) ?>"><?php endif; ?>
<?php else: ?>
            <input type="hidden" name="x_suggest" value="<?= $prefs['x_suggest'] !== 'off' ? '1' : '' ?>"><input type="hidden" name="x_spell" value="<?= $prefs['x_spell'] !== 'off' ? '1' : '' ?>"><input type="hidden" name="x_answer" value="<?= h($prefs['x_answer']) ?>">
<?php endif; ?>
            <h3 class="form__sub" id="fallback"><?= h(t('Wenn der Suchdienst nicht kann')) ?></h3>
<?php $fbCur = $prefs['fallback']; $fbDefault = true; require __DIR__ . '/_fallback.php'; ?>
<?php if (smToolInfo('wetter')): ?>
            <h3 class="form__sub"><?= h(t('Wetter')) ?></h3>
            <div class="form__row">
                <label class="field"><span><?= h(t('Dein Ort fürs Wetter')) ?></span><input type="text" name="city" maxlength="60" value="<?= h($me['prefs']['city'] ?? '') ?>" placeholder="<?= h(t('z. B. Berlin')) ?>">
                    <small class="muted"><?= h(t('Dann reicht „wetter“ im Suchfeld.')) ?></small></label>
                <label class="field"><span><?= h(t('Wetterquelle')) ?></span>
                    <select name="weather_src"><option value=""><?= h(t('Standard der Installation')) ?></option><?php foreach (smWeatherSources() as $k => $v): ?><option value="<?= h($k) ?>"<?= $k === ($me['prefs']['weather_src'] ?? '') ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
            </div>
<?php endif; ?>
            <h3 class="form__sub"><?= h(t('Links und Verlauf')) ?></h3>
            <label class="switch"><input type="checkbox" name="newtab" value="1"<?= $prefs['newtab'] ? ' checked' : '' ?>><span class="switch__ui"></span><span><?= h(t('Links in neuem Tab öffnen')) ?><br><small class="muted"><?= h(t('Gilt für alle Links nach draußen: Treffer, News, Bilder, Wetter, Kurzinfo, Hilfe.')) ?></small></span></label>
            <label class="switch"><input type="checkbox" name="history" value="1"<?= $prefs['history'] ? ' checked' : '' ?>><span class="switch__ui"></span>
                <span><?= h(t('Letzte Suchen als Vorschläge zeigen')) ?><br><small class="muted"><?= h(t('Der Verlauf bleibt nur in diesem Browser, der Server merkt sich nichts.')) ?></small></span></label>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Speichern')) ?></button>
                <button type="button" class="btn" data-clear-history data-done="<?= h(t('Verlauf gelöscht')) ?>"><?= h(t('Verlauf auf diesem Gerät löschen')) ?></button>
            </div>
        </form>
    </section>

<?php elseif ($tab === 'look'):
    $isDefault = false;
    $look = smLook($me);
    $lookUrl = $surl('look'); ?>
    <link rel="stylesheet" href="<?= h(smLookUrl($look, true)) ?>">
<?php require __DIR__ . '/_look.php'; ?>

<?php elseif ($tab === 'domains'): ?>
    <section class="panel">
        <h2><?= h(t('Eigene Domain-Listen')) ?></h2>
        <p class="muted small"><?= h(t('Eine Domain pro Zeile, z. B. example.org. Unterdomains zählen mit. Die Listen wirken erst auf deine eigene Trefferliste, die Anfrage an Brave bleibt gleich. Schneller geht es über das Menü ⋮ an jedem Treffer.')) ?></p>
        <form method="post" action="<?= h($surl('domains')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="domains">
<?php foreach (['raise' => [t('Hochstufen (Favoriten)'), t('Diese Seiten rücken nach oben und bekommen einen Stern.')],
                'lower' => [t('Herabstufen'), t('Diese Seiten rutschen ans Ende der Trefferliste.')],
                'block' => [t('Blockieren'), t('Diese Seiten werden gar nicht mehr angezeigt.')]] as $k => $v): ?>
            <label class="field"><span><?= h($v[0]) ?> <small class="muted">(<?= count($lists[$k]) ?>)</small></span>
                <textarea name="<?= $k ?>" rows="<?= max(3, min(12, count($lists[$k]) + 1)) ?>" spellcheck="false" autocapitalize="off" placeholder="example.org"><?= h(implode("\n", $lists[$k])) ?></textarea>
                <small class="muted"><?= h($v[1]) ?></small></label>
<?php endforeach; ?>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Speichern')) ?></button></div>
        </form>
    </section>

<?php elseif ($tab === 'bangs'): $for = ''; ?>
<?php require __DIR__ . '/_bangs.php'; ?>

<?php elseif ($tab === 'lenses'): $own = smCleanLenses($me['prefs']['lenses'] ?? []); $off = array_flip((array)($me['prefs']['lens_off'] ?? [])); ?>
    <section class="panel">
        <h2><?= h(t('Eigene Linsen')) ?></h2>
        <p class="muted small"><?= h(t('Eine Linse beschränkt die Suche auf ausgewählte Seiten oder hängt Operatoren an. Auswählen kannst du sie auf der Ergebnisseite über „Linse“.')) ?></p>
<?php if ($own): ?>
        <ul class="list">
<?php foreach ($own as $l): ?>
            <li class="list__row">
                <span class="list__main"><strong><?= h($l['n']) ?></strong><br><small class="muted list__url"><?= h(smLensQuery([$l['n'], $l['s'], $l['x']])) ?></small></span>
                <a class="btn btn--small" href="<?= h($surl('lenses', ['edit' => $l['id']])) ?>#lens-form"><?= h(t('Bearbeiten')) ?></a>
                <form method="post" action="<?= h($surl('lenses')) ?>" data-confirm="<?= h(t('Linse „%s“ löschen?', $l['n'])) ?>"><?= smCsrfField($me) ?><input type="hidden" name="do" value="lens_del"><input type="hidden" name="id" value="<?= h($l['id']) ?>">
                    <button type="submit" class="btn btn--small btn--danger"><?= h(t('Löschen')) ?></button></form>
            </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p class="muted"><?= h(t('Noch keine eigenen Linsen.')) ?></p>
<?php endif; ?>
    </section>
    <section class="panel" id="lens-form">
        <h2><?= h($edit ? t('Linse bearbeiten') : t('Neue Linse')) ?></h2>
        <form method="post" action="<?= h($surl('lenses')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="lens_save"><input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
            <label class="field"><span><?= h(t('Name')) ?></span><input type="text" name="n" required maxlength="40" value="<?= h($edit['n'] ?? '') ?>" placeholder="<?= h(t('z. B. Rezepte')) ?>"></label>
            <label class="field"><span><?= h(t('Domains (eine pro Zeile, höchstens %d)', SM_LENS_SITES)) ?></span>
                <textarea name="s" rows="4" spellcheck="false" autocapitalize="off" placeholder="chefkoch.de&#10;lecker.de"><?= h(implode("\n", $edit['s'] ?? [])) ?></textarea></label>
            <label class="field"><span><?= h(t('Zusätzliche Operatoren (optional)')) ?></span><input type="text" name="x" maxlength="150" value="<?= h($edit['x'] ?? '') ?>" placeholder="NOT site:pinterest.com lang:de" autocomplete="off" autocapitalize="off" spellcheck="false">
                <small class="muted"><?= t('Alles, was auch im Suchfeld geht, siehe <a href="%s">Hilfe</a>.', h(smUrl(['a' => 'help']))) ?></small></label>
            <div class="form__actions">
                <button type="submit" class="btn btn--primary"><?= h(t('Linse speichern')) ?></button>
<?php if ($edit): ?><a class="btn btn--ghost" href="<?= h($surl('lenses')) ?>"><?= h(t('Abbrechen')) ?></a><?php endif; ?>
            </div>
        </form>
    </section>
    <section class="panel">
        <h2><?= h(t('Mitgelieferte Linsen')) ?></h2>
        <form method="post" action="<?= h($surl('lenses')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="lens_builtin">
            <div class="checks checks--wide">
<?php foreach (smBuiltinLenses() as $k => $l): ?>
                <label class="check" title="<?= h(smLensQuery($l)) ?>"><input type="checkbox" name="on[]" value="<?= h($k) ?>"<?= isset($off[$k]) ? '' : ' checked' ?>> <?= h($l[0]) ?> <small class="muted"><?= h(implode(', ', $l[1])) ?></small></label>
<?php endforeach; ?>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Speichern')) ?></button></div>
        </form>
    </section>

<?php elseif ($tab === 'browser'): $loginUrl = $token !== '' ? smOrigin() . '?token=' . rawurlencode($token) : ''; $loginHash = $token !== '' ? smOrigin() . '?a=login#token=' . rawurlencode($token) : ''; ?>
    <section class="panel">
        <h2><?= h(t('Als Standardsuche im Browser')) ?></h2>
        <p><?= h(t('Firefox: in der Adressleiste auf das Lupen-Symbol mit Plus klicken. Chrome und Edge: Einstellungen → Suchmaschinen → hinzufügen, mit dieser Adresse:')) ?></p>
<?php if ($token !== ''): ?>
        <p><code class="copy" data-copy title="<?= h(t('Klicken zum Kopieren')) ?>" data-done="<?= h(t('Kopiert')) ?>" data-secret><?= h(smOrigin()) ?>?token=<?= h(rawurlencode($token)) ?>&amp;q=%s</code></p>
        <p class="muted small"><?= h(t('Mit deinem Login-Token: Der Browser bleibt so auch in privaten Fenstern oder nach dem Löschen der Cookies angemeldet. Der Token steht dann in den Browser-Einstellungen, also nur auf eigenen Geräten verwenden.')) ?></p>
        <p class="muted small"><?= h(t('Ohne Token:')) ?> <code class="copy" data-copy data-done="<?= h(t('Kopiert')) ?>"><?= h(smOrigin()) ?>?q=%s</code></p>
<?php else: ?>
        <p><code class="copy" data-copy title="<?= h(t('Klicken zum Kopieren')) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(smOrigin()) ?>?q=%s</code></p>
        <p class="muted small"><?= t('Tipp: Mit einem <a href="%s">Login-Token</a> bleibt der Browser dauerhaft angemeldet, auch in privaten Fenstern.', h('#token')) ?></p>
<?php endif; ?>
        <p class="muted small"><?= h(t('Bangs funktionieren auch dort, z. B. „!w Berlin“ direkt in der Adressleiste.')) ?></p>
    </section>
    <section class="panel" id="token">
        <h2><?= h(t('Login-Token')) ?></h2>
        <p class="muted small"><?= h(t('Ein langer geheimer Schlüssel. Rufst du die Suchmaschine mit ?token=… auf, bist du sofort angemeldet und bleibst es 365 Tage (bis du dich abmeldest oder die Cookies löschst). Praktisch für die Adressleiste und als Standardsuche. Behandle ihn wie ein Passwort.')) ?></p>
<?php if ($token !== ''): ?>
        <label class="field"><span><?= h(t('Dein Token')) ?></span>
            <span class="copyfield"><input type="password" value="<?= h($token) ?>" readonly data-reveal spellcheck="false" aria-label="<?= h(t('Dein Token')) ?>"><button type="button" class="btn btn--small" data-copy-text="<?= h($token) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></span></label>
        <label class="field"><span><?= h(t('Login-Adresse (z. B. als Lesezeichen)')) ?></span>
            <span class="copyfield"><input type="password" value="<?= h($loginHash) ?>" readonly data-reveal spellcheck="false"><button type="button" class="btn btn--small" data-copy-text="<?= h($loginHash) ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></span>
            <small class="muted"><?= h(t('Der Token steht hinter dem #. Diesen Teil schickt der Browser nie an den Server, er landet also in keinem Zugriffsprotokoll. Die alte Form mit ?token=… geht weiterhin.')) ?></small></label>
        <label class="field"><span><?= h(t('Such-Adresse für den Browser (%s = Suchbegriff)', '%s')) ?></span>
            <span class="copyfield"><input type="password" value="<?= h($loginUrl . '&q=%s') ?>" readonly data-reveal spellcheck="false"><button type="button" class="btn btn--small" data-copy-text="<?= h($loginUrl . '&q=%s') ?>" data-done="<?= h(t('Kopiert')) ?>"><?= h(t('Kopieren')) ?></button></span></label>
        <p class="muted small"><?= h(t('Firefox: Auf dieser Seite in der Adressleiste auf das Lupen-Symbol mit Plus klicken, dann wird die Suchmaschine mit deinem Token hinzugefügt (OpenSearch).')) ?></p>
        <p class="muted small"><?= h(t('Gut zu wissen: Bei der Such-Adresse mit ?token=… steht der Token in den Zugriffsprotokollen des Webservers (Apache, nginx, Hoster). Wer das nicht möchte, meldet sich einmal mit der Login-Adresse oben an (danach bleibt der Browser 365 Tage angemeldet) und nimmt als Browser-Suche die Adresse ohne Token. Bei eigenem Server kann man Query-Strings auch aus den Protokollen heraushalten, z. B. nginx: log_format mit $uri statt $request_uri.')) ?></p>
        <div class="form__actions">
            <form method="post" action="<?= h($surl('browser')) ?>#token" data-confirm="<?= h(t('Neuen Token erzeugen? Der alte funktioniert dann nicht mehr, auch nicht in Lesezeichen und Browser-Suchen.')) ?>"><?= smCsrfField($me) ?><input type="hidden" name="do" value="token_gen"><button type="submit" class="btn"><?= h(t('Neu erzeugen')) ?></button></form>
            <form method="post" action="<?= h($surl('browser')) ?>#token" data-confirm="<?= h(t('Token löschen?')) ?>"><?= smCsrfField($me) ?><input type="hidden" name="do" value="token_del"><button type="submit" class="btn btn--danger"><?= h(t('Token löschen')) ?></button></form>
        </div>
<?php else: ?>
        <form method="post" action="<?= h($surl('browser')) ?>#token" class="form__actions"><?= smCsrfField($me) ?><input type="hidden" name="do" value="token_gen"><button type="submit" class="btn btn--primary"><?= h(t('Zufälligen Token erzeugen')) ?></button></form>
<?php endif; ?>
        <details class="token__own">
            <summary><?= h(t('Eigenen Token festlegen')) ?></summary>
            <form method="post" action="<?= h($surl('browser')) ?>#token" class="form" data-busy>
                <?= smCsrfField($me) ?><input type="hidden" name="do" value="token_set">
                <label class="field"><span><?= h(t('Token (mindestens 32 Zeichen)')) ?></span><input type="text" name="token" minlength="32" maxlength="200" required pattern="[A-Za-z0-9._~\-]{32,200}" autocomplete="off" spellcheck="false" autocapitalize="off">
                    <small class="muted"><?= h(t('Buchstaben ohne Umlaute, Ziffern und . _ ~ -, mindestens drei Zeichenarten und 12 verschiedene Zeichen.')) ?></small></label>
                <div class="form__actions"><button type="submit" class="btn"><?= h(t('Token speichern')) ?></button></div>
            </form>
        </details>
    </section>

<?php else: ?>
    <section class="panel">
        <h2><?= h(t('Angemeldete Geräte')) ?></h2>
        <p class="muted small"><?= h(t('Hast du einen Token weitergegeben oder ein Gerät verloren? Hier meldest du alle anderen Geräte ab. Danach am besten auch einen neuen Token erzeugen.')) ?></p>
        <form method="post" action="<?= h($surl('account')) ?>" data-confirm="<?= h(t('Alle anderen Geräte abmelden?')) ?>"><?= smCsrfField($me) ?><input type="hidden" name="do" value="logout_others"><button type="submit" class="btn"><?= h(t('Alle anderen Geräte abmelden')) ?></button></form>
    </section>
    <section class="panel">
        <h2><?= h(t('Einstellungen sichern')) ?></h2>
        <p class="muted small"><?= h(t('Lädt alle deine Einstellungen als Datei herunter: Suche, Domain-Listen, Bangs und Linsen. Damit holst du alles nach einem Umzug oder Absturz wieder zurück, auch auf einer anderen Installation.')) ?></p>
        <div class="form__actions"><a class="btn btn--primary" href="<?= h(smUrl(['a' => 'export'])) ?>" download><?= h(t('Sicherung herunterladen')) ?></a></div>
    </section>
    <section class="panel">
        <h2><?= h(t('Sicherung einspielen')) ?></h2>
        <form method="post" action="<?= h($surl('account')) ?>" class="form" data-busy enctype="multipart/form-data" data-confirm="<?= h(t('Deine jetzigen Einstellungen werden durch die Sicherung ersetzt. Weiter?')) ?>">
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="import">
            <label class="field"><span><?= h(t('Sicherungsdatei (.json)')) ?></span><input type="file" name="file" accept="application/json,.json" required></label>
            <div class="form__actions"><button type="submit" class="btn"><?= h(t('Einspielen')) ?></button></div>
        </form>
    </section>
    <section class="panel">
        <h2><?= h(t('Passwort ändern')) ?></h2>
        <form method="post" action="<?= h($surl('account')) ?>" class="form" data-busy>
            <?= smCsrfField($me) ?><input type="hidden" name="do" value="pass">
            <input type="text" name="username" value="<?= h($me['name']) ?>" autocomplete="username" hidden>
            <label class="field"><span><?= h(t('Bisheriges Passwort')) ?></span><input type="password" name="old" autocomplete="current-password" required></label>
            <div class="form__row">
                <label class="field"><span><?= h(t('Neues Passwort')) ?></span><input type="password" name="pass" autocomplete="new-password" minlength="8" required></label>
                <label class="field"><span><?= h(t('Neues Passwort wiederholen')) ?></span><input type="password" name="pass2" autocomplete="new-password" minlength="8" required></label>
            </div>
            <div class="form__actions"><button type="submit" class="btn btn--primary"><?= h(t('Passwort ändern')) ?></button></div>
        </form>
    </section>
<?php endif; ?>
</main>
