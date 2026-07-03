<?php
require __DIR__ . '/lib.php';
vf_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { vf_redirect('index.php'); }
vf_check_csrf();

$id     = (string)($_POST['id'] ?? '');
$events = vf_load_events();
$i      = vf_find_event($events, $id);

if ($i >= 0) {
    // elimina l'immagine associata (solo se dentro la cartella eventi)
    if (!empty($events[$i]['immagine'])) {
        $img = VF_ROOT . '/' . $events[$i]['immagine'];
        $real = realpath($img);
        if ($real && strpos($real, realpath(VF_UPLOAD_DIR)) === 0 && is_file($real)) {
            @unlink($real);
        }
    }
    array_splice($events, $i, 1);
    vf_save_events($events);
    vf_flash('Evento eliminato.');
} else {
    vf_flash('Evento non trovato.', 'err');
}

vf_redirect('index.php');
