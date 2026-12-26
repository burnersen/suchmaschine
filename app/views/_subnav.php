<?php defined('SM_VERSION') || exit;
/**
 * Leiste von Einstellungen und Verwaltung: am Rechner an der Seite, sonst eine Zeile zum Wischen (app.css: .subnav).
 * $navTabs = [Kennung => Name], $navUrl = Funktion Kennung → Adresse, $tab = offener Bereich, $navLabel = Name der Leiste,
 * $navGroups = [Kennung => Überschrift], die Überschrift steht vor diesem Punkt (nur am Rechner zu sehen)
 */
$navIco = [
    'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14a6.5 6.5 0 0 1 3.5 6"/>',
    'providers' => '<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.5-4.5"/>',
    'usage'     => '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>',
    'look'      => '<path d="M12 3a9 9 0 1 0 0 18c1.7 0 2-1.2 1.5-2.3-.6-1.4.3-2.7 1.8-2.7H18a3 3 0 0 0 3-3c0-5.5-4-10-9-10z"/><circle cx="7.5" cy="11" r=".8"/><circle cx="11" cy="7" r=".8"/><circle cx="16" cy="8.5" r=".8"/>',
    'bangs'     => '<path d="M12 4v10"/><circle cx="12" cy="19" r=".9"/>',
    'tools'     => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
    'config'    => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'backup'    => '<path d="M12 4v11M7.5 11l4.5 4.5 4.5-4.5M4 20h16"/>',
    'update'    => '<path d="M20 12a8 8 0 1 1-2.5-5.8M20 4v4.5h-4.5"/>',
    'domains'   => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c5 5.5 5 11.5 0 17M12 3.5c-5 5.5-5 11.5 0 17"/>',
    'lenses'    => '<path d="M4 5h16l-6 7.5V19l-4-2v-4.5z"/>',
    'browser'   => '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><path d="M3 9.5h18"/>',
    'account'   => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
];
$navIco['search'] = $navIco['providers'];
?>
    <div class="subnav-box"><nav class="subnav" aria-label="<?= h($navLabel) ?>">
<?php foreach ($navTabs as $k => $v): ?>
<?php if (isset($navGroups[$k])): ?>
        <span class="subnav__group"><?= h($navGroups[$k]) ?></span>
<?php endif; ?>
        <a href="<?= h($navUrl($k)) ?>"<?= $k === $tab ? ' class="is-active" aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $navIco[$k] ?? '' ?></svg><?= h($v) ?></a>
<?php endforeach; ?>
    </nav></div>
