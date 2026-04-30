/* ══════════════════════════════════════════════
   script.js — BRALICO
   Tous les sélecteurs sont protégés avec des
   vérifications null pour éviter les erreurs
   sur les pages qui n'ont pas le carousel.
══════════════════════════════════════════════ */

/* ── CAROUSEL (index.php uniquement) ── */
(function () {
  var slides   = document.querySelectorAll('.slide');
  var dots     = document.querySelectorAll('.dot');
  var prevBtn  = document.getElementById('prevBtn');
  var nextBtn  = document.getElementById('nextBtn');

  /* Si le carousel n'existe pas sur cette page → on sort immédiatement */
  if (!slides.length || !prevBtn || !nextBtn) return;

  var cur = 0, timer;

  function goTo(n) {
    slides[cur].classList.remove('active');
    if (dots[cur]) {
      dots[cur].classList.remove('active', '!bg-white');
      dots[cur].style.width = '8px';
    }
    cur = (n + slides.length) % slides.length;
    slides[cur].classList.add('active');
    if (dots[cur]) {
      dots[cur].classList.add('active', '!bg-white');
      dots[cur].style.width = '24px';
    }
  }

  function autoPlay() {
    timer = setInterval(function () { goTo(cur + 1); }, 5000);
  }

  prevBtn.addEventListener('click', function () { clearInterval(timer); goTo(cur - 1); autoPlay(); });
  nextBtn.addEventListener('click', function () { clearInterval(timer); goTo(cur + 1); autoPlay(); });

  dots.forEach(function (d) {
    d.addEventListener('click', function () {
      clearInterval(timer);
      goTo(parseInt(d.dataset.i, 10));
      autoPlay();
    });
  });

  autoPlay();
})();

/* ── TABS PRODUITS (index.php uniquement) ── */
(function () {
  var tabBtns = document.querySelectorAll('.tab-product');
  if (!tabBtns.length) return;

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabBtns.forEach(function (b) {
        b.classList.remove('bg-red-700', 'text-white', 'border-red-700');
        b.classList.add('bg-white', 'text-gray-600', 'border-gray-300');
      });
      btn.classList.add('bg-red-700', 'text-white', 'border-red-700');
      btn.classList.remove('bg-white', 'text-gray-600', 'border-gray-300');
    });
  });
})();

/* ── FILTRES NEWS (news.php uniquement) ── */
(function () {
  if (typeof window.filterNews !== 'undefined') return; // déjà défini inline
  var filterBtns = document.querySelectorAll('.news-filter-btn');
  if (!filterBtns.length) return;

  window.filterNews = function (btn) {
    filterBtns.forEach(function (b) {
      b.classList.remove('bg-red-700', 'text-white', 'border-red-700');
      b.classList.add('bg-white', 'text-gray-600', 'border-gray-300');
    });
    btn.classList.add('bg-red-700', 'text-white', 'border-red-700');
    btn.classList.remove('bg-white', 'text-gray-600', 'border-gray-300');
  };
})();

/* ── NAV MOBILE (toutes les pages) ── */
(function () {
  var navToggle = document.getElementById('navToggle');
  var navMenu   = document.getElementById('navMenu');
  if (!navToggle || !navMenu) return;

  navToggle.addEventListener('click', function () {
    navMenu.classList.toggle('hidden');
  });
})();
