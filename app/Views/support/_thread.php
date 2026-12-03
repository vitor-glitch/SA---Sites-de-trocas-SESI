<?php
// Histórico de um chamado ($ticket), usado pelo aluno e pelo admin.
$statusClass = ['open' => '', 'in_review' => '', 'resolved' => 'chip-ok', 'closed' => 'chip-bad'];
$fmt = fn($d) => e(date('d/m/Y H:i', strtotime($d)));
?>
<article class="card support-ticket">
  <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:start">
    <div><h2 style="margin:0 0 6px">#<?=$ticket['id']?> — <?=e($ticket['title'])?></h2>
      <span class="chip"><?=e($ticket['category'])?></span>
      <span class="chip <?=$statusClass[$ticket['status']] ?? ''?>"><?=e(SupportController::STATUS[$ticket['status']] ?? $ticket['status'])?></span></div>
    <small class="muted">Aberto em <?=$fmt($ticket['created_at'])?></small>
  </div>
  <div class="support-msg">
    <strong><?=e($ticket['full_name'])?></strong> <small class="muted"><?=$fmt($ticket['created_at'])?></small>
    <p><?=nl2br(e($ticket['description']))?></p>
  </div>
  <?php foreach($ticket['responses'] as $r): $staff = $r['role'] === 'admin'; ?>
    <div class="support-msg<?=$staff ? ' staff' : ''?>">
      <strong><?=$staff ? 'Suporte TrocAÍ' : e($r['full_name'])?></strong> <small class="muted"><?=$fmt($r['created_at'])?></small>
      <p><?=nl2br(e($r['body']))?></p>
    </div>
  <?php endforeach;?>
</article>
