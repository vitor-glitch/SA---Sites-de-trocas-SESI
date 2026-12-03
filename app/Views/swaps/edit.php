<?php $o = fn($k) => e((string)($old[$k] ?? '')); $removing = $old['remove_photos'] ?? []; ?>
<section class="card auth-card" style="max-width:680px"><h1>Editar anúncio</h1>
<?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif?>
<form method="post" action="?route=swaps/edit" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="swap_id" value="<?=(int)$swap['id']?>">
  <label class="field">Título<input name="title" minlength="3" maxlength="160" required value="<?=$o('title')?>"></label>
  <label class="field">Descrição <small class="muted">(mínimo 10 caracteres)</small><textarea name="description" rows="5" minlength="10" required><?=$o('description')?></textarea></label>
  <label class="field">Categoria<select name="category_id" required><?php foreach($categories as $cat):?><option value="<?=$cat['id']?>" <?=(int)($old['category_id'] ?? 0)===(int)$cat['id']?'selected':''?>><?=e($cat['name'])?></option><?php endforeach?></select></label>
  <label class="field">Estado de conservação<select name="condition_state"><?php foreach(['Novo','Seminovo','Usado'] as $st):?><option <?=($old['condition_state'] ?? '')===$st?'selected':''?>><?=$st?></option><?php endforeach?></select></label>
  <label class="field">O que procura em troca?<textarea name="desired_items" rows="3"><?=$o('desired_items')?></textarea></label>

  <fieldset class="field edit-photos"><legend>Fotos atuais <small class="muted">(marque as que quer remover)</small></legend>
    <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px">
    <?php foreach($photos as $p):?>
      <label class="photo-pick"><img class="swap-photo" style="height:120px" src="?route=upload&file=<?=rawurlencode($p['storage_path'])?>" alt=""><span><input type="checkbox" name="remove_photos[]" value="<?=$p['id']?>" <?=in_array((int)$p['id'],$removing,true)?'checked':''?>> Remover</span></label>
    <?php endforeach;?>
    </div>
  </fieldset>
  <label class="field">Adicionar fotos (opcional) — JPG, PNG ou WebP <small class="muted">(no total, de 1 a 3 fotos)</small><?php if(!empty($error)):?> <small class="muted">(escolha as fotos novas de novo)</small><?php endif?><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-resize data-max-files="3"><small class="muted" data-resize-status>Fotos grandes são reduzidas automaticamente antes do envio.</small></label>

  <div class="actions"><button class="btn">Salvar alterações</button><a class="btn secondary" href="?route=swap&id=<?=(int)$swap['id']?>">Cancelar</a></div>
</form></section>
