<div class="panel" style="max-width:760px;margin:0 auto">
  <div class="section-head" style="margin-bottom:var(--space-xl)">
    <div>
      <h1>Add a book</h1>
      <p>Upload a file to the library. Supported formats: PDF, EPUB, TXT, HTML, CBZ.</p>
    </div>
  </div>
  <form method="post" action="<?= e(base_url('/upload')) ?>" enctype="multipart/form-data" id="upload-form">
    <?= csrf_field() ?>
    <div class="field"><label for="book-file">Book file</label><input id="book-file" type="file" name="book" required accept=".pdf,.epub,.txt,.html,.htm,.cbz"></div>
    <div class="field"><label for="book-title">Title</label><input id="book-title" name="title" maxlength="200" placeholder="Leave blank to use the file name"></div>
    <div class="field"><label for="book-author">Author</label><input id="book-author" name="author" maxlength="200" placeholder="Unknown"></div>
    <div class="field"><label for="book-desc">Description</label><textarea id="book-desc" name="description" maxlength="4000" placeholder="Optional description"></textarea></div>
    <div id="upload-progress" style="display:none;margin:var(--space-md) 0">
      <div class="progress-track" id="upload-track" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="progress-fill" id="upload-bar" style="width:0%"></div></div>
      <div class="progress-label" id="upload-label" role="status" aria-live="polite">Uploading...</div>
    </div>
    <button class="btn" type="submit" id="upload-btn">Upload to library</button>
  </form>
</div>
<script>
document.getElementById('upload-form').addEventListener('submit', function(e){
  const form = e.target;
  const file = form.querySelector('input[type=file]').files[0];
  if (!file) return;
  e.preventDefault();
  const btn = document.getElementById('upload-btn');
  const wrap = document.getElementById('upload-progress');
  const bar = document.getElementById('upload-bar');
  const label = document.getElementById('upload-label');
  btn.disabled = true; btn.textContent = 'Uploading...'; wrap.style.display = 'block';
  const xhr = new XMLHttpRequest();
  xhr.open('POST', form.action);
  const track = document.getElementById('upload-track');
  xhr.upload.onprogress = function(ev){ if(ev.lengthComputable){ const pct = Math.round(ev.loaded/ev.total*100); bar.style.width=pct+'%'; track.setAttribute('aria-valuenow', String(pct)); label.textContent = 'Uploading ' + pct + '%'; } };
  xhr.onload = function(){ bar.style.width='100%'; track.setAttribute('aria-valuenow', '100'); label.textContent='Processing...'; if(xhr.status>=200 && xhr.status<400){ window.location = xhr.responseURL || <?= json_encode(base_url('/books')) ?>; } else { label.textContent='Upload failed. Please try again.'; btn.disabled=false; btn.textContent='Upload to library'; } };
  xhr.onerror = function(){ label.textContent='Network error during upload.'; btn.disabled=false; btn.textContent='Upload to library'; };
  xhr.send(new FormData(form));
});
</script>
