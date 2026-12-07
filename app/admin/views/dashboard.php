<div class="head"><h1>Olá, <?= e(explode(' ', $user['name'])[0]) ?></h1>
  <span class="row"><a class="btn" href="<?= e(admin_url('servicos/novo')) ?>">Novo serviço</a><a class="btn" href="<?= e(admin_url('produtos/novo')) ?>">Novo produto</a></span></div>
<?php if (empty($user['totp_secret'])): ?>
  <p class="warn">Sua conta ainda não usa verificação em duas etapas. <a href="<?= e(admin_url('conta')) ?>">Ative agora</a>: leva 1 minuto e protege o painel mesmo se alguém descobrir sua senha.</p>
<?php endif ?>
<div class="stats"><?php foreach ($stats as $label => $n): ?><div><strong><?= number_format($n, 0, ',', '.') ?></strong><span><?= e($label) ?></span></div><?php endforeach ?></div>
<div class="two">
  <section class="card"><h2>Mais vistos no site</h2>
    <table><?php foreach ($top as $r): ?><tr><td><a href="<?= e(admin_url(admin_kind_seg($r['kind']) . '/' . $r['id'])) ?>"><?= e($r['title']) ?></a><br><small><?= e(item_kinds()[$r['kind']][1]) ?></small></td><td class="num"><?= number_format((int)$r['views'], 0, ',', '.') ?> visitas</td></tr><?php endforeach ?>
    <?php if (!$top): ?><tr><td class="muted">Nada cadastrado ainda.</td></tr><?php endif ?></table>
  </section>
  <section class="card"><h2>Últimas mensagens do site</h2>
    <table><?php foreach ($msgs as $r): ?><tr><td><a href="<?= e(admin_url('mensagens/' . $r['id'])) ?>"><?= $r['is_read'] ? '' : '<span class="tag gold">Nova</span> ' ?><?= e($r['name']) ?></a><br><small><?= e($r['company'] ?? '') ?></small></td><td class="nowrap"><?= e(date('d/m H:i', strtotime($r['created_at']))) ?></td></tr><?php endforeach ?>
    <?php if (!$msgs): ?><tr><td class="muted">Nenhuma mensagem ainda.</td></tr><?php endif ?></table>
  </section>
</div>
