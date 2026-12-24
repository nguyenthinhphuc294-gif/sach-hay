<style>
#sh-welcome{width:min(550px,92vw);max-width:none;max-height:92dvh;border:0;padding:0;margin:auto;border-radius:22px;background:#fff6de;color:#123e34;box-shadow:0 20px 80px #061e2666;text-align:left}
#sh-welcome::backdrop{background:#051e2c88;backdrop-filter:blur(4px)}
#sh-welcome[open]{animation:sh-enter .32s ease-out}
#sh-welcome .sh-wrap{display:flex;align-items:center;position:relative;isolation:isolate;overflow:hidden;padding:32px 26px}
#sh-welcome .sh-art{position:absolute;right:0;top:0;width:43%;height:100%;z-index:-1;background:radial-gradient(circle at 66% 60%,#ffcb58 0 55%,transparent 55.5%)}
#sh-welcome img{position:absolute;top:23%;left:31%;height:57%;width:39%;border-radius:2px 5px 5px 2px;box-shadow:0 9px 17px #32180050}
#sh-welcome img:first-child{transform:translate(-55%,12%) rotate(-16deg)}
#sh-welcome img:nth-child(2){transform:translate(55%,10%) rotate(15deg)}
#sh-welcome img:last-child{transform:rotate(-4deg) scale(1.08)}
#sh-welcome small{font:800 11px/1.4 Arial,sans-serif;letter-spacing:1.8px;color:#a33a20}
#sh-welcome h2{font:bold 37px/1.1 Georgia,serif;margin:10px 0 22px;color:inherit;letter-spacing:-1px;text-transform:none}
#sh-welcome a{display:inline-block;padding:13px 20px;background:#104e40;border-radius:30px;color:white;font:bold 15px Arial,sans-serif;text-decoration:none}
#sh-welcome a:hover{background:#92371e}
#sh-welcome button{position:absolute;top:7px;right:7px;width:38px;height:38px;border:none;border-radius:50%;background:#fffdf5;color:#123e34;font:25px/1 Arial;cursor:pointer;padding:0}
#sh-welcome progress{display:block;width:100%;height:4px;border:none;appearance:none;background:#eedeb8}
#sh-welcome progress::-webkit-progress-bar{background:#eedeb8}
#sh-welcome progress::-webkit-progress-value{background:#cf5934}
#sh-welcome progress::-moz-progress-bar{background:#cf5934}
@keyframes sh-enter{from{opacity:0;transform:translateY(16px) scale(.96)}}
#sh-welcome button:focus-visible{outline:2px solid #104e40;outline-offset:1px}
@media(min-width:581px){#sh-welcome h2{font-size:34px}}
@media(max-width:580px){
 #sh-welcome{width:min(340px,90vw);text-align:center}
 #sh-welcome .sh-wrap{display:block;padding:178px 12px 22px}
 #sh-welcome .sh-art{height:175px;width:100%;background:radial-gradient(circle at 50% 100%,#ffcb58 0 54%,transparent 54.5%)}
 #sh-welcome img{height:118px;width:82px;left:calc(50% - 41px);top:29px}
 #sh-welcome h2{font-size:30px;margin:7px 0 15px}
}
@media(prefers-reduced-motion:reduce){#sh-welcome[open]{animation:none}}
</style>
<dialog id="sh-welcome" aria-labelledby="sh-welcome-title">
 <div class="sh-wrap">
  <div class="sh-art" aria-hidden="true">
   <?php foreach (['02','09','06'] as $welcomeCover): ?>
    <img alt="" data-src="/covers/about/book-<?= $welcomeCover ?>.webp">
   <?php endforeach ?>
  </div>
  <div>
   <small>✦ SÁCH HAY · HỘI SÁCH</small>
   <h2 id="sh-welcome-title">Sách tuyển chọn<br>Giá ưu đãi</h2>
   <a href="/books?sort=sale">Xem sách giảm giá →</a>
  </div>
  <button type="button" aria-label="Đóng và xem trang chủ" autofocus>×</button>
 </div>
 <progress max="5000" value="5000" aria-hidden="true"></progress>
</dialog>
<script nonce="<?= $e($cspNonce ?? '') ?>">
(() => {
 const box = document.getElementById('sh-welcome');
 const key = 'sachhay:welcome:fair';
 if (!box.showModal || location.hash || location.pathname !== '/') return;
 try { if (sessionStorage.getItem(key)) return; } catch {}
 box.querySelectorAll('img').forEach(img => img.src = img.dataset.src);
 box.showModal();
 try { sessionStorage.setItem(key, '1'); } catch {}
 const bar = box.querySelector('progress');
 const close = () => box.close();
 box.querySelector('button').onclick = close;
 box.onclick = e => { if (e.target === box || e.target.closest('a')) close(); };
 let last = performance.now();
 const timer = setInterval(() => {
   const now = performance.now();
   if (!document.hidden) bar.value = Math.max(0, bar.value - (now - last));
   last = now;
   if (!bar.value) close();
 }, 50);
 box.onclose = () => clearInterval(timer);
})();
</script>
