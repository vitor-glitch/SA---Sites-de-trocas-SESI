<?php $old = $old ?? []; $o = fn($k, $d = '') => e((string)($old[$k] ?? $d)); ?>
<?php $readonly = (auth_user()['role'] ?? '') !== 'director'; ?>
<h1>Painel da direção</h1>
<?php if($readonly):?><div class="alert">Você está vendo o painel como administrador, <strong>só para acompanhar</strong>. Cadastrar objetos e confirmar ou recusar retiradas é feito pela conta da direção, na escola.</div><?php endif;?>
<?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif;?>

<h2>Solicitações de retirada <?php if($claims):?><span class="chip"><?=count($claims)?> pendente(s)</span><?php endif;?></h2>
<?php if(!$claims):?><p class="muted">Nenhuma solicitação pendente.</p><?php endif;?>
<div class="grid">
<?php foreach($claims as $c):?>
  <article class="card completion">
    <h3><?=e($c['item_title'])?></h3>
    <p><strong><?=e($c['full_name'])?></strong><br><small class="muted"><?=e($c['email'])?><?=$c['class_name']?' · Turma '.e($c['class_name']):''?></small></p>
    <?php if($c['message']):?><p>“<?=nl2br(e($c['message']))?>”</p><?php endif;?>
    <small class="muted">Enviada em <?=e(date('d/m/Y H:i',strtotime($c['created_at'])))?></small>
    <?php if(!$readonly):?><div class="actions" style="margin-top:10px">
      <form method="post" action="?route=director/decide" onsubmit="return confirm('Confirmar que <?=e($c['full_name'])?> retirou este objeto?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="claim_id" value="<?=$c['id']?>"><input type="hidden" name="decision" value="approve"><button class="btn">Confirmar retirada</button></form>
      <form method="post" action="?route=director/decide" onsubmit="const r=prompt('Motivo da recusa:');if(!r)return false;this.note.value=r;return true;"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="claim_id" value="<?=$c['id']?>"><input type="hidden" name="decision" value="reject"><input type="hidden" name="note"><button class="btn secondary">Recusar</button></form>
    </div><?php endif;?>
  </article>
<?php endforeach;?>
</div>

<?php if(!$readonly):?><section class="card" style="margin-top:22px"><h2>Cadastrar objeto encontrado</h2>
<form method="post" action="?route=director" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
  <label class="field">Objeto<input name="title" required minlength="3" maxlength="160" placeholder="Ex.: Garrafa térmica azul" value="<?=$o('title')?>"></label>
  <label class="field">Descrição <small class="muted">(cor, marca, detalhes — mínimo 10 caracteres)</small><textarea name="description" required minlength="10" rows="3"><?=$o('description')?></textarea></label>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
    <label class="field">Onde foi encontrado<input name="found_location" maxlength="255" placeholder="Ex.: Pátio, Lab. 3" value="<?=$o('found_location')?>"></label>
    <label class="field">Data em que foi encontrado<input type="date" name="found_at" required max="<?=date('Y-m-d')?>" value="<?=$o('found_at', date('Y-m-d'))?>"></label>
  </div>
  <label class="field">Foto (opcional) — JPG, PNG ou WebP<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-resize data-max-files="1"><small class="muted" data-resize-status>Fotos grandes são reduzidas automaticamente.</small></label>
  <button class="btn">Publicar em Achados e Perdidos</button>
</form></section><?php endif;?>

<h2>Objetos na direção (<?=count($items)?>)</h2>
<div class="card table-wrap"><table class="table"><thead><tr><th>Objeto</th><th>Local</th><th>Encontrado em</th><th>Solicitações</th><th></th></tr></thead><tbody>
<?php foreach($items as $i):?><tr>
  <td><?=e($i['title'])?></td><td><?=e($i['found_location'] ?? '—')?></td><td><?=e(date('d/m/Y',strtotime($i['found_at'] ?? $i['created_at'])))?></td>
  <td><?=$i['pending'] ? '<span class="chip">'.(int)$i['pending'].' pendente(s)</span>' : '—'?></td>
  <td><?php if(!$readonly):?><form method="post" action="?route=director/remove" onsubmit="return confirm('Remover este objeto da lista? Use quando foi cadastrado por engano, descartado ou doado.')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="item_id" value="<?=$i['id']?>"><button class="btn secondary small">Remover</button></form><?php endif;?></td>
</tr><?php endforeach;?>
<?php if(!$items):?><tr><td colspan="5" class="muted">Nenhum objeto cadastrado.</td></tr><?php endif;?>
</tbody></table></div>

<h2>Devolvidos recentemente</h2>
<div class="card table-wrap"><table class="table"><thead><tr><th>Objeto</th><th>Retirado por</th><th>Confirmado em</th></tr></thead><tbody>
<?php foreach($returned as $r):?><tr><td><?=e($r['title'])?></td><td><?=e($r['returned_name'] ?? '—')?><?php if($r['returned_email']):?><br><small class="muted"><?=e($r['returned_email'])?></small><?php endif;?></td><td><?=$r['resolved_at']?e(date('d/m/Y H:i',strtotime($r['resolved_at']))):'—'?></td></tr><?php endforeach;?>
<?php if(!$returned):?><tr><td colspan="3" class="muted">Nenhuma devolução ainda.</td></tr><?php endif;?>
</tbody></table></div>
