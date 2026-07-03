<?php
require __DIR__ . '/lib.php';
vf_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { vf_redirect('index.php'); }
vf_check_csrf();

$action = $_POST['action'] ?? 'save';
$events = vf_load_events();

/* ===================== CAMBIO PASSWORD ===================== */
if ($action === 'password') {
    $p = $_POST['password'] ?? '';
    if (strlen($p) < 8) {
        vf_flash('La password deve avere almeno 8 caratteri.', 'err');
    } elseif (vf_save_password($p)) {
        vf_flash('Password aggiornata.');
    } else {
        vf_flash('Impossibile salvare la password (permessi cartella /data).', 'err');
    }
    vf_redirect('index.php');
}

/* ===================== SPOSTA SU/GIÙ ===================== */
if ($action === 'move') {
    $id  = (string)($_POST['id'] ?? '');
    $dir = $_POST['dir'] ?? '';
    $i   = vf_find_event($events, $id);
    if ($i >= 0) {
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < count($events)) {
            $tmp = $events[$i]; $events[$i] = $events[$j]; $events[$j] = $tmp;
            vf_save_events($events);
        }
    }
    vf_redirect('index.php');
}

/* ===================== SALVA (nuovo / modifica) ===================== */
$id       = trim((string)($_POST['id'] ?? ''));
$titolo   = trim((string)($_POST['titolo'] ?? ''));
$data     = trim((string)($_POST['data'] ?? ''));
$cat      = trim((string)($_POST['categoria'] ?? ''));
$descr    = trim((string)($_POST['descrizione'] ?? ''));
$link     = trim((string)($_POST['link'] ?? ''));

if ($titolo === '') {
    vf_flash('Il titolo è obbligatorio.', 'err');
    vf_redirect('index.php');
}
// La categoria la teniamo in MAIUSCOLO come nel design delle card
$cat = mb_strtoupper($cat, 'UTF-8');
// Link: accetta solo http/https, altrimenti svuota
if ($link !== '' && !preg_match('~^https?://~i', $link)) { $link = ''; }

$isEdit = false; $idx = -1;
if ($id !== '') {
    $idx = vf_find_event($events, $id);
    $isEdit = $idx >= 0;
}
if (!$isEdit) {
    $id = 'evt_' . time() . '_' . bin2hex(random_bytes(3));
}

/* ---------- Immagine ---------- */
$imagePath = $isEdit ? ($events[$idx]['immagine'] ?? '') : '';

if (isset($_FILES['immagine']) && $_FILES['immagine']['error'] === UPLOAD_ERR_OK) {
    $f = $_FILES['immagine'];

    if ($f['size'] > 5 * 1024 * 1024) {
        vf_flash('Immagine troppo grande (max 5 MB).', 'err');
        vf_redirect('index.php');
    }
    $info = @getimagesize($f['tmp_name']);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($allowed[$info[2]])) {
        vf_flash('Formato immagine non valido. Usa JPG, PNG o WebP.', 'err');
        vf_redirect('index.php');
    }
    $ext = $allowed[$info[2]];
    if (!is_dir(VF_UPLOAD_DIR)) { @mkdir(VF_UPLOAD_DIR, 0775, true); }
    $fname = $id . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest  = VF_UPLOAD_DIR . '/' . $fname;

    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        vf_flash('Impossibile salvare l\'immagine (permessi cartella assets/img/eventi).', 'err');
        vf_redirect('index.php');
    }
    @chmod($dest, 0644);
    // se stiamo modificando e c'era una vecchia immagine diversa, eliminala
    if ($isEdit && !empty($events[$idx]['immagine']) && $events[$idx]['immagine'] !== VF_UPLOAD_REL . '/' . $fname) {
        $old = VF_ROOT . '/' . $events[$idx]['immagine'];
        if (is_file($old) && strpos(realpath($old) ?: '', realpath(VF_UPLOAD_DIR)) === 0) { @unlink($old); }
    }
    $imagePath = VF_UPLOAD_REL . '/' . $fname;
}

if ($imagePath === '') {
    vf_flash('L\'immagine è obbligatoria per un nuovo evento.', 'err');
    vf_redirect('index.php');
}

$record = [
    'id'          => $id,
    'titolo'      => $titolo,
    'data'        => $data,
    'categoria'   => $cat,
    'descrizione' => $descr,
    'immagine'    => $imagePath,
    'link'        => $link,
];

if ($isEdit) {
    $events[$idx] = $record;
    vf_flash('Evento aggiornato.');
} else {
    array_unshift($events, $record); // il più recente in cima
    vf_flash('Evento aggiunto.');
}

vf_save_events($events);
vf_redirect('index.php');
