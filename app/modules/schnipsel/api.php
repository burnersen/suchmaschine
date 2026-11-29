<?php defined('SM_VERSION') || exit;
/**
 * Werkzeug „Text-Schnipsel“: Aktionen der Schnittstelle (Aufruf aus schnipsel.js). Der Text kommt schon verschlüsselt an, der Server sieht ihn nie.
 * Anmeldung, Tempo und Antwortformat prüft der Kern (smToolsApi). Das Werkzeug braucht immer ein Konto, $me ist hier also nie null.
 * Speichern und Abholen (…/?n=…) macht der Kern in app/lib/shortlinks.php: Schnipsel bleiben abholbar, auch wenn dieses Werkzeug aus ist.
 */
return [
    'note_create' => function (array $d, ?array $me): array {
        if (smSetting('shortener') !== '1') throw new SmFail(t('Kurzlinks und Text-Schnipsel sind ausgeschaltet.'));
        [$id, $err] = smNoteCreate($me['id'], is_string($d['data'] ?? null) ? $d['data'] : '', (int)($d['hours'] ?? 24), (int)($d['views'] ?? 1), !empty($d['pass']), smApiStr($d, 'label', 80), smApiStr($d, 'auth', 64));
        if ($err !== '') throw new SmFail($err);
        return ['id' => $id, 'url' => smOrigin() . '?n=' . $id];
    },
    'note_list' => function (array $d, ?array $me): array {
        return ['notes' => smNoteList($me['id']), 'base' => smOrigin() . '?n='];
    },
    'note_delete' => function (array $d, ?array $me): array {
        smNoteDelete($me['id'], smApiStr($d, 'id', 40));
        return [];
    },
];
