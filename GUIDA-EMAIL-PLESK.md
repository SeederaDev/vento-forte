# Ventoforte — Guida invio email (Plesk)

Il sito è statico (HTML/CSS/JS), ma i due form — **richiesta apertura negozio** e
**iscrizione newsletter** — inviano una vera email tramite due piccoli script PHP.
Plesk esegue PHP di default, quindi non serve installare nulla.

---

## 1. Carica i file sul server

Carica **tutta la cartella** dentro `httpdocs` (la radice del dominio) mantenendo la
struttura così com'è:

```
httpdocs/
├── index.html
├── contatti.html
├── css/
├── js/
├── assets/
└── php/
    ├── config.php        ← da modificare (punto 2)
    ├── contact.php
    ├── newsletter.php
    └── lib.php
```

> La cartella `docs/` (screenshot e script di test) **non va caricata**: serve solo a noi.

---

## 2. Imposta gli indirizzi email e l'SMTP

Apri `php/config.php` (in Plesk: **File Manager** → matita per modificare).

**Destinatari e mittente:**

```php
'to'            => 'direzione@parcoventoforte.it',   // dove arrivano le richieste negozio
'newsletter_to' => 'direzione@parcoventoforte.it',   // dove arrivano le iscrizioni newsletter
'from'          => 'info@parcoventoforte.it',        // MITTENTE: coincide con l'utenza SMTP
'from_name'     => 'Parco Commerciale VentoForte',
```

**Invio via SMTP autenticato (attivo) — Register.it:** le email vengono spedite tramite il
server di posta in uscita di Register.it con autenticazione utente/password. È il metodo più
affidabile per il recapito.

```php
'smtp_enabled'  => true,
'smtp_host'     => 'authsmtp.securemail.pro',    // server SMTP Register.it
'smtp_port'     => 465,                          // 465 = SSL (Register.it), 587 = STARTTLS
'smtp_secure'   => 'ssl',                        // 'ssl' | 'tls' | '' (nessuna)
'smtp_user'     => 'info@parcoventoforte.it',    // indirizzo email completo
'smtp_pass'     => 'parcoventoforte1',            // password della casella Register.it
```

Parametri ufficiali Register.it: <https://www.register.it/assistenza/parametri-email/>
(posta in uscita SSL: `authsmtp.securemail.pro`, porta 465, username = indirizzo completo).

**Importante sul mittente (`from`):** con l'SMTP autenticato deve **coincidere** con
`smtp_user` (`info@parcoventoforte.it`). Se non coincidono, il server può rifiutare la mail.

> Se l'invio con 465/SSL non funzionasse, prova la porta `587` con `'smtp_secure' => 'tls'`.
> Se l'SMTP dovesse fallire, lo script ripiega automaticamente sulla funzione `mail()`.

---

## 3. Le caselle su Register.it

Nel pannello Register.it, sezione **Email**, devono esistere:

1. `direzione@parcoventoforte.it` — la casella dove **leggerai** le richieste.
2. `info@parcoventoforte.it` — la casella **mittente** usata per l'SMTP: la password
   impostata in `config.php` (`smtp_pass`) deve essere quella della casella, perché lo
   script si autentica con queste credenziali per spedire.

Register.it gestisce SPF/DKIM del dominio: è ciò che fa arrivare le mail nella posta in
arrivo e non nello spam.

---

## 4. Prova

1. Vai su `https://parcoventoforte.it/contatti.html`, compila il form e invia.
   Deve comparire **“Richiesta inviata!”** e ti arriva l'email su `direzione@parcoventoforte.it`.
2. Vai in home, in fondo, e iscriviti alla newsletter: deve comparire
   **“Iscrizione completata!”**.

---

## 5. Dove finiscono i dati (backup automatico)

Oltre all'email, **ogni invio viene salvato** sul server in:

```
php/_data/contatti.log      → tutte le richieste negozio
php/_data/newsletter.log    → tutti gli indirizzi iscritti
```

Così, anche se una mail non partisse, **non perdi nessun contatto**. La cartella
`_data` è protetta dall'accesso via web.
La lista newsletter è qui: ti basta scaricare `newsletter.log` quando vuoi.

---

## 6. Se le email NON arrivano

1. **Controlla lo spam** della casella `direzione@parcoventoforte.it`.
2. Verifica su Register.it che la casella `info@parcoventoforte.it` sia attiva e che l'invio
   SMTP autenticato sia abilitato per il dominio.
3. Verifica che `info@parcoventoforte.it` **esista** come casella e che la password in
   `config.php` (`smtp_pass`) sia quella corretta della casella (punto 3).
4. Controlla che la cartella `php/_data` sia scrivibile (permessi 755/775). Se il log si
   crea, PHP gira correttamente: il problema è solo di consegna posta.
5. **SMTP:** se l'invio non parte, controlla `smtp_host`/`smtp_port`/`smtp_secure` in
   `config.php`. Gli errori SMTP vengono registrati nel log degli errori PHP del dominio
   (in Plesk → **Log**). Prova la coppia alternativa porta 587 + `'smtp_secure' => 'tls'`
   se la 465/SSL non funziona.

### Come funziona l'invio (SMTP)
Le mail vengono spedite via **SMTP autenticato** (`smtp_enabled => true` in `config.php`)
usando le credenziali della casella `info@parcoventoforte.it`. Se il server SMTP non è
raggiungibile, lo script ripiega automaticamente sulla funzione `mail()` di PHP.

---

## Note tecniche
- Protezione anti-spam: ogni form ha un campo nascosto “honeypot” e un limite di invii
  per IP (anti-flood). Nessun CAPTCHA fastidioso per gli utenti.
- I form funzionano in **AJAX** (niente ricaricamento pagina) ma degradano comunque a un
  normale invio POST se JavaScript è disattivato.
- Richiede PHP 7.0 o superiore (qualsiasi Plesk recente va bene).
