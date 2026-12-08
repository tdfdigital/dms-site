<?php
$meta = $meta ?? [];
$name = site_name();
$title = $meta['title'] ?? $name;
$desc = $meta['description'] ?? setting('site_description', '');
$logo = setting('logo', '');
$cur = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$phone = (string)setting('phone', '');
$waNum = (string)setting('whatsapp', '');
$mail = (string)setting('email', '');
$social = array_filter(['instagram' => setting('instagram', ''), 'facebook' => setting('facebook', ''), 'youtube' => setting('youtube', '')]);
$navServ = items('servico');
$navProd = items('produto');
$clientArea = (string)setting('client_area_url', '');
$ga = preg_match('/^G-[A-Z0-9]+$/', (string)setting('ga_id', '')) ? setting('ga_id') : '';
$on = fn(string $p) => $cur === $p || str_starts_with($cur, $p . '/') ? ' aria-current="page"' : '';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($desc): ?><meta name="description" content="<?= e($desc) ?>"><?php endif ?>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, follow"><?php endif ?>
<?php if (!empty($meta['canonical'])): ?><link rel="canonical" href="<?= e($meta['canonical']) ?>"><?php endif ?>
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:locale" content="pt_BR">
<?php if ($desc): ?><meta property="og:description" content="<?= e($desc) ?>"><?php endif ?>
<?php if (!empty($meta['canonical'])): ?><meta property="og:url" content="<?= e($meta['canonical']) ?>"><?php endif ?>
<?php if (!empty($meta['image'])): ?><meta property="og:image" content="<?= e($meta['image']) ?>"><?php endif ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<link rel="icon" href="<?= e(setting('favicon', '') ? img_url(setting('favicon')) : asset('img/favicon.png')) ?>">
<?php if ($ga): ?><script src="<?= e(asset('js/ga.js')) ?>" data-id="<?= e($ga) ?>" id="ga" defer></script><?php endif ?>
<script type="application/ld+json"><?= json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $name, 'url' => site_url('/'),
    'telephone' => $phone ?: null, 'email' => $mail ?: null, 'image' => $logo ? site_url(img_url($logo)) : null,
    'address' => setting('address', '') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'Goiânia', 'addressRegion' => 'GO', 'addressCountry' => 'BR'] : null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<a class="skip" href="#conteudo">Pular para o conteúdo</a>
<div class="topbar">
  <div class="wrap topbar-in">
    <?php if ($phone): ?><a href="tel:+55<?= e(only_digits($phone)) ?>"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif ?>
    <?php if ($waNum): ?><a href="<?= e(main_whatsapp()) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> <?= e($waNum) ?></a><?php endif ?>
    <?php if ($mail): ?><a class="hide-sm" href="mailto:<?= e($mail) ?>"><?= icon('mail') ?> <?= e($mail) ?></a><?php endif ?>
    <?php if (setting('hours', '')): ?><span class="hide-sm"><?= icon('clock') ?> <?= e(setting('hours')) ?></span><?php endif ?>
    <span class="topbar-social"><?php foreach ($social as $k => $url): ?><a href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($k)) ?>"><?= icon($k) ?></a><?php endforeach ?></span>
  </div>
</div>
<header class="top" id="topo">
  <div class="wrap top-in">
    <a class="brand" href="/" aria-label="<?= e($name) ?> — página inicial">
      <?php if ($logo): ?><img src="<?= e(img_url($logo)) ?>" alt="<?= e($name) ?>" width="200" height="60"><?php else: ?><span><?= e($name) ?></span><?php endif ?>
    </a>
    <nav class="menu" id="menu" aria-label="Menu principal">
      <ul>
        <li><a href="/"<?= $cur === '/' ? ' aria-current="page"' : '' ?>>Home</a></li>
        <li><a href="/empresa/"<?= $on('/empresa') ?>>Empresa</a></li>
        <li class="has-sub"><a href="/servicos/"<?= $on('/servicos') ?>>Serviços</a><button class="sub-btn" type="button" aria-expanded="false" aria-label="Ver serviços"><?= icon('down') ?></button>
          <ul class="sub"><?php foreach ($navServ as $it): ?><li><a href="<?= e(item_url($it)) ?>"><?= e($it['title']) ?></a></li><?php endforeach ?></ul></li>
        <li class="has-sub"><a href="/produtos/"<?= $on('/produtos') ?>>Produtos</a><button class="sub-btn" type="button" aria-expanded="false" aria-label="Ver produtos"><?= icon('down') ?></button>
          <ul class="sub sub-cols"><?php foreach ($navProd as $it): ?><li><a href="<?= e(item_url($it)) ?>"><?= e($it['title']) ?></a></li><?php endforeach ?></ul></li>
        <li><a href="/contato/"<?= $on('/contato') ?>>Contato</a></li>
        <?php if ($clientArea): ?><li><a class="client" href="<?= e($clientArea) ?>" target="_blank" rel="noopener"><?= icon('user') ?> Área do Cliente</a></li><?php endif ?>
      </ul>
    </nav>
    <?php if ($waNum): ?><a class="btn btn-orange top-wa" href="<?= e(main_whatsapp()) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Abrir menu"><?= icon('menu') ?></button>
  </div>
</header>

<main id="conteudo">
<?= $content ?>
</main>

<footer class="foot">
  <div class="wrap foot-in">
    <div>
      <h2>Informações</h2>
      <?php if ($logo): ?><img class="foot-logo" src="<?= e(img_url($logo)) ?>" alt="<?= e($name) ?>" loading="lazy"><?php endif ?>
      <ul class="foot-contact">
        <?php if ($phone): ?><li><?= icon('phone') ?> <a href="tel:+55<?= e(only_digits($phone)) ?>"><?= e($phone) ?></a></li><?php endif ?>
        <?php if ($waNum): ?><li><?= icon('whatsapp') ?> <a href="<?= e(main_whatsapp()) ?>" target="_blank" rel="noopener"><?= e($waNum) ?></a></li><?php endif ?>
        <?php if ($mail): ?><li><?= icon('mail') ?> <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li><?php endif ?>
        <?php if (setting('address', '')): ?><li><?= icon('pin') ?> <?= e(setting('address')) ?></li><?php endif ?>
        <?php if (setting('hours', '')): ?><li><?= icon('clock') ?> <?= e(setting('hours')) ?></li><?php endif ?>
      </ul>
    </div>
    <div>
      <h2>Serviços e Produtos</h2>
      <ul class="foot-links">
        <?php foreach ($navServ as $it): ?><li><a href="<?= e(item_url($it)) ?>"><?= e($it['title']) ?></a></li><?php endforeach ?>
        <li><a href="/produtos/">Produtos</a></li>
        <li><a href="/empresa/">Empresa</a></li>
        <li><a href="/contato/">Contato</a></li>
      </ul>
    </div>
    <div>
      <h2>Localização</h2>
      <?php if (setting('address', '')): ?>
        <div class="map"><iframe src="https://www.google.com/maps?output=embed&amp;q=<?= e(rawurlencode(map_query())) ?>" title="Mapa: localização da DMS" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
        <a class="foot-route" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode(map_query())) ?>" target="_blank" rel="noopener"><?= icon('route') ?> Abrir no Google Maps</a>
      <?php endif ?>
      <div class="social"><?php foreach ($social as $k => $url): ?><a href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($k)) ?>"><?= icon($k) ?></a><?php endforeach ?></div>
    </div>
  </div>
  <p class="copy">© <?= date('Y') ?> <?= e($name) ?>. Todos os direitos reservados.<?php if (setting('cnpj', '')): ?> · CNPJ: <?= e(setting('cnpj')) ?><?php endif ?> · <a href="/politica-de-privacidade/">Política de privacidade</a></p>
</footer>

<?php if ($waNum): ?>
<a class="wa-float" href="<?= e(main_whatsapp()) ?>" target="_blank" rel="noopener" aria-label="Conversar no WhatsApp"><?= icon('whatsapp') ?><span>Fale conosco no WhatsApp</span></a>
<?php endif ?>
<div class="cookie" id="cookieBar" role="region" aria-label="Aviso de cookies" hidden>
  <div class="wrap cookie-in">
    <div class="cookie-text">
      <p class="cookie-t">Este site utiliza cookies</p>
      <p>Usamos cookies para o site funcionar e, se você permitir, para medir as visitas. Saiba mais na nossa <a href="/politica-de-privacidade/">Política de Privacidade</a>.</p>
    </div>
    <div class="cookie-btns">
      <button type="button" class="btn btn-blue" data-cookie="all">Aceitar todos</button>
      <button type="button" class="cookie-min" data-cookie="min">Somente necessários</button>
    </div>
  </div>
</div>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
