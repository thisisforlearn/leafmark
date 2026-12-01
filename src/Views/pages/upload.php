<div class="panel" style="max-width:760px;margin:0 auto">
  <div class="section-head"><div><h1 style="font-size:2.4rem">Upload a book</h1><p>Share a book with the library. Supported: PDF, EPUB, TXT, HTML, CBZ.</p></div></div>
  <form method="post" action="<?= e(base_url('/upload')) ?>" enctype="multipart/form-data" id="upload-form">
    <?= csrf_field() ?>
    <div class="field"><label>Book file</label><input type="file" name="book" required accept=".pdf,.epub,.txt,.html,.htm,.cbz"></div>
    <div class="field"><label>Title</label><input name="title" maxlength="200" placeholder="Leave blank to use filename"></div>
    <div class="field"><label>Author</label><input name="author" maxlength="200" placeholder="Unknown"></div>
    <div class="field"><label>Description</label><textarea name="description" maxlength="4000" placeholder="Optional description"></textarea></div>
    <div id="upload-progress" style="display:none;margin:16px 0">
      <div class="progress-track"><div class="progress-fill" id="upload-bar" style="width:0%"></div></div>
      <div class="progress-label" id="upload-label">Uploading...</div>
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
  xhr.upload.onprogress = function(ev){ if(ev.lengthComputable){ const pct = Math.round(ev.loaded/ev.total*100); bar.style.width=pct+'%'; label.textContent = 'Uploading... '+pct+'%'; } };
  xhr.onload = function(){ bar.style.width='100%'; label.textContent='Processing...'; if(xhr.status>=200 && xhr.status<400){ window.location = xhr.responseURL || '<?= e(base_url('/books')) ?>'; } else { label.textContent='Upload failed.'; btn.disabled=false; btn.textContent='Upload to library'; } };
  xhr.onerror = function(){ label.textContent='Network error.'; btn.disabled=false; btn.textContent='Upload to library'; };
  xhr.send(new FormData(form));
});
</script>
