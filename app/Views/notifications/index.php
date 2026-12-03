<?php $unread = count(array_filter($items, fn($n) => !$n['read_at'])); ?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
  <h1>Avisos</h1>
  <?php if($unread):?><form method="post" action="?route=notifications/read-all"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><button class="btn secondary">Marcar todos como lidos</button></form><?php endif;?>
</div>
<?php if(!$items):?><p class="muted">Você não tem avisos ainda. Eles aparecem aqui quando alguém pede para confirmar uma troca, te avalia, o suporte responde, entre outros.</p><?php endif;?>
<div class="notif-list">
<?php foreach($items as $n):?>
  <a class="card notif<?=$n['read_at'] ? '' : ' unread'?>" href="?route=notifications/open&id=<?=$n['id']?>">
    <strong><?=e($n['title'])?></strong><?php if(!$n['read_at']):?> <span class="badge">novo</span><?php endif;?>
    <p><?=e($n['message'])?></p>
    <small class="muted"><?=e(date('d/m/Y H:i', strtotime($n['created_at'])))?></small>
  </a>
<?php endforeach;?>
</div>
