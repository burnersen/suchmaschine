<?php defined('SM_VERSION') || exit;
/* Werkzeug „Timer und Stoppuhr“: Funktionen des Moduls */

/** Töne für Timer und Hinweise: Kürzel => Name (Dateien in app/assets/sounds/, selbst erzeugt, frei verwendbar) */
function smSounds(): array
{
    return ['glocke' => t('Glocke'), 'gong' => t('Gong'), 'dingdong' => t('Ding-Dong'), 'sanft' => t('Sanfte Tonfolge'), 'vogel' => t('Vogelzwitschern'), 'wecker' => t('Wecker')];
}
