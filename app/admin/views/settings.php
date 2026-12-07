<div class="head"><h1>Configurações</h1></div>
<form method="post" enctype="multipart/form-data" class="narrow" style="display:flex;flex-direction:column;gap:18px">
  <?= csrf_field() ?>
  <?php foreach ($groups as $gname => $fields): ?>
  <section class="card">
    <h2><?= e($gname) ?></h2>
    <?php foreach ($fields as $k => [$label, $type]): ?>
      <?php if ($type === 'textarea'): ?>
        <label><?= e($label) ?><textarea name="<?= e($k) ?>" rows="4"><?= e(setting($k, '')) ?></textarea></label>
      <?php elseif ($type === 'password'): ?>
        <label><?= e($label) ?> <small><?= setting($k, '') !== '' ? 'Já configurada. Deixe em branco para manter.' : 'Ainda não configurada.' ?></small><input type="password" name="<?= e($k) ?>" autocomplete="new-password"></label>
      <?php else: ?>
        <label><?= e($label) ?><input name="<?= e($k) ?>" value="<?= e(setting($k, '')) ?>" <?= $type === 'url' ? 'placeholder="https://..."' : '' ?>></label>
      <?php endif ?>
    <?php endforeach ?>
  </section>
  <?php endforeach ?>
  <section class="card">
    <h2>Imagens do site</h2>
    <?php foreach ($images as $k => $label): ?>
      <div class="field"><span class="label"><?= e($label) ?></span>
        <?php if (setting($k, '')): ?><img class="preview small" src="<?= e(img_url(setting($k), 'sm')) ?>" alt=""><label class="check"><input type="checkbox" name="remove_<?= e($k) ?>"> Remover</label><?php endif ?>
        <input type="file" name="<?= e($k) ?>" accept="image/jpeg,image/png,image/webp">
      </div>
    <?php endforeach ?>
  </section>
  <p><button class="btn">Salvar configurações</button></p>
</form>
<form method="post" action="<?= e(admin_url('configuracoes/teste-email')) ?>" class="narrow" style="margin-top:12px"><?= csrf_field() ?><button class="btn ghost">Enviar e-mail de teste para mim</button> <span class="muted">Salve as configurações antes de testar.</span></form>
