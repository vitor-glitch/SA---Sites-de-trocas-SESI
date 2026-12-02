<?php $old = $old ?? []; $o = fn($k) => e((string)($old[$k] ?? '')); ?>
<section class="card auth-card" style="max-width:680px"><h1>Criar anúncio</h1>
<?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif?>
<form method="post" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
  <label class="field">Título<input name="title" minlength="3" maxlength="160" required value="<?=$o('title')?>"></label>
  <label class="field">Descrição <small class="muted">(mínimo 10 caracteres)</small><textarea name="description" rows="5" minlength="10" required><?=$o('description')?></textarea></label>
  <label class="field">Categoria<select name="category_id" required><?php foreach($categories as $cat):?><option value="<?=$cat['id']?>" <?=(int)($old['category_id'] ?? 0)===(int)$cat['id']?'selected':''?>><?=e($cat['name'])?></option><?php endforeach?></select></label>
  <label class="field">Estado de conservação<select name="condition_state"><?php foreach(['Novo','Seminovo','Usado'] as $st):?><option <?=($old['condition_state'] ?? '')===$st?'selected':''?>><?=$st?></option><?php endforeach?></select></label>
  <label class="field">O que procura em troca?<textarea name="desired_items" rows="3"><?=$o('desired_items')?></textarea></label>
  <label class="field">Fotos (1 a 3) — JPG, PNG ou WebP<?php if($old):?> <small class="muted">(escolha as fotos de novo)</small><?php endif?><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-resize data-max-files="3"><small class="muted" data-resize-status>Fotos grandes são reduzidas automaticamente antes do envio.</small></label>
  <button class="btn">Publicar anúncio</button>
</form></section>
