<?php
require __DIR__ . '/lib.php';

// Prima configurazione non fatta → vai al setup
if (!vf_has_password()) { vf_redirect('setup.php'); }

// Gestione login
$login_err = '';
if (!vf_is_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    vf_check_csrf();
    $pwd = $_POST['password'] ?? '';
    if (password_verify($pwd, vf_password_hash_stored())) {
        session_regenerate_id(true);
        $_SESSION['vf_admin'] = true;
        vf_redirect('index.php');
    } else {
        sleep(1); // piccola frizione anti brute-force
        $login_err = 'Password non corretta.';
    }
}

/* ===================== VISTA LOGIN ===================== */
if (!vf_is_logged_in()):
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accesso — Admin Eventi Ventoforte</title>
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-auth">
  <div class="auth-card">
    <h1>Area Eventi</h1>
    <p class="muted">Accedi per gestire gli eventi del Parco Ventoforte.</p>
    <?php if ($login_err): ?><p class="msg err"><?= h($login_err) ?></p><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= vf_csrf_field() ?>
      <input type="hidden" name="action" value="login">
      <label>Password
        <input type="password" name="password" required autofocus>
      </label>
      <button type="submit" class="btn btn-primary">Entra</button>
    </form>
  </div>
</body>
</html>
<?php
exit;
endif;

/* ===================== DASHBOARD (loggato) ===================== */
$events = vf_load_events();
$flash  = vf_flash();

// Evento in modifica?
$editing = null;
if (isset($_GET['edit'])) {
    $i = vf_find_event($events, (string)$_GET['edit']);
    if ($i >= 0) $editing = $events[$i];
}
$CATS = ['ANNIVERSARIO','ESTATE','OFFERTE','FAMIGLIA','INAUGURAZIONE','EVENTO','MUSICA','BAMBINI'];
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestione Eventi — Ventoforte</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<header class="topbar">
  <strong>Eventi Ventoforte</strong>
  <nav>
    <a href="../index.html#eventi" target="_blank" rel="noopener">Vedi sul sito ↗</a>
    <a href="logout.php" class="logout">Esci</a>
  </nav>
</header>

<main class="wrap">
  <?php if ($flash): ?>
    <p class="msg <?= h($flash['t']) ?>"><?= h($flash['m']) ?></p>
  <?php endif; ?>

  <!-- ===== Form aggiungi / modifica ===== -->
  <section class="panel">
    <h2><?= $editing ? 'Modifica evento' : 'Nuovo evento' ?></h2>
    <form method="post" action="save.php" enctype="multipart/form-data" class="event-form">
      <?= vf_csrf_field() ?>
      <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">

      <label>Titolo *
        <input type="text" name="titolo" required maxlength="120" value="<?= h($editing['titolo'] ?? '') ?>">
      </label>

      <div class="row">
        <label>Data / periodo
          <input type="text" name="data" maxlength="60" placeholder="es. 2 Agosto 2025 · Ogni domenica" value="<?= h($editing['data'] ?? '') ?>">
        </label>
        <label>Categoria
          <input type="text" name="categoria" list="cats" maxlength="30" placeholder="es. ESTATE" value="<?= h($editing['categoria'] ?? '') ?>">
          <datalist id="cats">
            <?php foreach ($CATS as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?>
          </datalist>
        </label>
      </div>

      <label>Descrizione
        <textarea name="descrizione" rows="3" maxlength="400"><?= h($editing['descrizione'] ?? '') ?></textarea>
      </label>

      <label>Link ai dettagli (opzionale)
        <input type="url" name="link" maxlength="300" placeholder="https://…" value="<?= h($editing['link'] ?? '') ?>">
      </label>

      <label>Immagine <?= $editing ? '(lascia vuoto per mantenere quella attuale)' : '*' ?>
        <input type="file" name="immagine" accept="image/jpeg,image/png,image/webp" <?= $editing ? '' : 'required' ?>>
      </label>
      <?php if ($editing && !empty($editing['immagine'])): ?>
        <div class="thumb-current"><img src="../<?= h($editing['immagine']) ?>" alt=""></div>
      <?php endif; ?>

      <div class="actions">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Salva modifiche' : 'Aggiungi evento' ?></button>
        <?php if ($editing): ?><a class="btn" href="index.php">Annulla</a><?php endif; ?>
      </div>
    </form>
  </section>

  <!-- ===== Lista eventi ===== -->
  <section class="panel">
    <h2>Eventi pubblicati (<?= count($events) ?>)</h2>
    <?php if (!$events): ?>
      <p class="muted">Nessun evento ancora. Aggiungine uno dal modulo qui sopra.</p>
    <?php else: ?>
      <ul class="ev-list">
        <?php foreach ($events as $idx => $e): ?>
          <li class="ev-item">
            <div class="ev-thumb"<?= !empty($e['immagine']) ? ' style="background-image:url(\'../' . h($e['immagine']) . '\')"' : '' ?>></div>
            <div class="ev-info">
              <?php if (!empty($e['categoria'])): ?><span class="ev-cat"><?= h($e['categoria']) ?></span><?php endif; ?>
              <strong><?= h($e['titolo']) ?></strong>
              <?php if (!empty($e['data'])): ?><span class="ev-date"><?= h($e['data']) ?></span><?php endif; ?>
            </div>
            <div class="ev-ops">
              <form method="post" action="save.php" class="inline">
                <?= vf_csrf_field() ?>
                <input type="hidden" name="action" value="move">
                <input type="hidden" name="id" value="<?= h($e['id']) ?>">
                <button name="dir" value="up" class="icon" title="Sposta su" <?= $idx === 0 ? 'disabled' : '' ?>>↑</button>
                <button name="dir" value="down" class="icon" title="Sposta giù" <?= $idx === count($events)-1 ? 'disabled' : '' ?>>↓</button>
              </form>
              <a class="btn btn-sm" href="index.php?edit=<?= h($e['id']) ?>">Modifica</a>
              <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Eliminare questo evento?');">
                <?= vf_csrf_field() ?>
                <input type="hidden" name="id" value="<?= h($e['id']) ?>">
                <button type="submit" class="btn btn-sm btn-danger">Elimina</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- ===== Cambio password ===== -->
  <section class="panel">
    <details>
      <summary>Cambia password</summary>
      <form method="post" action="save.php" autocomplete="off" class="event-form" style="margin-top:14px">
        <?= vf_csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <label>Nuova password (min 8 caratteri)
          <input type="password" name="password" required minlength="8">
        </label>
        <button type="submit" class="btn">Aggiorna password</button>
      </form>
    </details>
  </section>
</main>
</body>
</html>
