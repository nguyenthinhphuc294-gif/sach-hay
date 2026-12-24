/* ==========================================================================
   SÁCH HAY — PRODUCT DETAIL PAGE (Buybox, Sticky Bar, Modals, Reviews)
   ========================================================================== */
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    /* 1. Quantity Stepper */
    function stepPdpQty(delta) {
        const input = document.getElementById('pdpQtyInput');
        if (!input) return;
        const min = parseInt(input.min || '1', 10);
        const max = parseInt(input.max || '99', 10);
        let val = parseInt(input.value || '1', 10);
        if (Number.isNaN(val)) val = min;
        const next = Math.max(min, Math.min(max, val + delta));
        input.value = String(next);
    }

    document.getElementById('pdpQtyInput')?.addEventListener('change', () => stepPdpQty(0));

    /* 2. Copy Promo Voucher */
    function copyPdpVoucher(btn) {
        const code = btn.getAttribute('data-voucher-code');
        if (!code) return;
        const finish = () => {
            btn.classList.add('is-copied');
            const codeEl = btn.querySelector('.v-code');
            const orig = codeEl ? codeEl.textContent : code;
            if (codeEl) codeEl.textContent = '✓ ' + code;
            try {
                localStorage.setItem('sachhay_voucher', code);
                sessionStorage.setItem('sachhay_voucher', code);
            } catch {}
            window.showToast?.('Đã sao chép mã ưu đãi ' + code);
            setTimeout(() => {
                btn.classList.remove('is-copied');
                if (codeEl) codeEl.textContent = orig;
            }, 1600);
        };
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(code).then(finish).catch(finish);
        } else {
            finish();
        }
    }

    /* 3. 1-Click Buy Now -> Straight to /checkout */
    async function buyNowPdp(triggerBtn) {
        const form = document.getElementById('pdpAddCartForm');
        if (!form) return;
        const bookId = form.querySelector('input[name="book"]')?.value || '';
        const btn = triggerBtn || document.getElementById('pdpBuyNowBtn');
        const originalText = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang chuyển...';
        }
        try {
            const res = await fetch('/cart', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Cart error');
            window.location.href = '/checkout' + (bookId ? ('?selected=' + encodeURIComponent(bookId)) : '');
        } catch {
            if (btn) {
                btn.disabled = false;
                btn.textContent = originalText;
            }
            form.submit();
        }
    }

    /* 4. Mobile Sticky Buy Bar via IntersectionObserver */
    const actionsBox = document.querySelector('.pdp-actions-box');
    const stickyBar = document.getElementById('pdpStickyBar');
    if (actionsBox && stickyBar && 'IntersectionObserver' in window) {
        const obs = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                const show = !entry.isIntersecting && entry.boundingClientRect.top < 0;
                stickyBar.classList.toggle('is-visible', show);
                document.body.classList.toggle('has-pdp-sticky', show);
            });
        }, { threshold: 0.05 });
        obs.observe(actionsBox);
    }

    /* 5. Collapsible Long Description */
    const descBody = document.getElementById('pdpDescBody');
    const descToggle = document.getElementById('pdpDescToggle');
    if (descBody && descToggle) {
        if (descBody.scrollHeight > 240) {
            descBody.classList.add('pdp-desc-collapsible', 'is-collapsed');
            descToggle.hidden = false;
        }
        descToggle.addEventListener('click', () => {
            const collapsed = descBody.classList.toggle('is-collapsed');
            descToggle.textContent = collapsed ? 'Xem thêm nội dung ▾' : 'Thu gọn nội dung ▴';
            descToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    }

    /* 6. Cover Lightbox & Sample Reader Modals */
    const coverModal = document.getElementById('coverLightboxModal');
    const sampleModal = document.getElementById('sampleReaderModal');
    let lastModalTrigger = null;

    function openModal(modal, trigger, closeSelector) {
        if (!modal) return;
        lastModalTrigger = trigger || document.activeElement;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        setTimeout(() => modal.querySelector(closeSelector)?.focus(), 30);
    }

    function closeModal(modal) {
        if (!modal || modal.hidden) return;
        modal.hidden = true;
        document.body.style.overflow = '';
        lastModalTrigger?.focus?.({ preventScroll: true });
        lastModalTrigger = null;
    }

    /* 7. Delegated PDP Clicks */
    document.addEventListener('click', e => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        const starBtn = target.closest('#pdpReviewForm .pdp-star-btn[data-star-val]');
        if (starBtn) {
            const val = parseInt(starBtn.getAttribute('data-star-val') || '5', 10);
            const ratingInput = document.getElementById('pdpRevRating');
            if (ratingInput) ratingInput.value = String(val);
            document.querySelectorAll('#pdpReviewForm .pdp-star-btn').forEach(b => {
                const bVal = parseInt(b.getAttribute('data-star-val') || '0', 10);
                const active = bVal <= val;
                b.classList.toggle('is-selected', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            return;
        }

        const actionEl = target.closest('[data-action]');
        if (!actionEl) return;
        const action = actionEl.getAttribute('data-action');

        if (action === 'pdp-qty-step') {
            stepPdpQty(parseInt(actionEl.getAttribute('data-step') || '0', 10));
        } else if (action === 'copy-pdp-voucher') {
            copyPdpVoucher(actionEl);
        } else if (action === 'pdp-buy-now') {
            buyNowPdp(actionEl);
        } else if (action === 'pdp-sticky-add') {
            document.getElementById('pdpAddCartForm')?.requestSubmit();
        } else if (action === 'open-cover-lightbox') {
            openModal(coverModal, actionEl, '.pdp-lightbox-close');
        } else if (action === 'close-cover-lightbox') {
            closeModal(coverModal);
        } else if (action === 'open-sample-reader') {
            openModal(sampleModal, actionEl, '.pdp-sample-close');
        } else if (action === 'close-sample-reader') {
            closeModal(sampleModal);
        } else if (action === 'sample-font-step') {
            const page = document.getElementById('sampleReaderPage');
            if (!page) return;
            const size = Number(page.dataset.size || 16) + Number(actionEl.dataset.step || 0);
            page.dataset.size = String(Math.max(14, Math.min(21, size)));
        } else if (action === 'sample-theme') {
            const body = sampleModal?.querySelector('.pdp-sample-body');
            if (!body) return;
            sampleModal.querySelectorAll('[data-action="sample-theme"]').forEach(button => {
                body.classList.toggle('theme-' + button.dataset.theme, button === actionEl);
                button.setAttribute('aria-pressed', String(button === actionEl));
            });
        } else if (action === 'sample-summary') {
            closeModal(sampleModal);
            const summary = document.querySelector('[data-action="pdp-ai-mode"][data-ai-mode="summary"]');
            summary?.focus();
            summary?.click();
        } else if (action === 'sample-add-cart') {
            closeModal(sampleModal);
            document.getElementById('pdpAddCartForm')?.requestSubmit();
        } else if (action === 'pdp-ai-mode') {
            runPdpAiInsight(actionEl.getAttribute('data-ai-mode') || 'summary', '', actionEl);
        }
    });

    document.addEventListener('keydown', e => {
        const activeModal = (coverModal && !coverModal.hidden)
            ? coverModal
            : ((sampleModal && !sampleModal.hidden) ? sampleModal : null);
        if (!activeModal) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal(activeModal);
            return;
        }
        if (e.key === 'Tab') {
            const focusable = Array.from(activeModal.querySelectorAll('button:not([disabled]), [href], input:not([disabled])'));
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    /* 8. AJAX Customer Review Submission */
    const reviewForm = document.getElementById('pdpReviewForm');
    reviewForm?.addEventListener('submit', async e => {
        e.preventDefault();
        const bookId = reviewForm.getAttribute('data-book-id') || '';
        const alertEl = document.getElementById('pdpReviewAlert');
        const submitBtn = document.getElementById('pdpRevSubmitBtn');
        const nameEl = document.getElementById('pdpRevName');
        const commentEl = document.getElementById('pdpRevComment');
        const ratingEl = document.getElementById('pdpRevRating');

        if (alertEl) alertEl.hidden = true;
        const nameVal = (nameEl?.value || '').trim();
        const commentVal = (commentEl?.value || '').trim();
        const ratingVal = parseInt(ratingEl?.value || '5', 10);
        if (nameVal.length < 2 || commentVal.length < 10) {
            if (alertEl) {
                alertEl.textContent = 'Vui lòng nhập tên (tối thiểu 2 ký tự) và nhận xét từ 10 ký tự trở lên.';
                alertEl.hidden = false;
            }
            return;
        }
        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await fetch('/api/books/' + encodeURIComponent(bookId) + '/reviews', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify({ name: nameVal, rating: ratingVal, comment: commentVal, csrf: csrfToken })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Không thể gửi đánh giá.');

            document.getElementById('pdpReviewsEmpty')?.remove();
            const listEl = document.getElementById('pdpReviewsList');
            if (listEl && data.review) {
                const item = document.createElement('article');
                item.className = 'pdp-review-item';
                const head = document.createElement('div');
                head.className = 'pdp-review-head';
                const strong = document.createElement('strong');
                strong.textContent = data.review.name;
                head.appendChild(strong);
                if (data.review.verifiedPurchase) {
                    const badge = document.createElement('span');
                    badge.className = 'rev-verified-badge';
                    badge.textContent = '✓ Đã mua tại Sách Hay';
                    head.appendChild(badge);
                }
                const stars = document.createElement('span');
                stars.className = 'rev-stars';
                const rNum = Number(data.review.rating) || 5;
                stars.textContent = '★'.repeat(rNum) + '☆'.repeat(Math.max(0, 5 - rNum));
                const tm = document.createElement('time');
                tm.textContent = String(data.review.createdAt || '').slice(0, 10);
                head.append(stars, tm);

                const bodyP = document.createElement('p');
                bodyP.className = 'pdp-review-body';
                bodyP.textContent = data.review.comment;
                item.append(head, bodyP);
                listEl.prepend(item);
            }
            if (data.summary) {
                const avgEl = document.getElementById('pdpRevAvgVal');
                const totalEl = document.getElementById('pdpRevTotalCount');
                const lblEl = document.getElementById('pdpRevCountLabel');
                if (avgEl) avgEl.textContent = Number(data.summary.average || 0).toFixed(1);
                if (totalEl) totalEl.textContent = String(data.summary.count || 0);
                if (lblEl) lblEl.textContent = (data.summary.count || 0) + ' lượt đánh giá';
                const tot = Math.max(1, Number(data.summary.count || 0));
                [5, 4, 3, 2, 1].forEach(st => {
                    const cnt = Number((data.summary.distribution || {})[st] || 0);
                    const bar = document.querySelector('[data-star-bar="' + st + '"]');
                    const cntEl = document.querySelector('[data-star-count="' + st + '"]');
                    if (bar) bar.style.width = Math.round((cnt / tot) * 100) + '%';
                    if (cntEl) cntEl.textContent = String(cnt);
                });
            }
            if (commentEl) commentEl.value = '';
            window.showToast?.('Cảm ơn bạn đã gửi đánh giá sách!');
        } catch (err) {
            if (alertEl) {
                alertEl.textContent = err.message || 'Không thể gửi đánh giá.';
                alertEl.hidden = false;
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    /* 9. DeepSeek AI Book Analyst & Q&A */
    const aiPanel = document.getElementById('pdpAiPanel');
    const aiAskForm = document.getElementById('pdpAiAskForm');
    const aiQuestionInput = document.getElementById('pdpAiQuestion');
    const aiAskBtn = document.getElementById('pdpAiAskBtn');
    const aiResultBox = document.getElementById('pdpAiResult');
    const aiLoadingEl = document.getElementById('pdpAiLoading');
    const aiTextEl = document.getElementById('pdpAiText');
    const aiBooksEl = document.getElementById('pdpAiBooks');
    let aiBusy = false;

    function renderSafeAiMarkdown(container, rawText) {
        container.textContent = '';
        const lines = String(rawText || '')
            .split(/\r?\n/)
            .map(l => l.replace(/^\s*#{1,4}\s+/, '').replace(/^\s*[\*-]\s+/, '• ').trimEnd());
        const cleaned = lines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
        const re = /(\*\*[^*\n]{1,220}\*\*|(?:^|[\s(])(\/(?:books(?:\/[a-zA-Z0-9_-]+|\?sort=sale)?|hoi-sach-online|giang-sinh|manga(?:\/[a-zA-Z0-9_-]+)?|danh-muc\/[a-zA-Z0-9_-]+|account(?:#[a-zA-Z0-9_-]+)?))(?=[.,;:!?)\s]|$))/g;
        let last = 0;
        let m;
        while ((m = re.exec(cleaned)) !== null) {
            const full = m[0];
            let start = m.index;
            if (m[2] && full[0] !== '/') start += full.indexOf('/');
            if (start > last) container.append(document.createTextNode(cleaned.slice(last, start)));
            if (m[2]) {
                const a = document.createElement('a');
                a.href = m[2];
                a.className = 'pdp-ai-link';
                a.textContent = m[2];
                container.append(a);
            } else if (full.startsWith('**') && full.endsWith('**')) {
                const b = document.createElement('strong');
                b.textContent = full.slice(2, -2);
                container.append(b);
            } else {
                container.append(document.createTextNode(full));
            }
            last = m.index + full.length;
        }
        if (last < cleaned.length) container.append(document.createTextNode(cleaned.slice(last)));
    }

    async function quickAddCompanionBook(book, btn) {
        const id = String(book?.id || '').trim();
        if (!/^[a-zA-Z0-9_-]{1,80}$/.test(id)) return;
        const orig = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Đang thêm...';
        try {
            const fd = new FormData();
            fd.set('csrf', csrfToken);
            fd.set('action', 'add');
            fd.set('book', id);
            fd.set('quantity', '1');
            const res = await fetch('/cart', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: fd
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Lỗi giỏ hàng');
            document.querySelectorAll('[data-cart-badge]').forEach(el => {
                el.textContent = String(data.cartCount || 0);
                if (data.cartCount > 0) el.style.display = 'flex';
            });
            btn.textContent = '✓ Đã thêm';
            window.showToast?.(data.message || ('Đã thêm "' + (book.title || 'sách') + '" vào giỏ!'));
            setTimeout(() => {
                btn.textContent = orig;
                btn.disabled = false;
            }, 1500);
        } catch (err) {
            btn.textContent = orig;
            btn.disabled = false;
            window.showToast?.(err.message || 'Không thể thêm vào giỏ.', 'error');
        }
    }

    function renderPdpAiCompanionBooks(books) {
        if (!aiBooksEl) return;
        aiBooksEl.textContent = '';
        if (!Array.isArray(books) || !books.length) {
            aiBooksEl.hidden = true;
            return;
        }
        books.forEach(book => {
            const card = document.createElement('div');
            card.className = 'pdp-ai-book';
            const link = document.createElement('a');
            link.className = 'pdp-ai-book-main';
            link.href = /^\/books\/[a-zA-Z0-9_-]+$/.test(String(book.url || '')) ? book.url : '/books';
            const img = document.createElement('img');
            img.src = book.image || '/media/hero-books.jpg';
            img.alt = '';
            img.width = 44;
            img.height = 60;
            img.loading = 'lazy';
            const meta = document.createElement('div');
            meta.className = 'pdp-ai-book-meta';
            const t = document.createElement('strong');
            t.textContent = String(book.title || '');
            const p = document.createElement('span');
            p.textContent = book.priceFormatted || ((Number(book.price || 0)).toLocaleString('vi-VN') + ' ₫');
            meta.append(t, p);
            link.append(img, meta);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pdp-ai-book-add';
            const inStock = book.inStock !== false;
            btn.disabled = !inStock;
            btn.textContent = inStock ? '+ Thêm giỏ' : 'Tạm hết';
            if (inStock) btn.addEventListener('click', () => quickAddCompanionBook(book, btn));

            card.append(link, btn);
            aiBooksEl.append(card);
        });
        aiBooksEl.hidden = false;
    }

    async function runPdpAiInsight(mode, question, triggerChip) {
        if (!aiPanel || aiBusy) return;
        const bookId = aiPanel.getAttribute('data-book-id') || '';
        if (!bookId) return;

        aiBusy = true;
        aiPanel.querySelectorAll('.pdp-ai-chip').forEach(c => {
            c.classList.toggle('is-active', c === triggerChip);
            c.disabled = true;
        });
        if (aiAskBtn) aiAskBtn.disabled = true;
        if (aiResultBox) aiResultBox.hidden = false;
        if (aiLoadingEl) aiLoadingEl.hidden = false;
        if (aiTextEl) aiTextEl.textContent = '';
        if (aiBooksEl) aiBooksEl.hidden = true;

        try {
            const res = await fetch('/api/books/' + encodeURIComponent(bookId) + '/ai-insight', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1'
                },
                body: JSON.stringify({ mode, question })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || data.error || 'Trợ lý AI tạm bận.');
            if (aiTextEl) renderSafeAiMarkdown(aiTextEl, data.reply || '');
            renderPdpAiCompanionBooks(data.books || []);
        } catch (err) {
            if (aiTextEl) aiTextEl.textContent = err.message || 'Kết nối AI tạm gián đoạn, bạn thử lại sau ít giây nhé.';
        } finally {
            if (aiLoadingEl) aiLoadingEl.hidden = true;
            aiBusy = false;
            aiPanel.querySelectorAll('.pdp-ai-chip').forEach(c => { c.disabled = false; });
            if (aiAskBtn) aiAskBtn.disabled = false;
        }
    }

    aiAskForm?.addEventListener('submit', e => {
        e.preventDefault();
        const q = (aiQuestionInput?.value || '').trim();
        if (!q) {
            aiQuestionInput?.focus();
            return;
        }
        runPdpAiInsight('ask', q, null);
    });
})();
