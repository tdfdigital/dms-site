<?php
declare(strict_types=1);
/*
 * Instalador. Só funciona enquanto app/config.php não existe.
 * Para impedir que um estranho instale antes de você, ele pede o código
 * gravado em storage/codigo-instalacao.txt (só quem acessa o servidor vê).
 */
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
session_boot();

$codeFile = STORAGE_DIR . '/codigo-instalacao.txt';
if (!is_file($codeFile)) @file_put_contents($codeFile, strtoupper(bin2hex(random_bytes(4))) . "\n");
$code = trim((string)@file_get_contents($codeFile));

$errors = []; $done = null;
$in = fn($k, $d = '') => trim((string)($_POST[$k] ?? $d));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($code === '' || !hash_equals($code, strtoupper($in('code')))) $errors[] = 'Código de instalação incorreto.';
    $siteUrl = rtrim($in('site_url'), '/');
    if (!preg_match('~^https?://~', $siteUrl)) $errors[] = 'Informe o endereço do site começando com https://';
    $name = $in('name'); $email = mb_strtolower($in('email')); $pass = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Informe nome e e-mail válidos do administrador.';
    if ($msg = password_ok($pass)) $errors[] = $msg;

    $db = ['driver' => 'mysql', 'host' => $in('db_host', 'localhost'), 'port' => 3306, 'name' => $in('db_name'), 'user' => $in('db_user'), 'pass' => (string)($_POST['db_pass'] ?? '')];
    if (!$errors) {
        try {
            $GLOBALS['CONFIG'] = ['db' => $db];
            $pdo = db();
            db_run_schema($pdo, 'mysql');
        } catch (Throwable $e) {
            $errors[] = 'Não consegui conectar ao banco de dados: ' . $e->getMessage();
        }
    }
    if (!$errors) {
        $config = [
            'site_url' => $siteUrl,
            'admin_path' => 'painel-' . bin2hex(random_bytes(4)),
            'app_key' => bin2hex(random_bytes(32)),
            'debug' => false,
            'db' => $db,
        ];
        $php = "<?php\n// Gerado pelo instalador em " . now() . ". Não compartilhe este arquivo.\nreturn " . var_export($config, true) . ";\n";
        if (@file_put_contents(APP_DIR . '/config.php', $php) === false) {
            $errors[] = 'Não consegui gravar app/config.php. Dê permissão de escrita na pasta app/ e tente de novo.';
        } else {
            @chmod(APP_DIR . '/config.php', 0640);
            $GLOBALS['CONFIG'] = $config;
            if (!db_one('SELECT id FROM users WHERE email = ?', [$email])) {
                db_insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'created_at' => now()]);
            }
            install_defaults();
            @unlink($codeFile);
            $done = $config['admin_path'];
        }
    }
}
?><!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalação — DMS Calibrações e Inspeções</title><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body class="auth"><main class="auth-box wide">
<h1>Instalar o site da DMS Calibrações e Inspeções</h1>
<?php if ($done): ?>
  <p class="ok">Pronto! O site está instalado.</p>
  <p>O endereço do painel é secreto. Guarde-o:</p>
  <p class="secret"><a href="/<?= e($done) ?>/entrar">/<?= e($done) ?>/entrar</a></p>
  <p>Depois de entrar, ative a verificação em duas etapas em <b>Minha conta</b> e confira os serviços e produtos que vieram do site antigo.</p>
<?php else: ?>
  <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label>Código de instalação <small>Está no arquivo <code>storage/codigo-instalacao.txt</code> do servidor.</small><input name="code" required></label>
    <label>Endereço do site<input name="site_url" value="<?= e($in('site_url', 'https://' . ($_SERVER['HTTP_HOST'] ?? ''))) ?>" required></label>
    <fieldset><legend>Banco de dados MySQL</legend>
      <label>Servidor<input name="db_host" value="<?= e($in('db_host', 'localhost')) ?>" required></label>
      <label>Nome do banco<input name="db_name" value="<?= e($in('db_name')) ?>" required></label>
      <label>Usuário<input name="db_user" value="<?= e($in('db_user')) ?>" required></label>
      <label>Senha<input name="db_pass" type="password"></label>
    </fieldset>
    <fieldset><legend>Administrador</legend>
      <label>Nome<input name="name" value="<?= e($in('name')) ?>" required></label>
      <label>E-mail<input name="email" type="email" value="<?= e($in('email')) ?>" required></label>
      <label>Senha <small>Pelo menos 10 caracteres, com letras e números.</small><input name="password" type="password" required minlength="10"></label>
    </fieldset>
    <button class="btn">Instalar</button>
  </form>
<?php endif ?>
</main></body></html>
<?php
/** Conteúdo inicial trazido do site antigo (install/conteudo.json + install/imagens) */
function install_defaults(): void
{
    $file = ROOT_DIR . '/install/conteudo.json';
    if (!is_file($file)) return;
    $c = json_decode((string)file_get_contents($file), true) ?: [];
    $img = function (?string $old, string $folder): ?string {
        static $done = [];
        if (!$old) return null;
        if (isset($done[$old])) return $done[$old];
        $src = ROOT_DIR . '/install/imagens/' . $old;
        if (!is_file($src)) return null;
        $name = $folder . '/' . slugify(pathinfo($old, PATHINFO_FILENAME), 60);
        return $done[$old] = save_image_bytes((string)file_get_contents($src), $name);
    };
    foreach ($c['settings'] ?? [] as $k => $v) if (setting($k, '') === '') set_setting($k, (string)$v);
    foreach ($c['setting_images'] ?? [] as $k => $v) if (setting($k, '') === '' && ($p = $img($v, 'site'))) set_setting($k, $p);
    if (!(int)db_val('SELECT COUNT(*) FROM items')) {
        foreach ($c['items'] ?? [] as $it) {
            $it['image'] = $img($it['image'] ?? null, $it['kind']);
            if (isset($it['image2'])) $it['image2'] = $img($it['image2'], $it['kind']);
            db_insert('items', $it + ['status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
    if (!(int)db_val('SELECT COUNT(*) FROM blocks')) {
        foreach ($c['blocks'] ?? [] as $b) {
            if (isset($b['image'])) $b['image'] = $img($b['image'], $b['kind']);
            db_insert('blocks', $b + ['active' => 1, 'created_at' => now()]);
        }
    }
    foreach ($c['pages'] ?? [] as $pg) {
        if (db_one('SELECT id FROM pages WHERE slug = ?', [$pg['slug']])) continue;
        if (isset($pg['image'])) $pg['image'] = $img($pg['image'], 'pagina');
        db_insert('pages', $pg + ['status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
    }
}
