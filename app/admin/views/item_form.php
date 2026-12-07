<?php [$plural, $single] = item_kinds()[$kind]; $seg = admin_kind_seg($kind); $isProd = $kind === 'produto';
$title = ($id ? 'Editar ' : 'Cadastrar ') . mb_strtolower($single); ?>
<div class="head"><h1><?= e($title) ?></h1>
  <span class="row"><a class="btn ghost" href="<?= e(admin_url($seg)) ?>">Voltar</a>
  <?php if ($id && $it['status'] === 'published'): ?><a class="btn ghost" href="<?= e(item_url(['kind' => $kind, 'slug' => $it['slug']])) ?>" target="_blank" rel="noopener">Ver no site</a><?php endif ?></span>
</div>
<?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach ?>

<form method="post" enctype="multipart/form-data" class="editor-form" id="postForm">
  <?= csrf_field() ?>
  <div class="editor-cols">
    <div class="editor-main">
      <label>Nome <small><?= $isProd ? 'Ex.: Termômetro Infravermelho Simpla - TI38' : 'Ex.: Calibração Rastreada RBC' ?></small><input name="title" class="big" value="<?= e($it['title']) ?>" required maxlength="300"></label>
      <label>Resumo <small>Uma ou duas frases. Aparece no cartão<?= $isProd ? '' : ' da lista de serviços' ?> e no Google.</small><textarea name="summary" rows="2" maxlength="600"><?= e($it['summary']) ?></textarea></label>
      <?= admin_rte('content', $it['content'], 'Descrição completa') ?>

      <?php if ($isProd): ?>
      <fieldset><legend>Especificação técnica</legend>
        <label>Uma por linha, no formato "Nome: valor" <small>Ex.: Faixa de medição: -50 a 380 °C</small><textarea name="specs" rows="10"><?= e($it['specs']) ?></textarea></label>
      </fieldset>
      <?php endif ?>

      <fieldset><legend>Lista com marcadores<?= $isProd ? ' (funções)' : '' ?></legend>
        <label>Título da lista <small><?= $isProd ? 'Ex.: Funções' : 'Ex.: Exemplos de equipamentos que atendemos' ?></small><input name="list1_title" value="<?= e($it['list1_title']) ?>" maxlength="200"></label>
        <label>Itens <small>Um por linha</small><textarea name="list1" rows="7"><?= e($it['list1']) ?></textarea></label>
      </fieldset>
      <?php if (!$isProd): ?>
      <fieldset><legend>Segunda lista (opcional)</legend>
        <label>Título da lista <small>Ex.: Serviços realizados</small><input name="list2_title" value="<?= e($it['list2_title']) ?>" maxlength="200"></label>
        <label>Itens <small>Um por linha</small><textarea name="list2" rows="7"><?= e($it['list2']) ?></textarea></label>
        <label>Especificações no formato "Nome: valor" (opcional)<textarea name="specs" rows="3"><?= e($it['specs']) ?></textarea></label>
      </fieldset>
      <?php endif ?>
    </div>

    <aside class="editor-side">
      <div class="card">
        <label>Situação<select name="status"><option value="published" <?= $it['status'] === 'published' ? 'selected' : '' ?>>Publicado no site</option><option value="draft" <?= $it['status'] !== 'published' ? 'selected' : '' ?>>Oculto</option></select></label>
        <label>Ordem <small>Menor aparece primeiro</small><input type="number" name="sort" value="<?= (int)$it['sort'] ?>"></label>
        <div class="row"><button class="btn" id="saveBtn">Salvar</button></div>
      </div>
      <div class="card">
        <h2>Foto principal</h2>
        <?php if (!empty($it['image'])): ?><img class="preview" src="<?= e(img_url($it['image'], 'sm')) ?>" alt=""><?php endif ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Foto principal">
        <?php if (!$isProd): ?>
        <h2>Segunda foto (opcional)</h2>
        <?php if (!empty($it['image2'])): ?><img class="preview" src="<?= e(img_url($it['image2'], 'sm')) ?>" alt=""><label class="check"><input type="checkbox" name="remove_image2"> Remover</label><?php endif ?>
        <input type="file" name="image2" accept="image/jpeg,image/png,image/webp" aria-label="Segunda foto">
        <?php endif ?>
      </div>
      <div class="card">
        <label>Endereço da página <small>Gerado sozinho a partir do nome.</small><input name="slug" value="<?= e($it['slug']) ?>" maxlength="200"></label>
      </div>
    </aside>
  </div>
</form>
<?php if ($id && is_admin()): ?>
<form method="post" data-confirm="Excluir de vez? Não dá para desfazer. Se quiser só tirar do site, mude a situação para Oculto." class="danger-zone">
  <?= csrf_field() ?><input type="hidden" name="delete" value="1"><button class="btn danger">Excluir <?= e(mb_strtolower($single)) ?></button>
</form>
<?php endif ?>
