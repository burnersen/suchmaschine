<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „.htpasswd-Generator“: Aktionen der Schnittstelle. Aufruf aus htpasswd.js mit CF.api('htpasswd', { user, pass, algo }).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    // Zeile für die .htpasswd: bcrypt (empfohlen) oder SHA-1 für alte Server. Das Passwort wird nicht gespeichert.
    'htpasswd' => function (array $d, ?array $me): array {
        $user = smApiStr($d, 'user', 100);
        $pass = isset($d['pass']) && is_string($d['pass']) ? $d['pass'] : '';
        if ($user === '' || strpos($user, ':') !== false || preg_match('/\s/', $user)) throw new SmFail(t('Der Benutzername darf keine Leerzeichen und keinen Doppelpunkt enthalten.'));
        if ($pass === '' || strlen($pass) > 72) throw new SmFail(t('Bitte ein Passwort mit 1 bis 72 Zeichen eingeben.'));
        $line = smApiStr($d, 'algo') === 'sha' ? $user . ':{SHA}' . base64_encode(sha1($pass, true)) : $user . ':' . password_hash($pass, PASSWORD_BCRYPT, ['cost' => 10]);
        return ['line' => $line];
    },
];
