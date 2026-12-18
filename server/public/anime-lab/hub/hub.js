/* ==========================================================================
   ANIME LAB HUB — FILTERING, HOVER VIDEO PREVIEWS & QUICK ADD-TO-CART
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

    // 1. Series pill filter
    const pills = document.querySelectorAll('[data-hub-filter]');
    const tiles = document.querySelectorAll('.alhub-tile[data-series]');

    pills.forEach(pill => {
        pill.addEventListener('click', () => {
            const key = pill.getAttribute('data-hub-filter') || 'all';
            pills.forEach(p => {
                const active = p === pill;
                p.classList.toggle('is-active', active);
                p.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            tiles.forEach(tile => {
                const match = key === 'all' || tile.getAttribute('data-series') === key;
                tile.hidden = !match;
            });
        });
    });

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

    // 3. Quick Add-to-Cart on Manga Shelf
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
                    id: bookId,
                    quantity: '1'
                });
                const res = await fetch('/cart', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                cartCount += 1;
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
