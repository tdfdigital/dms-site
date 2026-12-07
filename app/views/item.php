<?php [$plural, $single, $base] = item_kinds()[$it['kind']]; $isProd = $it['kind'] === 'produto';
$specs = spec_lines($it['specs']); $l1 = lines($it['list1']); $l2 = lines($it['list2']); ?>
<?= page_hero([[$plural, $base], [$it['title'], null]], $it['title']) ?>
<article class="sec">
  <div class="wrap detail<?= $isProd ? ' detail-prod' : '' ?>">
    <div class="detail-media">
      <?php if ($it['image']): ?><img src="<?= e(img_url($it['image'])) ?>" alt="<?= e($it['title']) ?>" width="800" height="600"><?php endif ?>
      <?php if (!$isProd && $it['image2']): ?><img src="<?= e(img_url($it['image2'])) ?>" alt="" loading="lazy" width="800" height="600"><?php endif ?>
    </div>
    <div class="detail-text">
      <?php if ($isProd): ?><p class="eyebrow">Detalhes do produto</p><h2 class="detail-title"><?= e($it['title']) ?></h2><?php endif ?>
      <div class="prose"><?= $it['content'] ?></div>
      <div class="detail-actions">
        <?php if ($wa = item_whatsapp($it)): ?><a class="btn btn-orange" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> <?= $isProd ? 'Peça o seu pelo WhatsApp' : 'Solicitar orçamento' ?></a><?php endif ?>
        <a class="btn btn-line" href="/contato/?item=<?= (int)$it['id'] ?>"><?= icon('mail') ?> Enviar mensagem</a>
      </div>
      <?php if (setting('phone', '')): ?><p class="muted small">Ou ligue: <a href="tel:+55<?= e(only_digits(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p><?php endif ?>
    </div>
  </div>

  <?php if ($specs || $l1 || $l2): ?>
  <div class="wrap detail-lists">
    <?php if ($specs): ?>
    <section class="box">
      <h2>Especificação técnica</h2>
      <dl class="specs"><?php foreach ($specs as [$k, $v]): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach ?></dl>
    </section>
    <?php endif ?>
    <?php foreach ([[$it['list1_title'], $l1], [$it['list2_title'], $l2]] as [$t, $l]): if (!$l) continue; ?>
    <section class="box">
      <h2><?= e($t ?: 'Itens') ?></h2>
      <ul class="checks<?= count($l) > 8 ? ' cols2' : '' ?>"><?php foreach ($l as $x): ?><li><?= icon('check') ?> <?= e($x) ?></li><?php endforeach ?></ul>
    </section>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</article>

<?php if ($others): ?>
<section class="sec sec-gray">
  <div class="wrap">
    <header class="sec-head"><h2><?= $isProd ? 'Veja mais produtos' : 'Outros serviços' ?></h2></header>
    <div class="grid grid3"><?php foreach ($others as $o) echo item_card($o); ?></div>
    <p class="center"><a class="btn btn-blue" href="<?= e($base) ?>">Ver todos <?= icon('arrow') ?></a></p>
  </div>
</section>
<?php endif ?>
<?= cta_band() ?>
