<div class="auth-wrap panel">
  <h1>Sign in</h1>
  <p class="muted">Sign in to read, track progress, and add books.</p>
  <form method="post" action="<?= e(base_url('/login')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="login-username">Username</label><input id="login-username" name="username" required autocomplete="username"></div>
    <div class="field"><label for="login-password">Password</label><input id="login-password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn" type="submit">Sign in</button>
  </form>
  <p class="muted" style="margin-top:var(--space-lg);font-size:var(--text-small)">No account? <a href="<?= e(base_url('/register')) ?>">Create one</a>.</p>
</div>
