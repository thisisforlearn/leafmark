<div class="auth-wrap panel">
  <h1>Create account</h1>
  <p class="muted">Make an account to upload books, save reading progress, and earn badges.</p>
  <form method="post" action="<?= e(base_url('/register')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="reg-username">Username</label><input id="reg-username" name="username" required minlength="3" maxlength="32" autocomplete="username" pattern="[A-Za-z0-9_.-]+"></div>
    <div class="field"><label for="reg-email">Email (optional)</label><input id="reg-email" name="email" type="email" autocomplete="email"></div>
    <div class="field"><label for="reg-password">Password</label><input id="reg-password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
    <button class="btn" type="submit">Create account</button>
  </form>
  <p class="muted" style="margin-top:var(--space-lg);font-size:var(--text-small)">Already have an account? <a href="<?= e(base_url('/login')) ?>">Sign in</a>.</p>
</div>
