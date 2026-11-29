<?php defined('SM_VERSION') || exit;
/* Werkzeug „Beispiel“: Funktionen des Moduls. Wird geladen, bevor tool.php, api.php, instant.php, view.php oder card.php laufen.
   Namen beginnen mit sm + Name des Moduls, damit sich nichts in die Quere kommt. */

/** Text Zeichen für Zeichen umdrehen (auch Umlaute und Emojis bleiben heil) */
function smBeispielReverse(string $s): string
{
    return implode('', array_reverse(preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: []));
}
