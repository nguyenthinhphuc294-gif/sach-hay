/* ==========================================================================
   SÁCH HAY — ACCOUNT PORTAL, AUTH TABS & GUEST ORDER LOOKUP
   ========================================================================== */
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    /* 1. Login / Register Tabs */
    function switchAuthTab(tab, userInitiated = false) {
        const panels = {
            login: document.getElementById('auth-panel-login'),
            register: document.getElementById('auth-panel-register')
        };
        Object.keys(panels).forEach(k => {
            const panel = panels[k];
            if (!panel) return;
            const active = k === tab;
            panel.style.display = active ? 'block' : 'none';
            panel.hidden = !active;
        });
        const tabs = {
            login: document.getElementById('tab-btn-login'),
            register: document.getElementById('tab-btn-register')
        };
        Object.keys(tabs).forEach(t => {
            const btn = tabs[t];
            if (!btn) return;
            const active = t === tab;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (userInitiated) {
            const firstInp = panels[tab]?.querySelector('input:not([type="hidden"])');
            if (firstInp) setTimeout(() => firstInp.focus({ preventScroll: true }), 40);
            if (window.history?.replaceState) {
                const search = window.location.search || '';
                window.history.replaceState(null, '', window.location.pathname + search + '#' + tab);
            }
        }
    }

    /* 2. Logged-in Portal Tabs */
    function switchPortalTab(tabName) {
        const activePane = document.getElementById('ptab-' + tabName);
        if (!activePane) return;
        document.querySelectorAll('.portal-nav-item').forEach(item => {
            item.classList.remove('active');
            item.removeAttribute('aria-current');
        });
        document.querySelectorAll('.portal-tab-pane').forEach(pane => {
            pane.style.display = 'none';
        });
        const activeNav = document.getElementById('pnav-' + tabName);
        if (activeNav) {
            activeNav.classList.add('active');
            activeNav.setAttribute('aria-current', 'page');
        }
        activePane.style.display = 'block';
        if (window.history?.replaceState) {
            window.history.replaceState(null, '', '#' + tabName);
        }
    }

    /* 3. Order & Voucher Filter Bars */
    function filterOrderList(status, btn) {
        document.querySelectorAll('.order-filter-bar .filter-chip').forEach(c => {
            const isMatch = c === btn;
            c.classList.toggle('active', isMatch);
            c.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
        let visible = 0;
        document.querySelectorAll('.order-ticket-card').forEach(card => {
            const show = status === 'all' || card.getAttribute('data-order-status') === status;
            card.style.display = show ? 'block' : 'none';
            if (show) visible++;
        });
        const emptyBox = document.getElementById('orders-filter-empty');
        if (emptyBox) emptyBox.hidden = visible > 0;
    }

    const moreCodes = document.getElementById('more-codes');
    let voucherLimit = 6;
    function filterVoucherList(kind, btn, expand = false) {
        voucherLimit = expand ? voucherLimit + 6 : 6;
        document.querySelectorAll('.voucher-filter-bar .vfilter-chip').forEach(c => {
            const isMatch = c === btn;
            c.classList.toggle('active', isMatch);
            c.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
        let visible = 0;
        document.querySelectorAll('.voucher-ticket-card').forEach(card => {
            const show = kind === 'all' || card.getAttribute('data-kind') === kind;
            card.style.display = show && visible < voucherLimit ? 'flex' : 'none';
            if (show) visible++;
        });
        if (moreCodes) {
            moreCodes.hidden = visible <= voucherLimit;
            moreCodes.textContent = 'Xem thêm mã (' + Math.max(0, visible - voucherLimit) + ')';
        }
        const emptyBox = document.getElementById('vouchers-filter-empty');
        if (emptyBox) emptyBox.hidden = visible > 0;
    }

    if (moreCodes) {
        filterVoucherList('all', document.querySelector('.voucher-filter-bar [data-voucher-filter="all"]'));
        moreCodes.addEventListener('click', () => {
            const active = document.querySelector('.voucher-filter-bar .active');
            filterVoucherList(active.dataset.voucherFilter, active, true);
        });
    }

    function applyVoucherFromWallet(code, btn) {
        try {
            navigator.clipboard?.writeText(code);
            localStorage.setItem('sachhay_voucher', code);
            sessionStorage.setItem('sachhay_voucher', code);
        } catch {}
        btn.textContent = 'Đã chọn';
        btn.style.background = '#15803d';
        btn.style.color = '#fff';
        btn.style.borderColor = '#15803d';

        const dashboard = document.querySelector('.account-dashboard');
        const cartCount = parseInt(dashboard?.getAttribute('data-cart-count') || '0', 10) || 0;
        setTimeout(() => {
            window.location.href = (cartCount > 0 ? '/checkout?voucher=' : '/books?voucher=') + encodeURIComponent(code);
        }, 420);
    }

    /* 4. Form Validations */
    document.getElementById('authRegisterForm')?.addEventListener('submit', e => {
        const form = e.currentTarget;
        const p1 = form.querySelector('#reg-password');
        const p2 = form.querySelector('#reg-password-confirm');
        const err = document.getElementById('reg-match-error');
        if (p1 && p2 && p1.value !== p2.value) {
            e.preventDefault();
            if (err) err.style.display = 'block';
            p2.setAttribute('aria-invalid', 'true');
            p2.focus();
            return;
        }
        p2?.removeAttribute('aria-invalid');
        if (err) err.style.display = 'none';
    });

    document.getElementById('changePasswordForm')?.addEventListener('submit', e => {
        const form = e.currentTarget;
        const newP = form.querySelector('#cp-new');
        const confirmP = form.querySelector('#cp-confirm');
        const err = document.getElementById('cp-match-error');
        if (newP && confirmP && newP.value !== confirmP.value) {
            e.preventDefault();
            if (err) err.style.display = 'block';
            confirmP.focus();
            return;
        }
        if (err) err.style.display = 'none';
    });

    document.addEventListener('submit', e => {
        const form = e.target;
        if (form instanceof HTMLFormElement && form.hasAttribute('data-confirm-cancel')) {
            if (!window.confirm('Bạn có chắc chắn muốn hủy đơn hàng này?')) {
                e.preventDefault();
            }
        }
    });

    /* 5. Guest Order Lookup (/api/orders/lookup) */
    const STATUS_LABELS = {
        pending: 'Chờ xác nhận',
        confirmed: 'Đã xác nhận',
        processing: 'Đang chuẩn bị',
        shipping: 'Đang giao hàng',
        completed: 'Hoàn thành',
        cancelled: 'Đã hủy'
    };

    const lookupForm = document.getElementById('guestOrderLookupForm');
    lookupForm?.addEventListener('submit', async e => {
        e.preventDefault();
        const alertEl = document.getElementById('guestLookupAlert');
        const resultBox = document.getElementById('guestLookupResult');
        const submitBtn = lookupForm.querySelector('button[type="submit"]');
        const orderCode = (lookupForm.querySelector('[name="orderCode"]')?.value || '').trim();
        const contact = (lookupForm.querySelector('[name="contact"]')?.value || '').trim();

        if (alertEl) alertEl.hidden = true;
        if (resultBox) {
            resultBox.hidden = true;
            resultBox.textContent = '';
        }
        if (submitBtn) submitBtn.disabled = true;

        try {
            const res = await fetch('/api/orders/lookup', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify({ orderCode, contact, csrf: csrfToken })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Không tìm thấy đơn hàng.');

            if (resultBox) {
                const card = document.createElement('div');
                card.className = 'lookup-result-card';

                const head = document.createElement('div');
                head.className = 'lookup-head';
                const codeStrong = document.createElement('strong');
                codeStrong.textContent = data.orderCode || '';
                const pill = document.createElement('span');
                pill.className = 'lookup-status-pill badge-' + (data.status || 'pending');
                pill.textContent = STATUS_LABELS[data.status] || data.status || 'Chờ xác nhận';
                head.append(codeStrong, pill);

                const meta = document.createElement('p');
                meta.className = 'lookup-meta';
                const methods = {COD:'Trả khi nhận hàng', BANK_TRANSFER:'Chuyển khoản VietQR', STORE_PICKUP:'Nhận tại nhà sách'};
                meta.textContent = [data.customerLabel, data.deliveryArea, methods[data.paymentMethod]].filter(Boolean).join(' · ');
                const history = document.createElement('ol');
                history.className = 'receipt-history';
                for (const entry of [...(data.statusHistory || [])].reverse()) {
                    const row = document.createElement('li');
                    const date = document.createElement('time');
                    date.textContent = new Date(entry.timestamp).toLocaleString('vi-VN', {
                        timeZone:'Asia/Ho_Chi_Minh', hour:'2-digit', minute:'2-digit', day:'2-digit', month:'2-digit', year:'numeric'
                    });
                    row.append(STATUS_LABELS[entry.status] || entry.status, date);
                    history.append(row);
                }

                const ul = document.createElement('ul');
                ul.className = 'lookup-items-list';
                (Array.isArray(data.items) ? data.items : []).forEach(it => {
                    const li = document.createElement('li');
                    const s1 = document.createElement('span');
                    s1.textContent = `${it.title} × ${it.quantity}`;
                    const s2 = document.createElement('strong');
                    s2.textContent = Number(it.total || 0).toLocaleString('vi-VN') + ' ₫';
                    li.append(s1, s2);
                    ul.appendChild(li);
                });

                const totRow = document.createElement('div');
                totRow.className = 'lookup-total-row';
                const tLbl = document.createElement('span');
                tLbl.textContent = 'Tổng giá trị đơn';
                const tVal = document.createElement('strong');
                tVal.textContent = Number(data.total || 0).toLocaleString('vi-VN') + ' ₫';
                totRow.append(tLbl, tVal);

                const fees = document.createElement('div');
                fees.className = 'lookup-meta';
                fees.textContent = 'Phí vận chuyển: ' + Number(data.shippingFee).toLocaleString('vi-VN') + ' ₫'
                    + (data.discount ? ' · Giảm giá: ' + Number(data.discount).toLocaleString('vi-VN') + ' ₫' : '');
                card.append(head, meta, history, ul, fees, totRow);
                resultBox.appendChild(card);
                resultBox.hidden = false;
                resultBox.scrollIntoView({block:'nearest'});
            }
        } catch (err) {
            if (alertEl) {
                alertEl.textContent = err.message || 'Không thể tra cứu đơn hàng.';
                alertEl.hidden = false;
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    /* 6. Delegated Clicks */
    document.addEventListener('click', e => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        const authTabBtn = target.closest('[data-auth-tab]');
        if (authTabBtn) {
            switchAuthTab(authTabBtn.getAttribute('data-auth-tab') || 'login', true);
            return;
        }
        const portalTabBtn = target.closest('[data-portal-tab]');
        if (portalTabBtn) {
            switchPortalTab(portalTabBtn.getAttribute('data-portal-tab') || 'orders');
            return;
        }
        const orderFilterBtn = target.closest('[data-order-filter]');
        if (orderFilterBtn) {
            const status = orderFilterBtn.getAttribute('data-order-filter') || 'all';
            const chip = status === 'all' && !orderFilterBtn.classList.contains('filter-chip')
                ? document.querySelector('.order-filter-bar .filter-chip[data-order-filter="all"]')
                : orderFilterBtn;
            filterOrderList(status, chip || orderFilterBtn);
            return;
        }
        const voucherFilterBtn = target.closest('[data-voucher-filter]');
        if (voucherFilterBtn) {
            const kind = voucherFilterBtn.getAttribute('data-voucher-filter') || 'all';
            const chip = kind === 'all' && !voucherFilterBtn.classList.contains('vfilter-chip')
                ? document.querySelector('.voucher-filter-bar .vfilter-chip[data-voucher-filter="all"]')
                : voucherFilterBtn;
            filterVoucherList(kind, chip || voucherFilterBtn);
            return;
        }
        const applyVoucherBtn = target.closest('[data-apply-voucher]');
        if (applyVoucherBtn) {
            applyVoucherFromWallet(applyVoucherBtn.getAttribute('data-apply-voucher') || '', applyVoucherBtn);
            return;
        }
        if (target.closest('[data-action="scroll-address-form"]')) {
            document.getElementById('edit-address-form-box')?.scrollIntoView({ behavior: 'smooth' });
        }
    });

    /* 7. Initial Hash Routing */
    function initHashTab() {
        const hash = (window.location.hash || '').replace('#', '');
        if (document.getElementById('auth-panel-login')) {
            switchAuthTab(hash === 'register' ? 'register' : 'login');
        } else if (hash && document.getElementById('ptab-' + hash)) {
            switchPortalTab(hash);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHashTab);
    } else {
        initHashTab();
    }
})();
