<?php $u = current_user(); $lvl = $stats['level']; ?>
<div class="section-head" style="padding-top:var(--space-md)">
  <div>
    <h1>Profile</h1>
    <p><?= e($u['username']) ?> · <?= e($u['role']) ?> · Level <?= (int)$lvl['level'] ?></p>
  </div>
</div>

<div class="stat-cards">
  <div class="stat-card"><div class="v"><?= (int)$stats['points'] ?></div><div class="k">Points</div></div>
  <div class="stat-card"><div class="v"><?= (int)$lvl['level'] ?></div><div class="k">Level</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['finished'] ?></div><div class="k">Finished books</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['minutes'] ?></div><div class="k">Minutes read</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['streak'] ?></div><div class="k">Day streak</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['badges'] ?></div><div class="k">Badges</div></div>
</div>

<div style="margin:var(--space-lg) 0;max-width:32rem">
  <div class="muted" style="font-size:var(--text-small);margin-bottom:var(--space-xs)">Level <?= (int)$lvl['level'] ?> progress · <?= (int)$lvl['current_into_level'] ?> / <?= (int)$lvl['next_level_need'] ?> points to next level</div>
  <div class="progress-track" role="progressbar" aria-label="Level progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round($lvl['progress']*100) ?>"><div class="progress-fill" style="width:<?= round($lvl['progress']*100,1) ?>%"></div></div>
</div>

<div class="profile-grid">
  <div class="panel">
    <h3 style="margin-bottom:var(--space-lg)">Badges</h3>
    <div class="badge-grid">
      <?php foreach ($allBadges as $b): $earnedBadge = in_array((int)$b['id'], $earnedIds, true); ?>
        <div class="badge <?= $earnedBadge ? 'earned' : 'locked' ?>">
          <div class="badge-icon" aria-hidden="true"><?= e(mb_substr($b['name'], 0, 1, 'UTF-8')) ?></div>
          <div>
            <div class="badge-name"><?= e($b['name']) ?></div>
            <div class="badge-desc"><?= e($b['description']) ?></div>
            <div class="badge-points"><?= (int)$b['points'] ?> points</div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <div class="panel" style="margin-bottom:var(--space-xl)">
      <h3 style="margin-bottom:var(--space-lg)">Continue reading</h3>
      <?php if (!$progress): ?><p class="muted">No reading progress yet.</p><?php else: ?>
        <?php foreach ($progress as $p): ?>
          <div style="padding:var(--space-md) 0;border-bottom:1px solid var(--color-rule)">
            <div style="display:flex;justify-content:space-between;gap:var(--space-md);align-items:baseline"><a href="<?= e(base_url('/books/'.$p['book_id'].'/read')) ?>" style="font-weight:600;text-decoration:none;color:var(--color-ink)"><?= e($p['title']) ?></a><span class="dim"><?= round((float)$p['progress']*100) ?>%</span></div>
            <div class="progress-track" style="margin-top:var(--space-xs);height:4px" role="progressbar" aria-label="Reading progress for <?= e($p['title']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round((float)$p['progress']*100) ?>"><div class="progress-fill" style="width:<?= round((float)$p['progress']*100,1) ?>%"></div></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="panel">
      <h3 style="margin-bottom:var(--space-lg)">Change password</h3>
      <form method="post" action="<?= e(base_url('/profile/password')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="pw-current">Current password</label><input id="pw-current" type="password" name="current_password" required></div>
        <div class="field"><label for="pw-new">New password</label><input id="pw-new" type="password" name="new_password" minlength="8" required></div>
        <div class="field"><label for="pw-confirm">Confirm new password</label><input id="pw-confirm" type="password" name="confirm_password" minlength="8" required></div>
        <button class="btn btn-small" type="submit">Update password</button>
      </form>
    </div>
  </div>
</div>
