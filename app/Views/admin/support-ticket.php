<?php $csrf = '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="ticket_id" value="' . (int)$ticket['id'] . '">'; ?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h1>Chamado #<?=$ticket['id']?></h1><a class="btn secondary" href="?route=admin/support">Voltar aos chamados</a></div>
<p class="muted">Aberto por <strong><?=e($ticket['full_name'])?></strong> (<?=e($ticket['email'])?>)</p>
<?php require __DIR__ . '/../support/_thread.php'; ?>
<form method="post" action="?route=admin/support/reply" class="card" style="margin-top:14px"><?=$csrf?>
  <label class="field">Responder ao aluno<textarea name="body" rows="4" required placeholder="Escreva a resposta"></textarea></label>
  <label class="field">Depois de responder, marcar como<select name="status">
    <?php foreach(SupportController::STATUS as $k => $label):?><option value="<?=$k?>" <?=$k==='in_review'?'selected':''?>><?=$label?></option><?php endforeach;?>
  </select></label>
  <button class="btn">Enviar resposta</button>
</form>
<form method="post" action="?route=admin/support/status" class="card" style="margin-top:14px;display:flex;gap:8px;align-items:end;flex-wrap:wrap"><?=$csrf?>
  <label class="field" style="margin:0">Mudar situação sem responder<select name="status"><?php foreach(SupportController::STATUS as $k => $label):?><option value="<?=$k?>" <?=$k===$ticket['status']?'selected':''?>><?=$label?></option><?php endforeach;?></select></label>
  <button class="btn secondary">Salvar situação</button>
</form>
