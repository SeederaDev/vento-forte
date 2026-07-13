<?php
/* =====================================================================
   CONFIGURAZIONE EMAIL — Ventoforte
   Modifica SOLO i valori qui sotto, poi salva.
   ===================================================================== */

return [

    // Indirizzo che RICEVE le richieste dal form "Apri il tuo negozio".
    'to'             => 'direzione@parcoventoforte.it',

    // Indirizzo che RICEVE le iscrizioni alla newsletter
    // (può essere lo stesso di 'to').
    'newsletter_to'  => 'direzione@parcoventoforte.it',

    // MITTENTE dei messaggi.
    // Con l'invio via SMTP autenticato deve coincidere con l'utenza SMTP
    // ('smtp_user' qui sotto), altrimenti il server può rifiutare la mail.
    'from'           => 'info@parcoventoforte.it',
    'from_name'      => 'Parco Commerciale VentoForte',

    /* -----------------------------------------------------------------
       INVIO VIA SMTP AUTENTICATO
       Se 'smtp_enabled' è true, le email vengono spedite tramite il
       server SMTP indicato (autenticazione con utente e password).
       Se è false, si usa la funzione mail() di PHP come prima.
       ----------------------------------------------------------------- */
    'smtp_enabled'   => true,

    // Host del server di posta in uscita di Register.it (piattaforma securemail).
    // Parametri ufficiali: https://www.register.it/assistenza/parametri-email/
    'smtp_host'      => 'authsmtp.securemail.pro',

    // Porta e sicurezza:
    //   465 + 'ssl'      → connessione cifrata implicita (Register.it, consigliata)
    //   587 + 'tls'      → STARTTLS (alternativa)
    //   25  + '' (vuoto) → nessuna cifratura (sconsigliato)
    'smtp_port'      => 465,
    'smtp_secure'    => 'ssl',

    // Credenziali della casella Register.it:
    // username = indirizzo email completo, password = password della casella.
    'smtp_user'      => 'info@parcoventoforte.it',
    'smtp_pass'      => 'parcoventoforte1',

    // Timeout connessione in secondi.
    'smtp_timeout'   => 20,

];
