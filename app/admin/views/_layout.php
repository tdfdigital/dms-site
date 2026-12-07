<?php
$newMsgs = (int)db_val('SELECT COUNT(*) FROM messages WHERE is_read = 0');
$nav = ['' => 'Início', 'servicos' => 'Serviços', 'produtos' => 'Produtos', 'mensagens' => 'Mensagens' . ($newMsgs ? " ($newMsgs)" : '')];
if (($user['role'] ?? '') === 'admin') {
    foreach (block_kinds() as $k => [$label]) $nav['conteudo/' . $k] = $label;
    $nav += ['paginas' => 'Páginas', 'usuarios' => 'Usuários', 'configuracoes' => 'Configurações'];
}
$nav += ['tutorial' => 'Vídeo tutorial', 'conta' => 'Minha conta'];
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(admin_url())), '/');
$cur = preg_match('~^conteudo/[a-z]+~', $cur, $mm) ? $mm[0] : explode('/', $cur)[0];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="upload-url" content="<?= e(admin_url('upload')) ?>">
<title><?= e($title ?? 'Painel') ?> — <?= e(site_name()) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.png')) ?>">
</head>
<body>
<header class="adm-top">
  <a class="adm-brand" href="<?= e(admin_url()) ?>"><?= e(site_name()) ?> <span>painel</span></a>
  <div class="adm-user">
    <a href="/" target="_blank" rel="noopener">Ver site</a>
    <span><?= e($user['name'] ?? '') ?></span>
    <form method="post" action="<?= e(admin_url('sair')) ?>"><?= csrf_field() ?><button class="link">Sair</button></form>
  </div>
</header>
<div class="adm-wrap">
  <nav class="adm-nav" aria-label="Menu do painel">
    <?php foreach ($nav as $k => $label): ?>
      <a href="<?= e(admin_url($k)) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
  </nav>
  <main class="adm-main">
    <?php foreach (flash() as [$type, $msg]): ?><p class="<?= $type === 'err' ? 'err' : 'ok' ?>"><?= e($msg) ?></p><?php endforeach ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
