<div class="head"><h1>Vídeo tutorial</h1></div>
<?php if ($has): ?>
<section class="card">
  <video class="tutorial" controls preload="metadata" src="<?= e(admin_url('tutorial/video')) ?>"></video>
  <p class="muted">Como usar o painel: entrar, cadastrar e editar serviços e produtos, mensagens, slides, configurações e usuários. Dá para pausar e voltar quando quiser.</p>
</section>
<?php else: ?>
<p class="muted">O vídeo ainda não foi enviado para o servidor.</p>
<?php endif ?>
