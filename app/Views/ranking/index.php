<h1>Ranking de <?=e($periodLabel)?></h1>
<p class="muted">O ranking zera todo dia 1º. Faltam <?=$daysLeft?> dia(s) para o fim deste mês.</p>
<div class="grid stats" style="margin-bottom:18px">
  <article class="card stat"><strong><?=$myPoints?></strong><span>Seus pontos este mês</span></article>
  <article class="card stat"><strong><?=$myPos ? $myPos.'º' : '—'?></strong><span>Sua posição</span></article>
</div>
<section class="card table-wrap"><table class="table rank-table">
  <thead><tr><th>#</th><th>Aluno</th><th>Trocas</th><th>Pontos</th></tr></thead><tbody>
  <?php $medals=['🥇','🥈','🥉']; foreach($ranking as $i=>$row):?>
    <tr class="<?=(int)$row['id']===(int)auth_user()['id']?'me-row':''?>"><td><?=$medals[$i] ?? ($i+1).'º'?></td><td><a href="?route=profile&id=<?=$row['id']?>"><?=e($row['public_name'])?></a></td><td><?=(int)$row['swaps']?></td><td><strong><?=$row['points']?></strong></td></tr>
  <?php endforeach;?>
  <?php if(!$ranking):?><tr><td colspan="4" class="muted">Ninguém pontuou ainda este mês. Conclua uma troca para aparecer aqui!</td></tr><?php endif;?>
</tbody></table></section>

<?php if($winners):?>
<h2>Pódio de <?=e($previousLabel)?></h2>
<div class="podium"><?php foreach($winners as $i=>$w):?><article class="card"><div class="medal"><?=$medals[$i] ?? ''?></div><a href="?route=profile&id=<?=$w['id']?>"><strong><?=e($w['public_name'])?></strong></a><p class="muted"><?=$w['points']?> pontos</p></article><?php endforeach;?></div>
<?php endif;?>

<h2>Como ganhar pontos</h2>
<section class="card table-wrap"><table class="table"><tbody>
  <?php foreach($rules as $label=>$pts):?><tr><td><?=e($label)?></td><td><strong>+<?=$pts?></strong></td></tr><?php endforeach;?>
</tbody></table></section>
<p class="muted">A troca só conta depois que as duas pessoas confirmam, na página do anúncio.</p>
