<?php
require __DIR__ . '/lib.php';

/* setup.php serve SOLO alla prima configurazione.
   Se la password esiste già, è disattivato (a meno che tu non sia loggato). */
$already = vf_has_password();
if ($already && !vf_is_logged_in()) {
    http_response_code(403);
    $blocked = true;
}

$err = '';
if (!isset($blocked) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    vf_check_csrf();
    $p1 = $_POST['password'] ?? '';
    $p2 = $_POST['password2'] ?? '';
    if (strlen($p1) < 8) {
        $err = 'La password deve avere almeno 8 caratteri.';
    } elseif ($p1 !== $p2) {
        $err = 'Le due password non coincidono.';
    } elseif (!vf_save_password($p1)) {
        $err = 'Impossibile salvare la password: controlla i permessi di scrittura sulla cartella /data.';
    } else {
        vf_flash('Password impostata. Ora puoi accedere.');
        vf_redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup — Admin Eventi Ventoforte</title>
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-auth">
  <div class="auth-card">
    <h1>Configurazione iniziale</h1>
    <?php if (isset($blocked)): ?>
      <p class="msg err">La password è già stata configurata. Per reimpostarla, accedi e usa
      “Cambia password”, oppure elimina il file <code>data/admin_pass.php</code> dal server.</p>
      <p><a class="btn" href="index.php">Vai al login</a></p>
    <?php else: ?>
      <p class="muted">Imposta la password per accedere al pannello Eventi. Poi comunicala al cliente.</p>
      <?php if ($err): ?><p class="msg err"><?= h($err) ?></p><?php endif; ?>
      <form method="post" autocomplete="off">
        <?= vf_csrf_field() ?>
        <label>Nuova password
          <input type="password" name="password" required minlength="8" autofocus>
        </label>
        <label>Conferma password
          <input type="password" name="password2" required minlength="8">
        </label>
        <button type="submit" class="btn btn-primary">Salva password</button>
      </form>
      <p class="hint">Consiglio: almeno 8 caratteri, con lettere e numeri.</p>
    <?php endif; ?>
  </div>
</body>
</html>
