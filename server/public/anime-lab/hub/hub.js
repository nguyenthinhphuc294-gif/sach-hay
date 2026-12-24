/* ==========================================================================
   ANIME LAB HUB — STRICT SERIES FILTERING, HOVER VIDEO PREVIEWS & ADD-TO-CART
   ========================================================================== */
(function () {
    'use strict';

    const cfgEl = document.getElementById('sachhay-hub-config');
    let cfg = { csrf: '', cartCount: 0 };
    try {
        if (cfgEl) cfg = JSON.parse(cfgEl.textContent || '{}');
    } catch (_) {}

    let cartCount = Number(cfg.cartCount || 0);
    const cartBadges = document.querySelectorAll('[data-hub-cart-count]');

    // 1. Series pill filter: filters BOTH top world cards AND dedicated per-series book shelves
    const pills = document.querySelectorAll('[data-hub-filter]');
    const tiles = document.querySelectorAll('.alhub-tile[data-series]');
    const shelves = document.querySelectorAll('.alhub-shelf[data-shelf-series]');

    const picker = document.querySelector('#pickSeries');
    const search = document.querySelector('#findSeries');
    const fold = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g,'d').trim();
    const family = key => ({'dragon-ball-super':'dragon-ball','doraemon-long':'doraemon'}[key] || key);
    const index = Array.from(shelves, shelf => ({
        shelf, key:shelf.dataset.shelfSeries,
        text:fold(shelf.querySelector('.alhub-shelf-head').textContent)
    }));
    function apply(key, query='', grouped=false) {
        let count=0;
        pills.forEach(p=>{
            const active=!query && p.dataset.hubFilter===key;
            p.classList.toggle('is-active',active);
            p.setAttribute('aria-pressed',String(active));
        });
        tiles.forEach(tile=>tile.hidden=!!query || (key!=='all' && tile.dataset.series!==family(key)));
        document.querySelector('#scenes').hidden=![...tiles].some(t=>!t.hidden);
        for(const item of index){
            const match=(key==='all'||key==='arena'||(grouped?family(item.key):item.key)===key) && item.text.includes(query);
            item.shelf.hidden=!match;
            if(match) count++;
        }
        document.querySelector('#noSeries').hidden=count!==0;
        for(const opt of picker.options) opt.hidden=opt.value!=='all' && !index.some(i=>i.key===opt.value && i.text.includes(query));
    }
    search.addEventListener('input',()=>{picker.value='all';apply('all',fold(search.value))});
    picker.addEventListener('change',()=>{
        search.value='';apply(picker.value);
        if(picker.value!=='all') document.querySelector('#tu-truyen-theo-bo').scrollIntoView({behavior:'smooth'});
    });
    pills.forEach(p=>p.addEventListener('click',()=>{
        search.value='';picker.value='all';apply(p.dataset.hubFilter,'',true);
    }));
    for(const img of document.querySelectorAll('.alhub-book-thumb img')){
        const fallback=()=>{
            if(img.hidden)return;
            img.hidden=true;
            const title=document.createElement('span');
            title.className='series-cover-text';title.textContent=img.alt;
            img.after(title);
        };
        img.addEventListener('error',fallback,{once:true});
        if(img.complete && !img.naturalWidth)fallback();
    }

    // 2. Hover-to-preview video activation (lazy attaches src on first hover)
    tiles.forEach(tile => {
        const video = tile.querySelector('.alhub-tile-video');
        if (!video) return;

        const startPreview = () => {
            const src = video.getAttribute('data-preview-src');
            if (src && !video.getAttribute('src')) {
                video.setAttribute('src', src);
                video.load();
            }
            tile.classList.add('is-playing');
            const p = video.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
        };

        const stopPreview = () => {
            tile.classList.remove('is-playing');
            try {
                video.pause();
            } catch (_) {}
        };

        tile.addEventListener('mouseenter', startPreview);
        tile.addEventListener('focus', startPreview);
        tile.addEventListener('mouseleave', stopPreview);
        tile.addEventListener('blur', stopPreview);
    });

    // 3. Quick Add-to-Cart on Dedicated Series Shelves
    document.querySelectorAll('[data-hub-buy]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const bookId = btn.getAttribute('data-hub-buy');
            if (!bookId || !cfg.csrf) return;
            const orig = btn.textContent;
            btn.disabled = true;
            btn.textContent = '...';
            try {
                const body = new URLSearchParams({
                    csrf: cfg.csrf,
                    action: 'add',
                    book: bookId,
                    quantity: '1'
                });
                const res = await fetch('/cart', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-SachHay-Request': '1',
                        Accept: 'application/json'
                    },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json().catch(() => null);
                cartCount = (data && typeof data.cartCount === 'number') ? data.cartCount : (cartCount + 1);
                cartBadges.forEach(b => { b.textContent = String(cartCount); });
                btn.textContent = 'Đã thêm ✓';
                setTimeout(() => {
                    btn.textContent = orig;
                    btn.disabled = false;
                }, 1300);
            } catch (_) {
                btn.textContent = 'Lỗi';
                btn.disabled = false;
            }
        });
    });
})();

// Mount one shelf player at a time, including after filtering.
(() => {
    const panels = [...document.querySelectorAll('.shelf-cinema')];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let active, timer;
    function play(panel) {
        if (active === panel) return;
        if (active) {
            active.querySelector('video,iframe')?.remove();
            active.querySelector('button').textContent = 'Phát video';
        }
        active = panel;
        if (!panel) return;
        const {clip, yt, name} = panel.dataset;
        const media = document.createElement(clip ? 'video' : 'iframe');
        if (clip) {
            media.muted = media.loop = media.playsInline = media.controls = true;
            media.src = clip;
        } else {
            media.allow = 'autoplay; fullscreen; encrypted-media';
            media.title = name;
            media.referrerPolicy = 'strict-origin-when-cross-origin';
            media.src = 'https://www.youtube-nocookie.com/embed/'+yt+'?autoplay=1&mute=1&playsinline=1&loop=1&playlist='+yt+'&rel=0';
        }
        panel.querySelector('.shelf-screen').append(media);
        panel.querySelector('button').textContent = 'Dừng video';
        if (clip) media.play().catch(() => { if (active === panel) play(null); });
    }
    const visible = new Map();
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.intersectionRatio < .45) visible.delete(entry.target);
            else visible.set(entry.target, entry.intersectionRatio);
        }
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (visible.has(active)) return;
            const next = [...visible].sort((a,b)=>b[1]-a[1])[0]?.[0];
            play(next && !reduced.matches && !next.dataset.stopped ? next : null);
        }, 250);
    }, {threshold:[0,.45,.75,1]});
    for (const panel of panels) {
        observer.observe(panel);
        panel.querySelector('button').onclick = () => {
            panel.dataset.stopped = active === panel ? '1' : '';
            play(active === panel ? null : panel);
        };
    }
})();
