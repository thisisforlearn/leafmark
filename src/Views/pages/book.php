<?php $u = current_user(); $isOwner = $u && (int)$u['id'] === (int)$book['uploader_id']; $isAdmin = $u && ($u['role']??'')==='admin'; ?>
<div class="detail">
  <div class="detail-cover"><div class="cover-title"><?= e($book['title']) ?></div></div>
  <div>
    <h1><?= e($book['title']) ?></h1>
    <div class="author"><?= e($book['author']) ?></div>
    <div class="meta-row">
      <span class="pill"><?= e(strtoupper($book['format'])) ?></span>
      <span class="pill"><?= e(bytes_human((int)$book['file_size'])) ?></span>
      <span class="pill"><?= (int)$book['view_count'] ?> views</span>
      <span class="pill"><?= (int)$book['download_count'] ?> downloads</span>
      <span class="pill">Added by <?= e($book['uploader_name'] ?? 'Unknown') ?></span>
    </div>
    <?php if (!empty($book['description'])): ?><div class="desc"><?= e($book['description']) ?></div><?php endif; ?>

    <?php if ($progress): ?>
      <div style="margin:var(--space-lg) 0;max-width:28rem">
        <div class="progress-track" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round(((float)$progress['progress'])*100) ?>"><div class="progress-fill" style="width:<?= round(((float)$progress['progress'])*100,1) ?>%"></div></div>
        <div class="progress-label"><?= round(((float)$progress['progress'])*100) ?>% complete<?= $progress['finished_at'] ? ' · Finished' : '' ?></div>
      </div>
    <?php endif; ?>

    <div class="actions">
      <?php if ($u): ?>
        <a class="btn" href="<?= e(base_url('/books/'.$book['id'].'/read')) ?>"><?= $progress ? 'Continue reading' : 'Read now' ?></a>
      <?php else: ?>
        <a class="btn" href="<?= e(base_url('/login')) ?>">Sign in to read</a>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?= e(base_url('/books/'.$book['id'].'/download')) ?>">Download</a>
      <?php if ($isOwner || $isAdmin): ?>
        <form method="post" action="<?= e(base_url('/books/'.$book['id'].'/delete')) ?>" onsubmit="return confirm('Delete this book? This cannot be undone.')">
          <?= csrf_field() ?><button class="btn btn-danger" type="submit">Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
