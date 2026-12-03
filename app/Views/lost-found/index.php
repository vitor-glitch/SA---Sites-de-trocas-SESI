<?php $statusLabel = ['pending' => 'Aguardando confirmação da direção', 'approved' => 'Retirada confirmada ✅', 'rejected' => 'Recusada']; ?>
<h1>Achados e Perdidos</h1>
<?php if(is_staff()):?><p class="alert">Você está vendo a página como os alunos veem. <?php if((auth_user()['role'] ?? '')==='director'):?>Para cadastrar objetos e confirmar retiradas, use o <a href="?route=director">Painel da direção</a>.<?php else:?>Quem cadastra objetos e confirma retiradas é a direção; você pode acompanhar pelo <a href="?route=director">Painel da direção</a>.<?php endif;?></p><?php endif;?>
<p class="muted">Objetos encontrados na escola e guardados na direção. Reconheceu algo seu? Vá até a direção para retirar e depois clique em <strong>“Retirei este objeto”</strong> para a direção confirmar.</p>

<?php if($myClaims):?>
<h2>Minhas solicitações</h2>
<div class="card table-wrap"><table class="table"><thead><tr><th>Objeto</th><th>Enviada em</th><th>Situação</th><th></th></tr></thead><tbody>
<?php foreach($myClaims as $c):?><tr>
  <td><?=e($c['item_title'])?></td>
  <td><?=e(date('d/m/Y H:i',strtotime($c['created_at'])))?></td>
  <td><span class="chip <?=$c['status']==='rejected'?'chip-bad':($c['status']==='approved'?'chip-ok':'')?>"><?=e($statusLabel[$c['status']] ?? $c['status'])?></span><?php if($c['status']==='rejected' && $c['decision_note']):?><br><small class="muted">Motivo: <?=e($c['decision_note'])?></small><?php endif;?></td>
  <td><?php if($c['status']==='pending'):?><form method="post" action="?route=lost-found/cancel"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="claim_id" value="<?=$c['id']?>"><button class="btn secondary small">Cancelar</button></form><?php endif;?></td>
</tr><?php endforeach;?>
</tbody></table></div>
<?php endif;?>

<h2>Objetos na direção</h2>
<div class="grid">
<?php foreach($items as $item): $pending = $pendingByItem[(int)$item['id']] ?? null; ?>
  <article class="card lf-item">
    <?php if($item['photo_path']):?><img class="swap-photo" src="?route=upload&file=<?=rawurlencode($item['photo_path'])?>" alt="Foto de <?=e($item['title'])?>" loading="lazy"><?php else:?><div class="swap-photo lf-nophoto">📦</div><?php endif;?>
    <h3><?=e($item['title'])?></h3>
    <p><?=nl2br(e($item['description']))?></p>
    <small class="muted"><?php if($item['found_location']):?>📍 <?=e($item['found_location'])?><br><?php endif;?>📅 Encontrado em <?=e(date('d/m/Y',strtotime($item['found_at'] ?? $item['created_at'])))?></small>
    <?php if(is_staff()):?>
      <?php if($pending):?><p><span class="chip">Solicitação pendente</span></p><?php endif;?>
    <?php elseif($pending):?>
      <p><span class="chip">Aguardando confirmação da direção</span></p>
    <?php else:?>
      <details class="lf-claim"><summary class="btn">Retirei este objeto</summary>
        <form method="post" action="?route=lost-found/claim"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="item_id" value="<?=$item['id']?>">
          <label class="field">Mensagem para a direção (opcional)<textarea name="message" rows="2" maxlength="500" placeholder="Ex.: retirei hoje no intervalo, é minha porque tem meu nome na etiqueta"></textarea></label>
          <button class="btn">Enviar para a direção confirmar</button>
        </form>
      </details>
    <?php endif;?>
  </article>
<?php endforeach;?>
</div>
<?php if(!$items):?><p class="muted">Nenhum objeto na direção no momento.</p><?php endif;?>
