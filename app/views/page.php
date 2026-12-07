<?= page_hero([[$pg['title'], null]], $pg['title'], $pg['image'] ?? null) ?>
<section class="sec"><div class="wrap prose page-text">
<?php if (!empty($pg['heading']) && $pg['heading'] !== $pg['title']): ?><h2><?= e($pg['heading']) ?></h2><?php endif ?>
<?= $pg['content'] ?></div></section>
