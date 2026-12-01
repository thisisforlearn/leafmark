<div class="section-head" style="padding-top:var(--space-md)">
  <div>
    <h1>Library</h1>
    <p>Every book in the collection, searchable by title, author, or description.</p>
  </div>
  <?php if (current_user()): ?><a class="btn" href="<?= e(base_url('/upload')) ?>">Add a book</a><?php endif; ?>
</div>
<form class="search-bar" method="get" action="<?= e(base_url('/books')) ?>" style="margin-bottom:var(--space-xl)">
  <input type="search" name="q" placeholder="Search the library" value="<?= e($q) ?>" aria-label="Search books">
  <button class="btn" type="submit">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e(base_url('/books')) ?>">Clear</a><?php endif; ?>
</form>
<?php if (!$books): ?>
  <div class="empty"><h3>No books found</h3><p>Try a different search, or add a new book.</p></div>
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
