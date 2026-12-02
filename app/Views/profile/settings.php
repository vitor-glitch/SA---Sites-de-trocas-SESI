<h1>Configurações</h1>
<?php if(!empty($_SESSION['flash'])):?><div class="alert"><?=e($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif;?>
<?php if(!empty($_SESSION['flash_error'])):?><div class="alert error"><?=e($_SESSION['flash_error'])?></div><?php unset($_SESSION['flash_error']); endif;?>
<div class="grid">
<section class="card"><h2>Perfil</h2><form method="post" action="?route=profile/update"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><label class="field">Descrição<textarea name="description"><?=e($profile['description'])?></textarea></label><label class="field">Curso<input name="course" value="<?=e($profile['course'])?>"></label><label class="field">Turma<input name="class_name" value="<?=e($profile['class_name'])?>"></label><fieldset><legend>Interesses</legend><?php foreach($interests as $interest):?><label style="display:inline-block;margin:6px"><input type="checkbox" name="interests[]" value="<?=$interest['id']?>" <?=in_array((int)$interest['id'],$selectedIds,true)?'checked':''?>> <?=e($interest['name'])?></label><?php endforeach;?></fieldset><button class="btn">Salvar perfil</button></form></section>
<section class="card"><h2>Trocar senha</h2>
  <form method="post" action="?route=settings/password">
    <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
    <label class="field">Senha atual<input type="password" name="current_password" required autocomplete="current-password"></label>
    <label class="field">Nova senha<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <label class="field">Confirmar nova senha<input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
    <button class="btn">Trocar senha</button>
  </form>
</section>
<section class="card"><h2>Código de recuperação</h2>
  <p class="muted">Perdeu o código que usa para recuperar a senha? Gere um novo. O anterior deixa de valer.</p>
  <form method="post" action="?route=settings/recovery">
    <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
    <label class="field">Senha atual<input type="password" name="current_password" required autocomplete="current-password"></label>
    <button class="btn secondary">Gerar novo código</button>
  </form>
</section>
<section class="card"><h2>Preferências</h2><form method="post" action="?route=settings/theme"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><label class="field">Tema<select name="theme"><option value="light">Claro</option><option value="dark">Escuro</option></select></label><button class="btn">Aplicar tema</button></form></section>
<section class="card"><h2>Usuários bloqueados</h2><?php foreach($blocked as $b):?><p><?=e($b['public_name'])?></p><?php endforeach;?></section>
</div>
