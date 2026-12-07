<?php
declare(strict_types=1);

/* ---------------- Serviços e produtos ---------------- */

function item_kinds(): array
{
    return [
        'servico' => ['Serviços', 'Serviço', '/servicos/'],
        'produto' => ['Produtos', 'Produto', '/produtos/'],
    ];
}

function item_url(array $it): string
{
    return item_kinds()[$it['kind']][2] . $it['slug'] . '/';
}

function items(string $kind, bool $onlyPublished = true, int $limit = 0): array
{
    $sql = 'SELECT * FROM items WHERE kind = ?' . ($onlyPublished ? " AND status = 'published'" : '') . ' ORDER BY sort, title';
    if ($limit > 0) $sql .= ' LIMIT ' . $limit;
    return db_all($sql, [$kind]);
}

function item_by_slug(string $kind, string $slug): ?array
{
    return db_one("SELECT * FROM items WHERE kind = ? AND slug = ? AND status = 'published'", [$kind, $slug]);
}

/** Texto com um item por linha → lista */
function lines(?string $text): array
{
    return array_values(array_filter(array_map(fn($l) => trim(ltrim(trim($l), '•-* ')), preg_split('/\R/u', (string)$text) ?: []), fn($l) => $l !== ''));
}

/** "Nome: valor" por linha → [[nome, valor], ...] */
function spec_lines(?string $text): array
{
    $out = [];
    foreach (lines($text) as $l) {
        $p = strpos($l, ':');
        $out[] = $p === false ? ['', $l] : [trim(substr($l, 0, $p)), trim(substr($l, $p + 1))];
    }
    return $out;
}

function other_items(array $it, int $n = 3): array
{
    return db_all("SELECT * FROM items WHERE kind = ? AND status = 'published' AND id <> ? ORDER BY sort, title LIMIT $n", [$it['kind'], (int)$it['id']]);
}

/* ---------------- Blocos (slides e diferenciais) ---------------- */

function block_kinds(): array
{
    return [
        'slide' => ['Slides da página inicial', 'Imagens grandes do topo: título, subtítulo, texto, botão e foto.'],
        'diferencial' => ['Diferenciais', 'Itens do "Por que nos escolher" (título, texto curto e ícone).'],
    ];
}

function blocks(string $kind, bool $onlyActive = true): array
{
    return db_all('SELECT * FROM blocks WHERE kind = ?' . ($onlyActive ? ' AND active = 1' : '') . ' ORDER BY sort, id', [$kind]);
}

/* ---------------- Páginas ---------------- */

function page_by_slug(string $slug): ?array
{
    return db_one("SELECT * FROM pages WHERE slug = ? AND status = 'published'", [$slug]);
}

/* ---------------- Contato ---------------- */

function main_whatsapp(string $text = ''): string
{
    $n = (string)setting('whatsapp', '');
    if ($n === '') return '';
    return wa_link($n, $text !== '' ? $text : 'Olá! Vim pelo site da ' . site_name() . '.');
}

function item_whatsapp(array $it): string
{
    $kind = $it['kind'] === 'produto' ? 'o produto' : 'o serviço';
    return main_whatsapp('Olá! Gostaria de saber mais sobre ' . $kind . ': ' . $it['title'] . ' — ' . site_url(item_url($it)));
}

function site_name(): string
{
    return (string)setting('site_name', 'DMS Calibrações e Inspeções');
}
