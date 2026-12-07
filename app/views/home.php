<?php if ($slides): ?>
<section class="hero" aria-roledescription="carrossel" aria-label="Destaques">
  <?php foreach ($slides as $i => $s): ?>
  <div class="slide<?= $i === 0 ? ' on' : '' ?>" <?= $s['image'] ? 'style="--bg:url(\'' . e(img_url($s['image'])) . '\')"' : '' ?> <?= $i ? 'aria-hidden="true"' : '' ?>>
    <div class="wrap slide-in">
      <?php if ($s['subtitle']): ?><p class="eyebrow"><?= e($s['subtitle']) ?></p><?php endif ?>
      <?= $i === 0 ? '<h1>' : '<h2 class="h1">' ?><?= e($s['title']) ?><?= $i === 0 ? '</h1>' : '</h2>' ?>
      <?php if ($s['text']): ?><p class="slide-text"><?= e($s['text']) ?></p><?php endif ?>
      <?php if ($s['url']): ?><a class="btn btn-orange" href="<?= e($s['url']) ?>"><?= e($s['icon'] ?: 'Saiba mais') ?> <?= icon('arrow') ?></a><?php endif ?>
    </div>
  </div>
  <?php endforeach ?>
  <?php if (count($slides) > 1): ?>
  <div class="dots"><?php foreach ($slides as $i => $s): ?><button type="button" aria-label="Mostrar destaque <?= $i + 1 ?>"<?= $i === 0 ? ' class="on"' : '' ?>></button><?php endforeach ?></div>
  <?php endif ?>
</section>
<?php else: ?>
<section class="hero"><div class="slide on"><div class="wrap slide-in"><h1><?= e(site_name()) ?></h1></div></div></section>
<?php endif ?>

<?php if ($services): ?>
<section class="sec">
  <div class="wrap">
    <header class="sec-head">
      <p class="eyebrow">O que nós oferecemos</p>
      <h2>Serviços</h2>
      <p><?= e(setting('home_services_text', '')) ?></p>
    </header>
    <div class="grid grid3"><?php foreach ($services as $it) echo item_card($it); ?>
      <article class="card card-more-box">
        <div class="card-body">
          <?= icon('gauge', 'ico big') ?>
          <h3 class="card-title"><a href="/produtos/">Nossos produtos</a></h3>
          <p class="card-text">Conheça nossos produtos e tecnologias para manter sua empresa sempre segura e atualizada.</p>
          <a class="card-more" href="/produtos/">Ver produtos <?= icon('arrow') ?></a>
        </div>
      </article>
    </div>
  </div>
</section>
<?php endif ?>

<?php if ($difs): ?>
<section class="sec sec-gray">
  <div class="wrap">
    <header class="sec-head">
      <p class="eyebrow">Por que nos escolher</p>
      <h2>Diferenciais</h2>
      <p><?= e(setting('home_why_text', '')) ?></p>
    </header>
    <div class="grid grid3 difs">
      <?php foreach ($difs as $d): ?>
      <div class="dif"><span class="dif-ico"><?= icon($d['icon'] ?: 'check') ?></span><div><h3><?= e($d['title']) ?></h3><?php if ($d['text']): ?><p><?= e($d['text']) ?></p><?php endif ?></div></div>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<?= cta_band() ?>

<?php if ($products): ?>
<section class="sec">
  <div class="wrap">
    <header class="sec-head">
      <p class="eyebrow">O que oferecemos</p>
      <h2>Produtos</h2>
      <p><?= e(setting('home_products_text', '')) ?></p>
    </header>
    <div class="grid grid4"><?php foreach ($products as $it) echo item_card($it); ?></div>
    <p class="center"><a class="btn btn-blue" href="/produtos/">Ver todos os produtos <?= icon('arrow') ?></a></p>
  </div>
</section>
<?php endif ?>
