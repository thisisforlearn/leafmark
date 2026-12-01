<div class="section-head" style="padding-top:var(--space-md)">
  <div><h1>Admin</h1><p>Manage users, books, and library health.</p></div>
</div>
<div class="stat-cards">
  <div class="stat-card"><div class="v"><?= (int)$stats['users'] ?></div><div class="k">Users</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['books'] ?></div><div class="k">Books</div></div>
  <div class="stat-card"><div class="v"><?= e(bytes_human((int)$stats['storage'])) ?></div><div class="k">Storage</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['reads'] ?></div><div class="k">Reading trails</div></div>
</div>

<div class="panel" style="margin:var(--space-xl) 0">
  <h3 style="margin-bottom:var(--space-lg)">Users</h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$users): ?><tr><td colspan="5" class="muted">No users found.</td></tr><?php endif; ?>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= e($u['username']) ?></strong><div class="dim"><?= e($u['email'] ?? '') ?></div></td>
        <td><?= e($u['role']) ?></td>
        <td><?= (int)$u['is_active'] ? 'active' : 'disabled' ?></td>
        <td class="dim"><?= e($u['created_at']) ?></td>
        <td><div style="display:flex;gap:var(--space-xs);flex-wrap:wrap">
          <form method="post" action="<?= e(base_url('/admin/users/'.$u['id'].'/role')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="role" value="<?= $u['role']==='admin'?'user':'admin' ?>"><button class="btn btn-small btn-ghost" type="submit" aria-label="<?= $u['role']==='admin'?'Make '.e($u['username']).' a user':'Make '.e($u['username']).' an admin' ?>"><?= $u['role']==='admin'?'Make user':'Make admin' ?></button></form>
          <form method="post" action="<?= e(base_url('/admin/users/'.$u['id'].'/toggle')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-small btn-ghost" type="submit" aria-label="<?= (int)$u['is_active']?'Disable user '.e($u['username']):'Enable user '.e($u['username']) ?>"><?= (int)$u['is_active']?'Disable':'Enable' ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="panel">
  <h3 style="margin-bottom:var(--space-lg)">Recent books</h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Title</th><th>Author</th><th>Format</th><th>Size</th><th>Uploader</th><th>Action</th></tr></thead>
    <tbody>
    <?php if (!$books): ?><tr><td colspan="6" class="muted">No books uploaded yet.</td></tr><?php endif; ?>
    <?php foreach ($books as $b): ?>
      <tr>
        <td><a href="<?= e(base_url('/books/'.$b['id'])) ?>" style="color:var(--color-ink);text-decoration:none"><?= e($b['title']) ?></a></td>
        <td class="muted"><?= e($b['author']) ?></td>
        <td><?= e(strtoupper($b['format'])) ?></td>
        <td class="dim"><?= e(bytes_human((int)$b['file_size'])) ?></td>
        <td class="dim"><?= e($b['uploader_name'] ?? 'Unknown') ?></td>
        <td><form method="post" action="<?= e(base_url('/books/'.$b['id'].'/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete this book?')"><?= csrf_field() ?><button class="btn btn-small btn-danger" type="submit" aria-label="Delete book <?= e($b['title']) ?>">Delete</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
