<?php
/* Cria um administrador ou troca a senha pelo terminal:
 *   php tools/criar-admin.php email@dominio "Nome"
 */
if (PHP_SAPI !== 'cli') exit("Use pelo terminal.\n");
require dirname(__DIR__) . '/app/bootstrap.php';
[$_, $email, $name] = $argv + [null, '', 'Administrador'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Uso: php tools/criar-admin.php email \"Nome\"\n");
echo 'Nova senha: '; system('stty -echo'); $pass = trim((string)fgets(STDIN)); system('stty echo'); echo "\n";
if ($m = password_ok($pass)) exit($m . "\n");
$u = db_one('SELECT id FROM users WHERE email = ?', [mb_strtolower($email)]);
if ($u) db_update('users', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'active' => 1, 'role' => 'admin'], 'id = ?', [(int)$u['id']]);
else db_insert('users', ['name' => $name, 'email' => mb_strtolower($email), 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'created_at' => now()]);
echo "Pronto. Painel: ", site_url(admin_url('entrar')), "\n";
