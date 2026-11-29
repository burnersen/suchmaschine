<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Kurzlinks“: Haken für die Werkzeug-Seite (siehe app/modules/README.md).
 * Speichern, Zählen und Weiterleiten (…/?s=abc) macht der Kern in app/lib/shortlinks.php: Kurzlinks laufen weiter, auch wenn dieses Werkzeug aus ist.
 */
return [
    // Ohne JavaScript: Kurzlink anlegen oder löschen (Formulare in view.php und in der Sofort-Antwort). Danach geht es zurück zum Werkzeug.
    'post' => function (array $me): void {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'short_add') {
            if (smSetting('shortener') !== '1') {
                smFlash('error', t('Kurzlinks sind ausgeschaltet.'));
            } else {
                [$code, $err] = smShortCreate($me['id'], (string)($_POST['url'] ?? ''), ['strip' => !empty($_POST['strip']), 'code' => (string)($_POST['code'] ?? ''), 'title' => 1]);
                if ($err !== '') smFlash('error', $err); else smFlash('ok', t('Kurzlink: %s', smShortUrl($code)));
                if ($code !== '') smRedirect(smToolUrl('kurzlinks', ['new' => $code]));
            }
        } elseif ($do === 'short_del') {
            smShortDelete($me['id'], (string)($_POST['code'] ?? ''));
            smFlash('ok', t('Kurzlink gelöscht.'));
        }
    },
];
