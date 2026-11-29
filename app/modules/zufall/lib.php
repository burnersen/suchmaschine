<?php defined('SM_VERSION') || exit;
/* Werkzeug „Würfel, Münze, Lotto“: Funktionen des Moduls */

/** $k verschiedene Zahlen zwischen $lo und $hi, sortiert */
function smDrawUnique(int $k, int $lo, int $hi): array
{
    $pool = range($lo, $hi);
    $out = [];
    for ($i = 0; $i < $k; $i++) {
        $j = random_int(0, count($pool) - 1);
        $out[] = $pool[$j];
        array_splice($pool, $j, 1);
    }
    sort($out);
    return $out;
}
