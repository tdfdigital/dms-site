<?php
declare(strict_types=1);

/** Ícones SVG (sem bibliotecas externas) */
function icon(string $name, string $cls = 'ico'): string
{
    $p = [
        'whatsapp' => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.2-.2-.5-.3Z" fill="currentColor"/>',
        'pin' => '<path d="M12 2a7 7 0 0 0-7 7c0 5.3 7 13 7 13s7-7.7 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z" fill="currentColor"/>',
        'phone' => '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.2 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.2.2 2.4.6 3.6a1 1 0 0 1-.3 1Z" fill="currentColor"/>',
        'mail' => '<path d="M3 5h18v14H3V5Zm2 2v.5l7 4.5 7-4.5V7H5Zm14 2.8-7 4.5-7-4.5V17h14V9.8Z" fill="currentColor"/>',
        'instagram' => '<path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Zm0 8.2a3.2 3.2 0 1 1 0-6.4 3.2 3.2 0 0 1 0 6.4ZM17.3 5.5a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4ZM12 3.8c2.7 0 3 0 4 .1 2.7.1 4 1.4 4.1 4.1v8c-.1 2.7-1.4 4-4.1 4.1h-8C5.3 20 4 18.7 3.9 16V8c.1-2.7 1.4-4 4.1-4.1h4ZM12 2C9.3 2 9 2 7.9 2 4.3 2.2 2.2 4.3 2 7.9V16c.2 3.6 2.3 5.7 5.9 5.9h8.2c3.6-.2 5.7-2.3 5.9-5.9V7.9C21.8 4.3 19.7 2.2 16.1 2H12Z" fill="currentColor"/>',
        'facebook' => '<path d="M13.5 22v-8h2.7l.4-3.2h-3.1v-2c0-.9.3-1.5 1.6-1.5h1.6V4.4a22 22 0 0 0-2.4-.1c-2.4 0-4 1.4-4 4.1v2.4H7.6V14h2.7v8h3.2Z" fill="currentColor"/>',
        'youtube' => '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8c1.6.4 7.8.4 7.8.4s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15V9l5.2 3L10 15Z" fill="currentColor"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
        'close' => '<path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>',
        'gear' => '<path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Zm8.4 4.6-.1-1.1 2-1.6-2-3.4-2.4.9a7.9 7.9 0 0 0-1.9-1.1L15.6 4h-3.9l-.4 2.5a7.9 7.9 0 0 0-1.9 1.1l-2.4-.9-2 3.4 2 1.6a7.6 7.6 0 0 0 0 2.2l-2 1.6 2 3.4 2.4-.9c.6.5 1.2.8 1.9 1.1l.4 2.5h3.9l.4-2.5c.7-.3 1.3-.6 1.9-1.1l2.4.9 2-3.4-2-1.6.1-1.1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
        'money' => '<path d="M3 7h18v10H3V7Zm9 2.2a2.8 2.8 0 1 0 0 5.6 2.8 2.8 0 0 0 0-5.6ZM6 10v4M18 10v4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Zm-3 9 2.2 2.2L15.5 10" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
        'idea' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2h5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2V5Zm0 15a2 2 0 0 0 2 2h13v-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
        'check' => '<path d="M5 12.5 10 17l9-10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>',
        'clock' => '<path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4v5l3.5 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
        'user' => '<path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9a8 8 0 0 1 16 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
        'gauge' => '<path d="M4 17a8 8 0 1 1 16 0M12 17l4-6M4 17h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
        'down' => '<path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
    ][$name] ?? '';
    return '<svg class="' . e($cls) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function icon_choices(): array
{
    return ['money' => 'Dinheiro', 'shield' => 'Escudo', 'gear' => 'Engrenagem', 'bolt' => 'Raio', 'idea' => 'Lâmpada', 'book' => 'Livro', 'check' => 'Visto', 'clock' => 'Relógio', 'user' => 'Pessoa', 'gauge' => 'Medidor'];
}

function item_card(array $it): string
{
    $url = item_url($it);
    $more = $it['kind'] === 'produto' ? 'Ver produto' : 'Mais detalhes';
    ob_start(); ?>
<article class="card card-<?= e($it['kind']) ?>">
  <a class="card-img" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(img_url($it['image'], 'sm')) ?>" alt="" loading="lazy" width="480" height="360">
  </a>
  <div class="card-body">
    <h3 class="card-title"><a href="<?= e($url) ?>"><?= e($it['title']) ?></a></h3>
    <?php if ($it['kind'] === 'servico' && !empty($it['summary'])): ?><p class="card-text"><?= e(texto_curto($it['summary'], 150)) ?></p><?php endif ?>
    <a class="card-more" href="<?= e($url) ?>"><?= e($more) ?> <?= icon('arrow') ?></a>
  </div>
</article>
<?php return (string)ob_get_clean();
}

/** Cabeçalho das páginas internas. $crumbs = [[texto, link ou null], ...] */
function page_hero(array $crumbs, string $title, ?string $image = null): string
{
    $bg = $image ? img_url($image) : (setting('img_hero', '') ? img_url(setting('img_hero')) : '');
    ob_start(); ?>
<section class="page-hero"<?= $bg ? ' style="--bg:url(\'' . e($bg) . '\')"' : '' ?>>
  <div class="wrap">
    <h1><?= e($title) ?></h1>
    <nav class="crumbs" aria-label="Você está em"><a href="/">Início</a>
      <?php foreach ($crumbs as [$t, $u]): ?><span aria-hidden="true">›</span> <?= $u ? '<a href="' . e($u) . '">' . e($t) . '</a>' : '<span>' . e($t) . '</span>' ?><?php endforeach ?>
    </nav>
  </div>
</section>
<?php return (string)ob_get_clean();
}

/** Faixa "Fale conosco" (telefone, e-mail e botão) */
function cta_band(): string
{
    $phone = (string)setting('phone', ''); $mail = (string)setting('email', '');
    ob_start(); ?>
<section class="cta">
  <div class="wrap cta-in">
    <div>
      <p class="eyebrow">Fale conosco</p>
      <h2>Entre em contato</h2>
      <p>Fale com um de nossos profissionais e agende uma visita à sua empresa!</p>
    </div>
    <div class="cta-links">
      <?php if ($phone): ?><a href="tel:+55<?= e(only_digits($phone)) ?>"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif ?>
      <?php if ($mail): ?><a href="mailto:<?= e($mail) ?>"><?= icon('mail') ?> <?= e($mail) ?></a><?php endif ?>
      <?php if ($wa = main_whatsapp()): ?><a class="btn btn-orange" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chamar no WhatsApp</a><?php endif ?>
    </div>
  </div>
</section>
<?php return (string)ob_get_clean();
}
