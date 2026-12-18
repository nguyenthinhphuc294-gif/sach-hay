/* ==========================================================================
   ANIME LAB — SHARED FLOATING NAVIGATION & REAL MANGA QUICK-SHOP DRAWER
   ========================================================================== */
(function () {
    'use strict';

    const dataEl = document.getElementById('sachhay-anime-hud-data');
    if (!dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (_) {
        return;
    }

    const accent = payload.accent || '#f59e0b';
    document.documentElement.style.setProperty('--alab-accent', accent);

    let cartCount = Number(payload.cartCount || 0);
    const csrf = String(payload.csrf || '');
    const books = Array.isArray(payload.books) ? payload.books : [];
    const scenes = Array.isArray(payload.scenes) ? payload.scenes : [];
    const nextScene = payload.nextScene || null;

    // 1. Top-left navigation bar (< Anime Lab | Nhà Sách | 6 Thế Giới)
    const topBar = document.createElement('nav');
    topBar.className = 'alab-hud-top';
    topBar.setAttribute('aria-label', 'Điều hướng Anime Lab');

    const backLink = document.createElement('a');
    backLink.className = 'alab-pill';
    backLink.href = payload.hubUrl || '/manga';
    backLink.innerHTML = '<span aria-hidden="true">←</span> <span>Anime Lab</span>';

    const storeLink = document.createElement('a');
    storeLink.className = 'alab-pill';
    storeLink.href = payload.storeUrl || '/';
    storeLink.textContent = 'Nhà Sách';

    const worldWrap = document.createElement('div');
    worldWrap.className = 'alab-world-menu';

    const worldBtn = document.createElement('button');
    worldBtn.type = 'button';
    worldBtn.className = 'alab-pill';
    worldBtn.setAttribute('aria-expanded', 'false');
    const dot = document.createElement('span');
    dot.className = 'alab-pill-dot';
    const wLabel = document.createElement('span');
    wLabel.textContent = (payload.seriesLabel || '6 Thế Giới') + ' ▾';
    worldBtn.append(dot, wLabel);

    const dropdown = document.createElement('div');
    dropdown.className = 'alab-world-dropdown';
    dropdown.hidden = true;

    scenes.forEach(sc => {
        const a = document.createElement('a');
        a.className = 'alab-world-item' + (sc.slug === payload.currentSlug ? ' is-current' : '');
        a.href = sc.url;
        const d = document.createElement('span');
        d.className = 'alab-pill-dot';
        d.style.background = sc.accent || accent;
        d.style.boxShadow = '0 0 8px ' + (sc.accent || accent);
        const txt = document.createElement('div');
        const t1 = document.createElement('div');
        t1.textContent = sc.title;
        const t2 = document.createElement('small');
        t2.textContent = sc.series;
        txt.append(t1, t2);
        a.append(d, txt);
        dropdown.appendChild(a);
    });

    worldBtn.addEventListener('click', e => {
        e.stopPropagation();
        const open = dropdown.hidden;
        dropdown.hidden = !open;
        worldBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', () => {
        dropdown.hidden = true;
        worldBtn.setAttribute('aria-expanded', 'false');
    });

    worldWrap.append(worldBtn, dropdown);
    topBar.append(backLink, worldWrap, storeLink);
    document.body.appendChild(topBar);

    // 2. Bottom-left Quick-Shop Manga Drawer Trigger
    const blBar = document.createElement('div');
    blBar.className = 'alab-hud-bottom-left';

    const shopBtn = document.createElement('button');
    shopBtn.type = 'button';
    shopBtn.className = 'alab-pill alab-shop-btn';
    const shopText = document.createElement('span');
    shopText.textContent = 'Mua Truyện NXB (' + books.length + ')';
    const badgeEl = document.createElement('span');
    badgeEl.className = 'alab-cart-count';
    badgeEl.textContent = String(cartCount);
    shopBtn.append(shopText, badgeEl);
    blBar.appendChild(shopBtn);
    document.body.appendChild(blBar);

    // 3. Bottom-right Scene Chaining Pill (Next | <Title> ->)
    if (nextScene && nextScene.url) {
        const nextWrap = document.createElement('div');
        nextWrap.className = 'alab-hud-next';
        const nextA = document.createElement('a');
        nextA.className = 'alab-pill';
        nextA.href = nextScene.url;

        const sNext = document.createElement('strong');
        sNext.textContent = 'Tiếp theo';
        const sSep = document.createElement('span');
        sSep.className = 'alab-hud-sep';
        sSep.textContent = '|';
        const sTitle = document.createElement('span');
        sTitle.className = 'alab-next-series';
        sTitle.textContent = nextScene.title;
        const sArr = document.createElement('span');
        sArr.textContent = '→';

        nextA.append(sNext, sSep, sTitle, sArr);
        nextWrap.appendChild(nextA);
        document.body.appendChild(nextWrap);
    }

    // 4. Slide-over Manga Drawer
    const backdrop = document.createElement('div');
    backdrop.className = 'alab-drawer-backdrop';
    backdrop.hidden = true;

    const drawer = document.createElement('aside');
    drawer.className = 'alab-drawer';
    drawer.setAttribute('aria-label', 'Tủ truyện Manga chính hãng');
    drawer.hidden = true;

    const head = document.createElement('div');
    head.className = 'alab-drawer-head';
    const headLeft = document.createElement('div');
    const h3 = document.createElement('h3');
    h3.textContent = 'Tủ Truyện ' + (payload.seriesLabel || 'Manga') + ' Chính Hãng';
    const hp = document.createElement('p');
    hp.textContent = 'Sách thật NXB Kim Đồng & Trẻ · Đổi trả miễn phí 7 ngày';
    headLeft.append(h3, hp);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'alab-drawer-close';
    closeBtn.setAttribute('aria-label', 'Đóng tủ truyện');
    closeBtn.textContent = '×';
    head.append(headLeft, closeBtn);

    const list = document.createElement('div');
    list.className = 'alab-drawer-list';

    function showToast(msg) {
        const t = document.createElement('div');
        t.className = 'alab-toast';
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2400);
    }

    async function addToCart(bookId, btn) {
        if (!bookId || !csrf) return;
        const prev = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Đang thêm...';
        try {
            const body = new URLSearchParams({
                csrf: csrf,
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
            badgeEl.textContent = String(cartCount);
            document.querySelectorAll('[data-alab-cart-count]').forEach(el => {
                el.textContent = String(cartCount);
            });
            btn.textContent = 'Đã vào giỏ ✓';
            showToast('Đã thêm tập truyện vào giỏ hàng!');
            setTimeout(() => {
                btn.textContent = prev;
                btn.disabled = false;
            }, 1400);
        } catch (_) {
            btn.textContent = 'Thử lại';
            btn.disabled = false;
        }
    }

    books.forEach(b => {
        const row = document.createElement('div');
        row.className = 'alab-book-row';

        const img = document.createElement('img');
        img.className = 'alab-book-cover';
        img.src = b.cover;
        img.alt = b.title;
        img.loading = 'lazy';

        const info = document.createElement('div');
        const titleA = document.createElement('a');
        titleA.className = 'alab-book-title';
        titleA.href = b.url;
        titleA.textContent = b.title;

        const meta = document.createElement('div');
        meta.className = 'alab-book-meta';
        meta.textContent = (b.publisher || 'NXB Kim Đồng') + ' · Đã bán ' + (b.soldFormatted || '0');

        const pRow = document.createElement('div');
        pRow.className = 'alab-book-price-row';
        const priceSpan = document.createElement('span');
        priceSpan.className = 'alab-book-price';
        priceSpan.textContent = b.priceFormatted;

        pRow.appendChild(priceSpan);
        if (b.inStock) {
            const buyBtn = document.createElement('button');
            buyBtn.type = 'button';
            buyBtn.className = 'alab-book-buy';
            buyBtn.textContent = '+ Thêm giỏ';
            buyBtn.addEventListener('click', () => addToCart(b.id, buyBtn));
            pRow.appendChild(buyBtn);
        }

        info.append(titleA, meta, pRow);
        row.append(img, info);
        list.appendChild(row);
    });

    const foot = document.createElement('div');
    foot.className = 'alab-drawer-foot';
    const catA = document.createElement('a');
    catA.className = 'alab-foot-cat';
    catA.href = payload.catalogUrl || '/danh-muc/manga-comic';
    catA.textContent = 'Tất cả Manga';
    const cartA = document.createElement('a');
    cartA.className = 'alab-foot-cart';
    cartA.href = '/cart';
    cartA.textContent = 'Xem Giỏ & Đặt Mua →';
    foot.append(catA, cartA);

    drawer.append(head, list, foot);
    document.body.append(backdrop, drawer);

    function toggleDrawer(open) {
        backdrop.hidden = !open;
        drawer.hidden = !open;
    }

    shopBtn.addEventListener('click', () => toggleDrawer(drawer.hidden));
    closeBtn.addEventListener('click', () => toggleDrawer(false));
    backdrop.addEventListener('click', () => toggleDrawer(false));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !drawer.hidden) toggleDrawer(false);
    });

    window.SachHayAnimeHud = {
        openDrawer: () => toggleDrawer(true),
        addToCart: addToCart
    };
})();
