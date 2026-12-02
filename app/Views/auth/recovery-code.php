<section class="card auth-card">
  <h1>Seu código de recuperação</h1>
  <?php if(!empty($_SESSION['flash'])):?><div class="alert"><?=e($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif;?>
  <p>Anote este código em um lugar seguro. Ele é a <strong>única forma de trocar sua senha sozinho</strong> se você esquecê-la.</p>
  <div class="code-box" id="recovery-code"><?=e($code)?></div>
  <p class="muted">Ele aparece só agora. Depois de usado, um novo código é gerado. Se perder, peça um código temporário na secretaria.</p>
  <p><button class="btn secondary" type="button" data-copy="#recovery-code">Copiar código</button></p>
  <a class="btn" href="<?=e($next)?>">Já anotei, continuar</a>
</section>
