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
        } else if (action === 'sample-add-cart') {
            closeModal(sampleModal);
            document.getElementById('pdpAddCartForm')?.requestSubmit();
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
})();
