<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h1>Conversa #<?=$id?></h1><a class="btn secondary" href="?route=admin/conversations">Voltar às conversas</a></div>
<div class="alert">Somente leitura. Acesso registrado na auditoria; liberado até <?=date('H:i',$expiresAt)?>.</div>
<p><strong>Participantes:</strong> <?php foreach($participants as $i=>$p):?><?=$i?' • ':''?><?=e($p['full_name'])?> (<?=e($p['email'])?>)<?php endforeach;?></p>
<section class="card"><div style="max-height:520px;overflow:auto">
<?php foreach($messages as $m):?><p><small><strong><?=e($m['full_name'])?></strong> · <?=e(date('d/m/Y H:i',strtotime($m['created_at'])))?><?=$m['deleted_for_everyone_at']?' · <em>apagada pelo usuário</em>':''?></small><br><?=nl2br(e($m['body']))?></p><?php endforeach;?>
<?php if(!$messages):?><p class="muted">Sem mensagens.</p><?php endif;?>
</div></section>
<h2>Acessos registrados a esta conversa</h2>
<div class="card table-wrap"><table class="table"><thead><tr><th>Data</th><th>Administrador</th><th>Motivo</th></tr></thead><tbody>
<?php foreach($accessLog as $l):?><tr><td><?=e(date('d/m/Y H:i',strtotime($l['created_at'])))?></td><td><?=e($l['full_name'])?></td><td><?=e($l['justification'])?></td></tr><?php endforeach;?>
</tbody></table></div>
