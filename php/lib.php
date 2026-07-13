<?php
/* Funzioni condivise per i form di Ventoforte */

/* Risposta JSON e stop */
function json_out($ok, $message, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => (bool)$ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/* Pulisce un campo a riga singola e rimuove tentativi di header-injection */
function clean_field($s) {
    $s = (string)($s ?? '');
    $s = str_replace(["\r", "\n", "%0a", "%0d", "%0A", "%0D"], ' ', $s);
    return trim($s);
}

/* Valida email */
function valid_email($e) {
    return (bool)filter_var($e, FILTER_VALIDATE_EMAIL);
}

/* Salva una copia locale della richiesta (backup se la mail non parte) */
function log_submission($file, array $data) {
    $dir = __DIR__ . '/_data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
        // protegge la cartella da accessi web diretti
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    $line = date('c') . "\t" . json_encode($data, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    @file_put_contents($dir . '/' . $file, $line, FILE_APPEND | LOCK_EX);
}

/* Invia una email di testo semplice con header corretti (UTF-8).
   Usa l'SMTP autenticato se abilitato in config.php, altrimenti mail(). */
function send_mail($to, $subject, $body, array $cfg, $replyTo = null) {
    $from     = $cfg['from'];
    $fromName = '=?UTF-8?B?' . base64_encode($cfg['from_name']) . '?=';

    $headers   = [];
    $headers[] = 'From: ' . $fromName . ' <' . $from . '>';
    if ($replyTo && valid_email($replyTo)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';
    $headers[] = 'X-Mailer: PHP/' . phpversion();

    $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    // Invio via SMTP autenticato (consigliato: recapito affidabile).
    if (!empty($cfg['smtp_enabled'])) {
        $ok = smtp_send($to, $subjectEnc, $body, $headers, $cfg);
        if ($ok) return true;
        // Se l'SMTP fallisce, tentiamo comunque il fallback su mail().
    }

    // -f imposta il Return-Path = migliore recapito su Plesk
    return @mail($to, $subjectEnc, $body, implode("\r\n", $headers), '-f' . $from);
}

/* -----------------------------------------------------------------------
   Client SMTP minimale (nessuna dipendenza esterna).
   Parla direttamente il protocollo SMTP: EHLO → (STARTTLS) → AUTH LOGIN →
   MAIL FROM → RCPT TO → DATA. Ritorna true solo se il server accetta il
   messaggio, altrimenti false (l'errore viene registrato via error_log).
   ----------------------------------------------------------------------- */
function smtp_send($to, $subjectEnc, $body, array $headers, array $cfg) {
    $host    = $cfg['smtp_host'] ?? '';
    $port    = (int)($cfg['smtp_port'] ?? 465);
    $secure  = strtolower((string)($cfg['smtp_secure'] ?? 'ssl'));
    $user    = $cfg['smtp_user'] ?? '';
    $pass    = $cfg['smtp_pass'] ?? '';
    $timeout = (int)($cfg['smtp_timeout'] ?? 20);
    $from    = $cfg['from'];

    if ($host === '' || $user === '') {
        error_log('SMTP: host o utente non configurati.');
        return false;
    }

    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $ctx = stream_context_create([
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true],
    ]);

    $errno = 0; $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, $timeout,
        STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log("SMTP: connessione fallita a $remote ($errno $errstr)");
        return false;
    }
    stream_set_timeout($fp, $timeout);

    // Legge una risposta SMTP (gestisce le righe multiple es. "250-...").
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            // La riga finale ha uno spazio in 4ª posizione ("250 ok").
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $code = function ($resp) { return (int)substr($resp, 0, 3); };

    $cmd = function ($line) use ($fp, $read) {
        fwrite($fp, $line . "\r\n");
        return $read();
    };

    $fail = function ($msg) use ($fp) {
        error_log('SMTP: ' . $msg);
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
        return false;
    };

    // Saluto iniziale del server.
    if ($code($read()) !== 220) return $fail('nessun 220 di benvenuto');

    $ehloHost = $_SERVER['SERVER_NAME'] ?? (gethostname() ?: 'localhost');

    $resp = $cmd('EHLO ' . $ehloHost);
    if ($code($resp) !== 250) return $fail('EHLO rifiutato: ' . trim($resp));

    // STARTTLS su porta in chiaro (es. 587).
    if ($secure === 'tls') {
        if ($code($cmd('STARTTLS')) !== 220) return $fail('STARTTLS rifiutato');
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                     | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
            return $fail('handshake TLS fallito');
        }
        // Dopo STARTTLS bisogna rifare EHLO sul canale cifrato.
        $resp = $cmd('EHLO ' . $ehloHost);
        if ($code($resp) !== 250) return $fail('EHLO (post-TLS) rifiutato');
    }

    // Autenticazione AUTH LOGIN.
    if ($code($cmd('AUTH LOGIN')) !== 334) return $fail('AUTH LOGIN non supportato');
    if ($code($cmd(base64_encode($user))) !== 334) return $fail('utente rifiutato');
    if ($code($cmd(base64_encode($pass))) !== 235) return $fail('password rifiutata');

    // Busta del messaggio.
    if ($code($cmd('MAIL FROM:<' . $from . '>')) !== 250) return $fail('MAIL FROM rifiutato');

    $rcptOk = false;
    foreach ((array)$to as $rcpt) {
        $c = $code($cmd('RCPT TO:<' . $rcpt . '>'));
        if ($c === 250 || $c === 251) $rcptOk = true;
    }
    if (!$rcptOk) return $fail('nessun destinatario accettato');

    if ($code($cmd('DATA')) !== 354) return $fail('DATA rifiutato');

    // Corpo: header + To/Subject + riga vuota + testo, con dot-stuffing.
    $msg  = implode("\r\n", $headers) . "\r\n";
    $msg .= 'To: ' . (is_array($to) ? implode(', ', $to) : $to) . "\r\n";
    $msg .= 'Subject: ' . $subjectEnc . "\r\n";
    $msg .= 'Date: ' . date('r') . "\r\n";
    $msg .= "\r\n";
    // Normalizza i fine riga e protegge le righe che iniziano con un punto.
    $normBody = preg_replace('/\r\n|\r|\n/', "\r\n", (string)$body);
    $normBody = preg_replace('/^\./m', '..', $normBody);
    $msg .= $normBody . "\r\n.";

    if ($code($cmd($msg)) !== 250) return $fail('messaggio rifiutato in fase DATA');

    @fwrite($fp, "QUIT\r\n");
    @fclose($fp);
    return true;
}

/* Semplice limite anti-flood per IP (max N invii / minuto) */
function rate_limited($key, $max = 5, $window = 60) {
    $dir = __DIR__ . '/_data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $f = $dir . '/rate_' . md5($key) . '.json';
    $now = time();
    $hits = [];
    if (is_file($f)) {
        $hits = json_decode(@file_get_contents($f), true) ?: [];
    }
    $hits = array_filter($hits, function ($t) use ($now, $window) { return $t > $now - $window; });
    if (count($hits) >= $max) return true;
    $hits[] = $now;
    @file_put_contents($f, json_encode(array_values($hits)), LOCK_EX);
    return false;
}
