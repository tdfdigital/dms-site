<?php
declare(strict_types=1);

function admin_page(string $view, array $vars = []): void
{
    $vars['user'] = $vars['user'] ?? current_user();
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/admin/views/' . $view . '.php';
    $content = (string)ob_get_clean();
    require APP_DIR . '/admin/views/_layout.php';
}

function admin_route(string $r): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; frame-src https://www.youtube.com https://www.youtube-nocookie.com https://www.google.com; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    session_boot();
    $m = $_SERVER['REQUEST_METHOD'];
    $r = '/' . trim($r, '/');
    if ($m === 'POST') csrf_check();

    if ($r === '/entrar') { admin_login(); return; }
    if ($r === '/entrar/codigo') { admin_login_code(); return; }
    if ($r === '/senha') { admin_forgot(); return; }
    if ($r === '/senha/nova') { admin_reset(); return; }

    $u = require_login();
    $isAdmin = $u['role'] === 'admin';
    $kinds = implode('|', array_keys(block_kinds()));

    $item = 'servicos|produtos';
    switch (true) {
        case $r === '/': admin_dashboard(); break;
        case $r === '/sair' && $m === 'POST': logout(); redirect(admin_url('entrar'));
        case (bool)preg_match("~^/($item)$~", $r, $x): admin_items(admin_kind($x[1])); break;
        case (bool)preg_match("~^/($item)/novo$~", $r, $x): admin_item_form(admin_kind($x[1]), null); break;
        case (bool)preg_match("~^/($item)/(\d+)$~", $r, $x): admin_item_form(admin_kind($x[1]), (int)$x[2]); break;
        case $r === '/mensagens': admin_messages(null); break;
        case (bool)preg_match('~^/mensagens/(\d+)$~', $r, $x): admin_messages((int)$x[1]); break;
        case $r === '/upload' && $m === 'POST': admin_upload(); break;
        case $r === '/conta': admin_account(); break;
        case $r === '/tutorial': admin_page('tutorial', ['has' => is_file(tutorial_file())]); break;
        case $r === '/tutorial/video': tutorial_stream(); break;
        case !$isAdmin: http_response_code(403); admin_page('message', ['title' => 'Sem permissão', 'text' => 'Esta área é só para administradores.']); break;
        case (bool)preg_match("~^/conteudo/($kinds)$~", $r, $x): admin_blocks($x[1]); break;
        case (bool)preg_match("~^/conteudo/($kinds)/novo$~", $r, $x): admin_block_form($x[1], null); break;
        case (bool)preg_match("~^/conteudo/($kinds)/(\d+)$~", $r, $x): admin_block_form($x[1], (int)$x[2]); break;
        case $r === '/paginas': admin_pages(); break;
        case $r === '/paginas/nova': admin_page_form(null); break;
        case (bool)preg_match('~^/paginas/(\d+)$~', $r, $x): admin_page_form((int)$x[1]); break;
        case $r === '/usuarios': admin_users(null); break;
        case (bool)preg_match('~^/usuarios/(\d+)$~', $r, $x): admin_users((int)$x[1]); break;
        case $r === '/configuracoes': admin_settings(); break;
        case $r === '/configuracoes/teste-email' && $m === 'POST': admin_test_mail(); break;
        default: http_response_code(404); admin_page('message', ['title' => 'Página não encontrada', 'text' => 'Use o menu para navegar.']);
    }
}

/* ---------------- Login ---------------- */
function admin_login(): void
{
    if (current_user()) redirect(admin_url());
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        usleep(random_int(200000, 500000)); // atrasa robôs
        $res = login_attempt(post_str('email'), (string)($_POST['password'] ?? ''));
        if ($res === 'ok') redirect(admin_url());
        if ($res === '2fa') redirect(admin_url('entrar/codigo'));
        $error = $res === 'blocked' ? 'Muitas tentativas erradas. Espere 15 minutos e tente de novo.' : 'E-mail ou senha incorretos.';
    }
    $email = post_str('email');
    require APP_DIR . '/admin/views/login.php';
}

function admin_login_code(): void
{
    if (empty($_SESSION['pending_uid'])) redirect(admin_url('entrar'));
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $res = login_second_step(post_str('code'));
        if ($res === 'ok') redirect(admin_url());
        if ($res === 'expired') { flash('O tempo para digitar o código acabou. Entre de novo.', 'err'); redirect(admin_url('entrar')); }
        $error = $res === 'blocked' ? 'Muitas tentativas erradas. Espere 15 minutos.' : 'Código incorreto. Confira no aplicativo e digite o código atual.';
    }
    $twoFactor = true;
    $email = '';
    require APP_DIR . '/admin/views/login.php';
}

/* ---------------- Painel inicial ---------------- */
function admin_dashboard(): void
{
    $stats = [
        'Serviços no site' => (int)db_val("SELECT COUNT(*) FROM items WHERE kind = 'servico' AND status = 'published'"),
        'Produtos no site' => (int)db_val("SELECT COUNT(*) FROM items WHERE kind = 'produto' AND status = 'published'"),
        'Ocultos' => (int)db_val("SELECT COUNT(*) FROM items WHERE status <> 'published'"),
        'Mensagens novas' => (int)db_val('SELECT COUNT(*) FROM messages WHERE is_read = 0'),
    ];
    $top = db_all("SELECT id, kind, title, views FROM items WHERE status = 'published' ORDER BY views DESC LIMIT 8");
    $msgs = db_all('SELECT id, name, company, created_at, is_read FROM messages ORDER BY id DESC LIMIT 6');
    admin_page('dashboard', compact('stats', 'top', 'msgs'));
}

/* ---------------- Serviços e produtos ---------------- */
function admin_kind(string $seg): string
{
    return $seg === 'produtos' ? 'produto' : 'servico';
}

function admin_kind_seg(string $kind): string
{
    return $kind === 'produto' ? 'produtos' : 'servicos';
}

function user_roles(): array
{
    return ['editor' => 'Funcionário (cadastra e edita, não exclui)', 'admin' => 'Administrador'];
}

function admin_items(string $kind): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ((array)($_POST['sort'] ?? []) as $iid => $v) db_q('UPDATE items SET sort = ? WHERE id = ? AND kind = ?', [(int)$v, (int)$iid, $kind]);
        flash('Ordem salva.');
        redirect(admin_url(admin_kind_seg($kind)));
    }
    admin_page('items', ['kind' => $kind, 'rows' => items($kind, false)]);
}

function admin_item_form(string $kind, ?int $id): void
{
    $it = $id ? db_one('SELECT * FROM items WHERE id = ? AND kind = ?', [$id, $kind]) : null;
    if ($id && !$it) { http_response_code(404); admin_page('message', ['title' => 'Não encontrado', 'text' => 'Esse item não existe mais.']); return; }
    $seg = admin_kind_seg($kind);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['delete']) && $it) {
            if (!is_admin()) { flash('Seu acesso não exclui. Para tirar do site, mude a situação para "Oculto".', 'err'); redirect(admin_url("$seg/$id")); }
            db_q('DELETE FROM items WHERE id = ?', [$id]);
            flash('Excluído.');
            redirect(admin_url($seg));
        }
        $title = post_str('title');
        if ($title === '') $errors[] = 'Escreva o nome.';
        $txt = fn($k, $n) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n) ?: null;
        $data = [
            'title' => mb_substr($title, 0, 300), 'summary' => $txt('summary', 600),
            'content' => clean_html((string)($_POST['content'] ?? '')),
            'list1_title' => $txt('list1_title', 200), 'list1' => $txt('list1', 8000),
            'list2_title' => $txt('list2_title', 200), 'list2' => $txt('list2', 8000),
            'specs' => $txt('specs', 8000),
            'status' => post_str('status') === 'draft' ? 'draft' : 'published',
            'sort' => (int)($_POST['sort'] ?? 0), 'updated_at' => now(),
        ];
        foreach (['image', 'image2'] as $k) {
            if (!empty($_FILES[$k]['name'])) {
                $img = save_uploaded_image($_FILES[$k], $kind);
                if ($img) $data[$k] = $img; else $errors[] = 'Imagem não aceita. Envie JPG, PNG ou WEBP de até 20 MB.';
            } elseif (isset($_POST['remove_' . $k])) $data[$k] = null;
        }
        $slug = slugify(post_str('slug') ?: $title, 200);
        $taken = db_one('SELECT id FROM items WHERE kind = ? AND slug = ? AND id <> ?', [$kind, $slug, (int)$id]);
        if ($taken) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        $data['slug'] = $slug;
        if (!$errors) {
            if ($it) db_update('items', $data, 'id = ?', [$id]);
            else { $data += ['kind' => $kind, 'created_at' => now()]; $id = db_insert('items', $data); }
            flash('Salvo.');
            redirect(admin_url("$seg/$id"));
        }
        $it = array_merge($it ?? [], $data);
    }
    $it = $it ?? ['title' => '', 'slug' => '', 'summary' => '', 'content' => '', 'image' => null, 'image2' => null, 'list1_title' => $kind === 'produto' ? 'Funções' : '',
                  'list1' => '', 'list2_title' => '', 'list2' => '', 'specs' => $kind === 'produto' ? "Acessórios opcionais: Certificado de Calibração Rastreável" : '', 'status' => 'published',
                  'sort' => (int)db_val('SELECT COALESCE(MAX(sort), 0) + 1 FROM items WHERE kind = ?', [$kind])];
    admin_page('item_form', ['kind' => $kind, 'it' => $it, 'id' => $id, 'errors' => $errors]);
}

/* ---------------- Slides e diferenciais ---------------- */
function block_fields(string $kind): array
{
    $f = [
        'slide' => ['title' => 'Título grande', 'subtitle' => 'Frase pequena acima do título', 'text' => 'Texto', 'url' => 'Link do botão (ex.: /servicos/)', 'icon' => 'Texto do botão (ex.: Saiba mais)', 'image' => 'Foto de fundo (horizontal, 1920 × 800)'],
        'diferencial' => ['title' => 'Título', 'text' => 'Texto curto (opcional)', 'icon' => 'Ícone'],
    ];
    return $f[$kind];
}

function admin_blocks(string $kind): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ((array)($_POST['sort'] ?? []) as $bid => $s) db_q('UPDATE blocks SET sort = ? WHERE id = ? AND kind = ?', [(int)$s, (int)$bid, $kind]);
        flash('Ordem salva.');
        redirect(admin_url('conteudo/' . $kind));
    }
    admin_page('blocks', ['kind' => $kind, 'info' => block_kinds()[$kind], 'rows' => blocks($kind, false), 'fields' => block_fields($kind)]);
}

function admin_block_form(string $kind, ?int $id): void
{
    $b = $id ? db_one('SELECT * FROM blocks WHERE id = ? AND kind = ?', [$id, $kind]) : null;
    if ($id && !$b) { http_response_code(404); admin_page('message', ['title' => 'Não encontrado', 'text' => 'Esse item não existe mais.']); return; }
    $fields = block_fields($kind);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['delete']) && $b) {
            db_q('DELETE FROM blocks WHERE id = ?', [$id]);
            flash('Excluído.');
            redirect(admin_url('conteudo/' . $kind));
        }
        $data = ['active' => isset($_POST['active']) ? 1 : 0, 'sort' => (int)($_POST['sort'] ?? 0)];
        foreach (['title' => 300, 'subtitle' => 500, 'text' => 2000, 'url' => 500, 'icon' => 40] as $k => $n) {
            if (!isset($fields[$k])) continue;
            $v = post_str($k);
            if ($k === 'icon' && $kind === 'diferencial' && !isset(icon_choices()[$v])) $v = 'check';
            if ($k === 'url' && $v !== '' && !str_starts_with($v, '/') && !safe_url($v)) { $errors[] = 'O link não parece válido.'; $v = ''; }
            if ($k === 'url' && $v !== '' && preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/|$)~i', $v)) $v = 'https://' . $v;
            $data[$k] = mb_substr($v, 0, $n) ?: null;
        }
        foreach (['image'] as $k) {
            if (!isset($fields[$k])) continue;
            if (!empty($_FILES[$k]['name'])) {
                $img = save_uploaded_image($_FILES[$k], $kind);
                if ($img) $data[$k] = $img; else $errors[] = 'Imagem não aceita. Envie JPG, PNG ou WEBP de até 20 MB.';
            } elseif (isset($_POST['remove_' . $k])) $data[$k] = null;
        }
        if (empty($data['title'])) $errors[] = 'Preencha o título.';
        if ($kind === 'slide' && empty($data['image'] ?? $b['image'] ?? null)) $errors[] = 'Envie a foto de fundo.';
        if (!$errors) {
            if ($b) db_update('blocks', $data, 'id = ?', [$id]);
            else { $data += ['kind' => $kind, 'created_at' => now()]; db_insert('blocks', $data); }
            flash('Salvo.');
            redirect(admin_url('conteudo/' . $kind));
        }
        $b = array_merge($b ?? [], $data);
    }
    $b = $b ?? ['title' => '', 'subtitle' => '', 'text' => '', 'url' => '', 'icon' => '', 'image' => null, 'active' => 1,
                'sort' => (int)db_val('SELECT COALESCE(MAX(sort), 0) + 1 FROM blocks WHERE kind = ?', [$kind])];
    admin_page('block_form', ['kind' => $kind, 'info' => block_kinds()[$kind], 'b' => $b, 'id' => $id, 'fields' => $fields, 'errors' => $errors]);
}

/* ---------------- Páginas ---------------- */
function admin_pages(): void
{
    admin_page('pages', ['rows' => db_all('SELECT id, title, slug, status, updated_at FROM pages ORDER BY title')]);
}

function special_pages(): array
{
    return ['empresa' => 'Página "Empresa" (missão, visão e valores ficam em Configurações)', 'contato' => 'Página de contato (telefone, endereço, mapa e formulário entram sozinhos)',
            'politica-de-privacidade' => 'Política de privacidade (link no rodapé e no aviso de cookies)'];
}

function admin_page_form(?int $id): void
{
    $pg = $id ? db_one('SELECT * FROM pages WHERE id = ?', [$id]) : null;
    if ($id && !$pg) { http_response_code(404); admin_page('message', ['title' => 'Não encontrado', 'text' => 'Essa página não existe mais.']); return; }
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['delete']) && $pg && !isset(special_pages()[$pg['slug']])) {
            db_q('DELETE FROM pages WHERE id = ?', [$id]);
            flash('Página excluída.');
            redirect(admin_url('paginas'));
        }
        $title = post_str('title');
        if ($title === '') $errors[] = 'Escreva o título.';
        $data = ['title' => mb_substr($title, 0, 300), 'heading' => mb_substr(post_str('heading'), 0, 300) ?: null,
                 'content' => clean_html((string)($_POST['content'] ?? '')), 'status' => post_str('status') === 'draft' ? 'draft' : 'published', 'updated_at' => now()];
        if (!empty($_FILES['image']['name'])) {
            $img = save_uploaded_image($_FILES['image'], 'pagina');
            if ($img) $data['image'] = $img; else $errors[] = 'Imagem não aceita.';
        } elseif (isset($_POST['remove_image'])) $data['image'] = null;
        if (!$errors) {
            $special = $pg && isset(special_pages()[$pg['slug']]);
            if (!$special) {
                $slug = slugify(post_str('slug') ?: $title, 200);
                $reserved = ['servicos', 'produtos', 'empresa', 'contato', 'uploads', 'assets', 'images', 'index', 'sitemap', 'robots', trim((string)cfg('admin_path'), '/')];
                if (in_array($slug, $reserved, true)) $slug .= '-1';
                $data['slug'] = unique_slug('pages', $slug, $id);
            }
            if ($pg) db_update('pages', $data, 'id = ?', [$id]);
            else { $data['created_at'] = now(); $id = db_insert('pages', $data); }
            flash('Página salva.');
            redirect(admin_url("paginas/$id"));
        }
        $pg = array_merge($pg ?? [], $data);
    }
    $pg = $pg ?? ['title' => '', 'slug' => '', 'heading' => '', 'content' => '', 'image' => null, 'status' => 'published'];
    admin_page('page_form', ['pg' => $pg, 'id' => $id, 'errors' => $errors, 'special' => special_pages()[$pg['slug']] ?? null]);
}

/* ---------------- Mensagens ---------------- */
function admin_messages(?int $id): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
        if (isset($_POST['delete']) && is_admin()) { db_q('DELETE FROM messages WHERE id = ?', [$id]); flash('Mensagem excluída.'); redirect(admin_url('mensagens')); }
        db_update('messages', ['is_read' => isset($_POST['unread']) ? 0 : 1], 'id = ?', [$id]);
        redirect(admin_url('mensagens'));
    }
    $msg = null;
    if ($id) {
        $msg = db_one('SELECT m.*, i.title item_title, i.slug item_slug, i.kind item_kind FROM messages m LEFT JOIN items i ON i.id = m.item_id WHERE m.id = ?', [$id]);
        if ($msg && !$msg['is_read']) db_update('messages', ['is_read' => 1], 'id = ?', [$id]);
    }
    admin_page('messages', ['rows' => db_all('SELECT id, name, company, subject, created_at, is_read FROM messages ORDER BY id DESC LIMIT 300'), 'msg' => $msg]);
}

function admin_upload(): void
{
    $img = !empty($_FILES['file']) ? save_uploaded_image($_FILES['file']) : null;
    if (!$img) json_out(['error' => 'Imagem não aceita. Envie JPG, PNG ou WEBP de até 20 MB.'], 422);
    json_out(['url' => img_url($img)]);
}

/* ---------------- Usuários ---------------- */
function admin_users(?int $id): void
{
    $me = current_user();
    $edit = $id ? db_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = post_str('name'); $email = mb_strtolower(post_str('email'));
        $role = array_key_exists(post_str('role'), user_roles()) ? post_str('role') : 'editor';
        $pass = (string)($_POST['password'] ?? '');
        $err = null;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Informe nome e e-mail válidos.';
        elseif (db_one('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, (int)$id])) $err = 'Já existe alguém com esse e-mail.';
        elseif ((!$edit || $pass !== '') && ($m = password_ok($pass))) $err = $m;
        if ($edit && (int)$edit['id'] === (int)$me['id'] && ($role !== 'admin' || !isset($_POST['active']))) $err = 'Você não pode tirar seu próprio acesso de administrador.';
        if ($err) {
            // mostra o erro sem apagar o que foi digitado (só a senha precisa ser digitada de novo)
            $form = ['name' => $name, 'email' => $email, 'role' => $role, 'active' => isset($_POST['active']) ? 1 : 0];
            admin_page('users', ['rows' => db_all('SELECT id, name, email, role, active, totp_secret IS NOT NULL AS has2fa, last_login_at FROM users ORDER BY name'),
                'edit' => $edit, 'form' => $form, 'error' => $err]);
            return;
        }
        $data = ['name' => $name, 'email' => $email, 'role' => $role, 'active' => isset($_POST['active']) ? 1 : 0];
        if ($pass !== '') $data['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        if (isset($_POST['reset_2fa'])) $data['totp_secret'] = null;
        if ($edit) db_update('users', $data, 'id = ?', [$id]);
        else { $data['created_at'] = now(); db_insert('users', $data); }
        flash('Usuário salvo.');
        redirect(admin_url('usuarios'));
    }
    admin_page('users', ['rows' => db_all('SELECT id, name, email, role, active, totp_secret IS NOT NULL AS has2fa, last_login_at FROM users ORDER BY name'), 'edit' => $edit]);
}

/* ---------------- Minha conta (senha e duas etapas) ---------------- */
function admin_account(): void
{
    $u = current_user();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = post_str('action');
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) {
            flash('Senha atual incorreta.', 'err'); redirect(admin_url('conta'));
        }
        if ($action === 'password') {
            $new = (string)($_POST['new'] ?? '');
            if ($m = password_ok($new)) { flash($m, 'err'); redirect(admin_url('conta')); }
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db_update('users', ['password_hash' => $hash], 'id = ?', [(int)$u['id']]);
            $_SESSION['pwv'] = substr(hash('sha256', $hash), 0, 16);
            flash('Senha alterada.');
        } elseif ($action === 'enable2fa') {
            $secret = (string)($_SESSION['totp_setup'] ?? '');
            if ($secret === '' || !totp_verify($secret, post_str('code'))) { flash('Código incorreto. Confira o aplicativo e tente de novo.', 'err'); redirect(admin_url('conta')); }
            db_update('users', ['totp_secret' => $secret], 'id = ?', [(int)$u['id']]);
            unset($_SESSION['totp_setup']);
            flash('Verificação em duas etapas ativada.');
        } elseif ($action === 'disable2fa') {
            db_update('users', ['totp_secret' => null], 'id = ?', [(int)$u['id']]);
            flash('Verificação em duas etapas desativada.', 'err');
        }
        redirect(admin_url('conta'));
    }
    if (empty($u['totp_secret']) && empty($_SESSION['totp_setup'])) $_SESSION['totp_setup'] = totp_new_secret();
    admin_page('account', ['u' => $u, 'setup' => $_SESSION['totp_setup'] ?? '']);
}

/* ---------------- Configurações ---------------- */
function settings_fields(): array
{
    return [
        'Empresa' => [
            'site_name' => ['Nome da empresa', 'text'],
            'site_description' => ['Descrição (aparece no Google)', 'text'],
            'cnpj' => ['CNPJ (opcional, aparece no rodapé)', 'text'],
            'client_area_url' => ['Link da "Área do Cliente" (sistema de certificados)', 'url'],
        ],
        'Contato' => [
            'phone' => ['Telefone fixo', 'text'],
            'whatsapp' => ['WhatsApp (com DDD)', 'text'],
            'email' => ['E-mail mostrado no site', 'text'],
            'address' => ['Endereço', 'text'],
            'map_query' => ['Nome no Google Maps (o que aparece no alfinete do mapa; em branco = o nome do perfil da empresa)', 'text'],
            'hours' => ['Horário de atendimento', 'text'],
            'contact_email' => ['E-mail que recebe aviso das mensagens do site', 'text'],
        ],
        'Página inicial' => [
            'home_services_text' => ['Texto da seção "Serviços"', 'textarea'],
            'home_why_text' => ['Texto da seção "Diferenciais"', 'textarea'],
            'home_products_text' => ['Texto da seção "Produtos"', 'textarea'],
        ],
        'Missão, visão e valores (página Empresa)' => [
            'mission' => ['Missão', 'textarea'],
            'vision' => ['Visão', 'textarea'],
            'values' => ['Valores (um por linha)', 'textarea'],
        ],
        'Redes sociais' => [
            'instagram' => ['Instagram (link)', 'url'], 'facebook' => ['Facebook (link)', 'url'], 'youtube' => ['YouTube (link)', 'url'],
        ],
        'Estatísticas' => ['ga_id' => ['Google Analytics (código G-XXXX, opcional)', 'text']],
        'E-mail de envio (para "Esqueci minha senha" e avisos)' => [
            'smtp_host' => ['Servidor SMTP (Hostinger: smtp.hostinger.com)', 'text'],
            'smtp_port' => ['Porta (Hostinger: 465)', 'text'],
            'smtp_user' => ['E-mail que envia (ex.: site@dmscalibracao.com.br)', 'text'],
            'smtp_pass' => ['Senha desse e-mail', 'password'],
        ],
    ];
}

function settings_images(): array
{
    return ['logo' => 'Logo do site', 'favicon' => 'Ícone da aba do navegador (quadrado)', 'img_hero' => 'Foto de fundo do topo das páginas internas (opcional)'];
}

function admin_settings(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach (settings_fields() as $group) foreach ($group as $k => [$label, $type]) {
            if ($type === 'password') { $pw = trim((string)($_POST[$k] ?? '')); if ($pw !== '') set_setting($k, $pw); continue; }
            $v = $type === 'textarea' ? trim((string)($_POST[$k] ?? '')) : post_str($k);
            if ($type === 'url' && $v !== '' && !preg_match('~^https?://~i', $v)) $v = 'https://' . ltrim($v, '/');
            if ($type === 'url' && $v !== '' && !safe_url($v)) $v = '';
            set_setting($k, mb_substr($v, 0, 5000));
        }
        $bad = 0;
        foreach (array_keys(settings_images()) as $k) {
            if (!empty($_FILES[$k]['name'])) {
                $img = save_uploaded_image($_FILES[$k], 'site');
                if ($img) set_setting($k, $img); else $bad++;
            } elseif (isset($_POST['remove_' . $k])) set_setting($k, '');
        }
        if ($bad) flash('Alguma imagem não foi aceita. Envie JPG, PNG ou WEBP.', 'err');
        flash('Configurações salvas.');
        redirect(admin_url('configuracoes'));
    }
    admin_page('settings', ['groups' => settings_fields(), 'images' => settings_images()]);
}

/** Editor de texto simples (negrito, listas, links, fotos, vídeo) */
function admin_rte(string $name, ?string $html, string $label = 'Texto'): string
{
    $html = (string)$html;
    return '<div class="field"><span class="label">' . e($label) . '</span>'
        . '<div class="rte-bar" role="toolbar" aria-label="Formatação">'
        . '<button type="button" data-cmd="bold" aria-label="Negrito"><b>N</b></button>'
        . '<button type="button" data-cmd="italic" aria-label="Itálico"><i>I</i></button>'
        . '<button type="button" data-block="h2">Título</button>'
        . '<button type="button" data-cmd="insertUnorderedList">Lista</button>'
        . '<button type="button" data-act="link">Link</button>'
        . '<button type="button" data-act="image">Imagem</button>'
        . '<button type="button" data-act="video">Vídeo do YouTube</button>'
        . '<button type="button" data-cmd="removeFormat">Limpar formatação</button>'
        . '<button type="button" data-act="html">Ver HTML</button></div>'
        . '<div class="rte" contenteditable="true" id="rte" aria-label="' . e($label) . '">' . $html . '</div>'
        . '<textarea name="' . e($name) . '" id="rteSrc" class="rte-src" hidden>' . e($html) . '</textarea>'
        . '<input type="file" id="rteFile" accept="image/jpeg,image/png,image/webp" hidden></div>';
}

/* ---------------- Vídeo tutorial ---------------- */
function tutorial_file(): string
{
    return STORAGE_DIR . '/tutorial/painel.mp4';
}

/** Envia o vídeo só para quem está logado, com suporte a avançar/voltar (Range) */
function tutorial_stream(): void
{
    $f = tutorial_file();
    if (!is_file($f)) { http_response_code(404); exit; }
    session_write_close();
    $size = filesize($f); $start = 0; $end = $size - 1;
    header('Content-Type: video/mp4');
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, max-age=86400');
    if (preg_match('/bytes=(\d*)-(\d*)/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $m)) {
        if ($m[1] !== '') $start = (int)$m[1];
        if ($m[2] !== '') $end = min((int)$m[2], $size - 1);
        if ($m[1] === '' && $m[2] !== '') { $start = max(0, $size - (int)$m[2]); $end = $size - 1; }
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    $h = fopen($f, 'rb'); fseek($h, $start); $left = $end - $start + 1;
    while ($left > 0 && !feof($h)) { $chunk = fread($h, min(1048576, $left)); echo $chunk; $left -= strlen($chunk); flush(); }
    fclose($h);
    exit;
}

/** Administrador? (funcionário não exclui nada) */
function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/* ---------------- Esqueci minha senha ---------------- */
function admin_forgot(): void
{
    if (current_user()) redirect(admin_url());
    $sent = false; $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        usleep(random_int(300000, 700000));
        $email = mb_strtolower(post_str('email'));
        $recent = (int)db_val("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email LIKE 'senha:%' AND created_at >= ?", [client_ip(), date('Y-m-d H:i:s', time() - 3600)]);
        if ($recent >= 5) $error = 'Muitos pedidos seguidos. Espere uma hora e tente de novo.';
        else {
            db_insert('login_attempts', ['ip' => client_ip(), 'email' => 'senha:' . mb_substr($email, 0, 180), 'success' => 0, 'created_at' => now()]);
            $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? db_one('SELECT id, name, email FROM users WHERE email = ? AND active = 1', [$email]) : null;
            if ($u) {
                $token = bin2hex(random_bytes(32));
                db_q('DELETE FROM password_resets WHERE user_id = ? OR expires_at < ?', [(int)$u['id'], now()]);
                db_insert('password_resets', ['token_hash' => hash('sha256', $token), 'user_id' => (int)$u['id'], 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
                $link = site_url(admin_url('senha/nova')) . '?t=' . $token;
                $ok = send_mail($u['email'], 'Criar nova senha do painel',
                    "Olá, {$u['name']}!\n\nRecebemos um pedido para criar uma nova senha do painel do site " . site_name() . ".\n\n"
                    . "Para criar a nova senha, abra este link (vale por 1 hora):\n$link\n\n"
                    . "Se não foi você que pediu, ignore este e-mail: sua senha atual continua valendo.\n");
                log_line('login.log', 'pedido de nova senha ' . client_ip() . ' ' . $u['email'] . ($ok ? '' : ' (e-mail não enviado)'));
            }
            $sent = true; // mesma resposta exista ou não o e-mail
        }
    }
    $mode = 'forgot';
    require APP_DIR . '/admin/views/password.php';
}

function admin_reset(): void
{
    $token = (string)($_GET['t'] ?? $_POST['t'] ?? '');
    $row = preg_match('/^[a-f0-9]{64}$/', $token) ? db_one('SELECT * FROM password_resets WHERE token_hash = ? AND expires_at >= ?', [hash('sha256', $token), now()]) : null;
    $error = ''; $done = false; $mode = 'reset';
    if (!$row) { $error = 'Este link expirou ou já foi usado. Peça um novo.'; require APP_DIR . '/admin/views/password.php'; return; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $new = (string)($_POST['new'] ?? '');
        if ($new !== (string)($_POST['new2'] ?? '')) $error = 'As duas senhas não são iguais.';
        elseif ($m = password_ok($new)) $error = $m;
        else {
            $u = db_one('SELECT email FROM users WHERE id = ?', [(int)$row['user_id']]);
            db_update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [(int)$row['user_id']]);
            db_q('DELETE FROM password_resets WHERE user_id = ?', [(int)$row['user_id']]);
            if ($u) db_q('DELETE FROM login_attempts WHERE email = ? AND success = 0', [$u['email']]);
            log_line('login.log', 'nova senha criada ' . client_ip() . ' ' . ($u['email'] ?? ''));
            flash('Senha criada. Entre com a nova senha.');
            redirect(admin_url('entrar'));
        }
    }
    require APP_DIR . '/admin/views/password.php';
}

function admin_test_mail(): void
{
    $u = current_user();
    $ok = send_mail($u['email'], 'Teste de e-mail do painel', "Funcionou! O site " . site_name() . " consegue enviar e-mails.\n");
    flash($ok ? 'E-mail de teste enviado para ' . $u['email'] . '. Confira a caixa de entrada (e o spam).' : 'Não consegui enviar. Confira servidor, porta, e-mail e senha.', $ok ? 'ok' : 'err');
    redirect(admin_url('configuracoes'));
}
