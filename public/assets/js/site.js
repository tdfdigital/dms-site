(function () {
  'use strict';
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // Menu do celular
  var mb = document.querySelector('.menu-btn'), menu = document.getElementById('menu');
  if (mb && menu) mb.addEventListener('click', function () {
    var open = menu.classList.toggle('open');
    mb.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Submenus (Serviços / Produtos) no celular e pelo teclado
  $$('.has-sub').forEach(function (li) {
    var b = li.querySelector('.sub-btn');
    if (!b) return;
    b.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var o = li.classList.toggle('open');
      b.setAttribute('aria-expanded', o ? 'true' : 'false');
    });
  });
  document.addEventListener('click', function (ev) {
    $$('.has-sub.open').forEach(function (li) { if (!li.contains(ev.target)) { li.classList.remove('open'); li.querySelector('.sub-btn').setAttribute('aria-expanded', 'false'); } });
  });

  // Slides da página inicial
  var hero = document.querySelector('.hero');
  if (hero) {
    var slides = $$('.slide', hero), dots = $$('.dots button', hero), i = 0, timer = null;
    var show = function (n) {
      i = (n + slides.length) % slides.length;
      slides.forEach(function (el, k) { el.classList.toggle('on', k === i); el.setAttribute('aria-hidden', k === i ? 'false' : 'true'); });
      dots.forEach(function (el, k) { el.classList.toggle('on', k === i); });
    };
    var play = function () {
      if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      clearInterval(timer); timer = setInterval(function () { show(i + 1); }, 6000);
    };
    dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); play(); }); });
    var x0 = null;
    hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); play(); } x0 = null; });
    play();
  }

  // Mapa do Google com botão (não usado mais: o mapa já vem aberto, carregando quando chega na tela)
  $$('.map').forEach(function (m) {
    var b = m.querySelector('.map-btn');
    if (!b) return;
    b.addEventListener('click', function () {
      var f = document.createElement('iframe');
      f.src = 'https://www.google.com/maps?output=embed&q=' + encodeURIComponent(m.getAttribute('data-q'));
      f.title = 'Mapa'; f.loading = 'lazy'; f.referrerPolicy = 'no-referrer-when-downgrade';
      m.innerHTML = ''; m.appendChild(f);
    });
  });

  // Aviso de cookies
  var bar = document.getElementById('cookieBar');
  if (bar) {
    var saved = null; try { saved = localStorage.getItem('cookies'); } catch (e) {}
    if (!saved) bar.hidden = false;
    $$('[data-cookie]', bar).forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-cookie');
        try { localStorage.setItem('cookies', v); } catch (e) {}
        bar.hidden = true;
        if (v === 'all') document.dispatchEvent(new Event('cookies:all'));
      });
    });
  }
})();
