<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><title>Senha — <?= e(site_name()) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="auth"><main class="auth-box">
  <h1><?= e(site_name()) ?></h1>
  <?php if ($mode === 'forgot'): ?>
    <h2>Esqueci minha senha</h2>
    <?php if ($sent): ?>
      <p class="ok">Se esse e-mail estiver cadastrado no painel, enviamos um link para criar uma nova senha. Ele vale por 1 hora. Confira também a caixa de spam.</p>
    <?php else: ?>
      <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
      <p>Digite o e-mail que você usa para entrar no painel. Vamos enviar um link para criar uma nova senha.</p>
      <form method="post">
        <?= csrf_field() ?>
        <label>E-mail<input name="email" type="email" autocomplete="username" required autofocus></label>
        <button class="btn">Enviar link</button>
      </form>
    <?php endif ?>
  <?php else: ?>
    <h2>Criar nova senha</h2>
    <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
    <?php if (!empty($row)): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <label>Nova senha <small>Pelo menos 10 caracteres, com letras e números.</small><input name="new" type="password" autocomplete="new-password" minlength="10" required autofocus></label>
      <label>Repita a nova senha<input name="new2" type="password" autocomplete="new-password" minlength="10" required></label>
      <button class="btn">Salvar nova senha</button>
    </form>
    <?php endif ?>
  <?php endif ?>
  <p class="auth-link"><a href="<?= e(admin_url('entrar')) ?>">Voltar para o login</a></p>
</main></body></html>
