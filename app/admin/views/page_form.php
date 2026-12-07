<div class="head"><h1><?= $id ? 'Editar página' : 'Nova página' ?></h1><?php if ($id): ?><a class="btn ghost" href="/<?= e($pg['slug']) ?>/" target="_blank" rel="noopener">Ver no site</a><?php endif ?></div>
<?php if ($special): ?><p class="warn"><?= e($special) ?>. Aqui você muda o título, a frase de destaque, a foto do topo e o texto extra.</p><?php endif ?>
<?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach ?>
<form method="post" enctype="multipart/form-data" id="postForm">
  <?= csrf_field() ?>
  <div class="editor-cols">
    <div class="editor-main">
      <label>Título<input name="title" class="big" value="<?= e($pg['title']) ?>" required maxlength="300"></label>
      <label>Frase de destaque <small>Opcional. Aparece em letras grandes abaixo do topo.</small><input name="heading" value="<?= e(strip_tags((string)$pg['heading'])) ?>" maxlength="300"></label>
      <?= admin_rte('content', $pg['content']) ?>
    </div>
    <aside class="editor-side">
      <div class="card">
        <label>Situação<select name="status"><option value="published" <?= $pg['status'] === 'published' ? 'selected' : '' ?>>Publicada</option><option value="draft" <?= $pg['status'] !== 'published' ? 'selected' : '' ?>>Oculta</option></select></label>
        <?php if (!$special): ?><label>Endereço <small>Gerado a partir do título.</small><input name="slug" value="<?= e($pg['slug']) ?>" maxlength="200"></label><?php endif ?>
        <div class="row"><button class="btn">Salvar</button></div>
      </div>
      <div class="card">
        <h2>Foto do topo</h2>
        <?php if (!empty($pg['image'])): ?><img class="preview" src="<?= e(img_url($pg['image'], 'sm')) ?>" alt=""><label class="check"><input type="checkbox" name="remove_image"> Remover foto</label><?php endif ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
      </div>
    </aside>
  </div>
</form>
<?php if ($id && !$special): ?>
<form method="post" data-confirm="Excluir esta página?" class="danger-zone"><?= csrf_field() ?><input type="hidden" name="delete" value="1"><button class="btn danger">Excluir página</button></form>
<?php endif ?>
