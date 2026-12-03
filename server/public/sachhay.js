
// ==========================================
// AUTH TABS & PASSWORD TOGGLE FUNCTIONS
// ==========================================
function switchAuthTab(tab) {
    const panels = {
        'login': document.getElementById('auth-panel-login'),
        'register': document.getElementById('auth-panel-register'),
        'lookup': document.getElementById('auth-panel-lookup')
    };
    for (const k in panels) {
        if (panels[k]) {
            const active = k === tab;
            panels[k].style.display = active ? 'block' : 'none';
            panels[k].hidden = !active;
        }
    }
    const tabs = {
        'login': document.getElementById('tab-btn-login'),
        'register': document.getElementById('tab-btn-register'),
        'lookup': document.getElementById('tab-btn-lookup')
    };
    for (const t in tabs) {
        if (tabs[t]) {
            if (t === tab) {
                tabs[t].classList.add('active');
                tabs[t].setAttribute('aria-selected', 'true');
            } else {
                tabs[t].classList.remove('active');
                tabs[t].setAttribute('aria-selected', 'false');
            }
        }
    }
    if (panels[tab]) {
        const input = panels[tab].querySelector('input:not([type="hidden"])');
        if (input) setTimeout(() => input.focus(), 60);
    }
    if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', '#' + tab);
    }
}

function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPass = input.type === 'password';
    input.type = isPass ? 'text' : 'password';
    if (btn) {
        btn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
        btn.setAttribute('aria-label', isPass ? 'Ẩn mật khẩu' : 'Xem mật khẩu');
    }
    const eye = btn ? btn.querySelector('.eye-icon') : null;
    if (eye) eye.textContent = isPass ? '🙈' : '👁️';
}

function validateRegister(form) {
    const p1 = form.querySelector('#reg-password');
    const p2 = form.querySelector('#reg-password-confirm');
    const err = document.getElementById('reg-match-error');
    if (p1 && p2 && p1.value !== p2.value) {
        if (err) err.style.display = 'block';
        p2.setAttribute('aria-invalid', 'true');
        p2.focus();
        return false;
    }
    if (p2) p2.removeAttribute('aria-invalid');
    if (err) err.style.display = 'none';
    return true;
}

window.switchAuthTab = switchAuthTab;
window.togglePass = togglePass;
window.validateRegister = validateRegister;

window.addEventListener('DOMContentLoaded', () => {
    const hash = (window.location.hash || '').replace('#', '');
    if (document.getElementById('auth-panel-login')) {
        if (hash === 'register') {
            switchAuthTab('register');
        } else if (hash === 'lookup' || (window.location.pathname === '/orders' && document.getElementById('auth-panel-lookup'))) {
            switchAuthTab('lookup');
        } else {
            switchAuthTab('login');
        }
    }
});

async function adminSession(body, button) {
    const message = document.querySelector('[data-auth-message]');
    button.disabled = true;
    try {
        const response = await fetch('/api/admin-session.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-SachHay-Request': '1'},
            body: JSON.stringify(body),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Thao tác chưa thành công.');
        location.replace('/admin');
    } catch (error) {
        message.textContent = error instanceof SyntaxError ? 'Không kết nối được máy chủ quản trị.' : error.message;
        message.hidden = false;
        button.disabled = false;
    }
}

const adminForm = document.querySelector('[data-admin-auth]');
adminForm?.addEventListener('submit', event => {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(adminForm));
    const btn = adminForm.querySelector('button[type="submit"]') || adminForm.querySelector('button');
    adminSession({action: 'login', ...data}, btn);
});
document.querySelector('[data-admin-logout]')?.addEventListener('click', event => adminSession({action: 'logout'}, event.currentTarget));

const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
const flashClock = document.querySelector('[data-flash-end]');
if (flashClock) {
    const digits = flashClock.querySelectorAll('[data-flash-digit]');
    const end = Number(flashClock.dataset.flashEnd);
    function updateClock() {
        const seconds = Math.max(0, end - Math.floor(Date.now() / 1000));
        const parts = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60];
        digits.forEach((digit, index) => { digit.textContent = String(parts[index]).padStart(2, '0'); });
    }
    updateClock();
    setInterval(updateClock, 1000);
}

const hero = document.querySelector('[data-hero-slider]');
if (hero) {
    const slides = Array.from(hero.querySelectorAll('[data-hero-slide]'));
    const dots = Array.from(hero.querySelectorAll('[data-hero-dot]'));
    let current = 0;
    function showSlide(index) {
        slides[current].hidden = true;
        dots[current].setAttribute('aria-pressed', 'false');
        current = (index + slides.length) % slides.length;
        slides[current].hidden = false;
        dots[current].setAttribute('aria-pressed', 'true');
    }
    for (const button of hero.querySelectorAll('[data-hero-step]')) {
        button.addEventListener('click', () => showSlide(current + Number(button.dataset.heroStep)));
    }
    dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
    if (!motion.matches) setInterval(() => {
        if (!document.hidden && !hero.matches(':hover, :focus-within')) showSlide(current + 1);
    }, 5000);
}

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
    if (e.key === 'Tab' || e.key.startsWith('Arrow')) {
        lastKeyNavAt = performance.now();
    }
}, { capture: true, passive: true });
document.addEventListener('focusin', e => {
    if (!siteHeader || performance.now() - lastKeyNavAt > 250) return;
    const target = e.target;
    if (!(target instanceof Element)) return;
    if (target.closest('.site-header, dialog, .sh-chat, .side-promo, .pdp-lightbox, #bookQuickViewModal')) return;
    if (window.getComputedStyle(siteHeader).position !== 'sticky') return;
    const headerBottom = siteHeader.getBoundingClientRect().bottom;
    const rect = target.getBoundingClientRect();
    if (headerBottom > 0 && rect.top < headerBottom + 12) {
        window.scrollBy({ top: rect.top - (headerBottom + 18), behavior: 'auto' });
    }
});

const pearRunway = document.getElementById('sachhay-pear-runway');
const pearSticky = document.getElementById('sachhay-pear-sticky');
const pearFrame = document.getElementById('sachhay-intro-frame');
const mainAfterPear = document.querySelector('.main-after-pear');
if (pearRunway && pearSticky && pearFrame) {
    // Requirement:
    // 1. Always start at y = 0 on every "/" visit & F5 reload (NO sessionStorage/localStorage/cookie).
    // 2. Full-bleed 100% width directly underneath <header class="site-header">.
    // 3. Driven by the user's own manual scroll (wheel / touch / scrollbar), NEVER auto-scrolling!
    // 4. At the end of the animation runway, smoothly fades into the Sách Hay homepage below.
    let promoNotified = false;
    let rafPending = false;

    function syncPearRunway() {
        rafPending = false;
        const rect = pearRunway.getBoundingClientRect();
        const stickyH = pearSticky.offsetHeight || window.innerHeight;
        const headerOffset = (siteHeader && window.getComputedStyle(siteHeader).position === 'sticky')
            ? siteHeader.getBoundingClientRect().height
            : 0;
        const stickyTopVal = parseFloat(window.getComputedStyle(pearSticky).top);
        const stickyTopOffset = Number.isFinite(stickyTopVal) ? stickyTopVal : headerOffset;
        const totalTravel = Math.max(1, pearRunway.offsetHeight - stickyH);
        const scrolledIntoRunway = Math.max(0, stickyTopOffset - rect.top);

        // First 95% of runway drives 0% -> 100% of the pear-scene animation;
        // Final 5% cross-fades smoothly into the Sách Hay bookstore content below.
        const animSpan = totalTravel * 0.95;
        const fadeSpan = Math.max(1, totalTravel - animSpan);
        const animProgress = Math.max(0, Math.min(1, scrolledIntoRunway / animSpan));
        const fadeOut = scrolledIntoRunway <= animSpan
            ? 0
            : Math.max(0, Math.min(1, (scrolledIntoRunway - animSpan) / fadeSpan));

        pearSticky.style.opacity = (1 - fadeOut * 0.92).toFixed(3);
        if (mainAfterPear) {
            mainAfterPear.style.opacity = scrolledIntoRunway < animSpan * 0.92
                ? '0.25'
                : '1';
        }

        if (pearFrame.contentWindow) {
            pearFrame.contentWindow.postMessage({
                type: 'pear-sync-scroll',
                progress: animProgress
            }, window.location.origin);
        }

        if (!promoNotified && scrolledIntoRunway >= totalTravel) {
            promoNotified = true;
            window.dispatchEvent(new CustomEvent('sachhay:splash-finished'));
        }
    }

    function requestSync() {
        if (!rafPending) {
            rafPending = true;
            window.requestAnimationFrame(syncPearRunway);
        }
    }

    updateHeaderHeightVar();
    window.scrollTo(0, 0);
    window.addEventListener('resize', () => {
        updateHeaderHeightVar();
        requestSync();
    }, { passive: true });
    window.addEventListener('scroll', requestSync, { passive: true });
    pearFrame.addEventListener('load', requestSync);

    window.addEventListener('pointermove', e => {
        if (!pearFrame.contentWindow) return;
        const r = pearSticky.getBoundingClientRect();
        if (e.clientY >= r.top && e.clientY <= r.bottom) {
            pearFrame.contentWindow.postMessage({
                type: 'pear-sync-pointer',
                x: e.clientX - r.left,
                y: e.clientY - r.top
            }, window.location.origin);
        }
    }, { passive: true });

    requestSync();
}

const promo = document.querySelector('[data-promo]');
function openPromoModalIfEligible() {
    if (!promo || motion.matches) return;
    const video = promo.querySelector('video');
    const key = 'sachhay-promo-dismissed-at';
    let closedAt = 0;
    try { closedAt = Number(localStorage.getItem(key)); } catch {}
    if (Date.now() - closedAt >= 86400000) {
        video.src = video.dataset.src;
        promo.showModal();
        promo.querySelector('[data-close-promo]').addEventListener('click', () => promo.close());
        promo.addEventListener('click', event => { if (event.target === promo) promo.close(); });
        promo.addEventListener('close', () => {
            video.pause();
            try { localStorage.setItem(key, String(Date.now())); } catch {}
        });
    }
}
if (promo && !motion.matches) {
    if (pearRunway) {
        window.addEventListener('sachhay:splash-finished', () => {
            setTimeout(openPromoModalIfEligible, 400);
        }, { once: true });
    } else {
        openPromoModalIfEligible();
    }
}

for (const payment of document.querySelectorAll('[data-payment-url]')) {
    async function poll() {
        try {
            const response = await fetch(payment.dataset.paymentUrl, {
                headers: {'X-SachHay-Payment-Token': payment.dataset.paymentToken},
                cache: 'no-store',
            });
            if (response.ok && (await response.json()).status !== 'pending') {
                location.reload();
                return;
            }
        } catch {}
        setTimeout(poll, 5000);
    }
    setTimeout(poll, 5000);
}


// ==========================================================================
// AJAX ADD TO CART HANDLER
// ==========================================================================
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const actionInput = form.querySelector('input[name="action"]');
    if (!actionInput || (actionInput.value !== 'add' && actionInput.value !== 'add_batch')) return;

    const formAction = form.getAttribute('action') || '';
    if (!formAction.endsWith('/cart')) return;

    event.preventDefault();
    const button = event.submitter instanceof HTMLButtonElement
        ? event.submitter
        : form.querySelector('button[type="submit"], button:not([type="button"]):not([type="reset"])');
    const originalText = button ? button.innerHTML : '';
    if (button) button.disabled = true;

    try {
        const formData = new FormData(form);
        const response = await fetch('/cart', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Không thể thêm vào giỏ hàng.');

        // 1. Update header cart badge
        const badges = document.querySelectorAll('[data-cart-badge]');
        badges.forEach(badge => {
            badge.textContent = data.cartCount || 0;
            if (data.cartCount > 0) {
                badge.style.display = 'flex';
                badge.classList.remove('badge-pop');
                void badge.offsetWidth;
                badge.classList.add('badge-pop');
            } else {
                badge.style.display = 'none';
            }
        });

        // 2. Temporary button success state
        if (button) {
            button.classList.add('added');
            button.innerHTML = '✓ Đã thêm';
            setTimeout(() => {
                button.innerHTML = originalText;
                button.classList.remove('added');
                button.disabled = false;
            }, 1200);
        }

        // 3. Reload if form requests immediate cart recalculation
        if (form.dataset.cartReload === '1') {
            window.location.reload();
            return;
        }

        // 4. Floating toast notification
        showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng!');
    } catch (err) {
        showToast(err.message || 'Không thể thêm vào giỏ hàng. Vui lòng thử lại.', 'error');
        if (button) {
            button.innerHTML = originalText;
            button.disabled = false;
        }
    }
});

function showToast(text, variant = 'success') {
    let toast = document.getElementById('sachhay-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'sachhay-toast';
        toast.className = 'sachhay-toast';
        toast.setAttribute('role', 'status');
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
    toast._timer = setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}
window.showToast = showToast;


// ==========================================================================
// NOTIFICATION DROPDOWN POPUP
// ==========================================================================
(function() {
    function initNotif() {
        const box = document.getElementById('notification-box');
        const btn = document.getElementById('notif-bell-btn');
        const pop = document.getElementById('notif-popover');
        if (!box || !btn || !pop) return;

        // Toggle popover
        btn.addEventListener('click', (e) => {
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

        // Close on click outside
        document.addEventListener('click', (e) => {
            if (!box.contains(e.target)) {
                pop.setAttribute('hidden', '');
                btn.setAttribute('aria-expanded', 'false');
            }
        });

        // Close on Escape and restore focus to bell
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !pop.hasAttribute('hidden')) {
                pop.setAttribute('hidden', '');
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            }
        });

        // Category dropdown: close on outside click or Escape
        const catMenu = document.querySelector('.category-menu');
        if (catMenu) {
            document.addEventListener('click', (e) => {
                if (catMenu.open && !catMenu.contains(e.target)) {
                    catMenu.open = false;
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && catMenu.open) {
                    catMenu.open = false;
                    catMenu.querySelector('summary')?.focus();
                }
            });
        }

        // Restore read state from localStorage
        try {
            const readNotifs = JSON.parse(localStorage.getItem('sachhay_read_notifs') || '[]');
            if (readNotifs && readNotifs.length > 0) {
                readNotifs.forEach(id => {
                    const item = pop.querySelector('[data-id="' + id + '"]');
                    if (item) {
                        item.classList.remove('unread');
                        const dot = item.querySelector('.notif-dot');
                        if (dot) dot.remove();
                    }
                });
                updateNotifBadge();
            }
        } catch (e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNotif);
    } else {
        initNotif();
    }
})();

function markSingleNotifRead(item) {
    if (item.classList.contains('unread')) {
        item.classList.remove('unread');
        const dot = item.querySelector('.notif-dot');
        if (dot) dot.remove();

        const id = item.dataset.id;
        if (id) {
            try {
                const readNotifs = JSON.parse(localStorage.getItem('sachhay_read_notifs') || '[]');
                if (!readNotifs.includes(id)) {
                    readNotifs.push(id);
                    localStorage.setItem('sachhay_read_notifs', JSON.stringify(readNotifs));
                }
            } catch (e) {}
        }
        updateNotifBadge();
    }
}

function markAllNotifsRead(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    const items = document.querySelectorAll('.notif-item');
    const ids = [];
    items.forEach(item => {
        item.classList.remove('unread');
        const dot = item.querySelector('.notif-dot');
        if (dot) dot.remove();
        if (item.dataset.id) ids.push(item.dataset.id);
    });
    try {
        localStorage.setItem('sachhay_read_notifs', JSON.stringify(ids));
    } catch (e) {}
    updateNotifBadge();
}

function updateNotifBadge() {
    const unread = document.querySelectorAll('.notif-item.unread').length;
    const badge = document.getElementById('notif-badge-dot');
    const tag = document.getElementById('notif-unread-tag');
    if (badge) {
        if (unread > 0) {
            badge.textContent = unread;
            badge.style.display = 'block';
        } else {
            badge.style.display = 'none';
        }
    }
    if (tag) {
        tag.textContent = unread > 0 ? (unread + ' mới') : '0 mới';
        tag.classList.toggle('is-empty', unread === 0);
    }
}

function filterNotifCategory(cat, btn) {
    const chips = document.querySelectorAll('.ntab-chip');
    chips.forEach(c => {
        const isMatch = c === btn;
        c.classList.toggle('active', isMatch);
        c.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
    });

    const items = document.querySelectorAll('.notif-item');
    let visibleCount = 0;
    items.forEach(item => {
        if (cat === 'all' || item.dataset.category === cat) {
            item.style.display = 'flex';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    const emptyState = document.getElementById('notif-empty-state');
    if (emptyState) {
        emptyState.hidden = visibleCount > 0;
    }
}

// ==========================================================================
// HOMEPAGE CATEGORY BENTO GRID — ONE-TIME SCROLL REVEAL
// ==========================================================================
(function () {
    const bentoSection = document.querySelector('[data-cat-bento]');
    if (!bentoSection) return;

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) {
        bentoSection.classList.add('is-inview', 'is-settled');
        return;
    }

    bentoSection.classList.add('cat-bento-reveal-ready');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            bentoSection.classList.add('is-inview');
            observer.unobserve(bentoSection);
            setTimeout(() => {
                bentoSection.classList.add('is-settled');
            }, 820);
        });
    }, { threshold: 0.12 });

    observer.observe(bentoSection);
})();

// ==========================================================================
// WISHLIST & RECENTLY VIEWED (GUEST localStorage + AUTH SQLite SYNC)
// ==========================================================================
(function () {
    const WISHLIST_KEY = 'sachhay-wishlist';
    const RECENT_KEY = 'sachhay-recent';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isAuthenticated = document.body?.dataset?.authenticated === '1';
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
        try {
            localStorage.setItem(key, JSON.stringify(ids.slice(0, 40)));
        } catch {}
    }

    function applyWishlistUi(ids) {
        cachedWishlistIds = ids;
        const idSet = new Set(ids);
        document.querySelectorAll('[data-wishlist-btn]').forEach(btn => {
            const bid = btn.getAttribute('data-wishlist-btn') || '';
            const saved = idSet.has(bid);
            btn.classList.toggle('is-saved', saved);
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
            if (btn.classList.contains('pdp-btn-wishlist')) {
                btn.textContent = saved ? '♥ Đã yêu thích' : '♡ Yêu thích';
            } else {
                btn.textContent = saved ? '♥' : '♡';
            }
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

    function formatPriceVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function buildDynamicBookCard(item) {
        const card = document.createElement('article');
        card.className = 'book-card';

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
        img.src = item.coverImage || '';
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
            submit.textContent = '🛒 Thêm vào giỏ';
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
        if (ids.length === 0) {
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

    async function initWishlist() {
        const localIds = readJsonList(WISHLIST_KEY);
        if (isAuthenticated) {
            try {
                const res = await fetch('/api/wishlist/hydrate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                    body: JSON.stringify({ ids: localIds, sync: localIds.length > 0, csrf: csrfToken }),
                });
                if (res.ok) {
                    const data = await res.json();
                    const serverIds = Array.isArray(data.ids) ? data.ids : [];
                    if (localIds.length > 0) writeJsonList(WISHLIST_KEY, []);
                    applyWishlistUi(serverIds);
                    return;
                }
            } catch {}
        }
        applyWishlistUi(localIds);
        hydrateWishlistPageIfPresent(localIds);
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
                if (!res.ok || data.authenticated === false) {
                    throw new Error(data.message || 'Không thể cập nhật yêu thích.');
                }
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
        showToast(saved ? `Đã lưu "${title}" vào Yêu thích ♥` : `Đã bỏ "${title}" khỏi Yêu thích`);

        const wishlistGrid = document.getElementById('wishlist-books-grid');
        if (wishlistGrid && !saved) {
            const cardEl = btn.closest('.book-card');
            if (cardEl) cardEl.remove();
            const remaining = wishlistGrid.querySelectorAll('.book-card').length;
            const emptyEl = document.getElementById('wishlist-empty-state');
            wishlistGrid.hidden = remaining === 0;
            if (emptyEl) emptyEl.hidden = remaining > 0;
        }
    });

    async function initRecentStrip() {
        const section = document.getElementById('pdp-recent-section');
        const grid = document.getElementById('pdp-recent-grid');
        if (!section) return;
        const currentBookId = section.getAttribute('data-current-book') || '';
        const list = readJsonList(RECENT_KEY);
        const updated = currentBookId ? [currentBookId, ...list.filter(x => x !== currentBookId)].slice(0, 12) : list;
        if (currentBookId) writeJsonList(RECENT_KEY, updated);
        const others = updated.filter(x => x !== currentBookId).slice(0, 5);
        if (!grid || others.length === 0) return;

        try {
            const res = await fetch('/api/wishlist/hydrate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify({ ids: others, csrf: csrfToken }),
            });
            if (!res.ok) return;
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) return;
            grid.textContent = '';
            items.forEach(item => grid.appendChild(buildDynamicBookCard(item)));
            section.hidden = false;
            applyWishlistUi(cachedWishlistIds);
        } catch {}
    }

    window.SachHayWishlist = {
        getIds: () => cachedWishlistIds.slice(),
        buildCard: buildDynamicBookCard,
    };

    document.addEventListener('DOMContentLoaded', () => {
        initWishlist();
        initRecentStrip();
    });
})();
