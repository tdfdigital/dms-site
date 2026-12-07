(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf]') || {}).content || '';

  // Confirmação antes de excluir
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault(); });
  });

  // Formulário de anúncio: mostra só os campos do tipo escolhido
  var adType = document.getElementById('adType');
  if (adType) {
    var sync = function () {
      var t = adType.value;
      document.querySelectorAll('[data-show]').forEach(function (el) { el.hidden = el.getAttribute('data-show') !== t; });
      document.querySelectorAll('[data-hide]').forEach(function (el) { el.hidden = el.getAttribute('data-hide') === t; });
    };
    adType.addEventListener('change', sync); sync();
  }

  // Editor de texto das matérias
  var rte = document.getElementById('rte');
  if (rte) {
    var src = document.getElementById('rteSrc');
    var file = document.getElementById('rteFile');
    var htmlMode = false;
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    if (!rte.innerHTML.trim()) rte.innerHTML = '<p><br></p>';
    var exec = function (cmd, val) { rte.focus(); document.execCommand(cmd, false, val || null); };
    var insertHTML = function (html) { rte.focus(); document.execCommand('insertHTML', false, html); };
    var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

    document.querySelector('.rte-bar').addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (htmlMode && b.getAttribute('data-act') !== 'html') return;
      if (b.dataset.cmd) exec(b.dataset.cmd);
      if (b.dataset.block) {
        var cur = document.queryCommandValue('formatBlock').toLowerCase();
        exec('formatBlock', cur === b.dataset.block ? 'p' : b.dataset.block);
      }
      var act = b.dataset.act;
      if (act === 'link') {
        var url = window.prompt('Endereço do link (https://...)');
        if (url && /^(https?:\/\/|\/|mailto:)/i.test(url)) exec('createLink', url);
      }
      if (act === 'image') file.click();
      if (act === 'video') {
        var v = window.prompt('Cole o link do vídeo do YouTube');
        var m = v && v.match(/(?:youtu\.be\/|v=|shorts\/|embed\/)([\w-]{11})/);
        if (m) insertHTML('<p><iframe src="https://www.youtube-nocookie.com/embed/' + m[1] + '" title="Vídeo" allowfullscreen></iframe></p><p><br></p>');
        else if (v) alert('Não reconheci esse link do YouTube.');
      }
      if (act === 'html') {
        htmlMode = !htmlMode;
        if (htmlMode) { src.value = rte.innerHTML; src.hidden = false; rte.hidden = true; b.textContent = 'Ver texto'; }
        else { rte.innerHTML = src.value; src.hidden = true; rte.hidden = false; b.textContent = 'Ver HTML'; }
      }
    });

    file.addEventListener('change', function () {
      if (!file.files[0]) return;
      var fd = new FormData(); fd.append('file', file.files[0]); fd.append('_csrf', csrf);
      var url = document.querySelector('meta[name=upload-url]').content;
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.url) {
            var cap = window.prompt('Legenda da foto (opcional)') || '';
            insertHTML('<figure><img src="' + esc(j.url) + '" alt="' + esc(cap) + '">' + (cap ? '<figcaption>' + esc(cap) + '</figcaption>' : '') + '</figure><p><br></p>');
          } else alert(j.error || 'Falha ao enviar a imagem.');
        })
        .catch(function () { alert('Falha ao enviar a imagem.'); })
        .finally(function () { file.value = ''; });
    });

    // cola como texto limpo (evita trazer estilos do Word/WhatsApp)
    rte.addEventListener('paste', function (ev) {
      var html = ev.clipboardData && ev.clipboardData.getData('text/html');
      var text = ev.clipboardData && ev.clipboardData.getData('text/plain');
      if (!text && !html) return;
      ev.preventDefault();
      if (html) {
        var tmp = document.createElement('div'); tmp.innerHTML = html;
        tmp.querySelectorAll('style,script,meta,link').forEach(function (n) { n.remove(); });
        tmp.querySelectorAll('*').forEach(function (n) { n.removeAttribute('style'); n.removeAttribute('class'); n.removeAttribute('id'); });
        insertHTML(tmp.innerHTML);
      } else {
        insertHTML(text.split(/\n{2,}/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''));
      }
    });

    document.getElementById('postForm').addEventListener('submit', function () {
      if (!htmlMode) src.value = rte.innerHTML;
    });
  }

  // Fotos: diminui no navegador antes de enviar (envio mais rápido, sem estourar o limite)
  var photoInput = document.querySelector('input[data-resize]');
  if (photoInput && window.DataTransfer && window.createImageBitmap) {
    var info = document.getElementById('resizeInfo'), saveBtn = document.getElementById('saveBtn');
    var busy = false;
    photoInput.addEventListener('change', function () {
      if (busy) return;
      var files = Array.prototype.slice.call(photoInput.files || []);
      if (!files.length) return;
      if (files.length > 60) { alert('Escolha no máximo 60 fotos por vez.'); photoInput.value = ''; return; }
      busy = true; if (saveBtn) saveBtn.disabled = true;
      info.hidden = false; info.textContent = 'Preparando fotos...';
      var dt = new DataTransfer(), done = 0, MAX = 2000;
      var one = function (f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { dt.items.add(f); return Promise.resolve(); }
        return createImageBitmap(f, { imageOrientation: 'from-image' }).then(function (bmp) {
          var w = bmp.width, h = bmp.height, k = Math.min(1, MAX / Math.max(w, h));
          if (k === 1 && f.size < 1500000) { dt.items.add(f); return; }
          var c = document.createElement('canvas'); c.width = Math.round(w * k); c.height = Math.round(h * k);
          c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
          return new Promise(function (res) {
            c.toBlob(function (b) { dt.items.add(new File([b || f], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })); res(); }, 'image/jpeg', 0.85);
          });
        }).catch(function () { dt.items.add(f); });
      };
      files.reduce(function (p, f) { return p.then(function () { return one(f).then(function () { done++; info.textContent = 'Preparando fotos... ' + done + ' de ' + files.length; }); }); }, Promise.resolve())
        .then(function () {
          photoInput.files = dt.files;
          info.textContent = files.length + ' foto(s) prontas. Clique em Salvar para enviar.';
        })
        .finally(function () { busy = false; if (saveBtn) saveBtn.disabled = false; });
    });
  }

  // Importação do site antigo
  var box = document.getElementById('importBox');
  if (box) {
    var running = false;
    var $ = function (id) { return document.getElementById(id); };
    var labels = { inicio: 'Pronto para começar', locais: 'Importando locais e páginas', imoveis: 'Importando imóveis', done: 'Concluída' };
    var log = function (lines) { var el = $('impLog'); el.textContent += lines.join('\n') + (lines.length ? '\n' : ''); el.scrollTop = el.scrollHeight; };
    var call = function () {
      var fd = new FormData(); fd.append('_csrf', csrf);
      return fetch(box.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    };
    var loop = function () {
      if (!running) return;
      call().then(function (j) {
        if (j.error) { log(['Erro: ' + j.error, 'Tentando de novo em 10 segundos...']); setTimeout(loop, 10000); return; }
        log(j.log || []);
        $('impCount').textContent = j.count; $('impTotal').textContent = j.total || '?';
        $('impStage').textContent = labels[j.stage] || j.stage;
        if (j.total) $('impBar').value = Math.round(j.count / j.total * 100);
        if (j.done) { running = false; $('impBar').value = 100; $('impStart').hidden = false; $('impStart').disabled = true; $('impStop').hidden = true; return; }
        setTimeout(loop, 200);
      }).catch(function () { log(['Conexão falhou. Tentando de novo em 10 segundos...']); setTimeout(loop, 10000); });
    };
    $('impStart').addEventListener('click', function () { running = true; $('impStart').hidden = true; $('impStop').hidden = false; loop(); });
    $('impStop').addEventListener('click', function () { running = false; $('impStart').hidden = false; $('impStart').textContent = 'Continuar importação'; $('impStop').hidden = true; });
  }
})();
