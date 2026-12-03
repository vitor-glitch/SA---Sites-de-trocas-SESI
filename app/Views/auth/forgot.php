<section class="card auth-card">
  <h1>Recuperar senha</h1>
  <?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif;?>
  <p class="muted">Use o <strong>código de recuperação</strong> que você anotou ao criar a conta. Se perdeu o código, peça um código temporário na secretaria (administrador do TrocaAÍ).</p>
  <form method="post" action="?route=forgot">
    <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
    <label class="field">E-mail institucional<input type="email" name="email" value="<?=e($email ?? '')?>" required autocomplete="username"></label>
    <label class="field">Código de recuperação<input name="code" required placeholder="XXXX-XXXX-XXXX" autocomplete="off" autocapitalize="characters"></label>
    <label class="field">Nova senha<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <label class="field">Confirmar nova senha<input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
    <button class="btn" type="submit">Trocar senha</button>
  </form>
  <p><a href="?route=login">Voltar para o login</a></p>
</section>
