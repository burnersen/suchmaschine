<?php defined('SM_VERSION') || exit;
/* Werkzeug „DNS-Abfrage“: Funktionen des Moduls */

function smDnsLookup(string $name): array
{
    $name = strtolower(trim($name));
    $name = preg_replace('~^[a-z]+://~', '', $name);
    $name = trim(explode('/', $name)[0], '. ');
    if (filter_var($name, FILTER_VALIDATE_IP)) {
        $ptr = @gethostbyaddr($name);
        return ['name' => $name, 'ip' => true, 'records' => [['type' => 'PTR', 'value' => $ptr && $ptr !== $name ? $ptr : '–', 'ttl' => 0]], 'mail' => null];
    }
    $ascii = smNetAscii($name);
    if (!preg_match('/^(?=.{1,253}$)([a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $ascii)) throw new RuntimeException(t('Bitte eine Domain wie example.org eingeben.'));
    if (!function_exists('dns_get_record')) throw new RuntimeException(t('Auf diesem Server fehlt die DNS-Abfrage von PHP.'));
    $types = ['A' => DNS_A, 'AAAA' => DNS_AAAA, 'CNAME' => DNS_CNAME, 'MX' => DNS_MX, 'NS' => DNS_NS, 'TXT' => DNS_TXT, 'SOA' => DNS_SOA];
    if (defined('DNS_CAA')) $types['CAA'] = DNS_CAA;
    $rec = [];
    foreach ($types as $tn => $tc) {
        foreach ((@dns_get_record($ascii, $tc) ?: []) as $r) {
            $v = '';
            switch ($tn) {
                case 'A': $v = $r['ip'] ?? ''; break;
                case 'AAAA': $v = $r['ipv6'] ?? ''; break;
                case 'CNAME': case 'NS': $v = $r['target'] ?? ''; break;
                case 'MX': $v = ($r['pri'] ?? 0) . ' ' . ($r['target'] ?? ''); break;
                case 'TXT': $v = isset($r['entries']) ? implode('', $r['entries']) : ($r['txt'] ?? ''); break;
                case 'SOA': $v = ($r['mname'] ?? '') . ' ' . ($r['rname'] ?? '') . ' ' . ($r['serial'] ?? ''); break;
                case 'CAA': $v = ($r['flags'] ?? 0) . ' ' . ($r['tag'] ?? '') . ' "' . ($r['value'] ?? '') . '"'; break;
            }
            if ($v !== '' && ($r['type'] ?? $tn) === $tn) $rec[] = ['type' => $tn, 'value' => $v, 'ttl' => (int)($r['ttl'] ?? 0)];
        }
    }
    // E-Mail-Sicherheit: SPF, DMARC, MX
    $spf = '';
    foreach ($rec as $r) if ($r['type'] === 'TXT' && stripos($r['value'], 'v=spf1') === 0) $spf = $r['value'];
    $dmarc = '';
    foreach ((@dns_get_record('_dmarc.' . $ascii, DNS_TXT) ?: []) as $r) { $t = isset($r['entries']) ? implode('', $r['entries']) : ($r['txt'] ?? ''); if (stripos($t, 'v=DMARC1') === 0) $dmarc = $t; }
    $mx = count(array_filter($rec, function ($r) { return $r['type'] === 'MX'; }));
    return ['name' => $name, 'ascii' => $ascii, 'ip' => false, 'records' => $rec,
            'mail' => ['mx' => $mx, 'spf' => $spf, 'dmarc' => $dmarc, 'policy' => preg_match('/;\s*p\s*=\s*(\w+)/i', $dmarc, $pm) ? strtolower($pm[1]) : '']];
}
