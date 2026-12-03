<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h1>Painel administrativo</h1><a class="btn" href="?route=admin/support">Suporte</a> <a class="btn" href="?route=admin/conversations">Conversas</a></div>
<?php if($resetCode):?>
  <div class="card" style="margin-bottom:18px">
    <h2>Código temporário gerado</h2>
    <p>Entregue pessoalmente para <strong><?=e($resetCode['email'])?></strong>. Vale por 24 horas e uma única vez, na tela “Esqueci minha senha”.</p>
    <div class="code-box"><?=e($resetCode['code'])?></div>
  </div>
<?php endif;?>
<div class="grid stats"><?php foreach(['students'=>'Alunos','active'=>'Ativos','pending'=>'Aguardando ativação','swaps'=>'Anúncios ativos','completed'=>'Trocas concluídas','lost'=>'Achados ativos','messages'=>'Mensagens','reports'=>'Denúncias'] as $key=>$label):?><article class="card stat"><strong><?=$stats[$key]?></strong><span><?=e($label)?></span></article><?php endforeach;?></div>

<h2>Usuários</h2>
<form class="search" method="get"><input type="hidden" name="route" value="admin"><input name="q" value="<?=e($q)?>" placeholder="Buscar por nome ou e-mail"><button class="btn" type="submit">Buscar</button></form>
<div class="card table-wrap" style="margin-top:12px">
<table class="table">
  <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Status</th><th>Ações</th></tr></thead>
  <tbody>
  <?php $statusLabel=['pending'=>'Aguardando','active'=>'Ativo','inactive'=>'Inativo','suspended'=>'Suspenso','deleted'=>'Excluído']; ?>
  <?php foreach($users as $user):?>
    <tr>
      <td><?=e($user['full_name'])?></td>
      <td><?=e($user['email'])?></td>
      <td><?=e(['student'=>'Aluno','director'=>'Direção','admin'=>'Admin'][$user['role']] ?? $user['role'])?></td>
      <td><span class="chip"><?=e($statusLabel[$user['status']] ?? $user['status'])?></span></td>
      <td class="actions">
        <?php if((int)$user['id'] !== (int)auth_user()['id']):?>
          <form method="post" action="?route=admin/user-status"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=$user['id']?>">
            <?php if($user['status']==='active'):?><input type="hidden" name="status" value="suspended"><button class="btn secondary small">Suspender</button>
            <?php else:?><input type="hidden" name="status" value="active"><button class="btn small">Ativar</button><?php endif;?>
          </form>
        <?php endif;?>
        <?php if($user['role']!=='admin'):?><form method="post" action="?route=admin/user-role"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=$user['id']?>"><input type="hidden" name="role" value="<?=$user['role']==='director'?'student':'director'?>"><button class="btn secondary small"><?=$user['role']==='director'?'Tornar aluno':'Tornar direção'?></button></form><?php endif;?>
        <form method="post" action="?route=admin/reset-code" onsubmit="return confirm('Gerar código temporário de senha para <?=e($user['email'])?>?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=$user['id']?>"><button class="btn secondary small">Código de senha</button></form>
      </td>
    </tr>
  <?php endforeach;?>
  </tbody>
</table>
</div>

<h2>Anúncios ativos</h2>
<div class="card table-wrap"><table class="table"><thead><tr><th>Título</th><th>Anunciante</th><th>Publicado</th><th></th></tr></thead><tbody>
<?php foreach($swaps as $sw):?><tr><td><a href="?route=swap&id=<?=$sw['id']?>"><?=e($sw['title'])?></a></td><td><?=e($sw['full_name'])?></td><td><?=e(date('d/m/Y H:i',strtotime($sw['created_at'])))?></td>
<td class="actions"><form method="post" action="?route=swaps/remove" onsubmit="const r=prompt('Motivo da remoção:');if(!r)return false;this.reason.value=r;return true;"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="swap_id" value="<?=$sw['id']?>"><input type="hidden" name="reason"><button class="btn danger small">Remover</button></form></td></tr><?php endforeach;?>
<?php if(!$swaps):?><tr><td colspan="4" class="muted">Nenhum anúncio ativo.</td></tr><?php endif;?>
</tbody></table></div>

<h2>Chamados recentes <a class="btn small secondary" href="?route=admin/support">Ver todos</a></h2><div class="grid"><?php foreach($tickets as $ticket):?><article class="card"><h3><a href="?route=admin/support/ticket&id=<?=$ticket['id']?>"><?=e($ticket['title'])?></a></h3><span class="chip"><?=e(SupportController::STATUS[$ticket['status']] ?? $ticket['status'])?></span></article><?php endforeach;?><?php if(!$tickets):?><p class="muted">Nenhum chamado ainda.</p><?php endif;?></div>
