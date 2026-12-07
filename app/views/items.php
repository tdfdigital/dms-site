<?php [$plural, $single, $base] = item_kinds()[$kind]; ?>
<?= page_hero([[$plural, null]], $plural, $pg['image'] ?? null) ?>
<section class="sec">
  <div class="wrap">
    <header class="sec-head">
      <h2><?= e($pg['heading'] ?? ($kind === 'produto' ? 'Produtos para sua empresa' : 'Serviços que oferecemos')) ?></h2>
      <?php if (!empty($pg['content'])): ?><div class="prose"><?= $pg['content'] ?></div>
      <?php else: ?><p><?= $kind === 'produto' ? 'Produtos das melhores marcas e no melhor preço, especialmente para sua empresa. Todos podem acompanhar certificado de calibração rastreável.' : 'Conheça a lista de serviços que oferecemos aos nossos clientes e os detalhes de como é realizado cada procedimento.' ?></p><?php endif ?>
    </header>
    <?php if ($rows): ?>
      <div class="grid <?= $kind === 'produto' ? 'grid4' : 'grid3' ?>"><?php foreach ($rows as $it) echo item_card($it); ?></div>
    <?php else: ?><p class="center muted">Nenhum item publicado no momento.</p><?php endif ?>
  </div>
</section>
<?= cta_band() ?>
