<div class="section-head">
  <div><h1 style="font-size:2.6rem">Admin</h1><p>Manage users, books, and library health.</p></div>
</div>
<div class="stat-cards">
  <div class="stat-card"><div class="v"><?= (int)$stats['users'] ?></div><div class="k">Users</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['books'] ?></div><div class="k">Books</div></div>
  <div class="stat-card"><div class="v"><?= e(bytes_human((int)$stats['storage'])) ?></div><div class="k">Storage</div></div>
  <div class="stat-card"><div class="v"><?= (int)$stats['reads'] ?></div><div class="k">Reading trails</div></div>
</div>

<div class="panel" style="margin:24px 0">
  <h3 style="margin-bottom:16px">Users</h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= e($u['username']) ?></strong><div class="dim" style="font-size:.78rem"><?= e($u['email'] ?? '') ?></div></td>
        <td><?= e($u['role']) ?></td>
        <td><?= (int)$u['is_active'] ? 'active' : 'disabled' ?></td>
        <td class="dim"><?= e($u['created_at']) ?></td>
        <td style="display:flex;gap:8px;flex-wrap:wrap">
          <form method="post" action="<?= e(base_url('/admin/users/'.$u['id'].'/role')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="role" value="<?= $u['role']==='admin'?'user':'admin' ?>"><button class="btn btn-small btn-ghost" type="submit"><?= $u['role']==='admin'?'Make user':'Make admin' ?></button></form>
          <form method="post" action="<?= e(base_url('/admin/users/'.$u['id'].'/toggle')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-small btn-ghost" type="submit"><?= (int)$u['is_active']?'Disable':'Enable' ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="panel">
  <h3 style="margin-bottom:16px">Recent books</h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Title</th><th>Author</th><th>Format</th><th>Size</th><th>Uploader</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($books as $b): ?>
      <tr>
        <td><a href="<?= e(base_url('/books/'.$b['id'])) ?>"><?= e($b['title']) ?></a></td>
        <td class="muted"><?= e($b['author']) ?></td>
        <td><?= e(strtoupper($b['format'])) ?></td>
        <td class="dim"><?= e(bytes_human((int)$b['file_size'])) ?></td>
        <td class="dim"><?= e($b['uploader_name'] ?? 'Unknown') ?></td>
        <td><form method="post" action="<?= e(base_url('/books/'.$b['id'].'/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete book?')"><?= csrf_field() ?><button class="btn btn-small btn-danger" type="submit">Delete</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
