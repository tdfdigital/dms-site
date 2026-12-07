<?php $e = ($form ?? null) ?: ($edit ?? ['name' => '', 'email' => '', 'role' => 'editor', 'active' => 1]); ?>
<div class="head"><h1>Usuários</h1></div>
<div class="two wide-left">
  <section class="card">
    <div class="table-wrap"><table class="list">
      <thead><tr><th>Nome</th><th>Acesso</th><th>Duas etapas</th><th>Último acesso</th></tr></thead>
      <?php foreach ($rows as $r): ?>
      <tr><td><a href="<?= e(admin_url('usuarios/' . $r['id'])) ?>"><?= e($r['name']) ?></a><br><small class="muted"><?= e($r['email']) ?></small></td>
        <td><?= e(user_roles()[$r['role']] ?? 'Funcionário') ?><?= $r['active'] ? '' : ' <span class="tag">Bloqueado</span>' ?></td>
        <td><?= $r['has2fa'] ? '<span class="tag green">Ativa</span>' : '<span class="tag">Desligada</span>' ?></td>
        <td class="nowrap"><?= $r['last_login_at'] ? e(date('d/m/Y H:i', strtotime($r['last_login_at']))) : 'Nunca' ?></td></tr>
      <?php endforeach ?>
    </table></div>
    <p class="muted"><b>Funcionário</b> cadastra e edita serviços e produtos e lê as mensagens, mas não exclui nada. <b>Administrador</b> também exclui e cuida de slides, diferenciais, páginas, usuários e configurações.</p>
  </section>
  <section class="card">
    <h2><?= $edit ? 'Editar usuário' : 'Novo usuário' ?></h2>
    <?php if (!empty($error)): ?><p class="err"><?= e($error) ?> Os outros dados continuam preenchidos: digite só a senha de novo.</p><?php endif ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <label>Nome<input name="name" value="<?= e($e['name']) ?>" required></label>
      <label>E-mail<input name="email" type="email" value="<?= e($e['email']) ?>" required></label>
      <label>Acesso<select name="role"><?php foreach (user_roles() as $rk => $rl): ?><option value="<?= $rk ?>" <?= $e['role'] === $rk ? 'selected' : '' ?>><?= e($rl) ?></option><?php endforeach ?></select></label>
      <label>Senha <?= $edit ? '<small>Deixe em branco para manter a atual.</small>' : '<small>Pelo menos 10 caracteres, com letras e números.</small>' ?><input name="password" type="password" autocomplete="new-password" minlength="10" pattern="(?=.*[A-Za-z])(?=.*\d).{10,}" title="Pelo menos 10 caracteres, com letras e números" <?= $edit ? '' : 'required' ?> <?= !empty($error) ? 'autofocus' : '' ?>></label>
      <label class="check"><input type="checkbox" name="active" <?= $e['active'] ? 'checked' : '' ?>> Pode entrar no painel</label>
      <?php if ($edit && !empty($edit['totp_secret'])): ?><label class="check"><input type="checkbox" name="reset_2fa"> Desligar duas etapas (se a pessoa perdeu o celular)</label><?php endif ?>
      <div class="row"><button class="btn">Salvar</button><?php if ($edit): ?><a class="btn ghost" href="<?= e(admin_url('usuarios')) ?>">Cancelar</a><?php endif ?></div>
    </form>
  </section>
</div>
