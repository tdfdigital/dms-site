<div class="head"><h1>Minha conta</h1></div>
<div class="two">
  <section class="card">
    <h2>Verificação em duas etapas</h2>
    <?php if (!empty($u['totp_secret'])): ?>
      <p><span class="tag green">Ativa</span> Ao entrar, o painel pede o código do aplicativo autenticador.</p>
      <form method="post" data-confirm="Desligar a verificação em duas etapas deixa o painel menos protegido. Continuar?">
        <?= csrf_field() ?><input type="hidden" name="action" value="disable2fa">
        <label>Sua senha atual<input type="password" name="current" required autocomplete="current-password"></label>
        <button class="btn danger">Desligar</button>
      </form>
    <?php else: ?>
      <ol class="steps">
        <li>Instale no celular o <b>Google Authenticator</b> ou o <b>Microsoft Authenticator</b>.</li>
        <li>No celular, toque no botão abaixo. Se não abrir, adicione uma conta manualmente com esta chave:<br><code class="secret"><?= e(trim(chunk_split($setup, 4, ' '))) ?></code></li>
        <li>Digite o código de 6 números que aparecer no aplicativo.</li>
      </ol>
      <p><a class="btn ghost" href="<?= e(totp_uri($setup, $u['email'])) ?>">Abrir no aplicativo autenticador</a></p>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="enable2fa">
        <label>Código do aplicativo<input name="code" inputmode="numeric" autocomplete="one-time-code" required></label>
        <label>Sua senha atual<input type="password" name="current" required autocomplete="current-password"></label>
        <button class="btn">Ativar duas etapas</button>
      </form>
    <?php endif ?>
  </section>
  <section class="card">
    <h2>Trocar senha</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Senha atual<input type="password" name="current" required autocomplete="current-password"></label>
      <label>Nova senha <small>Pelo menos 10 caracteres, com letras e números.</small><input type="password" name="new" required minlength="10" autocomplete="new-password"></label>
      <button class="btn">Trocar senha</button>
    </form>
  </section>
</div>
