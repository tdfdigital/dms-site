<?php
declare(strict_types=1);

function home(): void
{
    page('home', [
        'meta' => ['title' => site_name() . ' | Calibração, Qualificação Térmica e Inspeção NR-13 em Goiânia', 'canonical' => site_url('/'),
                   'image' => setting('logo', '') ? site_url(img_url(setting('logo'))) : null],
        'slides' => blocks('slide'),
        'services' => items('servico'),
        'products' => items('produto', true, 8),
        'difs' => blocks('diferencial'),
    ]);
}

function item_list(string $kind): void
{
    [$plural] = item_kinds()[$kind];
    $pg = page_by_slug($kind === 'produto' ? 'produtos' : 'servicos');
    page('items', ['meta' => ['title' => $plural . ' | ' . site_name(), 'canonical' => site_url(item_kinds()[$kind][2]),
                              'description' => $kind === 'produto' ? 'Instrumentos de medição com certificado de calibração rastreável: termômetros, dataloggers, réguas, prumos, trenas e mais.' : null],
        'kind' => $kind, 'rows' => items($kind), 'pg' => $pg]);
}

function item_page(string $kind, string $slug): void
{
    $it = item_by_slug($kind, $slug);
    if (!$it) not_found();
    if (!is_bot()) db_q('UPDATE items SET views = views + 1 WHERE id = ?', [(int)$it['id']]);
    page('item', ['meta' => ['title' => $it['title'] . ' | ' . site_name(), 'canonical' => site_url(item_url($it)), 'type' => $kind === 'produto' ? 'product' : 'article',
                             'description' => texto_curto($it['summary'] ?: $it['content'], 160), 'image' => $it['image'] ? site_url(img_url($it['image'])) : null],
        'it' => $it, 'others' => other_items($it, 3)]);
}

function about_page(): void
{
    $pg = page_by_slug('empresa') ?? ['title' => 'Empresa', 'heading' => 'Quem somos', 'content' => '', 'image' => null];
    page('about', ['meta' => ['title' => 'Empresa | ' . site_name(), 'canonical' => site_url('empresa/')], 'pg' => $pg]);
}

function text_page(string $slug): void
{
    $pg = page_by_slug($slug);
    if (!$pg) not_found();
    page('page', ['meta' => ['title' => $pg['title'] . ' | ' . site_name(), 'canonical' => site_url($pg['slug'] . '/')], 'pg' => $pg]);
}

/* ---------------- Contato ---------------- */

/** Carimbo assinado: impede robôs que enviam o formulário em menos de 3 segundos ou reaproveitam formulário velho */
function form_stamp(): string
{
    $t = (string)time();
    return $t . '.' . substr(hash_hmac('sha256', $t, (string)cfg('app_key', 'x')), 0, 20);
}

function form_stamp_ok(string $s): bool
{
    [$t, $sig] = array_pad(explode('.', $s, 2), 2, '');
    if (!ctype_digit($t) || !hash_equals(substr(hash_hmac('sha256', $t, (string)cfg('app_key', 'x')), 0, 20), $sig)) return false;
    $age = time() - (int)$t;
    return $age >= 3 && $age <= 7200;
}

function contact_page(): void
{
    $pg = page_by_slug('contato') ?? ['title' => 'Contato', 'heading' => '', 'content' => ''];
    $sent = false; $errors = []; $old = [];
    $itemId = (int)($_GET['item'] ?? $_POST['item'] ?? 0);
    $item = $itemId ? db_one("SELECT id, kind, title, slug FROM items WHERE id = ? AND status = 'published'", [$itemId]) : null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = array_map(fn($v) => is_string($v) ? trim($v) : '', $_POST);
        $isBot = ($old['site'] ?? '') !== '' || !form_stamp_ok($old['_t'] ?? '');
        $recent = (int)db_val('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at >= ?', [client_ip(), date('Y-m-d H:i:s', time() - 3600)]);
        $name = mb_substr($old['nome'] ?? '', 0, 150);
        $company = mb_substr($old['empresa'] ?? '', 0, 150);
        $email = mb_substr(mb_strtolower($old['email'] ?? ''), 0, 190);
        $phone = mb_substr($old['telefone'] ?? '', 0, 60);
        $body = mb_substr($old['mensagem'] ?? '', 0, 3000);
        if ($name === '') $errors[] = 'Escreva seu nome.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) && strlen(only_digits($phone)) < 10) $errors[] = 'Informe um e-mail válido ou um telefone com DDD.';
        if ($body === '') $errors[] = 'Escreva sua mensagem.';
        if (preg_match_all('~https?://~i', $body) > 2) $errors[] = 'A mensagem tem links demais.';
        if ($recent >= 5) $errors[] = 'Você já enviou várias mensagens. Tente de novo mais tarde ou fale pelo WhatsApp.';
        if (!$errors && !$isBot) {
            $subject = mb_substr($old['assunto'] ?? '', 0, 200);
            db_insert('messages', ['name' => $name, 'company' => $company ?: null, 'email' => $email ?: null, 'phone' => $phone ?: null,
                'subject' => $subject ?: null, 'body' => $body, 'item_id' => $item['id'] ?? null, 'ip' => client_ip(), 'created_at' => now()]);
            notify_message($name, $company, $email, $phone, $subject, $body, $item);
        }
        if (!$errors) { $sent = true; $old = []; }
    }
    page('contact', ['meta' => ['title' => 'Contato | ' . site_name(), 'canonical' => site_url('contato/')], 'pg' => $pg,
        'sent' => $sent, 'errors' => $errors, 'old' => $old, 'item' => $item]);
}

/** Avisa por e-mail. A mensagem sempre fica guardada no painel. */
function notify_message(string $name, string $company, string $email, string $phone, string $subject, string $body, ?array $item): void
{
    $to = (string)setting('contact_email', '');
    if ($to === '') return;
    $txt = "Nome: $name\nEmpresa: $company\nE-mail: $email\nTelefone: $phone\nAssunto: $subject\n"
         . ($item ? item_kinds()[$item['kind']][1] . ': ' . $item['title'] . ' — ' . site_url(item_url($item)) . "\n" : '')
         . "\n$body\n";
    send_mail($to, 'Mensagem do site: ' . $name, $txt, filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null);
}

/* ---------------- SEO ---------------- */
function robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /" . trim((string)cfg('admin_path'), '/') . "/\nSitemap: " . site_url('sitemap.xml') . "\n";
    exit;
}

function sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $urls = [[site_url('/'), null], [site_url('servicos/'), null], [site_url('produtos/'), null]];
    foreach (db_all("SELECT slug, updated_at FROM pages WHERE status = 'published'") as $r) $urls[] = [site_url($r['slug'] . '/'), $r['updated_at']];
    foreach (db_all("SELECT kind, slug, updated_at FROM items WHERE status = 'published' ORDER BY kind, sort") as $r) $urls[] = [site_url(item_url($r)), $r['updated_at']];
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
    foreach ($urls as [$u, $d]) {
        echo '<url><loc>', e($u), '</loc>', $d ? '<lastmod>' . date('Y-m-d', strtotime($d)) . '</lastmod>' : '', "</url>\n";
    }
    echo '</urlset>';
    exit;
}
