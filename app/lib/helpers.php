<?php
declare(strict_types=1);

function cfg(string $key, $default = null)
{
    $c = $GLOBALS['CONFIG'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($c) || !array_key_exists($part, $c)) return $default;
        $c = $c[$part];
    }
    return $c;
}

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_url(string $path = '/'): string
{
    return rtrim((string)cfg('site_url', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : '1';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function admin_url(string $path = ''): string
{
    return '/' . trim((string)cfg('admin_path', 'painel'), '/') . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function slugify(string $text, int $max = 180): string
{
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n'];
    $text = mb_strtolower($text);
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    if (strlen($text) > $max) $text = rtrim(substr($text, 0, $max), '-');
    return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = $slug; $i = 2;
    while (true) {
        $row = db_one("SELECT id FROM $table WHERE slug = ?", [$slug]);
        if (!$row || ($ignoreId && (int)$row['id'] === $ignoreId)) return $slug;
        $slug = $base . '-' . $i++;
    }
}

/* ---------- Configurações guardadas no banco ---------- */
function setting(string $key, $default = '')
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v'];
        } catch (Throwable $e) { /* banco ainda não instalado */ }
    }
    if (func_num_args() === 3) { $cache = null; return null; } // reset interno
    return array_key_exists($key, $cache) && $cache[$key] !== null && $cache[$key] !== '' ? $cache[$key] : $default;
}

function set_setting(string $key, ?string $value): void
{
    if (db_driver() === 'mysql') {
        db_q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
    } else {
        db_q('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', [$key, $value]);
    }
    setting($key, null, true);
}

/* ---------- Sessão, CSRF e mensagens ---------- */
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('dms_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '28800');
    $dir = STORAGE_DIR . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) session_save_path($dir);
    session_start();
}

function csrf_token(): string
{
    session_boot();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    session_boot();
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(419);
        exit('A sessão expirou. Volte, recarregue a página e tente de novo.');
    }
}

function flash(?string $msg = null, string $type = 'ok')
{
    session_boot();
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_bot(): bool
{
    $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|curl|wget|python|headless/', $ua);
}

/* ---------- Renderização ---------- */
function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

function page(string $name, array $vars = [], string $layout = 'layout'): void
{
    $vars['content'] = view($name, $vars);
    echo view($layout, $vars);
}

function not_found(): never
{
    http_response_code(404);
    page('404', ['meta' => ['title' => 'Página não encontrada']]);
    exit;
}

/* ---------- Datas ---------- */
function data_br(?string $dt, bool $withTime = true): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    $meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    $s = date('j', $ts) . ' de ' . $meses[(int)date('n', $ts) - 1] . ' de ' . date('Y', $ts);
    return $withTime ? $s . ', às ' . date('H\hi', $ts) : $s;
}

function data_hoje_extenso(): string
{
    $dias = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
    return $dias[(int)date('w')] . ', ' . data_br(now(), false);
}

function tempo_atras(?string $dt): string
{
    if (!$dt) return '';
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'agora';
    if ($diff < 3600) return 'há ' . floor($diff / 60) . ' min';
    if ($diff < 86400) { $h = (int)floor($diff / 3600); return 'há ' . $h . ($h === 1 ? ' hora' : ' horas'); }
    if ($diff < 172800) return 'ontem';
    return date('d/m/Y', strtotime($dt));
}

function hora(?string $dt): string
{
    return $dt ? date('H\hi', strtotime($dt)) : '';
}

function texto_curto(?string $text, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)) ?? '');
    if (mb_strlen($t) <= $len) return $t;
    return rtrim(mb_substr($t, 0, $len - 1)) . '…';
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function post_str(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

function log_line(string $file, string $msg): void
{
    @file_put_contents(STORAGE_DIR . '/logs/' . $file, '[' . now() . '] ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

/* ---------- Contato e imagens ---------- */
function only_digits(?string $s): string
{
    return preg_replace('/\D+/', '', (string)$s) ?? '';
}

/** Link do WhatsApp a partir de um número em qualquer formato (DDD 62 se faltar) */
function wa_link(?string $phone, string $text = ''): string
{
    $d = only_digits($phone);
    if ($d === '') return '';
    if (strlen($d) <= 11) $d = '55' . (strlen($d) <= 9 ? '62' : '') . $d;
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function img_url(?string $path, string $size = ''): string
{
    if (!$path) return asset('img/placeholder.svg');
    if (preg_match('~^https?://~', $path)) return $path;
    if ($size === 'sm') {
        $sm = preg_replace('/(\.[a-z0-9]+)$/i', '-sm$1', $path);
        if (is_file(UPLOAD_DIR . '/' . $sm)) $path = $sm;
    }
    return '/uploads/' . ltrim($path, '/');
}

/** Busca usada no mapa: o nome exato do perfil da empresa no Google, para o alfinete aparecer com o nome */
function map_query(): string
{
    $q = trim((string)setting('map_query', ''));
    return $q !== '' ? $q : 'Dms Calibrações, R. C-160, 680 - Jardim América, Goiânia - GO, 74255-130';
}
