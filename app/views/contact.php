<?= page_hero([['Contato', null]], 'Contato') ?>
<section class="sec">
<div class="wrap contact">
  <div>
    <h2>Informações</h2>
    <ul class="info">
      <?php if (setting('phone', '')): ?><li><?= icon('phone') ?> <a href="tel:+55<?= e(only_digits(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li><?php endif ?>
      <?php if (setting('whatsapp', '')): ?><li><?= icon('whatsapp') ?> <a href="<?= e(main_whatsapp()) ?>" target="_blank" rel="noopener"><?= e(setting('whatsapp')) ?> (WhatsApp)</a></li><?php endif ?>
      <?php if (setting('email', '')): ?><li><?= icon('mail') ?> <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><?php endif ?>
      <?php if (setting('address', '')): ?><li><?= icon('pin') ?> <?= e(setting('address')) ?></li><?php endif ?>
      <?php if (setting('hours', '')): ?><li><?= icon('clock') ?> <?= e(setting('hours')) ?></li><?php endif ?>
    </ul>
    <?php if (setting('address', '')): ?>
    <div class="map map-lg"><iframe src="https://www.google.com/maps?output=embed&amp;q=<?= e(rawurlencode(map_query())) ?>" title="Mapa: localização da DMS" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
    <?php endif ?>
  </div>
  <div class="form-card">
    <h2><?= e($pg['heading'] ?: 'Nos mande uma mensagem') ?></h2>
    <?php if (trim(strip_tags((string)($pg['content'] ?? ''))) !== ''): ?><div class="prose"><?= $pg['content'] ?></div><?php endif ?>
    <?php if ($sent): ?>
      <p class="ok">Mensagem enviada! Nossa equipe vai responder em breve. Se preferir, fale agora pelo WhatsApp.</p>
    <?php else: ?>
      <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach ?>
      <?php if ($item): ?><p class="note">Sobre: <a href="<?= e(item_url($item)) ?>"><?= e($item['title']) ?></a></p><?php endif ?>
      <form method="post" action="/contato/" class="form">
        <input type="hidden" name="_t" value="<?= e(form_stamp()) ?>">
        <?php if ($item): ?><input type="hidden" name="item" value="<?= (int)$item['id'] ?>"><?php endif ?>
        <div class="hp" aria-hidden="true"><label>Não preencha<input name="site" tabindex="-1" autocomplete="off"></label></div>
        <div class="row2">
          <label>Nome*<input name="nome" required maxlength="150" autocomplete="name" value="<?= e($old['nome'] ?? '') ?>"></label>
          <label>Empresa<input name="empresa" maxlength="150" autocomplete="organization" value="<?= e($old['empresa'] ?? '') ?>"></label>
        </div>
        <div class="row2">
          <label>E-mail<input type="email" name="email" maxlength="190" autocomplete="email" value="<?= e($old['email'] ?? '') ?>"></label>
          <label>Telefone / WhatsApp<input type="tel" name="telefone" maxlength="60" autocomplete="tel" value="<?= e($old['telefone'] ?? '') ?>"></label>
        </div>
        <label>Assunto<input name="assunto" maxlength="200" value="<?= e($old['assunto'] ?? ($item ? 'Orçamento: ' . $item['title'] : '')) ?>"></label>
        <label>Mensagem*<textarea name="mensagem" rows="6" required maxlength="3000"><?= e($old['mensagem'] ?? '') ?></textarea></label>
        <p class="muted small">Seus dados são usados só para responder a sua mensagem. <a href="/politica-de-privacidade/">Política de privacidade</a>.</p>
        <button class="btn btn-blue">Enviar mensagem</button>
      </form>
    <?php endif ?>
  </div>
</div>
</section>
