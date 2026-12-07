<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Entrar — <?= e(site_name()) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="auth"><main class="auth-box">
  <h1><?= e(site_name()) ?></h1>
  <?php foreach (flash() as [$t, $m]): ?><p class="<?= $t === 'err' ? 'err' : 'ok' ?>"><?= e($m) ?></p><?php endforeach ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <?php if (!empty($twoFactor)): ?>
      <p>Abra o aplicativo autenticador no celular e digite o código de 6 números.</p>
      <label>Código<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required autofocus></label>
      <button class="btn">Confirmar</button>
    <?php else: ?>
      <label>E-mail<input name="email" type="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></label>
      <label>Senha<input name="password" type="password" autocomplete="current-password" required></label>
      <button class="btn">Entrar</button>
    <?php endif ?>
  </form>
  <?php if (empty($twoFactor)): ?><p class="auth-link"><a href="<?= e(admin_url('senha')) ?>">Esqueci minha senha</a></p><?php endif ?>
</main></body></html>
