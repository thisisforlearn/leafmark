<div class="auth-wrap panel">
  <h1>Join Leafmark</h1>
  <p class="muted">Create an account to upload books, track reading, and collect badges.</p>
  <form method="post" action="<?= e(base_url('/register')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label>Username</label><input name="username" required minlength="3" maxlength="32" autocomplete="username" pattern="[A-Za-z0-9_.-]+"></div>
    <div class="field"><label>Email (optional)</label><input name="email" type="email" autocomplete="email"></div>
    <div class="field"><label>Password</label><input name="password" type="password" required minlength="8" autocomplete="new-password"></div>
    <button class="btn" type="submit">Create account</button>
  </form>
  <p class="muted" style="margin-top:20px;font-size:.9rem">Already have an account? <a href="<?= e(base_url('/login')) ?>">Sign in</a>.</p>
</div>
