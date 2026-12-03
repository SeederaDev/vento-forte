/* ==========================================================================
   EVENTI — aggiunge in home gli eventi gestiti dal pannello /admin.
   ========================================================================== */
(function () {
  'use strict';

  var grid = document.getElementById('eventiGrid');
  if (!grid) return;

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
      if (!Array.isArray(list)) return;
      list.forEach(function (ev) {
        if (ev && ev.titolo) grid.appendChild(card(ev));
      });
    })
    .catch(function () { /* Le novità presenti nella pagina restano visibili. */ });
})();
