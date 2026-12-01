<?php $u = current_user(); $lvl = $stats['level']; ?>
<div class="section-head">
  <div>
    <h1 style="font-size:2.6rem">Profile</h1>
    <p><?= e($u['username']) ?> · <?= e($u['role']) ?> · Level <?= (int)$lvl['level'] ?></p>
  </div>
</div>

<div class="stat-cards">
  <div class="stat-card"><div class="v"><?= (int)$stats['points'] ?></div><div class="k">Points</div></div>
  <div class="stat-card"><div class="v"><?= (int)$lvl['level'] ?></div><div class="k">Level</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['finished'] ?></div><div class="k">Finished</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['minutes'] ?></div><div class="k">Minutes read</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['streak'] ?></div><div class="k">Day streak</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['badges'] ?></div><div class="k">Badges</div></div>
</div>

<div style="margin:24px 0;max-width:520px">
  <div class="muted" style="font-size:.85rem;margin-bottom:8px">Level <?= (int)$lvl['level'] ?> progress · <?= (int)$lvl['current_into_level'] ?> / <?= (int)$lvl['next_level_need'] ?> XP to next level</div>
  <div class="progress-track"><div class="progress-fill" style="width:<?= round($lvl['progress']*100,1) ?>%"></div></div>
</div>

<div class="profile-grid" style="margin-top:32px">
  <div class="panel">
    <h3 style="margin-bottom:16px">Earned badges</h3>
    <div class="badge-grid">
      <?php foreach ($allBadges as $b): $earnedBadge = in_array((int)$b['id'], $earnedIds, true); ?>
        <div class="badge <?= $earnedBadge ? 'earned' : 'locked' ?>">
          <div class="badge-icon"><?= e($b['icon']) ?></div>
          <div>
            <div class="badge-name"><?= e($b['name']) ?></div>
            <div class="badge-desc"><?= e($b['description']) ?></div>
            <div class="badge-points">+<?= (int)$b['points'] ?> pts</div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <div class="panel" style="margin-bottom:24px">
      <h3 style="margin-bottom:16px">Continue reading</h3>
      <?php if (!$progress): ?><p class="muted">No reading progress yet.</p><?php else: ?>
        <?php foreach ($progress as $p): ?>
          <div style="padding:12px 0;border-bottom:1px solid var(--line)">
            <div style="display:flex;justify-content:space-between;gap:12px"><a href="<?= e(base_url('/books/'.$p['book_id'].'/read')) ?>" style="font-weight:600"><?= e($p['title']) ?></a><span class="dim" style="font-size:.8rem"><?= round((float)$p['progress']*100) ?>%</span></div>
            <div class="progress-track" style="margin-top:8px;height:6px"><div class="progress-fill" style="width:<?= round((float)$p['progress']*100,1) ?>%"></div></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="panel">
      <h3 style="margin-bottom:16px">Change password</h3>
      <form method="post" action="<?= e(base_url('/profile/password')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label>Current password</label><input type="password" name="current_password" required></div>
        <div class="field"><label>New password</label><input type="password" name="new_password" minlength="8" required></div>
        <div class="field"><label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" required></div>
        <button class="btn btn-small" type="submit">Update password</button>
      </form>
    </div>
  </div>
</div>
