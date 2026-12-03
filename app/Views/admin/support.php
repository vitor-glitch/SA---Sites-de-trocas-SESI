<?php $tabs = ['pending' => 'Pendentes', 'open' => 'Abertos', 'in_review' => 'Em análise', 'resolved' => 'Resolvidos', 'closed' => 'Fechados', 'all' => 'Todos']; ?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h1>Chamados de suporte</h1><a class="btn secondary" href="?route=admin">Voltar ao painel</a></div>
<p class="muted">Abertos: <?=(int)($counts['open'] ?? 0)?> · Em análise: <?=(int)($counts['in_review'] ?? 0)?> · Resolvidos: <?=(int)($counts['resolved'] ?? 0)?> · Fechados: <?=(int)($counts['closed'] ?? 0)?></p>
<div class="actions" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">
<?php foreach($tabs as $k => $label):?><a class="btn small <?=$filter===$k?'':'secondary'?>" href="?route=admin/support&status=<?=$k?>"><?=$label?></a><?php endforeach;?>
</div>
<div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Assunto</th><th>Aluno</th><th>Categoria</th><th>Situação</th><th>Atualizado</th></tr></thead><tbody>
<?php foreach($tickets as $t):?>
  <tr><td><?=$t['id']?></td>
    <td><a href="?route=admin/support/ticket&id=<?=$t['id']?>"><?=e($t['title'])?></a><?php if($t['status']!=='closed' && $t['last_role']!=='admin'):?> <span class="chip">Aguardando resposta</span><?php endif;?></td>
    <td><?=e($t['full_name'])?><br><small class="muted"><?=e($t['email'])?></small></td>
    <td><?=e($t['category'])?></td>
    <td><?=e(SupportController::STATUS[$t['status']] ?? $t['status'])?></td>
    <td><?=e(date('d/m/Y H:i', strtotime($t['updated_at'])))?></td></tr>
<?php endforeach;?>
<?php if(!$tickets):?><tr><td colspan="6" class="muted">Nenhum chamado aqui.</td></tr><?php endif;?>
</tbody></table></div>
