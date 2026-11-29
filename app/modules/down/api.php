<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Ist die Seite down?“: Aktionen der Schnittstelle (Aufruf aus down.js mit CF.api('down', { url })).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'down' => function (array $d, ?array $me): array {
        $u = smApiUrl($d);
        $dns = smNetHost((string)parse_url($u, PHP_URL_HOST));
        $c = smNetChain($u, ['method' => 'GET', 'limit' => 65536, 'timeout' => 12, 'max' => 8]);
        $end = end($c['hops']);
        $st = (int)$end['status'];
        $verdict = $st >= 200 && $st < 400 ? 'up' : ($st >= 400 && $st < 500 && !in_array($st, [404, 410], true) ? 'blocked' : ($st >= 500 ? 'error' : ($st === 404 || $st === 410 ? 'missing' : 'down')));
        return ['verdict' => $verdict, 'status' => $st, 'final' => $c['final'], 'ms' => array_sum(array_column($c['hops'], 'ms')), 'hops' => count($c['hops']),
                'ip' => $end['ip'] ?? '', 'ips' => $dns['ips'], 'dns' => $dns['state'], 'http' => $end['http'] ?? '', 'error' => isset($end['note']) ? smNetErrText((string)$end['note']) : '', 'checked' => time()];
    },
];
