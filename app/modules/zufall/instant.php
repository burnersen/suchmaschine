<?php defined('SM_VERSION') || exit;
/** Sofort-Antwort: „würfel“, „2w20“, „münze“, „zufallszahl 1-6“, „lotto“, „karte ziehen“, „ja oder nein“ im Suchfeld. $raw = Eingabe, $l = klein und ohne doppelte Leerzeichen */
return function (string $raw, string $l, ?array $me): ?array {
    if (preg_match('/^(münze|muenze|münzwurf|kopf oder zahl|coin|coin ?flip|flip a coin|heads or tails)$/u', $l)) {
        return ['type' => 'coin', 'heads' => random_int(0, 1) === 1];
    }
    if (preg_match('/^(?:(würfel|wuerfel|würfeln|dice|roll|roll dice)(?:\s+(\d{1,2}))?(?:\s*[wd](\d{1,4}))?|(\d{1,2})\s*[wd]\s*(\d{1,4}))$/u', $l, $m)) {
        $n = (int)(($m[4] ?? '') !== '' ? $m[4] : (($m[2] ?? '') !== '' ? $m[2] : 1));
        $f = (int)(($m[5] ?? '') !== '' ? $m[5] : (($m[3] ?? '') !== '' ? $m[3] : 6));
        $n = max(1, min(20, $n));
        $f = max(2, min(1000, $f));
        $rolls = [];
        for ($i = 0; $i < $n; $i++) $rolls[] = random_int(1, $f);
        return ['type' => 'dice', 'n' => $n, 'faces' => $f, 'rolls' => $rolls, 'sum' => array_sum($rolls)];
    }
    if (preg_match('/^(zufallszahl|zufall|random|random number|zahl zwischen)(?:\s+(-?\d{1,12})\s*(?:-|bis|und|to|and|\.\.)\s*(-?\d{1,12}))?$/u', $l, $m)) {
        $a = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 1;
        $b = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 100;
        if ($a > $b) [$a, $b] = [$b, $a];
        return ['type' => 'random', 'min' => $a, 'max' => $b, 'value' => random_int($a, $b)];
    }
    if (preg_match('/^(lotto|lottozahlen|6 ?aus ?49|lotto 6 ?aus ?49)$/u', $l)) {
        return ['type' => 'lotto', 'game' => 'lotto', 'main' => smDrawUnique(6, 1, 49), 'extra' => [random_int(0, 9)]];
    }
    if (preg_match('/^(eurojackpot|euro ?jackpot|eurojackpot zahlen)$/u', $l)) {
        return ['type' => 'lotto', 'game' => 'euro', 'main' => smDrawUnique(5, 1, 50), 'extra' => smDrawUnique(2, 1, 12)];
    }
    if (preg_match('/^(karte ziehen|spielkarte|zufällige karte|draw a card|random card|pick a card)$/u', $l)) {
        $suits = ['♠', '♥', '♦', '♣'];
        $ranks = ['2', '3', '4', '5', '6', '7', '8', '9', '10', smLang() === 'de' ? 'B' : 'J', smLang() === 'de' ? 'D' : 'Q', 'K', 'A'];
        $s = random_int(0, 3);
        return ['type' => 'card', 'suit' => $suits[$s], 'rank' => $ranks[random_int(0, 12)], 'red' => $s === 1 || $s === 2];
    }
    if (preg_match('/^(ja oder nein|ja nein|yes or no|yes no|soll ich)\??$/u', $l)) {
        return ['type' => 'yesno', 'yes' => random_int(0, 1) === 1];
    }
    return null;
};
