<div class="section-head">
  <div>
    <h1 style="font-size:clamp(2rem,4vw,3rem)">Library</h1>
    <p>Search and explore every book in the collection.</p>
  </div>
  <?php if (current_user()): ?><a class="btn" href="<?= e(base_url('/upload')) ?>">Upload book</a><?php endif; ?>
</div>
<form class="search-bar" method="get" action="<?= e(base_url('/books')) ?>">
  <input type="search" name="q" placeholder="Search by title, author, or description..." value="<?= e($q) ?>" autofocus>
  <button class="btn" type="submit">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e(base_url('/books')) ?>">Clear</a><?php endif; ?>
</form>
<?php if (!$books): ?>
  <div class="empty"><h3>No books found</h3><p>Try a different search, or upload a new book.</p></div>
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
