<?php $old = $old ?? []; $o = fn($k) => e((string)($old[$k] ?? '')); ?>
<h1>Suporte</h1>
<?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif;?>

<?php if($current): $ticket = $current; ?>
  <p><a href="?route=support">← Voltar aos meus chamados</a></p>
  <?php require __DIR__ . '/_thread.php'; ?>
  <?php if($ticket['status'] === 'closed'):?>
    <p class="muted">Este chamado foi fechado. Se precisar de mais ajuda, abra um novo chamado.</p>
  <?php else:?>
    <form method="post" action="?route=support/reply" class="card" style="margin-top:14px"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="ticket_id" value="<?=$ticket['id']?>">
      <label class="field">Responder<textarea name="body" rows="3" required placeholder="Escreva aqui para o suporte"></textarea></label>
      <button class="btn">Enviar mensagem</button>
    </form>
  <?php endif;?>
<?php else:?>
  <p class="muted">Teve algum problema no site ou quer fazer uma denúncia? Abra um chamado e o administrador responde por aqui.</p>
  <section class="card"><h2 style="margin-top:0">Abrir chamado</h2>
    <form method="post" action="?route=support"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
      <label class="field">Assunto<input name="title" maxlength="160" required value="<?=$o('title')?>" placeholder="Ex.: Não consigo publicar meu anúncio"></label>
      <label class="field">Categoria<select name="category" required><option value="">Escolha…</option><?php foreach(SupportController::CATEGORIES as $c):?><option <?=($old['category'] ?? '')===$c?'selected':''?>><?=e($c)?></option><?php endforeach;?></select></label>
      <label class="field">Descrição<textarea name="description" rows="4" required placeholder="Conte o que aconteceu, em qual página e, se tiver, a mensagem de erro"><?=$o('description')?></textarea></label>
      <button class="btn">Abrir chamado</button>
    </form>
  </section>

  <h2>Meus chamados</h2>
  <?php if(!$tickets):?><p class="muted">Você ainda não abriu nenhum chamado.</p><?php else:?>
  <div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Assunto</th><th>Situação</th><th>Atualizado</th></tr></thead><tbody>
  <?php foreach($tickets as $t): $answered = $t['last_responder'] && (int)$t['last_responder'] !== (int)auth_user()['id']; ?>
    <tr><td><?=$t['id']?></td>
      <td><a href="?route=support&id=<?=$t['id']?>"><?=e($t['title'])?></a><?php if($answered && $t['status']!=='closed'):?> <span class="chip chip-ok">Suporte respondeu</span><?php endif;?></td>
      <td><?=e(SupportController::STATUS[$t['status']] ?? $t['status'])?></td>
      <td><?=e(date('d/m/Y H:i', strtotime($t['updated_at'])))?></td></tr>
  <?php endforeach;?>
  </tbody></table></div>
  <?php endif;?>
<?php endif;?>
