<div class="section-head" style="padding-top:var(--space-md)">
  <div>
    <h1>Leaderboard</h1>
    <p>Readers ranked by points, badges, and finished books.</p>
  </div>
</div>
<?php if (!$rows): ?>
  <div class="empty"><h3>No readers yet</h3><p>Reading activity will appear here.</p></div>
<?php else: ?>
<div class="leader-list" style="max-width:900px">
  <?php foreach ($rows as $i => $r): $rank=$i+1; ?>
    <div class="leader-row">
      <div class="leader-rank <?= $rank<=3?'top':'' ?>"><?= $rank ?></div>
      <div class="leader-user">
        <div class="avatar" aria-hidden="true"><?= e(strtoupper(substr($r['username'],0,1))) ?></div>
        <div><div class="leader-name"><?= e($r['username']) ?> <?php if($r['role']==='admin'): ?><span class="pill" style="margin-left:6px">admin</span><?php endif; ?></div><div class="leader-sub">Level <?= (int)$r['level']['level'] ?></div></div>
      </div>
      <div><div style="font-weight:600"><?= (int)$r['points'] ?></div><div class="dim">points</div></div>
      <div><div style="font-weight:600"><?= (int)$r['badges'] ?></div><div class="dim">badges</div></div>
      <div><div style="font-weight:600"><?= (int)$r['finished'] ?></div><div class="dim">finished</div></div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
