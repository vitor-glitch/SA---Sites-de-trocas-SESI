<?php $fmt = fn($d) => e(date('d/m H:i', strtotime($d))); $lastId = $messages ? (int)end($messages)['id'] : 0; ?>
<h1>Mensagens</h1>
<div class="grid chat-layout">
  <aside class="card chat-list">
    <?php foreach($conversations as $c): $active = (int)$c['id'] === $activeId; ?>
      <a href="?route=chat&id=<?=$c['id']?>" class="chat-item<?=$active ? ' active' : ''?>"><strong><?=e($c['public_name'])?></strong><?php if(!$active && $c['unread'] > 0):?> <span class="badge"><?=(int)$c['unread']?></span><?php endif;?></a>
    <?php endforeach;?>
    <?php if(!$conversations):?><p class="muted">Nenhuma conversa ainda. Abra um anúncio e clique em “Conversar sobre esta troca”.</p><?php endif;?>
  </aside>
  <section class="card">
  <?php if($activeId):?>
    <?php if(!empty($activeSwap)):?><p class="alert">Sobre o anúncio <a href="?route=swap&id=<?=$activeSwap['id']?>"><strong><?=e($activeSwap['title'])?></strong></a><?=$activeSwap['status']==='completed'?' · troca concluída':' · já trocaram? Confirme a troca na página do anúncio.'?></p><?php endif;?>
    <div id="chat-messages" class="chat-messages" data-conversation="<?=$activeId?>" data-last="<?=$lastId?>">
      <?php foreach($messages as $message):?><p data-id="<?=$message['id']?>"><small><?=e($message['public_name'])?> · <?=$fmt($message['created_at'])?></small><br><?=nl2br(e($message['body']))?></p><?php endforeach;?>
    </div>
    <form method="post" action="?route=chat/send"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="conversation_id" value="<?=$activeId?>"><label class="field"><input name="body" placeholder="Digite uma mensagem" required autocomplete="off" autofocus></label><button class="btn">Enviar</button></form>
    <small class="muted">As mensagens novas aparecem sozinhas, sem precisar recarregar.</small>
  <?php else:?><p>Selecione uma conversa.</p><?php endif;?>
  </section>
</div>
<?php if($activeId):?>
<script>
(() => {
  const box = document.getElementById('chat-messages');
  const id = box.dataset.conversation;
  let last = Number(box.dataset.last) || 0;
  const atBottom = () => box.scrollHeight - box.scrollTop - box.clientHeight < 60;
  box.scrollTop = box.scrollHeight;
  const two = n => String(n).padStart(2, '0');
  const when = s => { const d = new Date(s.replace(' ', 'T')); return isNaN(d) ? s : `${two(d.getDate())}/${two(d.getMonth() + 1)} ${two(d.getHours())}:${two(d.getMinutes())}`; };
  async function poll() {
    if (document.visibilityState !== 'visible') return;
    try {
      const r = await fetch(`?route=chat/poll&id=${id}&after=${last}`, {cache: 'no-store'});
      if (!r.ok) return;
      const data = await r.json();
      const stick = atBottom();
      for (const m of data.messages) {
        if (box.querySelector(`[data-id="${m.id}"]`)) continue;
        const p = document.createElement('p'); p.dataset.id = m.id;
        const small = document.createElement('small'); small.textContent = `${m.name} · ${when(m.time)}`;
        p.append(small, document.createElement('br'));
        m.body.split('\n').forEach((line, i) => { if (i) p.append(document.createElement('br')); p.append(document.createTextNode(line)); });
        box.append(p); last = Math.max(last, m.id);
      }
      if (data.messages.length && stick) box.scrollTop = box.scrollHeight;
    } catch (e) {}
  }
  setInterval(poll, 4000);
  document.addEventListener('visibilitychange', poll);
})();
</script>
<?php endif;?>
