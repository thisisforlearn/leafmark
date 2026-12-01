<div class="section-head">
  <div>
    <h1 style="font-size:2.6rem">Leaderboard</h1>
    <p>Readers ranked by points, badges, and finished books.</p>
  </div>
</div>
<div style="max-width:900px">
  <?php foreach ($rows as $i => $r): $rank=$i+1; ?>
    <div class="leader-row">
      <div class="leader-rank <?= $rank<=3?'top':'' ?>">#<?= $rank ?></div>
      <div class="leader-user">
        <div class="avatar" style="background:<?= e($r['avatar_color'] ?: '#6ee7b7') ?>"><?= e(strtoupper(substr($r['username'],0,1))) ?></div>
        <div><div class="leader-name"><?= e($r['username']) ?> <?php if($r['role']==='admin'): ?><span class="pill" style="margin-left:6px">admin</span><?php endif; ?></div><div class="leader-sub">Level <?= (int)$r['level']['level'] ?></div></div>
      </div>
      <div><div style="font-weight:700;color:var(--accent-2)"><?= (int)$r['points'] ?></div><div class="dim" style="font-size:.75rem">points</div></div>
      <div><div style="font-weight:700"><?= (int)$r['badges'] ?></div><div class="dim" style="font-size:.75rem">badges</div></div>
      <div><div style="font-weight:700"><?= (int)$r['finished'] ?></div><div class="dim" style="font-size:.75rem">finished</div></div>
    </div>
  <?php endforeach; ?>
</div>
