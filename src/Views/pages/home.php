<section class="page-intro">
  <div>
    <h1>A private shelf, kept close.</h1>
    <p>Leafmark is your self-hosted library for storing, reading, and sharing books. Upload files, keep your place, and build a reading record that stays on your own server.</p>
    <div class="hero-actions">
      <a class="btn" href="<?= e(base_url('/books')) ?>">Browse the library</a>
      <?php if (current_user()): ?>
        <a class="btn btn-ghost" href="<?= e(base_url('/upload')) ?>">Add a book</a>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(base_url('/register')) ?>">Create account</a>
      <?php endif; ?>
    </div>
  </div>
  <aside class="hero-note" aria-label="Library summary">
    <p>This catalog is live from your database. No sample numbers, no placeholder shelves.</p>
    <dl>
      <div><dt>Books</dt><dd><?= (int)$stats['books'] ?></dd></div>
      <div><dt>Readers</dt><dd><?= (int)$stats['users'] ?></dd></div>
      <div><dt>Reading trails</dt><dd><?= (int)$stats['reads'] ?></dd></div>
    </dl>
  </aside>
</section>

<section class="section">
  <div class="section-head">
    <div>
      <h2>Recently added</h2>
      <p>The latest books in the collection.</p>
    </div>
    <form class="search-bar" method="get" action="<?= e(base_url('/books')) ?>">
      <input type="search" name="q" placeholder="Search title, author, or description" value="<?= e($q) ?>" aria-label="Search books">
      <button class="btn btn-small" type="submit">Search</button>
    </form>
  </div>
  <?php if (!$books): ?>
    <div class="empty"><h3>No books yet</h3><p>The first upload will appear here.</p></div>
  <?php else: ?>
    <div class="book-list">
      <?php foreach ($books as $b): ?>
        <a class="book-card" href="<?= e(base_url('/books/' . $b['id'])) ?>">
          <div class="book-main">
            <div class="book-kicker">Added by <?= e($b['uploader_name'] ?? 'Unknown') ?></div>
            <div class="book-title"><?= e($b['title']) ?></div>
            <div class="book-author"><?= e($b['author']) ?></div>
            <?php if (!empty($b['description'])): ?><div class="book-desc"><?= e(mb_strimwidth((string)$b['description'], 0, 140, '…', 'UTF-8')) ?></div><?php endif; ?>
          </div>
          <div class="book-side">
            <span class="book-format"><?= e(strtoupper($b['format'])) ?></span>
            <span><?= e(bytes_human((int)$b['file_size'])) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
