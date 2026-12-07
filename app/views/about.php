<?= page_hero([['Empresa', null]], $pg['title']) ?>
<section class="sec">
  <div class="wrap about">
    <div class="prose"><?= $pg['content'] ?></div>
    <?php $img = $pg['image'] ?? null; if ($img): ?><img class="about-img" src="<?= e(img_url($img)) ?>" alt="" width="700" height="500"><?php endif ?>
  </div>
</section>
<?php $vals = lines(setting('values', '')); if (setting('mission', '') || setting('vision', '') || $vals): ?>
<section class="sec sec-gray">
  <div class="wrap">
    <header class="sec-head"><p class="eyebrow">Nossos</p><h2>Valores</h2><p>Nossa missão, visão e valores para melhor atender nossos clientes.</p></header>
    <div class="grid grid3 mvv">
      <?php if (setting('mission', '')): ?><div class="box"><span class="dif-ico"><?= icon('gauge') ?></span><h3>Missão</h3><p><?= e(setting('mission')) ?></p></div><?php endif ?>
      <?php if (setting('vision', '')): ?><div class="box"><span class="dif-ico"><?= icon('idea') ?></span><h3>Visão</h3><p><?= e(setting('vision')) ?></p></div><?php endif ?>
      <?php if ($vals): ?><div class="box"><span class="dif-ico"><?= icon('shield') ?></span><h3>Valores</h3><ul class="checks"><?php foreach ($vals as $v): ?><li><?= icon('check') ?> <?= e($v) ?></li><?php endforeach ?></ul></div><?php endif ?>
    </div>
  </div>
</section>
<?php endif ?>
<?= cta_band() ?>
