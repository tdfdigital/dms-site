<div class="head"><h1>Mensagens do site</h1></div>
<div class="two wide-left">
  <section class="card">
    <div class="table-wrap"><table class="list">
      <thead><tr><th>De</th><th>Assunto</th><th>Quando</th></tr></thead>
      <?php foreach ($rows as $r): ?>
      <tr><td><a href="<?= e(admin_url('mensagens/' . $r['id'])) ?>"><?= $r['is_read'] ? '' : '<span class="tag gold">Nova</span> ' ?><?= e($r['name']) ?></a><br><small><?= e($r['company'] ?? '') ?></small></td>
        <td><?= e(texto_curto((string)$r['subject'], 60)) ?></td><td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td></tr>
      <?php endforeach ?>
      <?php if (!$rows): ?><tr><td colspan="3" class="muted">Nenhuma mensagem ainda. Elas chegam pelo formulário da página Contato.</td></tr><?php endif ?>
    </table></div>
  </section>
  <section class="card">
    <?php if ($msg): ?>
      <h2><?= e($msg['name']) ?></h2>
      <p><small>Recebida em <?= e(date('d/m/Y \à\s H:i', strtotime($msg['created_at']))) ?> </small></p>
      <?php if ($msg['email']): ?><p><b>E-mail:</b> <a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></p><?php endif ?>
      <?php if ($msg['phone']): ?><p><b>Telefone:</b> <?= e($msg['phone']) ?> <?php if (strlen(only_digits($msg['phone'])) >= 10): ?>· <a href="<?= e(wa_link($msg['phone'], 'Olá, ' . $msg['name'] . '! Aqui é da ' . site_name() . ', recebemos sua mensagem pelo site.')) ?>" target="_blank" rel="noopener">Responder no WhatsApp</a><?php endif ?></p><?php endif ?>
      <?php if ($msg['company']): ?><p><b>Empresa:</b> <?= e($msg['company']) ?></p><?php endif ?>
      <?php if ($msg['item_title']): ?><p><b><?= e(item_kinds()[$msg['item_kind']][1]) ?>:</b> <a href="<?= e(item_url(['kind' => $msg['item_kind'], 'slug' => $msg['item_slug']])) ?>" target="_blank" rel="noopener"><?= e($msg['item_title']) ?></a></p><?php endif ?>
      <?php if ($msg['subject']): ?><p><b>Assunto:</b> <?= e($msg['subject']) ?></p><?php endif ?>
      <p class="msg-body"><?= nl2br(e($msg['body'])) ?></p>
      <div class="row">
        <form method="post" action="<?= e(admin_url('mensagens/' . $msg['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="unread" value="1"><button class="btn ghost">Marcar como não lida</button></form>
        <?php if (is_admin()): ?><form method="post" action="<?= e(admin_url('mensagens/' . $msg['id'])) ?>" data-confirm="Excluir esta mensagem?"><?= csrf_field() ?><input type="hidden" name="delete" value="1"><button class="btn danger">Excluir</button></form><?php endif ?>
      </div>
    <?php else: ?>
      <p class="muted">Clique numa mensagem para ler.</p>
    <?php endif ?>
  </section>
</div>
