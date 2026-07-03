/* ==========================================================================
   EVENTI — carica gli eventi da data/eventi.json e disegna le card in home.
   La sezione (#eventi) è nascosta finché non ci sono eventi da mostrare.
   I dati sono gestiti dal cliente tramite il pannello /admin.
   ========================================================================== */
(function () {
  'use strict';

  var section = document.getElementById('eventi');
  var grid = document.getElementById('eventiGrid');
  if (!section || !grid) return;

  var CAL_ICON =
    '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

  // Escape testo per inserimento sicuro in HTML
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
  // Ammette solo percorsi relativi/https per l'immagine (no javascript:)
  function safeUrl(u) {
    u = String(u || '').trim();
    if (/^(https?:\/\/|\/|assets\/|\.\.?\/)/i.test(u)) return u;
    return '';
  }

  function card(ev) {
    var art = document.createElement('article');
    art.className = 'event-card reveal is-in';

    var img = safeUrl(ev.immagine);
    var cat = esc(ev.categoria);
    var imgHtml =
      '<div class="event-card__img"' +
      (img ? ' style="background-image:url(\'' + img.replace(/'/g, '%27') + '\')"' : '') +
      '>' +
      (cat ? '<span class="cat-tag">' + cat + '</span>' : '') +
      '</div>';

    var link = safeUrl(ev.link);
    var linkHtml = link
      ? '<a href="' + esc(link) + '" class="btn btn--ghost-dark btn--sm"' +
        (/^https?:/i.test(link) ? ' target="_blank" rel="noopener"' : '') +
        '>Scopri i dettagli ↗</a>'
      : '';

    var dateHtml = ev.data ? '<span class="date">' + CAL_ICON + esc(ev.data) + '</span>' : '';

    art.innerHTML =
      imgHtml +
      '<div class="event-card__body">' +
      dateHtml +
      '<h3>' + esc(ev.titolo) + '</h3>' +
      (ev.descrizione ? '<p>' + esc(ev.descrizione) + '</p>' : '') +
      linkHtml +
      '</div>';
    return art;
  }

  fetch('data/eventi.json', { cache: 'no-store' })
    .then(function (r) { return r.ok ? r.json() : []; })
    .then(function (list) {
      if (!Array.isArray(list) || list.length === 0) return; // sezione resta nascosta
      grid.innerHTML = '';
      list.forEach(function (ev) {
        if (ev && ev.titolo) grid.appendChild(card(ev));
      });
      if (grid.children.length) section.hidden = false;
    })
    .catch(function () { /* nessun evento / file assente: sezione nascosta */ });
})();
