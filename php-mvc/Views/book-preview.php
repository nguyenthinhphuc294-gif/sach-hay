<style>
.book-card .sh-preview-eye{position:absolute;top:10px;right:10px;z-index:2;display:grid;place-items:center;width:40px;height:40px;padding:0;border-radius:50%;background:white;color:var(--red,#c62828);border:1px solid #ddd}
#sh-preview{position:fixed;inset:0;margin:auto;width:min(580px,92vw);max-height:85dvh;overflow:auto;border:0;border-radius:16px;padding:24px;color:inherit}
#sh-preview::backdrop{background:#20151799}
#sh-preview header{display:flex;align-items:center;justify-content:space-between;gap:1rem}
#sh-preview header button{min-width:40px;font-size:20px}
#sh-preview img{display:block;max-width:100%;height:clamp(120px,25vh,220px);object-fit:contain;margin:12px auto}
#sh-preview h2{margin:.6rem 0}
#sh-preview a{color:var(--red,#c62828);font-weight:bold;text-decoration:underline}
</style>
<dialog id="sh-preview" aria-labelledby="sh-preview-title">
<header><strong>Xem nhanh sách</strong><button type="button" aria-label="Đóng xem nhanh" autofocus>×</button></header>
<img alt=""><h2 id="sh-preview-title"></h2><p class="muted"></p><strong class="price"></strong><p data-summary></p><a>Xem chi tiết sách →</a>
</dialog>
<script>
(() => {
 const dialog = document.querySelector('#sh-preview');
 let opener;
 document.addEventListener('click', event => {
   const trigger = event.target.closest('.book-card > a, .sh-preview-eye');
   if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
   const card = trigger.closest('.book-card'), link = card.querySelector('a'), eye = card.querySelector('.sh-preview-eye');
   if (!eye || !dialog.showModal) return;
   event.preventDefault();
   opener = trigger;
   dialog.querySelector('h2').textContent = card.querySelector('h3').textContent;
   dialog.querySelector('img').src = link.querySelector('img').src;
   dialog.querySelector('.muted').textContent = card.querySelector('.book-byline').textContent;
   dialog.querySelector('.price').textContent = card.querySelector('.price').textContent;
   dialog.querySelector('[data-summary]').textContent = eye.dataset.description;
   dialog.querySelector('a').href = link.href;
   dialog.showModal(); dialog.scrollTop = 0;
 });
 dialog.querySelector('button').onclick = () => dialog.close();
 dialog.addEventListener('close', () => opener?.focus({preventScroll:true}));
})();
</script>
