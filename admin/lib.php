<?php
/* =====================================================================
   ADMIN — funzioni condivise (sessione, auth, CSRF, dati eventi)
   Area riservata per la gestione degli Eventi del Parco Ventoforte.
   ===================================================================== */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('vf_admin_sess');
    session_start();
}

define('VF_ROOT', dirname(__DIR__));
define('VF_DATA', VF_ROOT . '/data');
define('VF_EVENTS_FILE', VF_DATA . '/eventi.json');
define('VF_PASS_FILE', VF_DATA . '/admin_pass.php');
define('VF_UPLOAD_DIR', VF_ROOT . '/assets/img/eventi');
define('VF_UPLOAD_REL', 'assets/img/eventi');            // percorso relativo alla root del sito

/* ---------- Password ---------- */
function vf_password_hash_stored(): string {
    if (is_file(VF_PASS_FILE)) {
        $h = include VF_PASS_FILE;
        return is_string($h) ? $h : '';
    }
    return '';
}
function vf_has_password(): bool {
    return vf_password_hash_stored() !== '';
}
function vf_save_password(string $plain): bool {
    $hash = password_hash($plain, PASSWORD_DEFAULT);
    $php  = "<?php\n// File generato automaticamente. NON modificare a mano.\nreturn " . var_export($hash, true) . ";\n";
    if (!is_dir(VF_DATA)) { @mkdir(VF_DATA, 0775, true); }
    return file_put_contents(VF_PASS_FILE, $php, LOCK_EX) !== false;
}

/* ---------- Sessione / login ---------- */
function vf_is_logged_in(): bool {
    return !empty($_SESSION['vf_admin']) && $_SESSION['vf_admin'] === true;
}
function vf_require_login(): void {
    if (!vf_is_logged_in()) { header('Location: index.php'); exit; }
}

/* ---------- CSRF ---------- */
function vf_csrf_token(): string {
    if (empty($_SESSION['vf_csrf'])) {
        $_SESSION['vf_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['vf_csrf'];
}
function vf_csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(vf_csrf_token(), ENT_QUOTES) . '">';
}
function vf_check_csrf(): void {
    $ok = isset($_POST['csrf']) && is_string($_POST['csrf'])
        && hash_equals($_SESSION['vf_csrf'] ?? '', $_POST['csrf']);
    if (!$ok) { http_response_code(400); exit('Richiesta non valida (CSRF).'); }
}

/* ---------- Dati eventi ---------- */
function vf_load_events(): array {
    if (!is_file(VF_EVENTS_FILE)) return [];
    $raw = file_get_contents(VF_EVENTS_FILE);
    $arr = json_decode($raw, true);
    return is_array($arr) ? $arr : [];
}
function vf_save_events(array $events): bool {
    if (!is_dir(VF_DATA)) { @mkdir(VF_DATA, 0775, true); }
    $json = json_encode(array_values($events), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp  = VF_EVENTS_FILE . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, VF_EVENTS_FILE);
}
function vf_find_event(array $events, string $id): int {
    foreach ($events as $i => $e) {
        if (isset($e['id']) && $e['id'] === $id) return $i;
    }
    return -1;
}

/* ---------- Flash ---------- */
function vf_flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['vf_flash'] = ['m' => $msg, 't' => $type]; return null; }
    $f = $_SESSION['vf_flash'] ?? null;
    unset($_SESSION['vf_flash']);
    return $f;
}

/* ---------- util ---------- */
function vf_redirect(string $url): void { header('Location: ' . $url); exit; }
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
