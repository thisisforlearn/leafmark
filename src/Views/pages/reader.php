<?php
$fmt = strtolower($book['format']);
$fileUrl = base_url('/books/' . $book['id'] . '/file');
$progressPct = $progress ? round((float)$progress['progress'] * 100, 1) : 0;
$location = $progress['location'] ?? '';
?>
<div class="reader-shell">
  <div class="reader-top">
    <div>
      <a href="<?= e(base_url('/books/'.$book['id'])) ?>" class="dim" style="font-size:var(--text-small);text-decoration:none">Back to book</a>
      <h2><?= e($book['title']) ?></h2>
      <div class="muted" style="font-size:var(--text-small)"><?= e($book['author']) ?> · <?= e(strtoupper($fmt)) ?></div>
    </div>
    <div>
      <div class="progress-track" id="read-progress-track" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round($progressPct) ?>"><div class="progress-fill" id="read-progress" style="width:<?= $progressPct ?>%"></div></div>
      <div class="progress-label" id="read-progress-label"><?= $progressPct ?>% complete</div>
    </div>
  </div>

  <div class="reader-frame" id="reader-frame">
    <?php if ($fmt === 'txt'): ?>
      <pre class="txt-reader" id="txt-reader" tabindex="0" role="region" aria-label="Book text">Loading...</pre>
    <?php elseif ($fmt === 'html' || $fmt === 'htm'): ?>
      <iframe id="html-reader" class="html-reader" sandbox="" title="Book content" style="width:100%;min-height:72vh;border:0;background:var(--color-paper)"></iframe>
    <?php elseif ($fmt === 'cbz'): ?>
      <div class="cbz-reader" id="cbz-reader" tabindex="0" role="region" aria-label="Comic pages"><div class="muted">Loading comic...</div></div>
    <?php elseif ($fmt === 'epub'): ?>
      <div id="epub-viewer" style="height:72vh;overflow:hidden;background:var(--color-paper)"></div>
    <?php elseif ($fmt === 'pdf'): ?>
      <div id="pdf-viewer" tabindex="0" role="region" aria-label="PDF pages" style="height:72vh;overflow:auto;background:var(--color-paper);padding:16px;text-align:center"></div>
    <?php else: ?>
      <div class="empty"><h3>Preview not available</h3><p>Download the file to read it.</p></div>
    <?php endif; ?>
  </div>
  <noscript><div class="empty" style="margin-top:var(--space-md)"><h3>JavaScript required</h3><p>This reader needs JavaScript. You can still download the file.</p><a class="btn btn-small" href="<?= e(base_url('/books/'.$book['id'].'/download')) ?>">Download</a></div></noscript>

  <div class="reader-controls">
    <?php if ($fmt === 'epub'): ?>
      <button class="btn btn-small btn-ghost" id="epub-prev" type="button">Previous</button>
      <button class="btn btn-small btn-ghost" id="epub-next" type="button">Next</button>
    <?php endif; ?>
    <?php if ($fmt === 'pdf'): ?>
      <button class="btn btn-small btn-ghost" id="pdf-prev" type="button">Previous</button>
      <span class="reader-status" id="pdf-page">Page</span>
      <button class="btn btn-small btn-ghost" id="pdf-next" type="button">Next</button>
    <?php endif; ?>
    <span class="reader-status" id="save-status" role="status" aria-live="polite">Progress saves automatically.</span>
  </div>
</div>

<script>
const BOOK = {id: <?= (int)$book['id'] ?>, format: <?= json_encode($fmt) ?>, fileUrl: <?= json_encode($fileUrl) ?>, csrf: <?= json_encode(csrf_token()) ?>, progress: <?= (float)($progress['progress'] ?? 0) ?>, location: <?= json_encode($location) ?>};
const baseUrl = <?= json_encode(base_url('')) ?>;
function saveProgress(progress, location, seconds) {
  const fd = new FormData();
  fd.append('csrf', BOOK.csrf); fd.append('book_id', BOOK.id); fd.append('progress', String(progress)); fd.append('location', location||''); fd.append('seconds', String(seconds||0));
  fetch(baseUrl + '/api/progress', {method:'POST', body:fd, credentials:'same-origin'}).then(r=>r.json()).then(d=>{
    if(d.ok){ const pct = Math.round(progress*100); document.getElementById('save-status').textContent = 'Saved ' + pct + '%'; 
      document.getElementById('read-progress').style.width = pct+'%';
      document.getElementById('read-progress-label').textContent = pct+'% complete';
      const track = document.getElementById('read-progress-track'); if(track) track.setAttribute('aria-valuenow', String(pct));
    }
  }).catch(()=>{ document.getElementById('save-status').textContent = 'Save failed (offline?)'; });
}
let lastSave = 0, pendingSeconds = 0;
setInterval(()=>{ pendingSeconds += 15; }, 15000);
function maybeSave(progress, location, force){ const now=Date.now(); if(force || now-lastSave>15000){ lastSave=now; const s=pendingSeconds; pendingSeconds=0; saveProgress(progress, location, s); } }
window.addEventListener('beforeunload', ()=>{ if(pendingSeconds>0) saveProgress(BOOK.progress, BOOK.location, pendingSeconds); });
</script>

<?php if ($fmt === 'txt'): ?>
<script>
fetch(BOOK.fileUrl).then(r=>r.text()).then(t=>{ const el=document.getElementById('txt-reader'); el.textContent=t; const total=t.length; function upd(){ const st=el.scrollTop, h=el.scrollHeight-el.clientHeight; BOOK.progress=h>0?Math.min(1,st/h):1; maybeSave(BOOK.progress,'scroll:'+Math.floor(st),false);} el.addEventListener('scroll',upd); if(BOOK.location.startsWith('scroll:')){ el.scrollTop=parseInt(BOOK.location.split(':')[1]||'0'); } upd(); setInterval(()=>maybeSave(BOOK.progress,BOOK.location||('scroll:'+Math.floor(el.scrollTop)),true),30000); });
</script>
<?php elseif ($fmt === 'html' || $fmt === 'htm'): ?>
<script>
document.getElementById('html-reader').src = BOOK.fileUrl;
setTimeout(()=>maybeSave(1,'opened',30), 5000);
</script>
<?php elseif ($fmt === 'cbz'): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
fetch(BOOK.fileUrl).then(r=>r.arrayBuffer()).then(buf=>JSZip.loadAsync(buf)).then(zip=>{
  const names = Object.keys(zip.files).filter(n=>!zip.files[n].dir && /\.(jpe?g|png|gif|webp)$/i.test(n)).sort((a,b)=>a.localeCompare(b,undefined,{numeric:true,sensitivity:'base'}));
  const root=document.getElementById('cbz-reader'); root.innerHTML='';
  let loaded=0;
  names.forEach((name,i)=>{
    zip.files[name].async('blob').then(blob=>{ const url=URL.createObjectURL(blob); const img=document.createElement('img'); img.loading='lazy'; img.alt='Page '+(i+1); img.src=url; img.dataset.idx=i; root.appendChild(img); loaded++; if(loaded===names.length){ const imgs=[...root.querySelectorAll('img')].sort((a,b)=>a.dataset.idx-b.dataset.idx); root.innerHTML=''; imgs.forEach(im=>root.appendChild(im)); }
      const obs=new IntersectionObserver(entries=>{ entries.forEach(en=>{ if(en.isIntersecting){ BOOK.progress=Math.max(BOOK.progress,(i+1)/names.length); maybeSave(BOOK.progress,'page:'+i,false); }}); },{root,threshold:0.5}); obs.observe(img);
    });
  });
  setInterval(()=>maybeSave(BOOK.progress,BOOK.location,true),30000);
});
</script>
<?php elseif ($fmt === 'epub'): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/epubjs/dist/epub.min.js"></script>
<script>
const book = ePub(BOOK.fileUrl);
const rendition = book.renderTo('epub-viewer', {width:'100%', height:'100%', spread:'none', flow:'paginated'});
const saved = BOOK.location && !BOOK.location.startsWith('scroll:') ? BOOK.location : undefined;
rendition.display(saved).catch(()=>rendition.display());
const cs = getComputedStyle(document.documentElement);
const rBg = cs.getPropertyValue('--color-paper').trim() || '#211c17';
const rInk = cs.getPropertyValue('--color-ink').trim() || '#efe8dd';
const rAccent = cs.getPropertyValue('--color-accent').trim() || '#b8862d';
rendition.themes.default({ body: { background: rBg + ' !important', color: rInk + ' !important', 'font-family':'Georgia, serif !important', 'line-height':'1.7 !important', padding:'24px !important' }, p: { color: rInk + ' !important' }, a: { color: rAccent + ' !important' }});
document.getElementById('epub-prev').onclick=()=>rendition.prev();
document.getElementById('epub-next').onclick=()=>rendition.next();
book.ready.then(()=>book.locations.generate(1024)).then(()=>{
  rendition.on('relocated', loc=>{
    BOOK.location = loc.start.cfi;
    try { BOOK.progress = book.locations.percentageFromCfi(loc.start.cfi) || BOOK.progress; } catch(e) {}
    maybeSave(BOOK.progress, BOOK.location, false);
  });
});
setInterval(()=>maybeSave(BOOK.progress, BOOK.location, true),30000);
</script>
<?php elseif ($fmt === 'pdf'): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
let pdfDoc=null, pageNum = Math.max(1, parseInt((BOOK.location||'').replace('page:','')||'1'));
const container = document.getElementById('pdf-viewer');
function renderPage(num){ pdfDoc.getPage(num).then(page=>{ const viewport=page.getViewport({scale:1.4}); const canvas=document.createElement('canvas'); const ctx=canvas.getContext('2d'); canvas.height=viewport.height; canvas.width=viewport.width; canvas.style.maxWidth='100%'; canvas.style.height='auto'; container.innerHTML=''; container.appendChild(canvas); page.render({canvasContext:ctx,viewport}); document.getElementById('pdf-page').textContent='Page '+num+' / '+pdfDoc.numPages; BOOK.progress=num/pdfDoc.numPages; BOOK.location='page:'+num; maybeSave(BOOK.progress,BOOK.location,false); }); }
pdfjsLib.getDocument(BOOK.fileUrl).promise.then(pdf=>{ pdfDoc=pdf; if(pageNum>pdf.numPages) pageNum=1; renderPage(pageNum); });
document.getElementById('pdf-prev').onclick=()=>{ if(pageNum<=1) return; pageNum--; renderPage(pageNum); };
document.getElementById('pdf-next').onclick=()=>{ if(!pdfDoc||pageNum>=pdfDoc.numPages) return; pageNum++; renderPage(pageNum); };
setInterval(()=>maybeSave(BOOK.progress,BOOK.location,true),30000);
</script>
<?php endif; ?>
