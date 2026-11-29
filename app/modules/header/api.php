<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Header und Weiterleitungen“: Aktionen der Schnittstelle (Aufruf aus header.js mit CF.api('headers', { url, method })).
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi), hier steht nur die eigentliche Arbeit.
 */
return [
    'headers' => function (array $d, ?array $me): array {
        $c = smNetChain(smApiUrl($d), ['method' => smApiStr($d, 'method') === 'HEAD' ? 'HEAD' : 'GET', 'limit' => 524288, 'timeout' => 10, 'max' => 10, 'headers' => true]);
        $last = $c['last'] ?? [];
        return ['hops' => smApiHops($c['hops']), 'final' => $c['final'], 'security' => smSecurityHeaders($last['headers'] ?? [], $c['final']), 'size' => (int)($last['size'] ?? 0)];
    },
];
