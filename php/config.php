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
    // IMPORTANTE: deve essere un indirizzo del TUO dominio parcoventoforte.it
    // (creane uno in Plesk → Posta, es. noreply@parcoventoforte.it).
    // Se metti un indirizzo di un altro dominio, le mail finiranno nello spam
    // o verranno rifiutate.
    'from'           => 'noreply@parcoventoforte.it',
    'from_name'      => 'Parco Commerciale VentoForte',

];
