<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „timer 5 min“, „timer 90 s“, „stoppuhr“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(timer|stoppuhr|stopwatch|wecker)(?:\s+(\d{1,4}(?:[.,]\d+)?)\s*(s|sek|sekunden|sec|secs|seconds?|m|min|mins|minuten|minutes?|h|std|stunden|hours?)?)?$/u', $l, $m)) {
        $sec = 0;
        if (!empty($m[2])) {
            $v = (float)str_replace(',', '.', $m[2]);
            $u = $m[3] ?? 'min';
            $mul = preg_match('/^(s|sek|sekunden|sec|secs|second|seconds)$/', $u) ? 1 : (preg_match('/^(h|std|stunden|hour|hours)$/', $u) ? 3600 : 60);
            $sec = (int)min(359999, round($v * $mul));
        }
        return ['type' => 'timer', 'sec' => $m[1] === 'stoppuhr' || $m[1] === 'stopwatch' ? 0 : $sec, 'watch' => $sec === 0];
    }
    return null;
};
