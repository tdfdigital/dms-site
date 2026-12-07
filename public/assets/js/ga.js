(function () {
  // Google Analytics só carrega depois que a pessoa aceita os cookies
  var el = document.getElementById('ga'), id = el && el.getAttribute('data-id');
  if (!id) return;
  var load = function () {
    if (window.__gaLoaded) return; window.__gaLoaded = true;
    var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', id, { anonymize_ip: true });
  };
  var ok = null; try { ok = localStorage.getItem('cookies'); } catch (e) {}
  if (ok === 'all') load();
  document.addEventListener('cookies:all', load);
})();
