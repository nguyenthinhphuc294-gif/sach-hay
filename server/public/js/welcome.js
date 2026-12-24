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
