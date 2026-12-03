/* City Plaza clone — interactions */
/* ---------- orari del parco durante le festività ---------- */
(() => {
  const oggi = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Europe/Rome',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).formatToParts(new Date());
  const parti = Object.fromEntries(oggi.map(({ type, value }) => [type, value]));
  const data = `${parti.year}-${parti.month}-${parti.day}`;
  // Mantieni queste date allineate all'avviso statico nella home.
  const giorniConOrariSpeciali = {
    '2026-12-24': 'Oggi: 9:00–19:00',
    '2026-12-25': 'Oggi: parco chiuso',
    '2026-12-31': 'Oggi: 9:00–19:00',
    '2027-01-01': 'Oggi: parco chiuso'
  };
  const orari = document.querySelector('[data-orari-centro]');
  const avviso = document.getElementById('orari-festivi');
  if (data > '2027-01-01') {
    if (avviso) avviso.hidden = true;
    if (orari) {
      orari.textContent = 'Orari ordinari 9:00–20:30';
      orari.href = avviso ? '#orari-centro' : 'index.html#orari-centro';
    }
  } else if (orari && giorniConOrariSpeciali[data]) {
    const testo = giorniConOrariSpeciali[data];
    orari.textContent = testo;
    if (testo === 'Oggi: parco chiuso') orari.dataset.stato = 'chiuso';
  }
})();

(function () {
  'use strict';

  /* ---------- sticky header shadow ---------- */
  const header = document.getElementById('header');
  const onScroll = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 10);
    toTop.classList.toggle('is-show', window.scrollY > 600);
  };

  /* ---------- mobile nav ---------- */
  const burger = document.getElementById('burger');
  const nav = document.getElementById('primaryNav');
  burger.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    burger.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  });
  nav.querySelectorAll('a').forEach((a) =>
    a.addEventListener('click', () => {
      nav.classList.remove('is-open');
      burger.classList.remove('is-open');
      document.body.style.overflow = '';
    })
  );

  /* ---------- reveal on scroll ---------- */
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((e) => {
          if (e.isIntersecting) {
            e.target.classList.add('is-in');
            io.unobserve(e.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -8% 0px' }
    );
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('is-in'));
  }

  /* ---------- events carousel ---------- */
  const track = document.getElementById('eventsTrack');
  const prev = document.getElementById('evPrev');
  const next = document.getElementById('evNext');
  if (track && prev && next) {
    let index = 0;
    const cards = track.children;
    const perView = () => {
      const w = window.innerWidth;
      if (w <= 760) return 1;
      if (w <= 1100) return 3;
      return 4;
    };
    const maxIndex = () => Math.max(0, cards.length - perView());
    const update = () => {
      const card = cards[0];
      const gap = parseFloat(getComputedStyle(track).gap) || 24;
      const step = card.getBoundingClientRect().width + gap;
      index = Math.min(index, maxIndex());
      track.style.transform = `translateX(${-index * step}px)`;
      prev.style.opacity = index === 0 ? '.4' : '1';
      next.style.opacity = index >= maxIndex() ? '.4' : '1';
    };
    prev.addEventListener('click', () => { index = Math.max(0, index - 1); update(); });
    next.addEventListener('click', () => { index = Math.min(maxIndex(), index + 1); update(); });
    window.addEventListener('resize', update);
    update();
  }

  /* ---------- plan level tabs ---------- */
  const tabs = document.getElementById('planTabs');
  if (tabs) {
    tabs.addEventListener('click', (e) => {
      const btn = e.target.closest('.pill');
      if (!btn) return;
      tabs.querySelectorAll('.pill').forEach((p) => p.classList.remove('is-active'));
      btn.classList.add('is-active');
    });
  }

  /* ---------- back to top ---------- */
  const toTop = document.getElementById('toTop');
  toTop.addEventListener('click', () =>
    window.scrollTo({ top: 0, behavior: 'smooth' })
  );

  /* ---------- invio form via fetch (newsletter + popup) ---------- */
  const ajaxSubmit = (form, onSuccess) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      const action = form.getAttribute('action');
      if (!action) return; // niente endpoint: ignora
      const label = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Invio…'; }
      try {
        const res = await fetch(action, { method: 'POST', body: new FormData(form) });
        let data = {};
        try { data = await res.json(); } catch (_) {}
        const ok = res.ok && data.ok;
        onSuccess(ok, data.message || (ok ? 'Fatto!' : 'Si è verificato un errore. Riprova.'), form);
      } catch (err) {
        onSuccess(false, 'Connessione non riuscita. Riprova più tardi.', form);
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = label; }
      }
    });
  };

  /* newsletter (sezione + popup): sostituisce il form col messaggio */
  document.querySelectorAll('#newsletterForm, #popupForm').forEach((form) =>
    ajaxSubmit(form, (ok, msg) => {
      if (ok) {
        form.innerHTML =
          '<p style="font-weight:600;padding:8px 0;color:#1a7f4b">' + msg + '</p>';
      } else {
        let s = form.querySelector('.form-status');
        if (!s) {
          s = document.createElement('p');
          s.className = 'form-status';
          s.style.flexBasis = '100%';
          form.appendChild(s);
        }
        s.textContent = msg;
        s.className = 'form-status is-err';
      }
    })
  );

  /* form contatti "apri il tuo negozio" */
  const contactForm = document.getElementById('contactForm');
  if (contactForm) {
    const status = document.getElementById('contactStatus');
    ajaxSubmit(contactForm, (ok, msg) => {
      status.textContent = msg;
      status.className = 'form-status ' + (ok ? 'is-ok' : 'is-err');
      if (ok) contactForm.reset();
    });
  }

  /* ---------- newsletter popup ---------- */
  const popup = document.getElementById('popup');
  const popupClose = document.getElementById('popupClose');
  if (popup && !sessionStorage.getItem('cp_popup_closed')) {
    setTimeout(() => popup.classList.add('is-open'), 5000);
  }
  const closePopup = () => {
    popup.classList.remove('is-open');
    sessionStorage.setItem('cp_popup_closed', '1');
  };
  popupClose && popupClose.addEventListener('click', closePopup);
  popup &&
    popup.addEventListener('click', (e) => {
      if (e.target === popup) closePopup();
    });

  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
})();

/* ================= COOKIE CONSENT BAR ================= */
(() => {
  const KEY = 'vf_cookie_consent';
  let choice;
  try { choice = localStorage.getItem(KEY); } catch (e) { choice = null; }
  if (choice === 'accepted' || choice === 'rejected') return;

  const bar = document.createElement('div');
  bar.className = 'cookie-bar';
  bar.setAttribute('role', 'dialog');
  bar.setAttribute('aria-live', 'polite');
  bar.setAttribute('aria-label', 'Informativa sui cookie');
  bar.innerHTML =
    '<p class="cookie-bar__text">Usiamo cookie tecnici necessari al funzionamento del sito e, previo consenso, cookie di terze parti (statistiche e social). ' +
    'Puoi accettare o rifiutare i cookie non essenziali. Maggiori dettagli nella <a href="cookie.html">Cookie Policy</a>.</p>' +
    '<div class="cookie-bar__actions">' +
    '<button type="button" class="btn btn--ghost-light cookie-bar__btn" data-cc="rejected">Rifiuta</button>' +
    '<button type="button" class="btn btn--yellow cookie-bar__btn" data-cc="accepted">Accetta</button>' +
    '</div>';

  const save = (val) => {
    try { localStorage.setItem(KEY, val); } catch (e) {}
    bar.classList.remove('is-open');
    setTimeout(() => bar.remove(), 300);
  };
  bar.addEventListener('click', (e) => {
    const b = e.target.closest('[data-cc]');
    if (b) save(b.getAttribute('data-cc'));
  });

  document.body.appendChild(bar);
  requestAnimationFrame(() => bar.classList.add('is-open'));
})();
