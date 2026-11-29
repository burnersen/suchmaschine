<?php defined('SM_VERSION') || exit;
/* Werkzeug „WHOIS“: Funktionen des Moduls */

function smWhois(string $q): array
{
    $q = strtolower(trim($q));
    $q = preg_replace('~^[a-z]+://~', '', $q);
    $q = trim(explode('/', $q)[0], '. ');
    if (preg_match('/^www\./', $q) && substr_count($q, '.') >= 2) $q = substr($q, 4);
    if (filter_var($q, FILTER_VALIDATE_IP)) {
        $j = smRdapGet('https://rdap.arin.net/registry/ip/' . rawurlencode($q));
        if (!$j) throw new RuntimeException(t('Keine Daten zu dieser IP-Adresse gefunden.'));
        return ['kind' => 'ip', 'query' => $q] + smRdapSummary($j);
    }
    if (preg_match('/^(as)?(\d{1,10})$/i', $q, $m)) {
        $j = smRdapGet('https://rdap.arin.net/registry/autnum/' . $m[2]);
        if (!$j) throw new RuntimeException(t('Keine Daten zu dieser AS-Nummer gefunden.'));
        return ['kind' => 'as', 'query' => 'AS' . $m[2]] + smRdapSummary($j);
    }
    $ascii = smNetAscii($q);
    if (!preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $ascii)) throw new RuntimeException(t('Bitte eine Domain, IP-Adresse oder AS-Nummer eingeben.'));
    $tld = substr($ascii, (int)strrpos($ascii, '.') + 1);
    $boot = smFetchJson('https://data.iana.org/rdap/dns.json', 7 * 86400, 8);
    $base = '';
    foreach ((array)($boot['services'] ?? []) as $svc) {
        if (in_array($tld, (array)($svc[0] ?? []), true)) { $base = (string)($svc[1][0] ?? ''); break; }
    }
    if ($base !== '') {
        $j = smRdapGet(rtrim($base, '/') . '/domain/' . rawurlencode($ascii));
        if ($j && isset($j['ldhName'])) return ['kind' => 'domain', 'query' => $q, 'source' => 'RDAP'] + smRdapSummary($j);
        if ($j && (int)($j['errorCode'] ?? 0) === 404) return ['kind' => 'domain', 'query' => $q, 'free' => true, 'source' => 'RDAP'];
    }
    // Ersatz: klassisches WHOIS über Port 43 (z. B. für .de)
    $raw = smWhoisRaw($ascii, $tld);
    if ($raw === '') throw new RuntimeException(t('Für diese Endung gibt es keine öffentliche Abfrage.'));
    return ['kind' => 'domain', 'query' => $q, 'source' => 'WHOIS', 'raw' => mb_substr($raw, 0, 20000), 'free' => (bool)preg_match('/^(status:\s*free|no match|not found|no entries found|no data found)/mi', $raw)];
}

function smRdapGet(string $url): ?array
{
    $ck = 'rdap|' . $url;
    if ($hit = smCacheGet($ck)) return $hit;
    $c = smNetChain($url, ['method' => 'GET', 'limit' => 1048576, 'timeout' => 10, 'max' => 5, 'accept' => 'application/rdap+json, application/json']);
    $j = json_decode((string)($c['last']['body'] ?? ''), true);
    if (!is_array($j)) return null;
    smCacheSet($ck, $j, 3600);
    return $j;
}

function smRdapSummary(array $j): array
{
    $ev = [];
    foreach ((array)($j['events'] ?? []) as $e) if (isset($e['eventAction'], $e['eventDate'])) $ev[$e['eventAction']] = substr((string)$e['eventDate'], 0, 10);
    $ent = [];
    $walk = function ($list) use (&$walk, &$ent) {
        foreach ((array)$list as $e) {
            $fn = '';
            foreach ((array)($e['vcardArray'][1] ?? []) as $v) if (($v[0] ?? '') === 'fn') $fn = (string)($v[3] ?? '');
            foreach ((array)($e['roles'] ?? []) as $role) if ($fn !== '' && !isset($ent[$role])) $ent[$role] = $fn;
            if (!empty($e['entities'])) $walk($e['entities']);
        }
    };
    $walk($j['entities'] ?? []);
    $ns = [];
    foreach ((array)($j['nameservers'] ?? []) as $n) if (!empty($n['ldhName'])) $ns[] = strtolower($n['ldhName']);
    $cidr = [];
    foreach ((array)($j['cidr0_cidrs'] ?? []) as $c) $cidr[] = ($c['v4prefix'] ?? $c['v6prefix'] ?? '') . '/' . ($c['length'] ?? '');
    return [
        'name' => (string)($j['unicodeName'] ?? $j['ldhName'] ?? $j['name'] ?? ''), 'handle' => (string)($j['handle'] ?? ''),
        'status' => array_values(array_map('strval', (array)($j['status'] ?? []))), 'events' => $ev, 'entities' => $ent, 'nameservers' => $ns,
        'dnssec' => isset($j['secureDNS']['delegationSigned']) ? (bool)$j['secureDNS']['delegationSigned'] : null,
        'range' => isset($j['startAddress']) ? $j['startAddress'] . ' – ' . ($j['endAddress'] ?? '') : '', 'cidr' => $cidr,
        'country' => (string)($j['country'] ?? ''), 'type' => (string)($j['type'] ?? ''), 'port43' => (string)($j['port43'] ?? ''),
        'asn' => isset($j['startAutnum']) ? 'AS' . $j['startAutnum'] . (isset($j['endAutnum']) && $j['endAutnum'] != $j['startAutnum'] ? ' – AS' . $j['endAutnum'] : '') : '',
    ];
}

/** Klassisches WHOIS: erst bei IANA nach dem zuständigen Server fragen, dann dort */
function smWhoisRaw(string $domain, string $tld): string
{
    $ask = function (string $server, string $query): string {
        [$fp] = smNetSocket($server, 43, 6);   // nur öffentliche Rechner, prüft der Kern
        if (!$fp) return '';
        fwrite($fp, $query . "\r\n");
        $out = '';
        while (!feof($fp) && strlen($out) < 200000) { $chunk = fread($fp, 8192); if ($chunk === false || $chunk === '') break; $out .= $chunk; }
        fclose($fp);
        return mb_check_encoding($out, 'UTF-8') ? $out : mb_convert_encoding($out, 'UTF-8', 'ISO-8859-1');
    };
    $ck = 'whoisrefer|' . $tld;
    $server = (string)(smCacheGet($ck)['s'] ?? '');
    if ($server === '') {
        $iana = $ask('whois.iana.org', $tld);
        if (preg_match('/^refer:\s*(\S+)/mi', $iana, $m)) $server = strtolower($m[1]);
        if ($server === '') return '';
        smCacheSet($ck, ['s' => $server], 30 * 86400);
    }
    return trim($ask($server, $server === 'whois.denic.de' ? '-T dn,ace ' . $domain : $domain));
}
