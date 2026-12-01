<section class="hero">
  <div>
    <h1>Your books,<br><span style="color:var(--accent-2)">kept close.</span></h1>
    <p>Leafmark is a self-hosted library for reading, collecting, and sharing books. Upload your collection, read in the browser, track progress, and earn badges as you go.</p>
    <div class="hero-actions">
      <a class="btn" href="<?= e(base_url('/books')) ?>">Browse library</a>
      <?php if (current_user()): ?>
        <a class="btn btn-ghost" href="<?= e(base_url('/upload')) ?>">Upload a book</a>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(base_url('/register')) ?>">Create account</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-stats">
    <div class="stat"><div class="stat-value"><?= (int)$stats['books'] ?></div><div class="stat-label">Books</div></div>
    <div class="stat"><div class="stat-value"><?= (int)$stats['users'] ?></div><div class="stat-label">Readers</div></div>
    <div class="stat"><div class="stat-value"><?= (int)$stats['reads'] ?></div><div class="stat-label">Reading trails</div></div>
  </div>
</section>

<section>
  <div class="section-head">
    <div>
      <h2>Recently added</h2>
      <p>Fresh arrivals in the library.</p>
    </div>
    <form class="search-bar" method="get" action="<?= e(base_url('/books')) ?>" style="margin:0">
      <input type="search" name="q" placeholder="Search title, author, description..." value="<?= e($q) ?>">
      <button class="btn btn-small" type="submit">Search</button>
    </form>
  </div>
  <?php if (!$books): ?>
    <div class="empty"><h3>The shelves are empty</h3><p>Upload the first book to get started.</p></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($books as $b): ?>
        <a class="book-card" href="<?= e(base_url('/books/' . $b['id'])) ?>">
          <div class="book-cover">
            <span class="cover-format"><?= e(strtoupper($b['format'])) ?></span>
            <div class="cover-title"><?= e($b['title']) ?></div>
          </div>
          <div class="book-body">
            <div class="book-title"><?= e($b['title']) ?></div>
            <div class="book-author"><?= e($b['author']) ?></div>
            <div class="book-meta"><span><?= e($b['uploader_name'] ?? 'Unknown') ?></span><span><?= e(bytes_human((int)$b['file_size'])) ?></span></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
