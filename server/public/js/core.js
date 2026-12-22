/* ==========================================================================
   SÁCH HAY — CORE STOREFRONT RUNTIME (Header Suggest, Cart, Drawer, Wishlist)
   ========================================================================== */
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isAuthenticated = document.body?.dataset?.authenticated === '1';
    const THEME_KEY = 'sachhay-theme';

    function applyTheme(theme) {
        const isDark = theme === 'dark';
        if (isDark) {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        const btn = document.getElementById('themeToggleBtn');
        if (btn) {
            btn.textContent = isDark ? '☀️' : '🌙';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
    }

    try {
        if (localStorage.getItem(THEME_KEY) === 'dark') applyTheme('dark');
    } catch {
    }

    const backToTopBtn = document.getElementById('backToTopBtn');
    if (backToTopBtn) {
        const syncBackToTop = () => {
            backToTopBtn.hidden = window.scrollY < 420;
        };
        syncBackToTop();
        window.addEventListener('scroll', syncBackToTop, { passive: true });
    }

    function showToast(text, variant = 'success') {
        let toast = document.getElementById('sachhay-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'sachhay-toast';
            toast.className = 'sachhay-toast';
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.classList.toggle('is-error', variant === 'error');
        toast.setAttribute('role', variant === 'error' ? 'alert' : 'status');
        toast.textContent = '';
        const iconSpan = document.createElement('span');
        iconSpan.className = 'toast-icon';
        iconSpan.setAttribute('aria-hidden', 'true');
        iconSpan.textContent = variant === 'error' ? '!' : '✓';
        const textSpan = document.createElement('span');
        textSpan.textContent = String(text || '');
        toast.append(iconSpan, ' ', textSpan);
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => toast.classList.remove('show'), 3000);
    }
    window.showToast = showToast;

    function togglePasswordField(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        if (btn) {
            btn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
            btn.setAttribute('aria-label', isPass ? 'Ẩn mật khẩu' : 'Xem mật khẩu');
            const eye = btn.querySelector('.eye-icon');
            if (eye) eye.textContent = isPass ? '🙈' : '👁️';
        }
    }
    window.togglePass = togglePasswordField;

    /* 1. Sticky Header Height & Focus Scroll Guard */
    const siteHeader = document.querySelector('.site-header');
    function updateHeaderHeightVar() {
        if (!siteHeader) return;
        const isSticky = window.getComputedStyle(siteHeader).position === 'sticky';
        const h = isSticky ? Math.round(siteHeader.getBoundingClientRect().height) : 0;
        document.documentElement.style.setProperty('--sh-header-h', h + 'px');
    }
    updateHeaderHeightVar();
    window.addEventListener('resize', updateHeaderHeightVar, { passive: true });

    let lastKeyNavAt = 0;
    document.addEventListener('keydown', e => {
        if (e.key === 'Tab' || e.key.startsWith('Arrow')) lastKeyNavAt = performance.now();
    }, { capture: true, passive: true });

    document.addEventListener('focusin', e => {
        if (!siteHeader || performance.now() - lastKeyNavAt > 250) return;
        const target = e.target;
        if (!(target instanceof Element)) return;
        if (target.closest('.site-header, dialog, .sh-chat, .side-promo, .pdp-lightbox, #bookQuickViewModal, .mobile-bottom-nav')) return;
        if (window.getComputedStyle(siteHeader).position !== 'sticky') return;
        const headerBottom = siteHeader.getBoundingClientRect().bottom;
        const rect = target.getBoundingClientRect();
        if (headerBottom > 0 && rect.top < headerBottom + 12) {
            window.scrollBy({ top: rect.top - (headerBottom + 18), behavior: 'auto' });
        }
    });

    /* 2. Mobile Navigation Drawer */
    const drawer = document.getElementById('mobile-menu');
    function openMobileDrawer() {
        if (drawer && typeof drawer.showModal === 'function' && !drawer.open) {
            drawer.showModal();
        }
    }
    function closeMobileDrawer() {
        if (drawer && drawer.open) drawer.close();
    }
    document.querySelectorAll('.drawer-open, [data-action="open-mobile-drawer"]').forEach(btn => {
        btn.addEventListener('click', openMobileDrawer);
    });
    drawer?.addEventListener('click', event => {
        if (event.target === drawer) closeMobileDrawer();
    });

    /* 3. Broken Cover Image Fallback (never touch unloaded loading="lazy" images or hero banners) */
    function replaceBrokenCover(img) {
        if (!(img instanceof HTMLImageElement) || img.dataset.fallback === '/cover-placeholder.svg') return;
        if (img.closest('.storefront-banners, .about-hero-split, .sh-gs__hero-stage, .sh-gs__bento')) return;
        if (!img.closest('.book-card, .fs-boost-thumb, .cart-col-left, .cs-item, .pdp-cover-stage, .cat-bento-book, #bookQuickViewModal, .header-suggest-item')) return;
        img.closest('picture')?.querySelectorAll('source').forEach(source => source.remove());
        img.removeAttribute('srcset');
        img.dataset.fallback = '/cover-placeholder.svg';
        img.src = '/cover-placeholder.svg';
    }
    document.addEventListener('error', event => replaceBrokenCover(event.target), true);
    for (const img of document.images) {
        if (img.loading === 'lazy') continue;
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
            replaceBrokenCover(img);
        }
    }

    /* 4. Header Instant Search Typeahead (/api/books/suggest) */
    (function initHeaderSearch() {
        const input = document.querySelector('[data-header-search]');
        const dropdown = document.getElementById('header-suggest-dropdown');
        const listEl = document.getElementById('header-suggest-list');
        const allLink = document.getElementById('header-suggest-all');
        if (!input || !dropdown || !listEl) return;

        let debounceTimer = null;
        let abortCtrl = null;
        let activeIndex = -1;
        let currentItems = [];
        let currentQuery = '';
        let dismissed = false;

        function closeSuggest() {
            dismissed = true;
            clearTimeout(debounceTimer);
            if (abortCtrl) {
                abortCtrl.abort();
                abortCtrl = null;
            }
            dropdown.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function setActiveItem(idx) {
            const nodes = listEl.querySelectorAll('.header-suggest-item');
            nodes.forEach((n, i) => n.classList.toggle('is-active', i === idx));
            activeIndex = idx;
            if (idx >= 0 && nodes[idx]) {
                nodes[idx].scrollIntoView({ block: 'nearest' });
            }
        }

        function normViChar(ch) {
            return ch.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
        }

        function highlightMatch(title, query) {
            const frag = document.createDocumentFragment();
            const text = String(title || '');
            const tokens = String(query || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9\s]/g, ' ').trim().split(/\s+/).filter(Boolean);
            if (!tokens.length || !text) {
                frag.append(text);
                return frag;
            }
            const chars = Array.from(text);
            let normFull = '';
            const mapIdx = [];
            chars.forEach((ch, idx) => {
                const n = normViChar(ch);
                for (let k = 0; k < n.length; k++) {
                    normFull += n[k];
                    mapIdx.push(idx);
                }
            });
            const hit = new Array(chars.length).fill(false);
            for (const tk of tokens) {
                let from = 0;
                while (from <= normFull.length - tk.length) {
                    const pos = normFull.indexOf(tk, from);
                    if (pos === -1) break;
                    for (let p = pos; p < pos + tk.length; p++) {
                        if (mapIdx[p] !== undefined) hit[mapIdx[p]] = true;
                    }
                    from = pos + tk.length;
                }
            }
            let i = 0;
            while (i < chars.length) {
                const isMarked = hit[i];
                let j = i + 1;
                while (j < chars.length && hit[j] === isMarked) j++;
                const slice = chars.slice(i, j).join('');
                if (isMarked) {
                    const mark = document.createElement('mark');
                    mark.textContent = slice;
                    frag.append(mark);
                } else {
                    frag.append(slice);
                }
                i = j;
            }
            return frag;
        }

        function renderSuggestions(items, query) {
            currentItems = items;
            currentQuery = query.trim();
            listEl.textContent = '';
            activeIndex = -1;

            if (!items.length) {
                const empty = document.createElement('div');
                empty.className = 'header-suggest-empty';
                empty.textContent = `Không tìm thấy nhanh cho “${query}”. Nhấn Enter để tìm toàn kho.`;
                listEl.appendChild(empty);
            } else {
                items.forEach((b, idx) => {
                    const a = document.createElement('a');
                    a.href = b.url || ('/books/' + encodeURIComponent(b.id));
                    a.className = 'header-suggest-item';
                    a.setAttribute('role', 'option');
                    a.dataset.idx = String(idx);

                    const img = document.createElement('img');
                    img.className = 'header-suggest-thumb';
                    const imgSrc = b.image || '/cover-placeholder.svg';
                    if (imgSrc.startsWith('http')) img.referrerPolicy = 'no-referrer';
                    img.src = imgSrc;
                    img.alt = '';
                    img.width = 40;
                    img.height = 56;
                    img.loading = 'eager';
                    img.decoding = 'async';
                    img.addEventListener('error', () => replaceBrokenCover(img), { once: true });

                    const meta = document.createElement('div');
                    meta.className = 'header-suggest-meta';
                    const titleEl = document.createElement('span');
                    titleEl.className = 'header-suggest-title';
                    titleEl.appendChild(highlightMatch(String(b.title || ''), query));
                    const subEl = document.createElement('span');
                    subEl.className = 'header-suggest-sub';
                    subEl.textContent = [b.author, b.category].filter(Boolean).join(' · ');
                    meta.append(titleEl, subEl);

                    const priceBox = document.createElement('div');
                    priceBox.className = 'header-suggest-price';
                    const strong = document.createElement('strong');
                    strong.textContent = b.priceFormatted || '';
                    priceBox.appendChild(strong);
                    if (Number(b.discountPercent) > 0) {
                        const badge = document.createElement('span');
                        badge.textContent = `-${b.discountPercent}%`;
                        priceBox.appendChild(badge);
                    }

                    a.append(img, meta, priceBox);
                    listEl.appendChild(a);
                });
            }

            if (allLink) {
                allLink.href = '/books?q=' + encodeURIComponent(query.trim());
                allLink.textContent = `Xem tất cả kết quả cho “${query.trim()}” →`;
            }
            dropdown.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        async function fetchSuggestions(q) {
            if (abortCtrl) abortCtrl.abort();
            abortCtrl = new AbortController();
            try {
                const res = await fetch('/api/books/suggest?limit=6&q=' + encodeURIComponent(q), {
                    signal: abortCtrl.signal,
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data) && !dismissed && document.activeElement === input && input.value.trim() === q) {
                    renderSuggestions(data, q);
                }
            } catch (err) {
                if (err?.name !== 'AbortError') closeSuggest();
            }
        }

        input.addEventListener('input', () => {
            dismissed = false;
            const q = input.value.trim();
            clearTimeout(debounceTimer);
            if (q.length < 2) {
                closeSuggest();
                return;
            }
            debounceTimer = setTimeout(() => fetchSuggestions(q), 160);
        });

        input.addEventListener('focus', () => {
            const q = input.value.trim();
            if (q.length < 2) return;
            dismissed = false;
            if (currentItems.length > 0 && currentQuery === q) {
                dropdown.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            }
        });

        input.addEventListener('keydown', e => {
            if (dropdown.hidden) return;
            const nodes = listEl.querySelectorAll('.header-suggest-item');
            if (e.key === 'ArrowDown') {
                if (!nodes.length) return;
                e.preventDefault();
                setActiveItem((activeIndex + 1) % nodes.length);
            } else if (e.key === 'ArrowUp') {
                if (!nodes.length) return;
                e.preventDefault();
                setActiveItem((activeIndex - 1 + nodes.length) % nodes.length);
            } else if (e.key === 'Enter' && activeIndex >= 0 && nodes[activeIndex]) {
                e.preventDefault();
                window.location.href = nodes[activeIndex].href;
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeSuggest();
            }
        });

        document.addEventListener('click', e => {
            if (!(e.target instanceof Node)) return;
            if (!dropdown.contains(e.target) && e.target !== input) {
                closeSuggest();
            }
        });
    })();

    /* 5. Notification Center & Category Menu */
    function updateNotifBadge() {
        const unread = document.querySelectorAll('.notif-item.unread').length;
        const badge = document.getElementById('notif-badge-dot');
        const tag = document.getElementById('notif-unread-tag');
        if (badge) {
            badge.textContent = String(unread);
            badge.hidden = unread === 0;
            badge.style.display = unread > 0 ? 'block' : 'none';
        }
        if (tag) {
            tag.textContent = unread > 0 ? (unread + ' mới') : 'Đã đọc';
            tag.classList.toggle('is-empty', unread === 0);
        }
    }

    function markSingleNotifRead(item) {
        if (!item || !item.classList.contains('unread')) return;
        item.classList.remove('unread');
        item.querySelector('.notif-dot')?.remove();
        const id = item.dataset.id;
        if (id) {
            try {
                const readNotifs = JSON.parse(localStorage.getItem('sachhay_read_notifs') || '[]');
                if (!readNotifs.includes(id)) {
                    readNotifs.push(id);
                    localStorage.setItem('sachhay_read_notifs', JSON.stringify(readNotifs.slice(-60)));
                }
            } catch {}
        }
        updateNotifBadge();
    }

    function markAllNotifsRead(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const ids = [];
        document.querySelectorAll('.notif-item').forEach(item => {
            item.classList.remove('unread');
            item.querySelector('.notif-dot')?.remove();
            if (item.dataset.id) ids.push(item.dataset.id);
        });
        try {
            localStorage.setItem('sachhay_read_notifs', JSON.stringify(ids));
        } catch {}
        updateNotifBadge();
    }

    function filterNotifCategory(cat, btn) {
        document.querySelectorAll('.ntab-chip').forEach(c => {
            const isMatch = c === btn;
            c.classList.toggle('active', isMatch);
            c.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
        let visibleCount = 0;
        document.querySelectorAll('.notif-item').forEach(item => {
            const show = cat === 'all' || item.dataset.category === cat;
            item.style.display = show ? 'flex' : 'none';
            if (show) visibleCount++;
        });
        const emptyState = document.getElementById('notif-empty-state');
        if (emptyState) emptyState.hidden = visibleCount > 0;
    }

    (function initNotifAndMenus() {
        const box = document.getElementById('notification-box');
        const btn = document.getElementById('notif-bell-btn');
        const pop = document.getElementById('notif-popover');
        if (box && btn && pop) {
            btn.addEventListener('click', e => {
                e.stopPropagation();
                const isHidden = pop.hasAttribute('hidden');
                if (isHidden) {
                    pop.removeAttribute('hidden');
                    btn.setAttribute('aria-expanded', 'true');
                } else {
                    pop.setAttribute('hidden', '');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('click', e => {
                if (e.target instanceof Node && !box.contains(e.target)) {
                    pop.setAttribute('hidden', '');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && !pop.hasAttribute('hidden')) {
                    pop.setAttribute('hidden', '');
                    btn.setAttribute('aria-expanded', 'false');
                    btn.focus();
                }
            });
            try {
                const readNotifs = JSON.parse(localStorage.getItem('sachhay_read_notifs') || '[]');
                if (Array.isArray(readNotifs)) {
                    readNotifs.forEach(id => {
                        const item = pop.querySelector('[data-id="' + CSS.escape(String(id)) + '"]');
                        if (item) {
                            item.classList.remove('unread');
                            item.querySelector('.notif-dot')?.remove();
                        }
                    });
                }
            } catch {}
            updateNotifBadge();
        }

        const catMenu = document.querySelector('.category-menu');
        if (catMenu) {
            document.addEventListener('click', e => {
                if (catMenu.open && e.target instanceof Node && !catMenu.contains(e.target)) {
                    catMenu.open = false;
                }
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && catMenu.open) {
                    catMenu.open = false;
                    catMenu.querySelector('summary')?.focus();
                }
            });
        }
    })();

    /* 6. Global Delegated Click Actions (Zero Inline Handlers) */
    document.addEventListener('click', e => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        const notifItem = target.closest('.notif-item');
        if (notifItem) markSingleNotifRead(notifItem);

        const actionEl = target.closest('[data-action]');
        if (!actionEl) return;
        const action = actionEl.getAttribute('data-action');

        if (action === 'notif-mark-all') {
            markAllNotifsRead(e);
        } else if (action === 'notif-filter') {
            filterNotifCategory(actionEl.getAttribute('data-category') || 'all', actionEl);
        } else if (action === 'toggle-password') {
            togglePasswordField(actionEl.getAttribute('data-target') || '', actionEl);
        } else if (action === 'toggle-hint') {
            const hint = document.getElementById(actionEl.getAttribute('data-target') || '');
            if (hint) hint.hidden = !hint.hidden;
        } else if (action === 'toggle-theme') {
            const nextTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme);
            try {
                localStorage.setItem(THEME_KEY, nextTheme);
            } catch {
            }
        } else if (action === 'scroll-top') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else if (action === 'close-mobile-drawer') {
            closeMobileDrawer();
        } else if (action === 'focus-header-search') {
            e.preventDefault();
            closeMobileDrawer();
            const searchInp = document.querySelector('[data-header-search]');
            if (searchInp) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                setTimeout(() => searchInp.focus(), 120);
            }
        } else if (action === 'copy-text') {
            const txt = actionEl.getAttribute('data-copy') || '';
            if (!txt) return;
            const done = () => showToast('Đã sao chép: ' + txt);
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(txt).then(done).catch(done);
            } else {
                done();
            }
        }
    });

    /* 7. AJAX Add-to-Cart Handler (Updates Header + Mobile Bottom Nav Badges) */
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const actionInput = form.querySelector('input[name="action"]');
        if (!actionInput || (actionInput.value !== 'add' && actionInput.value !== 'add_batch')) return;
        const formAction = form.getAttribute('action') || '';
        if (!formAction.endsWith('/cart')) return;
        if (form.querySelector('input[name="buy_now"][value="1"]')) return;

        event.preventDefault();
        const button = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"], button:not([type="button"]):not([type="reset"])');
        const originalText = button ? button.innerHTML : '';
        if (button) button.disabled = true;

        try {
            const response = await fetch('/cart', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(form)
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Không thể thêm vào giỏ hàng.');

            document.querySelectorAll('[data-cart-badge]').forEach(badge => {
                const count = Number(data.cartCount || 0);
                badge.textContent = String(count);
                badge.hidden = count <= 0;
                badge.style.display = count > 0 ? 'grid' : 'none';
                if (count > 0) {
                    badge.classList.remove('badge-pop');
                    void badge.offsetWidth;
                    badge.classList.add('badge-pop');
                }
            });

            if (button) {
                button.classList.add('added');
                button.textContent = '✓ Đã thêm';
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.classList.remove('added');
                    button.disabled = false;
                }, 1200);
            }
            if (form.dataset.cartReload === '1') {
                window.location.reload();
                return;
            }
            showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng!');
        } catch (err) {
            showToast(err.message || 'Không thể thêm vào giỏ hàng.', 'error');
            if (button) {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }
    });

    /* 8. Admin Auth Form Handler (used on /admin login view) */
    async function adminSession(body, button) {
        const message = document.querySelector('[data-auth-message]');
        if (button) button.disabled = true;
        try {
            const response = await fetch('/api/admin-session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify(body),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Thao tác chưa thành công.');
            const openInventory = body.action === 'login' && location.hash === '#books';
            location.replace(openInventory ? '/admin#books' : '/admin');
        } catch (error) {
            if (message) {
                message.textContent = error instanceof SyntaxError ? 'Không kết nối được máy chủ quản trị.' : error.message;
                message.hidden = false;
            }
            if (button) button.disabled = false;
        }
    }
    const adminForm = document.querySelector('[data-admin-auth]');
    adminForm?.addEventListener('submit', event => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(adminForm));
        const btn = adminForm.querySelector('button[type="submit"]') || adminForm.querySelector('button');
        adminSession({ action: 'login', ...data }, btn);
    });
    document.querySelector('[data-admin-logout]')?.addEventListener('click', event => {
        adminSession({ action: 'logout' }, event.currentTarget);
    });

    /* 9. VietQR Live Payment Polling */
    for (const payment of document.querySelectorAll('[data-payment-url]')) {
        async function pollPayment() {
            try {
                const response = await fetch(payment.dataset.paymentUrl, {
                    headers: { 'X-SachHay-Payment-Token': payment.dataset.paymentToken || '' },
                    cache: 'no-store',
                });
                if (response.ok) {
                    const info = await response.json();
                    if (info.status && info.status !== 'pending') {
                        const pill = payment.querySelector('[data-payment-pill]');
                        if (pill && info.status === 'paid') {
                            pill.classList.add('is-paid');
                            pill.textContent = '✓ Đã nhận thanh toán thành công';
                            showToast('Thanh toán VietQR đã được xác nhận!');
                        }
                        setTimeout(() => location.reload(), 900);
                        return;
                    }
                }
            } catch {}
            setTimeout(pollPayment, 5000);
        }
        setTimeout(pollPayment, 5000);
    }

    /* 10. Wishlist & Recently Viewed Sync */
    const WISHLIST_KEY = 'sachhay-wishlist';
    const RECENT_KEY = 'sachhay-recent';
    let cachedWishlistIds = [];

    function readJsonList(key) {
        try {
            const parsed = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(parsed)
                ? parsed.filter(v => typeof v === 'string' && /^[a-zA-Z0-9_-]{1,80}$/.test(v)).slice(0, 40)
                : [];
        } catch {
            return [];
        }
    }
    function writeJsonList(key, ids) {
        try { localStorage.setItem(key, JSON.stringify(ids.slice(0, 40))); } catch {}
    }
    function formatPriceVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + ' ₫';
    }
    function applyWishlistUi(ids) {
        cachedWishlistIds = ids;
        const idSet = new Set(ids);
        document.querySelectorAll('[data-wishlist-btn]').forEach(btn => {
            const bid = btn.getAttribute('data-wishlist-btn') || '';
            const saved = idSet.has(bid);
            btn.classList.toggle('is-saved', saved);
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
            btn.textContent = btn.classList.contains('pdp-btn-wishlist')
                ? (saved ? '♥ Đã yêu thích' : '♡ Yêu thích')
                : (saved ? '♥' : '♡');
            const title = btn.getAttribute('data-wishlist-title') || 'sách';
            btn.setAttribute('aria-label', saved ? `Bỏ lưu ${title} khỏi yêu thích` : `Lưu ${title} vào yêu thích`);
        });
        document.querySelectorAll('[data-wishlist-badge]').forEach(badge => {
            badge.textContent = String(ids.length);
            badge.hidden = ids.length === 0;
        });
        const pageCountEl = document.getElementById('wishlist-page-count');
        if (pageCountEl) pageCountEl.textContent = String(ids.length);
    }

    function buildDynamicBookCard(item) {
        const card = document.createElement('article');
        const isToy = item.categoryName === 'Mô Hình - Đồ Chơi' || item.categoryName === 'Văn Phòng Phẩm';
        card.className = 'book-card' + (isToy ? ' book-card-toy' : '');

        const coverWrap = document.createElement('div');
        coverWrap.className = 'book-cover-wrap';

        const coverLink = document.createElement('a');
        coverLink.className = 'book-cover-link';
        coverLink.href = '/books/' + encodeURIComponent(item.id);
        coverLink.tabIndex = -1;
        coverLink.setAttribute('aria-hidden', 'true');

        if (item.discountPercent > 0) {
            const disc = document.createElement('span');
            disc.className = 'discount';
            disc.textContent = '-' + item.discountPercent + '%';
            coverLink.appendChild(disc);
        }
        const img = document.createElement('img');
        img.src = item.coverImage || '/cover-placeholder.svg';
        img.alt = 'Bìa ' + (item.title || '');
        img.width = 240;
        img.height = 336;
        img.loading = 'lazy';
        img.decoding = 'async';
        coverLink.appendChild(img);

        const heartBtn = document.createElement('button');
        heartBtn.type = 'button';
        heartBtn.className = 'btn-wishlist-heart';
        heartBtn.setAttribute('data-wishlist-btn', item.id);
        heartBtn.setAttribute('data-wishlist-title', item.title || 'sách');
        heartBtn.setAttribute('aria-pressed', 'false');
        heartBtn.textContent = '♡';
        coverWrap.append(coverLink, heartBtn);

        const body = document.createElement('a');
        body.className = 'book-card-body';
        body.href = '/books/' + encodeURIComponent(item.id);
        const byline = document.createElement('p');
        byline.className = 'muted book-byline';
        byline.textContent = [item.categoryName, item.author].filter(Boolean).join(' · ');
        const h3 = document.createElement('h3');
        h3.textContent = item.title || '';
        body.append(byline, h3);

        if (item.reviewCount > 0) {
            const ratingEl = document.createElement('div');
            ratingEl.className = 'book-rating-inline';
            ratingEl.textContent = `★ ${Number(item.rating || 0).toFixed(1)} (${item.reviewCount})`;
            body.appendChild(ratingEl);
        }

        const foot = document.createElement('div');
        foot.className = 'book-card-foot';
        const prices = document.createElement('div');
        prices.className = 'book-prices';
        const now = document.createElement('span');
        now.className = 'price';
        now.textContent = formatPriceVnd(item.price);
        prices.appendChild(now);
        if (item.originalPrice > item.price) {
            const del = document.createElement('del');
            del.className = 'original-price';
            del.textContent = formatPriceVnd(item.originalPrice);
            prices.appendChild(del);
        }
        const actions = document.createElement('div');
        actions.className = 'book-card-actions';
        if (item.stock > 0) {
            const form = document.createElement('form');
            form.action = '/cart';
            form.method = 'post';
            [['csrf', csrfToken], ['action', 'add'], ['book', item.id], ['quantity', '1']].forEach(([n, v]) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = n;
                inp.value = v;
                form.appendChild(inp);
            });
            const submit = document.createElement('button');
            submit.type = 'submit';
            submit.className = 'secondary with-icon';
            submit.textContent = 'Thêm vào giỏ';
            form.appendChild(submit);
            actions.appendChild(form);
        } else {
            const out = document.createElement('p');
            out.className = 'muted out-btn';
            out.textContent = 'Tạm hết hàng';
            actions.appendChild(out);
        }
        foot.append(prices, actions);
        card.append(coverWrap, body, foot);
        return card;
    }

    async function hydrateWishlistPageIfPresent(ids) {
        const grid = document.getElementById('wishlist-books-grid');
        const empty = document.getElementById('wishlist-empty-state');
        if (!grid) return;
        if (isAuthenticated) {
            if (empty) empty.hidden = ids.length > 0;
            grid.hidden = ids.length === 0;
            return;
        }
        if (!ids.length) {
            grid.textContent = '';
            grid.hidden = true;
            if (empty) empty.hidden = false;
            return;
        }
        try {
            const res = await fetch('/api/wishlist/hydrate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify({ ids, csrf: csrfToken }),
            });
            if (!res.ok) return;
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            grid.textContent = '';
            items.forEach(item => grid.appendChild(buildDynamicBookCard(item)));
            grid.hidden = items.length === 0;
            if (empty) empty.hidden = items.length > 0;
            applyWishlistUi(ids);
        } catch {}
    }

    async function initWishlistAndRecent() {
        const localIds = readJsonList(WISHLIST_KEY);
        let activeIds = localIds;
        if (isAuthenticated) {
            try {
                const res = await fetch('/api/wishlist/hydrate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                    body: JSON.stringify({ ids: localIds, sync: localIds.length > 0, csrf: csrfToken }),
                });
                if (res.ok) {
                    const data = await res.json();
                    activeIds = Array.isArray(data.ids) ? data.ids : [];
                    if (localIds.length > 0) writeJsonList(WISHLIST_KEY, []);
                }
            } catch {}
        }
        applyWishlistUi(activeIds);
        if (!isAuthenticated) hydrateWishlistPageIfPresent(activeIds);

        const section = document.getElementById('pdp-recent-section');
        const recentGrid = document.getElementById('pdp-recent-grid');
        if (section) {
            const currentBookId = section.getAttribute('data-current-book') || '';
            const list = readJsonList(RECENT_KEY);
            const updated = currentBookId ? [currentBookId, ...list.filter(x => x !== currentBookId)].slice(0, 12) : list;
            if (currentBookId) writeJsonList(RECENT_KEY, updated);
            const others = updated.filter(x => x !== currentBookId).slice(0, 5);
            if (recentGrid && others.length > 0) {
                try {
                    const res = await fetch('/api/wishlist/hydrate', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                        body: JSON.stringify({ ids: others, csrf: csrfToken }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        const items = Array.isArray(data.items) ? data.items : [];
                        if (items.length > 0) {
                            recentGrid.textContent = '';
                            items.forEach(item => recentGrid.appendChild(buildDynamicBookCard(item)));
                            section.hidden = false;
                            applyWishlistUi(cachedWishlistIds);
                        }
                    }
                } catch {}
            }
        }
    }

    document.addEventListener('click', async event => {
        const btn = event.target instanceof Element ? event.target.closest('[data-wishlist-btn]') : null;
        if (!btn) return;
        event.preventDefault();
        event.stopPropagation();
        const bookId = btn.getAttribute('data-wishlist-btn') || '';
        const title = btn.getAttribute('data-wishlist-title') || 'sách';
        if (!bookId) return;

        let nextIds = [];
        let saved = false;
        if (isAuthenticated) {
            btn.disabled = true;
            try {
                const res = await fetch('/api/wishlist/toggle', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                    body: JSON.stringify({ bookId, csrf: csrfToken }),
                });
                const data = await res.json();
                if (!res.ok || data.authenticated === false) throw new Error(data.message || 'Không thể cập nhật yêu thích.');
                saved = Boolean(data.saved);
                nextIds = Array.isArray(data.ids) ? data.ids : [];
            } catch (err) {
                showToast(err.message || 'Có lỗi xảy ra.', 'error');
                btn.disabled = false;
                return;
            }
            btn.disabled = false;
        } else {
            const cur = readJsonList(WISHLIST_KEY);
            if (cur.includes(bookId)) {
                nextIds = cur.filter(x => x !== bookId);
                saved = false;
            } else {
                nextIds = [bookId, ...cur].slice(0, 40);
                saved = true;
            }
            writeJsonList(WISHLIST_KEY, nextIds);
        }
        applyWishlistUi(nextIds);
        showToast(saved ? `Đã lưu “${title}” vào Yêu thích ♥` : `Đã bỏ “${title}” khỏi Yêu thích`);

        const wishlistGrid = document.getElementById('wishlist-books-grid');
        if (wishlistGrid && !saved) {
            btn.closest('.book-card')?.remove();
            const remaining = wishlistGrid.querySelectorAll('.book-card').length;
            const emptyEl = document.getElementById('wishlist-empty-state');
            wishlistGrid.hidden = remaining === 0;
            if (emptyEl) emptyEl.hidden = remaining > 0;
        }
    });

    window.SachHayWishlist = { getIds: () => cachedWishlistIds.slice(), buildCard: buildDynamicBookCard };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWishlistAndRecent);
    } else {
        initWishlistAndRecent();
    }
})();
