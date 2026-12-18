/* ==========================================================================
   SÁCH HAY — CATALOG PAGE (Mobile Filter Sheet, View Switch, Quick View)
   ========================================================================== */
(function () {
    'use strict';

    /* 1. Flash Clock if viewing ?sort=sale */
    document.querySelectorAll('[data-flash-end]').forEach(flashClock => {
        const digits = flashClock.querySelectorAll('[data-flash-digit]');
        const end = Number(flashClock.dataset.flashEnd);
        if (!digits.length || !end) return;
        function tick() {
            const seconds = Math.max(0, end - Math.floor(Date.now() / 1000));
            const parts = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60];
            digits.forEach((d, i) => { d.textContent = String(parts[i] ?? 0).padStart(2, '0'); });
        }
        tick();
        setInterval(tick, 1000);
    });

    /* 2. Mobile Filter Bottom-Sheet Drawer */
    const sidebar = document.getElementById('catalogSidebar');
    const toggleBtn = document.getElementById('mobileFilterToggle');
    const backdrop = document.getElementById('catalogFilterBackdrop');

    function setFilterOpen(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        sidebar.classList.toggle('is-open', open);
        backdrop?.classList.toggle('is-open', open);
        toggleBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open && window.innerWidth < 1024 ? 'hidden' : '';
        if (!open && toggleBtn && window.innerWidth < 1024) {
            toggleBtn.focus({ preventScroll: true });
        }
    }

    toggleBtn?.addEventListener('click', () => {
        setFilterOpen(!sidebar?.classList.contains('is-open'));
    });
    backdrop?.addEventListener('click', () => setFilterOpen(false));
    document.querySelectorAll('[data-action="close-catalog-filter"]').forEach(btn => {
        btn.addEventListener('click', () => setFilterOpen(false));
    });

    /* 3. Per-page Select Auto-Submit */
    const perPageSelect = document.getElementById('perPageSelect');
    perPageSelect?.addEventListener('change', () => perPageSelect.form?.submit());

    /* 4. Grid / List View Mode Switch */
    function setCatalogView(mode) {
        const grid = document.getElementById('catalogBookGrid');
        if (!grid) return;
        const isList = mode === 'list';
        grid.classList.toggle('is-list-view', isList);
        document.querySelectorAll('.view-btn[data-view-mode]').forEach(btn => {
            const active = btn.dataset.viewMode === mode;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        try { localStorage.setItem('sachhay_catalog_view', mode); } catch {}
    }

    document.querySelectorAll('.view-btn[data-view-mode]').forEach(btn => {
        btn.addEventListener('click', () => setCatalogView(btn.dataset.viewMode || 'grid'));
    });
    try {
        if (localStorage.getItem('sachhay_catalog_view') === 'list') setCatalogView('list');
    } catch {}

    /* 5. Quick View Modal */
    const modal = document.getElementById('bookQuickViewModal');
    let lastQuickViewTrigger = null;

    function openBookQuickView(btn) {
        const bookId = btn.getAttribute('data-quick-view') || '';
        const card = btn.closest('.book-card');
        if (!bookId || !card || !modal) return;
        lastQuickViewTrigger = btn;

        const title = card.querySelector('h3')?.textContent?.trim() || '';
        const coverSrc = card.querySelector('.book-cover-link img')?.getAttribute('src') || '/cover-placeholder.svg';
        const category = card.querySelector('.tag-cat')?.textContent?.trim() || 'Sách Hay';
        const author = card.querySelector('.book-author-line')?.textContent?.trim() || 'Đang cập nhật';
        const publisher = card.querySelector('.meta-pub')?.textContent?.trim() || 'Đang cập nhật';
        const priceFormatted = card.querySelector('.price')?.textContent?.trim() || '';
        const originalFormatted = card.querySelector('.original-price')?.textContent?.trim() || '';
        const discountBadge = card.querySelector('.discount')?.textContent?.trim() || '';
        const discountNum = parseInt(discountBadge.replace(/[^0-9]/g, ''), 10) || 0;
        const isbn = btn.getAttribute('data-qv-isbn') || '—';
        const stock = parseInt(btn.getAttribute('data-qv-stock') || '0', 10) || 0;
        const soldCount = parseInt(btn.getAttribute('data-qv-sold') || '0', 10) || 0;
        const savingsFormatted = btn.getAttribute('data-qv-save') || '';
        const snippet = btn.getAttribute('data-qv-desc') || 'Ấn phẩm chính hãng được tuyển chọn và phân phối bởi Nhà sách Sách Hay.';

        document.getElementById('qvTitle').textContent = title;
        const img = document.getElementById('qvCoverImg');
        if (img) {
            img.src = coverSrc;
            img.alt = title;
        }
        document.getElementById('qvCategory').textContent = category;
        document.getElementById('qvAuthor').textContent = author;
        document.getElementById('qvPublisher').textContent = publisher;
        document.getElementById('qvIsbn').textContent = isbn || '—';
        document.getElementById('qvSold').textContent = soldCount.toLocaleString('vi-VN') + ' lượt';
        document.getElementById('qvDesc').textContent = snippet;
        document.getElementById('qvPrice').textContent = priceFormatted;
        document.getElementById('qvBookId').value = bookId;
        document.getElementById('qvFullLink').href = '/books/' + encodeURIComponent(bookId);

        const discEl = document.getElementById('qvDiscount');
        const origEl = document.getElementById('qvOrigPrice');
        const saveEl = document.getElementById('qvSavings');
        if (discountNum > 0) {
            discEl.textContent = '-' + discountNum + '%';
            discEl.hidden = false;
            origEl.textContent = originalFormatted;
            origEl.hidden = !originalFormatted;
            saveEl.textContent = savingsFormatted ? ('Tiết kiệm ' + savingsFormatted) : '';
            saveEl.hidden = !savingsFormatted;
        } else {
            discEl.hidden = true;
            origEl.hidden = true;
            saveEl.hidden = true;
        }

        const stockEl = document.getElementById('qvStockBadge');
        const addBtn = document.getElementById('qvAddBtn');
        const qtyInput = document.getElementById('qvQtyInput');
        if (stock > 0) {
            stockEl.textContent = 'Còn ' + stock + ' sản phẩm';
            stockEl.className = 'tag-status in';
            addBtn.disabled = false;
            addBtn.textContent = 'Thêm vào giỏ hàng';
            qtyInput.max = String(Math.min(99, stock));
            qtyInput.value = '1';
        } else {
            stockEl.textContent = 'Tạm hết hàng';
            stockEl.className = 'tag-status out';
            addBtn.disabled = true;
            addBtn.textContent = 'Tạm hết hàng';
        }

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        modal.querySelector('.qv-dialog')?.scrollTo(0, 0);
        setTimeout(() => modal.querySelector('.qv-close')?.focus(), 30);
    }

    function closeBookQuickView() {
        if (!modal || !modal.classList.contains('open')) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        lastQuickViewTrigger?.focus?.({ preventScroll: true });
        lastQuickViewTrigger = null;
    }

    document.addEventListener('click', e => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;
        const qvBtn = target.closest('[data-quick-view]');
        if (qvBtn) {
            e.preventDefault();
            openBookQuickView(qvBtn);
            return;
        }
        if (target === modal || target.closest('[data-action="close-quick-view"]')) {
            closeBookQuickView();
        }
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && sidebar?.classList.contains('is-open')) {
            e.preventDefault();
            setFilterOpen(false);
            return;
        }
        if (!modal || !modal.classList.contains('open')) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeBookQuickView();
            return;
        }
        if (e.key === 'Tab') {
            const focusables = Array.from(modal.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled)'));
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });
})();
