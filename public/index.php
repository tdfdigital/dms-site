<?php
declare(strict_types=1);

// Servidor embutido do PHP (testes locais): entrega arquivos estáticos direto
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$path = '/' . trim(rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');

// Ainda não instalado → instalador
if (!$GLOBALS['CONFIG']) {
    require APP_DIR . '/install.php';
    exit;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

$adminBase = '/' . trim((string)cfg('admin_path'), '/');

// Painel administrativo
if ($path === $adminBase || str_starts_with($path, $adminBase . '/')) {
    require APP_DIR . '/admin/router.php';
    admin_route(substr($path, strlen($adminBase)) ?: '/');
    exit;
}

header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; frame-src https://www.google.com https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com; connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com; form-action 'self'; base-uri 'self'; frame-ancestors 'self'");

/* ---------- Endereços do site antigo (Joomla) ---------- */
if (preg_match('~^/(administrator|components|modules|plugins|templates|libraries|includes|cli|bin|tmp|logs|cache|media|layouts|language|build|storage|resources)(/|$)~', $path)
    || preg_match('~\.(php\d?|phtml|txt|zip|sql|gz)$~i', $path) && !in_array($path, ['/index.php', '/robots.txt'], true)) {
    http_response_code(404);
    exit;
}
if (preg_match('~^/images/~', $path)) redirect('/', 301);
if (preg_match('~^/index\.php(/.*)?$~', $path, $m)) {
    $old = trim($m[1] ?? '', '/');
    if ($old === '' || $old === 'home') redirect('/', 301);
    if (preg_match('~^(servicos|produtos)(?:/([a-z0-9-]+))?$~', $old, $x)) redirect('/' . $x[1] . '/' . (isset($x[2]) ? $x[2] . '/' : ''), 301);
    if (in_array($old, ['empresa', 'contato'], true)) redirect('/' . $old . '/', 301);
    redirect('/', 301);
}

require APP_DIR . '/controllers.php';

switch (true) {
    case $path === '/':
        home();
        break;
    case $path === '/servicos':
        item_list('servico');
        break;
    case (bool)preg_match('~^/servicos/([a-z0-9-]+)$~', $path, $m):
        item_page('servico', $m[1]);
        break;
    case $path === '/produtos':
        item_list('produto');
        break;
    case (bool)preg_match('~^/produtos/([a-z0-9-]+)$~', $path, $m):
        item_page('produto', $m[1]);
        break;
    case $path === '/empresa':
        about_page();
        break;
    case $path === '/contato':
        contact_page();
        break;
    case $path === '/robots.txt':
        robots();
        break;
    case $path === '/sitemap.xml':
        sitemap();
        break;
    case (bool)preg_match('~^/([a-z0-9-]+)$~', $path, $m):
        text_page($m[1]);
        break;
    default:
        not_found();
}
