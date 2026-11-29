<?php defined('SM_VERSION') || exit;
/* Werkzeug „SSL-Zertifikat“: Funktionen des Moduls */

function smSslCheck(string $host, int $port): array
{
    $host = strtolower(trim($host));
    $host = preg_replace('~^[a-z]+://~', '', $host);
    $host = explode('/', $host)[0];
    if (preg_match('/^(.+):(\d+)$/', $host, $m) && strpos($m[1], ':') === false) { $host = $m[1]; $port = (int)$m[2]; }
    $port = $port > 0 ? $port : 443;
    if (!in_array($port, [443, 8443, 465, 993, 995, 636, 853, 5061, 6697], true)) throw new RuntimeException(t('Erlaubt sind die Ports 443, 8443, 465, 993, 995, 636, 853, 5061 und 6697.'));
    $r = smNetHost($host);
    if ($r['state'] === 'nx') throw new RuntimeException(smNetErrText('nx'));
    if ($r['state'] !== 'ok') throw new RuntimeException(smNetErrText('blocked'));
    $ascii = smNetAscii(trim($host, '[]'));
    // Verbinden über den Kern (smNetSocket): nur öffentliche Rechner. Erst mit Prüfung des Zertifikats, sonst ohne, um es trotzdem zeigen zu können.
    $open = function (bool $verify) use ($r, $port, $ascii) {
        $t0 = microtime(true);
        [$fp, , $es] = smNetSocket($r['ip'], $port, 8, ['capture_peer_cert' => true, 'capture_peer_cert_chain' => true, 'verify_peer' => $verify, 'verify_peer_name' => $verify,
            'allow_self_signed' => !$verify, 'peer_name' => $ascii, 'SNI_enabled' => true, 'SNI_server_name' => $ascii]);
        return [$fp, (int)round((microtime(true) - $t0) * 1000), $es];
    };
    [$fp, $ms, $err] = $open(true);
    $trusted = (bool)$fp;
    if (!$fp) [$fp, $ms] = $open(false);
    if (!$fp) throw new RuntimeException(t('Keine verschlüsselte Verbindung möglich: %s', $err ?: '?'));
    $meta = stream_get_meta_data($fp)['crypto'] ?? [];
    $params = stream_context_get_params($fp)['options']['ssl'] ?? [];
    fclose($fp);
    $cert = $params['peer_certificate'] ?? null;
    if (!$cert) throw new RuntimeException(t('Kein Zertifikat erhalten.'));
    $x = openssl_x509_parse($cert) ?: [];
    $san = [];
    foreach (explode(',', (string)($x['extensions']['subjectAltName'] ?? '')) as $e) { $e = trim($e); if (stripos($e, 'DNS:') === 0) $san[] = substr($e, 4); elseif (stripos($e, 'IP Address:') === 0) $san[] = substr($e, 11); }
    $match = false;
    foreach ($san as $n) {
        $n = strtolower($n);
        if ($n === $ascii || (strpos($n, '*.') === 0 && substr_count($ascii, '.') === substr_count($n, '.') && substr($ascii, strpos($ascii, '.')) === substr($n, 1))) $match = true;
    }
    $bits = 0;
    $ktype = '';
    if (($pk = @openssl_pkey_get_public($cert)) && ($det = openssl_pkey_get_details($pk))) {
        $bits = (int)($det['bits'] ?? 0);
        $ktype = [OPENSSL_KEYTYPE_RSA => 'RSA', OPENSSL_KEYTYPE_EC => 'EC'][$det['type']] ?? '';
        if ($ktype === 'EC' && !empty($det['ec']['curve_name'])) $ktype .= ' (' . $det['ec']['curve_name'] . ')';
    }
    $chain = [];
    foreach ((array)($params['peer_certificate_chain'] ?? []) as $c) {
        $p = openssl_x509_parse($c) ?: [];
        $chain[] = ['subject' => smCertName($p['subject'] ?? []), 'issuer' => smCertName($p['issuer'] ?? []), 'to' => (int)($p['validTo_time_t'] ?? 0)];
    }
    $to = (int)($x['validTo_time_t'] ?? 0);
    return [
        'host' => $host, 'port' => $port, 'ip' => $r['ip'], 'ms' => $ms, 'trusted' => $trusted, 'match' => $match,
        'subject' => smCertName($x['subject'] ?? []), 'issuer' => smCertName($x['issuer'] ?? []), 'issuerOrg' => (string)($x['issuer']['O'] ?? ''),
        'from' => (int)($x['validFrom_time_t'] ?? 0), 'to' => $to, 'daysLeft' => (int)floor(($to - time()) / 86400),
        'san' => array_slice($san, 0, 200), 'sanCount' => count($san), 'serial' => (string)($x['serialNumberHex'] ?? ''), 'sig' => (string)($x['signatureTypeSN'] ?? ''),
        'key' => trim($ktype . ' ' . ($bits ? $bits . ' Bit' : '')), 'protocol' => (string)($meta['protocol'] ?? ''), 'cipher' => (string)($meta['cipher_name'] ?? ''),
        'cipherBits' => (int)($meta['cipher_bits'] ?? 0), 'chain' => $chain,
        'sha256' => function_exists('openssl_x509_fingerprint') ? strtoupper(implode(':', str_split((string)openssl_x509_fingerprint($cert, 'sha256'), 2))) : '',
    ];
}

function smCertName(array $n): string
{
    $cn = $n['CN'] ?? '';
    if (is_array($cn)) $cn = implode(', ', $cn);
    $o = $n['O'] ?? '';
    if (is_array($o)) $o = implode(', ', $o);
    return trim($cn . ($o !== '' && $o !== $cn ? ' (' . $o . ')' : ''));
}
