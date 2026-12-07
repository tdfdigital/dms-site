<?php [$plural, $single] = item_kinds()[$kind]; $seg = admin_kind_seg($kind); ?>
<div class="head"><h1><?= e($plural) ?></h1><a class="btn" href="<?= e(admin_url("$seg/novo")) ?>">Cadastrar <?= e(mb_strtolower($single)) ?></a></div>
<p class="muted">Clique no nome para editar. A coluna "Ordem" define a sequência no site e no menu (menor aparece primeiro).</p>
<form method="post">
  <?= csrf_field() ?>
  <div class="table-wrap"><table class="list">
    <thead><tr><th></th><th>Nome</th><th>Situação</th><th class="num">Visitas</th><th class="num">Ordem</th></tr></thead>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td class="thumbcell"><img src="<?= e(img_url($r['image'], 'sm')) ?>" alt=""></td>
      <td><a href="<?= e(admin_url("$seg/" . $r['id'])) ?>"><?= e($r['title']) ?></a><br><small><?= e(item_url($r)) ?></small></td>
      <td><?= $r['status'] === 'published' ? '<span class="tag green">No site</span>' : '<span class="tag">Oculto</span>' ?></td>
      <td class="num"><?= number_format((int)$r['views'], 0, ',', '.') ?></td>
      <td class="num"><input type="number" name="sort[<?= (int)$r['id'] ?>]" value="<?= (int)$r['sort'] ?>" style="width:80px" aria-label="Ordem de <?= e($r['title']) ?>"></td>
    </tr>
    <?php endforeach ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Nada cadastrado ainda.</td></tr><?php endif ?>
  </table></div>
  <?php if ($rows): ?><p><button class="btn ghost">Salvar ordem</button></p><?php endif ?>
</form>
