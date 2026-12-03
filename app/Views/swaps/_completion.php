<?php
// Bloco de confirmação de troca e avaliação (incluído em swaps/show.php).
$meId = (int)$me['id'];
$ownerId = (int)$swap['owner_id'];
$partnerId = (int)$swap['completion_partner_id'];
$requesterId = (int)$swap['completion_requested_by'];
$confirmerId = $requesterId === $ownerId ? $partnerId : $ownerId;
$involved = in_array($meId, [$ownerId, $partnerId], true);
$otherName = fn() => e($meId === $ownerId ? ($names[$partnerId] ?? 'a outra pessoa') : $swap['public_name']);
$csrf = '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="swap_id" value="' . (int)$swap['id'] . '">';
$myRating = null;
foreach ($ratings as $r) if ((int)$r['reviewer_id'] === $meId) $myRating = $r;
?>
<?php if($swap['status']==='active' && !$requesterId):?>
  <?php if($own):?>
    <section class="card completion" style="margin-top:16px"><h3>Já fez a troca?</h3>
    <?php if($candidates):?>
      <form method="post" action="?route=swaps/complete/request"><?=$csrf?>
        <label class="field">Com quem você trocou?<select name="partner_id" required><option value="">Escolha…</option><?php foreach($candidates as $c):?><option value="<?=$c['id']?>"><?=e($c['public_name'])?><?=$c['about_this']?' (conversou sobre este anúncio)':''?></option><?php endforeach;?></select></label>
        <button class="btn">Pedir confirmação</button>
        <p class="muted">A outra pessoa precisa confirmar. Depois, os dois ganham pontos no ranking e podem se avaliar.</p>
      </form>
    <?php else:?><p class="muted">Quando alguém conversar com você pelo chat, você poderá marcar a troca como feita aqui.</p><?php endif;?>
    </section>
  <?php elseif($isCandidate && !is_staff()):?>
    <form method="post" action="?route=swaps/complete/request" class="card completion" style="margin-top:16px"><?=$csrf?><h3>Já trocou com <?=e($swap['public_name'])?>?</h3><p class="muted">Peça a confirmação. Quando o dono confirmar, os dois ganham pontos e podem se avaliar.</p><button class="btn">Pedir confirmação da troca</button></form>
  <?php endif;?>
<?php elseif($swap['status']==='active' && $requesterId && $involved):?>
  <section class="card completion" style="margin-top:16px">
  <?php if($meId===$confirmerId):?>
    <h3>Confirme a troca</h3><p><strong><?=e($names[$requesterId] ?? '')?></strong> informou que vocês fizeram esta troca.</p>
    <div class="actions"><form method="post" action="?route=swaps/complete/confirm"><?=$csrf?><button class="btn">Confirmar troca</button></form>
    <form method="post" action="?route=swaps/complete/cancel"><?=$csrf?><button class="btn secondary">Não fizemos esta troca</button></form></div>
  <?php else:?>
    <h3>Aguardando confirmação</h3><p>Esperando <strong><?=$otherName()?></strong> confirmar a troca.</p>
    <form method="post" action="?route=swaps/complete/cancel"><?=$csrf?><button class="btn secondary">Cancelar pedido</button></form>
  <?php endif;?>
  </section>
<?php elseif($swap['status']==='completed'):?>
  <section class="card completion" style="margin-top:16px">
    <h3>✅ Troca concluída</h3>
    <p>Entre <strong><?=e($swap['public_name'])?></strong> e <strong><?=e($names[$partnerId] ?? '—')?></strong><?=$swap['completed_at']?' em '.e(date('d/m/Y',strtotime($swap['completed_at']))):''?>.</p>
    <?php if($involved && !$myRating):?>
      <form method="post" action="?route=rating"><?=$csrf?>
        <div class="field">Avalie <?=$otherName()?>
          <span class="stars"><?php for($i=5;$i>=1;$i--):?><input type="radio" name="stars" value="<?=$i?>" id="star<?=$i?>" required><label for="star<?=$i?>" title="<?=$i?> estrela(s)">★</label><?php endfor;?></span></div>
        <label class="field">Comentário (opcional)<textarea name="comment" rows="2" maxlength="500" placeholder="Como foi a troca?"></textarea></label>
        <button class="btn">Enviar avaliação</button>
      </form>
    <?php endif;?>
    <?php foreach($ratings as $r):?><p><strong><?=e($r['reviewer_name'])?></strong> <span class="rating"><?=str_repeat('★',(int)$r['stars']).str_repeat('☆',5-(int)$r['stars'])?></span><?php if($r['comment']):?><br><span class="muted"><?=e($r['comment'])?></span><?php endif;?></p><?php endforeach;?>
  </section>
<?php endif;?>
