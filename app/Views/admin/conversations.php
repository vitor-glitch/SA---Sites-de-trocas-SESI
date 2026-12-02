<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h1>Conversas</h1><a class="btn secondary" href="?route=admin">Voltar ao painel</a></div>
<div class="alert">O conteúdo das conversas é privado. Para ler uma conversa, informe o motivo (ex.: denúncia recebida). Cada acesso fica registrado no log de auditoria com seu nome, data, IP e motivo.</div>
<form class="search" method="get"><input type="hidden" name="route" value="admin/conversations"><input name="q" value="<?=e($q)?>" placeholder="Buscar por nome ou e-mail de um participante"><button class="btn" type="submit">Buscar</button></form>
<div class="card table-wrap" style="margin-top:12px"><table class="table">
<thead><tr><th>#</th><th>Participantes</th><th>Anúncio</th><th>Mensagens</th><th>Última atividade</th><th>Ler conversa</th></tr></thead><tbody>
<?php foreach($conversations as $c):?><tr>
  <td><?=$c['id']?></td><td><?=e($c['participants'])?></td><td><?=e($c['swap_title'] ?? '—')?></td><td><?=$c['total']?></td>
  <td><?=e(date('d/m/Y H:i',strtotime($c['updated_at'])))?></td>
  <td><form method="post" action="?route=admin/conversations/open" class="actions"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="conversation_id" value="<?=$c['id']?>"><input name="reason" required minlength="10" placeholder="Motivo do acesso" style="min-width:180px;padding:6px;border:1px solid var(--border);border-radius:8px;background:var(--surface);color:var(--text)"><button class="btn small">Abrir</button></form></td>
</tr><?php endforeach;?>
<?php if(!$conversations):?><tr><td colspan="6" class="muted">Nenhuma conversa encontrada.</td></tr><?php endif;?>
</tbody></table></div>
