<?php
$user = current_user();
$ok = flash('ok'); $err = flash('error');
$title = $title ?? 'Leafmark';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Leafmark</title>
  <meta name="theme-color" content="#12100e">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('/assets/css/app.css')) ?>">
</head>
<body>
<div class="ambient"></div>
<header class="site-header">
  <a class="brand" href="<?= e(base_url('/')) ?>">
    <span class="brand-mark">▤</span>
    <span class="brand-name">Leafmark</span>
  </a>
  <nav class="nav">
    <a href="<?= e(base_url('/books')) ?>">Library</a>
    <a href="<?= e(base_url('/leaderboard')) ?>">Leaderboard</a>
    <?php if ($user): ?>
      <a href="<?= e(base_url('/upload')) ?>">Upload</a>
      <a href="<?= e(base_url('/profile')) ?>">Profile</a>
      <?php if (($user['role'] ?? '') === 'admin'): ?><a href="<?= e(base_url('/admin')) ?>">Admin</a><?php endif; ?>
      <form method="post" action="<?= e(base_url('/logout')) ?>" class="inline-form"><?= csrf_field() ?><button class="nav-btn">Sign out</button></form>
    <?php else: ?>
      <a href="<?= e(base_url('/login')) ?>">Sign in</a>
      <a class="btn btn-small" href="<?= e(base_url('/register')) ?>">Join</a>
    <?php endif; ?>
  </nav>
</header>
<main class="shell">
  <?php if ($ok): ?><div class="flash flash-ok"><?= e($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer class="site-footer">
  <div>Leafmark · self-hosted library · GPL-3.0</div>
  <div>Author: Vaibhav · <a href="https://github.com/thisisforlearn/Leafmark" target="_blank" rel="noopener">GitHub</a> · <a href="https://gitlab.com/neko-meow/leafmark" target="_blank" rel="noopener">GitLab</a></div>
</footer>
<script src="<?= e(base_url('/assets/js/app.js')) ?>"></script>
</body>
</html>
