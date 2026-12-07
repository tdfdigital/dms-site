<?php
declare(strict_types=1);

const LOGIN_MAX_IP = 5;        // tentativas erradas por IP
const LOGIN_MAX_EMAIL = 8;     // tentativas erradas por e-mail
const LOGIN_WINDOW_MIN = 15;   // em minutos
const SESSION_IDLE = 4 * 3600; // desloga após 4h sem uso

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    session_boot();
    $user = null;
    if (empty($_SESSION['uid']) || empty($_SESSION['auth_ok'])) return null;
    if (($_SESSION['ua'] ?? '') !== hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''))) { logout(); return null; }
    if (time() - (int)($_SESSION['last'] ?? 0) > SESSION_IDLE) { logout(); return null; }
    $_SESSION['last'] = time();
    $u = db_one('SELECT * FROM users WHERE id = ? AND active = 1', [(int)$_SESSION['uid']]);
    if (!$u || ($_SESSION['pwv'] ?? '') !== substr(hash('sha256', $u['password_hash']), 0, 16)) { logout(); return null; }
    return $user = $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) redirect(admin_url('entrar'));
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Somente administradores podem acessar esta área.'); }
    return $u;
}

function login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MIN * 60);
    $byIp = (int)db_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at >= ?', [client_ip(), $since]);
    $byEmail = (int)db_val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND created_at >= ?', [mb_strtolower($email), $since]);
    return $byIp >= LOGIN_MAX_IP || $byEmail >= LOGIN_MAX_EMAIL;
}

function login_record(string $email, bool $ok): void
{
    db_insert('login_attempts', ['ip' => client_ip(), 'email' => mb_strtolower($email), 'success' => $ok ? 1 : 0, 'created_at' => now()]);
    if (random_int(1, 50) === 1) db_q('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-30 days'))]);
}

/** Primeira etapa: e-mail e senha. Retorna 'ok', '2fa', 'blocked' ou 'invalid'. */
function login_attempt(string $email, string $password): string
{
    session_boot();
    $email = mb_strtolower(trim($email));
    if (login_blocked($email)) return 'blocked';
    $u = db_one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
    // compara mesmo sem usuário para não revelar quais e-mails existem
    $hash = $u['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuJ7J0d1zq6m0mJzQ5e3s0nOq3kq3Q7Ny';
    if (!password_verify($password, $hash) || !$u) {
        login_record($email, false);
        log_line('login.log', 'falha ' . client_ip() . ' ' . $email);
        return 'invalid';
    }
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
    $_SESSION['pending_uid'] = (int)$u['id'];
    $_SESSION['pending_at'] = time();
    if (!empty($u['totp_secret'])) return '2fa';
    login_finish($u);
    return 'ok';
}

function login_finish(array $u): void
{
    session_regenerate_id(true);
    unset($_SESSION['pending_uid'], $_SESSION['pending_at']);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['auth_ok'] = 1;
    $_SESSION['last'] = time();
    $_SESSION['ua'] = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $_SESSION['pwv'] = substr(hash('sha256', $u['password_hash']), 0, 16);
    db_update('users', ['last_login_at' => now()], 'id = ?', [(int)$u['id']]);
    login_record($u['email'], true);
    log_line('login.log', 'entrou ' . client_ip() . ' ' . $u['email']);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        // atualizado no próximo troca de senha
    }
}

function login_second_step(string $code): string
{
    session_boot();
    $uid = (int)($_SESSION['pending_uid'] ?? 0);
    if (!$uid || time() - (int)($_SESSION['pending_at'] ?? 0) > 300) return 'expired';
    $u = db_one('SELECT * FROM users WHERE id = ? AND active = 1', [$uid]);
    if (!$u || login_blocked($u['email'])) return 'blocked';
    if (!totp_verify((string)$u['totp_secret'], $code)) { login_record($u['email'], false); return 'invalid'; }
    login_finish($u);
    return 'ok';
}

function logout(): void
{
    session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

function password_ok(string $pw): ?string
{
    if (mb_strlen($pw) < 10) return 'A senha precisa ter pelo menos 10 caracteres.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Use letras e números na senha.';
    return null;
}
