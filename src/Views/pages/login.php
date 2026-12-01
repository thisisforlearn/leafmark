<div class="auth-wrap panel">
  <h1>Welcome back</h1>
  <p class="muted">Sign in to read, track progress, and earn badges.</p>
  <form method="post" action="<?= e(base_url('/login')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label>Username</label><input name="username" required autocomplete="username"></div>
    <div class="field"><label>Password</label><input name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn" type="submit">Sign in</button>
  </form>
  <p class="muted" style="margin-top:20px;font-size:.9rem">No account? <a href="<?= e(base_url('/register')) ?>">Create one</a>.</p>
</div>
