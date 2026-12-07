<div class="head"><h1><?= e($info[0]) ?> — <?= $id ? 'editar' : 'adicionar' ?></h1><a class="btn ghost" href="<?= e(admin_url('conteudo/' . $kind)) ?>">Voltar</a></div>
<?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach ?>
<form method="post" enctype="multipart/form-data" class="card narrow">
  <?= csrf_field() ?>
  <?php foreach ($fields as $k => $label): ?>
    <?php if ($k === 'image' || $k === 'image2'): ?>
      <div class="field"><span class="label"><?= e($label) ?></span>
        <?php if (!empty($b[$k])): ?><img class="preview small" src="<?= e(img_url($b[$k], 'sm')) ?>" alt=""><?php endif ?>
        <input type="file" name="<?= $k ?>" accept="image/jpeg,image/png,image/webp">
      </div>
    <?php elseif ($k === 'icon' && $kind === 'diferencial'): ?>
      <fieldset><legend><?= e($label) ?></legend><div class="icon-pick">
        <?php foreach (icon_choices() as $ik => $il): ?><label class="check"><input type="radio" name="icon" value="<?= e($ik) ?>" <?= ($b['icon'] ?: 'check') === $ik ? 'checked' : '' ?>> <?= icon($ik) ?> <?= e($il) ?></label><?php endforeach ?>
      </div></fieldset>
    <?php elseif ($k === 'text'): ?>
      <label><?= e($label) ?><textarea name="text" rows="3" maxlength="2000"><?= e($b['text']) ?></textarea></label>
    <?php else: ?>
      <label><?= e($label) ?><input name="<?= $k ?>" value="<?= e($b[$k] ?? '') ?>" maxlength="500" <?= $k === 'url' ? 'placeholder="https://..."' : '' ?>></label>
    <?php endif ?>
  <?php endforeach ?>
  <div class="row">
    <label>Ordem <small>Menor aparece primeiro</small><input type="number" name="sort" value="<?= (int)$b['sort'] ?>"></label>
    <label class="check"><input type="checkbox" name="active" <?= !empty($b['active']) ? 'checked' : '' ?>> Mostrar no site</label>
  </div>
  <div class="row"><button class="btn">Salvar</button></div>
</form>
<?php if ($id): ?>
<form method="post" data-confirm="Excluir este item?" class="danger-zone"><?= csrf_field() ?><input type="hidden" name="delete" value="1"><button class="btn danger">Excluir</button></form>
<?php endif ?>
