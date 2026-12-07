<div class="head"><h1><?= e($info[0]) ?></h1><a class="btn" href="<?= e(admin_url('conteudo/' . $kind . '/novo')) ?>">Adicionar</a></div>
<p class="muted"><?= e($info[1]) ?></p>
<form method="post">
  <?= csrf_field() ?>
  <div class="table-wrap"><table class="list">
    <thead><tr><th></th><th>Nome</th><th>Situação</th><th class="num">Ordem</th></tr></thead>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td class="thumbcell"><?php if ($r['image']): ?><img src="<?= e(img_url($r['image'], 'sm')) ?>" alt=""><?php elseif ($r['icon'] && $kind === 'diferencial'): ?><span class="ico-cell"><?= icon($r['icon']) ?></span><?php endif ?></td>
      <td><a href="<?= e(admin_url('conteudo/' . $kind . '/' . $r['id'])) ?>"><?= e(strip_tags((string)$r['title']) ?: 'Sem nome') ?></a><?php if ($r['url']): ?><br><small><?= e(texto_curto($r['url'], 60)) ?></small><?php endif ?></td>
      <td><?= $r['active'] ? '<span class="tag green">No site</span>' : '<span class="tag">Oculto</span>' ?></td>
      <td class="num"><input type="number" name="sort[<?= (int)$r['id'] ?>]" value="<?= (int)$r['sort'] ?>" style="width:80px"></td>
    </tr>
    <?php endforeach ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="muted">Nada cadastrado ainda.</td></tr><?php endif ?>
  </table></div>
  <?php if ($rows): ?><p><button class="btn ghost">Salvar ordem</button></p><?php endif ?>
</form>
