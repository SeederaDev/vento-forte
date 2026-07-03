# Ventoforte — Pannello Eventi (area /admin)

La home mostra una sezione **"Eventi al Parco"** (sotto la schermata principale) che si
riempie da sola con gli eventi inseriti dal pannello di amministrazione. Se non ci sono
eventi, la sezione resta nascosta.

---

## 1. Attivazione (una volta sola, la fai tu)

1. Carica su Plesk (in `httpdocs`) le nuove cartelle/file:
   - `admin/` (il pannello)
   - `data/` (con `eventi.json`)
   - `assets/img/eventi/` (con il suo `.htaccess`)
   - `js/eventi.js`
   - l'`index.html`, il `css/styles.css` aggiornati

2. **Permessi di scrittura** (come per i form): assicurati che il server possa scrivere in
   - `data/`  → qui vengono salvati gli eventi e la password
   - `assets/img/eventi/`  → qui vengono salvate le foto
   Su Plesk in genere è già così; se serve, imposta i permessi a **755/775**.

3. Vai **una volta** su `https://parcoventoforte.it/admin/setup.php`, scegli la **password**
   del pannello e salvala. Da quel momento `setup.php` si disattiva da solo.

4. Dai al cliente l'indirizzo **`https://parcoventoforte.it/admin`** e la password.

---

## 2. Come si usa (per il cliente)

1. Vai su `parcoventoforte.it/admin` e inserisci la password.
2. **Nuovo evento** → compila:
   - **Titolo** (obbligatorio)
   - **Data / periodo** (testo libero: "2 Agosto 2025", "Ogni domenica"…)
   - **Categoria** (es. ESTATE, FAMIGLIA — appare come etichetta sulla foto)
   - **Descrizione** (breve)
   - **Link** (opzionale, per "Scopri i dettagli")
   - **Immagine** (JPG, PNG o WebP, max 5 MB)
3. **Aggiungi evento** → compare subito in home.
4. Nella lista puoi **Modificare**, **Eliminare** e **riordinare** (frecce ↑ ↓).
5. **Esci** quando hai finito.

Consiglio foto: orizzontali, almeno ~800×600 px, così restano nitide nelle card.

---

## 3. Sicurezza & manutenzione

- La password è salvata **cifrata** (hash), non in chiaro.
- La cartella delle foto non può eseguire codice (protetta da `.htaccess`).
- Puoi cambiare la password dal pannello (in fondo, "Cambia password").
- **Doppio lucchetto (opzionale):** in Plesk puoi proteggere anche la cartella `/admin` con
  una password a livello di server (Protezione directory), per una barriera in più.

### ⚠️ Quando ricarichi il sito su Plesk in futuro
Non sovrascrivere questi due, altrimenti perdi i contenuti inseriti dal cliente:
- `data/eventi.json`  (l'elenco eventi)
- `assets/img/eventi/` (le foto caricate)
- `data/admin_pass.php` (la password)

Questi file infatti **non** sono nel repository Git proprio per non sovrascriverli per errore.
