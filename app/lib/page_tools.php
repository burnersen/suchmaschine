<?php
/* Suchmaschine – Seite Werkzeuge: Übersicht und einzelne Werkzeuge. Die Werkzeuge selbst liegen in app/modules/ */
defined('SM_VERSION') || exit;

/**
 * Werkzeuge: Übersicht, ein einzelnes Werkzeug oder die Schnittstelle der Apps (?api=…).
 * Was ein Werkzeug ist und kann, steht in seinem Ordner app/modules/<id>/ (siehe app/lib/modules.php).
 */
function smPageTools(?array $me, bool $post): void
{
    if (isset($_GET['api']) && is_string($_GET['api'])) {
        if (!$post) { http_response_code(405); exit; }
        smToolsApi($me, $_GET['api']);
    }
    // Favoriten (☆) eines Kontos speichern: gelten dann auf jedem Gerät, nicht nur in diesem Browser
    if (isset($_GET['fav'])) {
        if (!$post || !$me || !smCsrfOk($me)) { http_response_code(403); exit; }
        $p = $me['prefs'];
        $p['tool_favs'] = smCleanToolFavs(json_decode((string)($_POST['ids'] ?? '[]'), true));
        smUserSavePrefs($me['id'], $p);
        http_response_code(204);
        exit;
    }
    // Installierte App: welche Seiten und Dateien sie für „ohne Internet“ auf dem Gerät ablegen soll (app/assets/sw.js)
    if (isset($_GET['offpack'])) {
        smHeaders();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(smOfflinePack($me), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    // ?off=1: Fassung der Seite für das Gerät, ohne Persönliches (kein Name, kein Formular-Kennzeichen, keine Meldungen).
    // Nur für Werkzeuge, die ohne Internet laufen und die dieser Besucher benutzen darf, sonst 404 statt Weiterleitung.
    $off = isset($_GET['off']);
    $tool = isset($_GET['tool']) && is_string($_GET['tool']) && smToolInfo($_GET['tool']) !== null ? $_GET['tool'] : '';
    // Ältere Adressen (?a=tools&qr=…, ?a=tools&new=…, ?a=tools&tool=losen) öffnen das passende Werkzeug
    if ($tool === '' && isset($_GET['qr']) && is_string($_GET['qr']) && smToolInfo('qr')) $tool = 'qr';
    if ($tool === '' && isset($_GET['new']) && smToolInfo('kurzlinks')) $tool = 'kurzlinks';
    if (isset($_GET['tool']) && $tool === '' && $_GET['tool'] === 'losen') smRedirect(smUrl(['a' => 'tools']));
    $info = $tool !== '' ? smToolInfo($tool) : null;
    $allowed = $info !== null && smToolAllowed($tool, $me);
    // Haken des Moduls (tool.php): post = Formular ohne JavaScript, open = eigene Ausgabe vor der Seite, query = Felder → Anfrage,
    // error = Fehlertext statt Karte, boot = Daten für die App
    if ($off && ($post || ($tool !== '' ? !($allowed && $info['offline']) : !smOfflineTools($me)))) {
        http_response_code(404);
        exit;
    }
    $hooks = $allowed ? smModuleLoad($tool, 'tool') : null;
    if (!is_array($hooks)) $hooks = [];
    if ($post) {
        if ($allowed && $me && isset($hooks['post'])) $hooks['post']($me);
        smRedirect(smToolUrl($tool));
    }
    if (isset($hooks['open'])) $hooks['open']($me);
    $card = null;
    $err = '';
    if (isset($hooks['query'])) {
        // Werkzeuge mit Formular: aus den Feldern die Anfrage bauen und mit derselben Rechnung wie im Suchfeld beantworten
        $ia = isset($_GET['ia']) && is_string($_GET['ia']) ? mb_substr(trim($_GET['ia']), 0, 3000) : (string)$hooks['query'](smToolFields());
        $_GET['ia'] = $ia;
        if ($ia !== '') {
            $card = smInstant($ia, $me);
            if ($card === null) $err = t('Das hat nicht geklappt. Bitte die Eingaben prüfen.');
            elseif (isset($hooks['error'])) $err = (string)$hooks['error']($card);   // Karte lieber als Fehlermeldung zeigen?
        }
    }
    $scripts = [];
    $styles = ['tools.css'];
    if ($info && $allowed) {
        [$scripts, $styles] = smToolAssets($info);
        if ($info['wasm']) $GLOBALS['sm_csp_wasm'] = true;   // Scan-Engine (WebAssembly)
        if ($info['camera']) $GLOBALS['sm_camera'] = true;   // Kamera nur, wo ein Werkzeug sie braucht
        if ($info['media']) $GLOBALS['sm_csp_media'] = true;   // Videos vom Gerät (blob:) und von fremden https-Adressen abspielen und lesen
        [$cs, $cc] = smCardAssets($card);
        $scripts = array_values(array_unique(array_merge($scripts, $cs)));
        $styles = array_values(array_unique(array_merge($styles, $cc)));
    }
    array_unshift($scripts, 'tools.js');   // Übersicht, Favoriten, „Zuletzt benutzt“
    $isApp = $info && $info['app'];
    $boot = null;
    if ($isApp && $allowed) {
        $boot = [
            'v' => SM_VERSION, 'lang' => smLang(), 'base' => smBase(), 'origin' => smOrigin(), 'tool' => $tool, 'tools' => array_keys(smTools()),
            'csrf' => $off ? '' : ($me['csrf'] ?? ''), 'user' => $me && !$off ? ['name' => $me['name'], 'admin' => (bool)$me['is_admin']] : null,
            'login' => smUrl(['a' => 'login', 'next' => $off ? smToolUrl($tool) : smSelf()]), 'search' => smBase() . '?q=',
            'settings' => ['resolve' => (bool)$me && !$off, 'shortener' => !$off && smSetting('shortener') === '1' && smToolInfo('kurzlinks') !== null],
        ];
        if (isset($hooks['boot'])) $boot['data'] = $hooks['boot']($me);
    }
    smRender('tools', ['me' => $me, 'prefs' => smPrefs($me), 'title' => ($info ? t($info['name']) . ' – ' : '') . t('Werkzeuge') . ' – ' . smSiteName(),
        'offcopy' => $off, 'offTools' => smOfflineTools($me),
        'tool' => $tool, 'info' => $info, 'allowed' => $allowed, 'isApp' => $isApp, 'card' => $card, 'toolErr' => $err, 'scripts' => $scripts, 'styles' => $styles, 'cfBoot' => $boot]);
}
