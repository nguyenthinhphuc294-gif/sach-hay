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
            shelves.forEach(shelf => {
                if (key === 'arena') {
                    shelf.hidden = false;
                    return;
                }
                const match = key === 'all' || shelf.getAttribute('data-shelf-series') === key;
                shelf.hidden = !match;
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
