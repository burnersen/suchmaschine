<?php
/* Suchmaschine – gemeinsame Aktionen der Werkzeug-Apps (POST …/?a=tools&api=<aktion>). Den Ablauf und alle Prüfungen
   (Anmeldung, Tempo, Antwortformat) macht smToolsApi() in app/lib/modules.php. */
defined('SM_VERSION') || exit;

/**
 * Aktionen, die mehrere Werkzeuge brauchen (alle nur mit Konto): Aktion => ['run' => function (array $d, array $me): array, 'rate' => [Anzahl, Sekunden]].
 * Aktionen eines einzelnen Werkzeugs stehen in dessen Ordner: app/modules/<id>/api.php
 */
function smCoreApi(): array
{
    return [
        // Weiterleitungskette einer Adresse (Link-Röntgen im Scanner, Kurzlinks)
        'resolve' => ['rate' => [60, 300], 'run' => function (array $d, ?array $me): array {
            $c = smNetChain(smApiUrl($d), ['method' => 'HEAD', 'limit' => 65536, 'timeout' => 6, 'max' => 10, 'meta' => true]);
            $hops = array_map(function ($h) { return ['url' => $h['url'], 'status' => $h['status'], 'note' => $h['note'] ?? '', 'next' => $h['next'] ?? '']; }, $c['hops']);
            return ['hops' => $hops, 'final' => $c['final']];
        }],
        // Viele Adressen auf einmal prüfen (Link-Checker, Lesezeichen aufräumen)
        'check' => ['rate' => [40, 300], 'run' => function (array $d, ?array $me): array {
            $list = [];
            foreach ((array)($d['urls'] ?? []) as $u) {
                if (!is_string($u)) continue;
                $n = smNetUrl($u);
                if ($n !== '') $list[] = $n;
                if (count($list) >= 50) break;
            }
            if (!$list) throw new SmFail(t('Keine gültigen Adressen gefunden.'));
            $res = smNetCheckMany($list, 8);
            foreach ($res as &$r) $r['errText'] = $r['error'] !== '' ? smNetErrText($r['error']) : '';
            unset($r);
            return ['results' => $res];
        }],
    ];
}
