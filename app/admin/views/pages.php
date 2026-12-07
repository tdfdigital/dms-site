<div class="head"><h1>Páginas</h1><a class="btn" href="<?= e(admin_url('paginas/nova')) ?>">Nova página</a></div>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Página</th><th>Endereço</th><th>Situação</th></tr></thead>
  <?php foreach ($rows as $r): ?>
  <tr><td><a href="<?= e(admin_url('paginas/' . $r['id'])) ?>"><?= e($r['title']) ?></a></td><td><a href="/<?= e($r['slug']) ?>/" target="_blank" rel="noopener">/<?= e($r['slug']) ?>/</a></td><td><?= $r['status'] === 'published' ? 'Publicada' : '<span class="tag">Oculta</span>' ?></td></tr>
  <?php endforeach ?>
</table></div>
