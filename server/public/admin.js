/* ==========================================================================
   SÁCH HAY ADMIN WORKSPACE — INTERACTION, SVG CHART & DELEGATED EVENTS
   (Zero inline HTML event handlers; reads JSON data island #adminChartData)
   ========================================================================== */
(function () {
    'use strict';

    const PLACEHOLDER_COVER = "data:image/svg+xml;utf8,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27100%27 height=%27140%27 viewBox=%270 0 100 140%27%3E%3Crect width=%27100%27 height=%27140%27 rx=%276%27 fill=%27%23efece6%27/%3E%3Cpath d=%27M32 44h36v52H32z%27 fill=%27none%27 stroke=%27%23999287%27 stroke-width=%272%27/%3E%3Cpath d=%27M39 56h22M39 65h15%27 stroke=%27%23999287%27 stroke-width=%272%27 stroke-linecap=%27round%27/%3E%3C/svg%3E";

    window.handleAdminCoverError = function (img) {
        if (!img || img.dataset.fallbackApplied === '1') return;
        img.dataset.fallbackApplied = '1';
        img.src = PLACEHOLDER_COVER;
    };

    document.addEventListener('error', (event) => {
        const target = event.target;
        if (target instanceof HTMLImageElement && target.hasAttribute('data-admin-cover')) {
            window.handleAdminCoverError(target);
        }
    }, true);

    function parseChartPayload() {
        const node = document.getElementById('adminChartData');
        if (!node || !node.textContent) return {};
        try {
            return JSON.parse(node.textContent);
        } catch {
            return {};
        }
    }
    const chartDataPayload = parseChartPayload();

    const prefersReducedMotion = () =>
        Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    const formatNumberVi = (n) => Math.round(Number(n) || 0).toLocaleString('vi-VN');
    const formatMoneyVi = (n) => formatNumberVi(n) + ' ₫';

    /* ----------------------------------------------------------------------
       1. MOBILE SIDEBAR DRAWER & MODAL FOCUS HELPERS
       ---------------------------------------------------------------------- */
    let lastModalTrigger = null;

    function getFocusableInModal(modalEl) {
        return Array.from(modalEl.querySelectorAll('a[href], button:not(:disabled), input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'))
            .filter((node) => node.offsetParent !== null);
    }

    function openAdminModal(modalEl) {
        if (!modalEl) return;
        lastModalTrigger = document.activeElement;
        modalEl.classList.add('active');
        modalEl.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        const focusables = getFocusableInModal(modalEl);
        const firstInput = focusables.find((el) => el.matches('input, select, textarea')) || focusables[0];
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 30);
        }
    }

    function closeAdminModal(modalEl) {
        if (!modalEl || !modalEl.classList.contains('active')) return;
        modalEl.classList.remove('active');
        modalEl.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.admin-modal-overlay.active')) {
            document.body.style.overflow = '';
        }
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus({ preventScroll: true });
        }
        lastModalTrigger = null;
    }

    function setSidebarOpen(open) {
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('adminSidebarBackdrop');
        const toggleBtn = document.getElementById('adminMenuToggle');
        if (!sidebar) return;

        const wasOpen = sidebar.classList.contains('is-open');
        sidebar.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('is-open', open);
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (!open && wasOpen && toggleBtn && window.innerWidth <= 1024) {
            toggleBtn.focus({ preventScroll: true });
        }
    }

    window.toggleAdminSidebar = function (forceState) {
        const sidebar = document.getElementById('adminSidebar');
        if (!sidebar) return;
        const next = typeof forceState === 'boolean' ? forceState : !sidebar.classList.contains('is-open');
        setSidebarOpen(next);
    };

    /* ----------------------------------------------------------------------
       2. SECTION NAVIGATION & QUICK ACTION JUMPS
       ---------------------------------------------------------------------- */
    const SECTION_TITLES = {
        dashboard: 'Bảng điều khiển',
        revenue: 'Báo cáo doanh thu',
        orders: 'Quản lý đơn hàng',
        books: 'Kho sản phẩm',
        cafe: 'Thực đơn Café Tầng 6',
        vouchers: 'Mã giảm giá',
        contacts: 'Tin nhắn liên hệ',
        settings: 'Cấu hình & máy chủ'
    };

    window.selectAdminSection = function (sectionKey) {
        if (!SECTION_TITLES[sectionKey]) sectionKey = 'dashboard';

        document.querySelectorAll('.sidebar-item-btn').forEach((btn) => {
            const active = btn.dataset.nav === sectionKey;
            btn.classList.toggle('active', active);
            if (active) {
                btn.setAttribute('aria-current', 'page');
            } else {
                btn.removeAttribute('aria-current');
            }
        });

        document.querySelectorAll('.admin-view-pane').forEach((pane) => {
            pane.classList.toggle('active', pane.id === 'pane-' + sectionKey);
        });

        const titleEl = document.getElementById('pageTitleText');
        if (titleEl) {
            titleEl.textContent = SECTION_TITLES[sectionKey];
        }

        if (history.replaceState) {
            const search = window.location.search || '';
            history.replaceState(null, '', window.location.pathname + search + '#' + sectionKey);
        }

        setSidebarOpen(false);
        window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    };

    window.jumpToPendingOrders = function () {
        const mode = document.querySelector('#adminOrdersFilterForm [name="demo"]')?.value || 'off';
        window.location.href = '/admin?demo=' + mode + '&order_status=pending#orders';
    };

    window.restockBook = function (bookData) {
        window.editBookModalDialog(bookData);
        setTimeout(() => {
            const stockInput = document.getElementById('inputStock');
            if (stockInput) {
                stockInput.focus();
                if (typeof stockInput.select === 'function') stockInput.select();
            }
        }, 60);
    };

    /* ----------------------------------------------------------------------
       3. ONE-TIME COUNT-UP FOR METRICS
       ---------------------------------------------------------------------- */
    let hasCountedUp = false;
    function runMetricsCountUpOnce() {
        if (hasCountedUp) return;
        hasCountedUp = true;

        const nodes = document.querySelectorAll('[data-countup]');
        if (!nodes.length) return;

        const reduced = prefersReducedMotion();
        nodes.forEach((el) => {
            const target = Number(el.dataset.countup || 0);
            const suffix = el.dataset.suffix || '';
            if (reduced || target === 0) {
                el.textContent = formatNumberVi(target) + suffix;
                return;
            }

            const duration = 580;
            const start = performance.now();
            function tick(now) {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                const current = Math.round(target * eased);
                el.textContent = formatNumberVi(current) + suffix;
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = formatNumberVi(target) + suffix;
                }
            }
            requestAnimationFrame(tick);
        });
    }

    /* ----------------------------------------------------------------------
       4. SELF-CONTAINED SVG REVENUE & ORDERS CHART (7 DAYS / 30 DAYS)
       ---------------------------------------------------------------------- */
    let chartAnimatedOnce = false;
    let currentChartDays = 7;

    function formatShortCurrencyAxis(val) {
        if (val <= 0) return '0';
        if (val >= 1000000) {
            const tr = val / 1000000;
            return (Number.isInteger(tr) ? tr : tr.toFixed(1).replace('.', ',')) + 'tr';
        }
        return Math.round(val / 1000) + 'k';
    }

    window.switchDashboardChartRange = function (days) {
        currentChartDays = Number(days) === 30 ? 30 : 7;
        document.querySelectorAll('[data-chart-range]').forEach((btn) => {
            const active = Number(btn.dataset.chartRange) === currentChartDays;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        renderDashboardChart(currentChartDays);
    };

    function renderDashboardChart(days) {
        const svg = document.getElementById('admRevenueSvg');
        const emptyOverlay = document.getElementById('admChartEmptyOverlay');
        const emptyText = document.getElementById('admChartEmptyText');
        const tooltip = document.getElementById('admChartTooltip');
        const series = days === 30 ? (chartDataPayload.days30 || []) : (chartDataPayload.days7 || []);

        if (!svg || !series.length) return;
        if (tooltip) tooltip.hidden = true;

        const rectW = Math.round(svg.getBoundingClientRect().width || svg.clientWidth || 760);
        const W = Math.max(300, rectW);
        const H = 228;
        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        const padL = 46;
        const padR = 16;
        const padT = 16;
        const padB = 32;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;
        const baseY = padT + plotH;

        const totalOrdersInWindow = series.reduce((sum, d) => sum + (Number(d.orders) || 0), 0);
        const maxRev = Math.max(0, ...series.map((d) => Number(d.revenue) || 0));
        const maxOrd = Math.max(1, ...series.map((d) => Number(d.orders) || 0));
        const yCeil = maxRev > 0 ? Math.ceil(maxRev / 100000) * 100000 : 600000;

        const ns = 'http://www.w3.org/2000/svg';
        while (svg.firstChild) svg.removeChild(svg.firstChild);

        const el = (tag, attrs) => {
            const node = document.createElementNS(ns, tag);
            Object.entries(attrs || {}).forEach(([k, v]) => node.setAttribute(k, String(v)));
            return node;
        };

        const defs = el('defs');
        const grad = el('linearGradient', { id: 'admRevAreaGrad', x1: '0', y1: '0', x2: '0', y2: '1' });
        grad.appendChild(el('stop', { offset: '0%', 'stop-color': '#c92127', 'stop-opacity': '0.15' }));
        grad.appendChild(el('stop', { offset: '100%', 'stop-color': '#c92127', 'stop-opacity': '0.0' }));
        defs.appendChild(grad);
        svg.appendChild(defs);

        const steps = 3;
        for (let i = 0; i <= steps; i++) {
            const ratio = i / steps;
            const y = Math.round(baseY - ratio * plotH) + 0.5;
            svg.appendChild(el('line', {
                x1: padL,
                y1: y,
                x2: W - padR,
                y2: y,
                stroke: i === 0 ? '#dbd6cc' : '#edeae3',
                'stroke-width': '1',
                'stroke-dasharray': i === 0 ? 'none' : '3 3'
            }));

            const labelVal = totalOrdersInWindow === 0 ? (i * 200000) : Math.round((yCeil * ratio));
            const txt = el('text', {
                x: padL - 8,
                y: y + 4,
                'text-anchor': 'end',
                fill: '#999287',
                'font-size': '11'
            });
            txt.textContent = formatShortCurrencyAxis(labelVal);
            svg.appendChild(txt);
        }

        const count = series.length;
        const stepX = count > 1 ? plotW / (count - 1) : plotW;
        const isNarrowChart = W < 520;

        series.forEach((pt, idx) => {
            let showLabel = false;
            if (days === 7) {
                showLabel = isNarrowChart ? (idx % 2 === 0) : true;
            } else {
                showLabel = isNarrowChart
                    ? (idx === 0 || idx === count - 1 || idx === 10 || idx === 20)
                    : (idx === 0 || idx === count - 1 || idx % 5 === 0);
            }
            if (!showLabel) return;
            const x = count > 1 ? padL + idx * stepX : padL + plotW / 2;
            const t = el('text', {
                x,
                y: H - 9,
                'text-anchor': idx === 0 ? 'start' : (idx === count - 1 ? 'end' : 'middle'),
                fill: '#857f77',
                'font-size': '11'
            });
            t.textContent = pt.label;
            svg.appendChild(t);
        });

        if (totalOrdersInWindow === 0) {
            const mutedPoints = series.map((_, idx) => {
                const x = padL + idx * stepX;
                const wave = Math.sin((idx / Math.max(1, count - 1)) * Math.PI * 1.6) * 14 + 22;
                const y = baseY - wave;
                return `${idx === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`;
            }).join(' ');

            svg.appendChild(el('path', {
                d: mutedPoints,
                fill: 'none',
                stroke: '#d8d2c7',
                'stroke-width': '1.75',
                'stroke-dasharray': '5 5'
            }));

            if (emptyText) {
                emptyText.textContent = days === 30
                    ? 'Chưa có đơn hàng nào trong 30 ngày qua'
                    : 'Chưa có đơn hàng nào trong 7 ngày qua';
            }
            if (emptyOverlay) emptyOverlay.hidden = false;
            return;
        }

        if (emptyOverlay) emptyOverlay.hidden = true;

        const barWidth = days === 30 ? Math.max(6, (plotW / count) * 0.48) : 22;
        series.forEach((pt, idx) => {
            const ord = Number(pt.orders) || 0;
            if (ord <= 0) return;
            const xCenter = padL + idx * stepX;
            const barH = Math.max(4, (ord / maxOrd) * (plotH * 0.36));
            svg.appendChild(el('rect', {
                x: (xCenter - barWidth / 2).toFixed(1),
                y: (baseY - barH).toFixed(1),
                width: barWidth.toFixed(1),
                height: barH.toFixed(1),
                rx: '3',
                fill: '#e3ded4'
            }));
        });

        const coords = series.map((pt, idx) => {
            const x = padL + idx * stepX;
            const rev = Number(pt.revenue) || 0;
            const y = baseY - (rev / Math.max(1, yCeil)) * plotH;
            return { x, y, pt };
        });

        const lineD = coords.map((c, idx) => `${idx === 0 ? 'M' : 'L'}${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
        const areaD = `${lineD} L${coords[coords.length - 1].x.toFixed(1)},${baseY} L${coords[0].x.toFixed(1)},${baseY} Z`;

        svg.appendChild(el('path', { d: areaD, fill: 'url(#admRevAreaGrad)' }));

        const revPath = el('path', {
            d: lineD,
            fill: 'none',
            stroke: '#c92127',
            'stroke-width': '2.25',
            'stroke-linecap': 'round',
            'stroke-linejoin': 'round'
        });
        svg.appendChild(revPath);

        if (!chartAnimatedOnce && !prefersReducedMotion() && typeof revPath.getTotalLength === 'function') {
            chartAnimatedOnce = true;
            const len = revPath.getTotalLength();
            revPath.style.strokeDasharray = `${len}`;
            revPath.style.strokeDashoffset = `${len}`;
            revPath.getBoundingClientRect();
            revPath.style.transition = 'stroke-dashoffset 0.7s cubic-bezier(0.22, 1, 0.36, 1)';
            revPath.style.strokeDashoffset = '0';
        } else {
            chartAnimatedOnce = true;
        }

        const guideLine = el('line', {
            x1: padL,
            y1: padT,
            x2: padL,
            y2: baseY,
            stroke: '#c5bfb4',
            'stroke-width': '1',
            'stroke-dasharray': '3 3',
            opacity: '0'
        });
        svg.appendChild(guideLine);

        coords.forEach((c) => {
            const dot = el('circle', {
                cx: c.x.toFixed(1),
                cy: c.y.toFixed(1),
                r: days === 30 ? '3' : '4',
                fill: '#ffffff',
                stroke: '#c92127',
                'stroke-width': '2'
            });
            svg.appendChild(dot);

            const hitW = Math.max(14, plotW / count);
            const hit = el('rect', {
                x: (c.x - hitW / 2).toFixed(1),
                y: padT,
                width: hitW.toFixed(1),
                height: plotH,
                fill: 'transparent',
                style: 'cursor: pointer;'
            });

            hit.addEventListener('mouseenter', () => {
                guideLine.setAttribute('x1', c.x.toFixed(1));
                guideLine.setAttribute('x2', c.x.toFixed(1));
                guideLine.setAttribute('opacity', '1');
                if (tooltip) {
                    const pctX = (c.x / W) * 100;
                    tooltip.style.left = `${Math.min(88, Math.max(12, pctX))}%`;
                    tooltip.textContent = '';
                    const strongEl = document.createElement('strong');
                    strongEl.textContent = 'Ngày ' + c.pt.label;
                    tooltip.append(
                        strongEl,
                        document.createElement('br'),
                        document.createTextNode('Doanh thu: ' + formatMoneyVi(c.pt.revenue) + ' · ' + c.pt.orders + ' đơn')
                    );
                    tooltip.hidden = false;
                }
            });

            hit.addEventListener('mouseleave', () => {
                guideLine.setAttribute('opacity', '0');
                if (tooltip) tooltip.hidden = true;
            });

            svg.appendChild(hit);
        });
    }

    /* ----------------------------------------------------------------------
       5. MANAGEMENT FUNCTIONS (REVENUE, BOOKS MODAL, VOUCHERS, LOGOUT)
       ---------------------------------------------------------------------- */
    window.filterRevenueTable = function () {
        const inp = document.getElementById('searchRevenueOrder');
        const q = (inp ? inp.value : '').trim().toLowerCase();
        let matched = 0;
        document.querySelectorAll('.revenue-row-item').forEach((r) => {
            const code = r.dataset.code || '';
            const customer = r.dataset.customer || '';
            const ok = !q || code.includes(q) || customer.includes(q);
            r.style.display = ok ? '' : 'none';
            if (ok) matched++;
        });
        const emptyEl = document.getElementById('emptyRevenueNotice');
        if (emptyEl) emptyEl.style.display = matched === 0 ? 'flex' : 'none';
    };

    window.resetRevenueFilter = function () {
        const inp = document.getElementById('searchRevenueOrder');
        if (inp) {
            inp.value = '';
            inp.focus();
        }
        window.filterRevenueTable();
    };

    window.openBookModalDialog = function () {
        const f = document.getElementById('mainBookForm');
        if (f) f.reset();
        document.getElementById('modalHeading').textContent = 'Thêm sách mới vào kho';
        document.getElementById('fieldBookId').value = '';
        document.getElementById('fieldExpectedStock').value = '';
        document.getElementById('starCoverMark').style.display = 'inline';
        document.getElementById('hintCoverEdit').style.display = 'none';
        document.getElementById('fileCoverInput').required = true;
        document.getElementById('imgPreviewCover').src = PLACEHOLDER_COVER;
        const catHint = document.getElementById('aiCategoryHint');
        if (catHint) {
            catHint.hidden = true;
            catHint.textContent = '';
        }
        openAdminModal(document.getElementById('bookModalDialog'));
    };

    window.editBookModalDialog = function (b) {
        const f = document.getElementById('mainBookForm');
        if (f) f.reset();
        document.getElementById('modalHeading').textContent = 'Chỉnh sửa: ' + (b.title || '');
        document.getElementById('fieldBookId').value = b.id || '';
        document.getElementById('fieldExpectedStock').value = b.stock ?? 0;

        document.getElementById('inputTitle').value = b.title || '';
        document.getElementById('inputAuthor').value = b.author || '';
        document.getElementById('inputPublisher').value = b.publisher || '';
        document.getElementById('inputCategory').value = b.categoryName || '';
        document.getElementById('inputIsbn').value = b.isbn || '';
        document.getElementById('inputPrice').value = b.price ?? 0;
        document.getElementById('inputOriginalPrice').value = b.originalPrice ?? b.price ?? 0;
        document.getElementById('inputStock').value = b.stock ?? 0;
        document.getElementById('inputDescription').value = b.description || '';

        document.getElementById('starCoverMark').style.display = 'none';
        document.getElementById('hintCoverEdit').style.display = 'inline';
        document.getElementById('fileCoverInput').required = false;
        document.getElementById('imgPreviewCover').src = b.coverImage || PLACEHOLDER_COVER;
        const catHint = document.getElementById('aiCategoryHint');
        if (catHint) {
            catHint.hidden = true;
            catHint.textContent = '';
        }

        openAdminModal(document.getElementById('bookModalDialog'));
    };

    window.closeBookModalDialog = function () {
        closeAdminModal(document.getElementById('bookModalDialog'));
    };

    window.renderLocalCoverPreview = function (inp) {
        if (inp && inp.files && inp.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('imgPreviewCover');
                if (img && e.target?.result) img.src = String(e.target.result);
            };
            reader.readAsDataURL(inp.files[0]);
        }
    };

    // Vouchers
    let voucherToastTimer = null;
    function showVoucherToast(msg) {
        const toast = document.getElementById('voucherToastNotification');
        const msgEl = document.getElementById('voucherToastMessage');
        if (!toast || !msgEl) return;

        msgEl.textContent = msg;
        toast.classList.add('show');
        if (voucherToastTimer) clearTimeout(voucherToastTimer);
        voucherToastTimer = setTimeout(() => toast.classList.remove('show'), 2500);
    }

    function fallbackCopyText(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            showVoucherToast(`Đã sao chép mã "${text}"!`);
        } catch (_) {}
        document.body.removeChild(ta);
    }

    window.copySingleVoucher = function (code) {
        if (!code) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code)
                .then(() => showVoucherToast(`Đã sao chép mã "${code}" vào bộ nhớ tạm!`))
                .catch(() => fallbackCopyText(code));
        } else {
            fallbackCopyText(code);
        }
    };

    window.copyAllVoucherCodes = function () {
        const codes = [];
        document.querySelectorAll('.voucher-data-row').forEach((r) => {
            if (r.style.display === 'none') return;
            const c = (r.dataset.code || '').trim().toUpperCase();
            if (c) codes.push(c);
        });
        if (!codes.length) return;
        const text = codes.join(', ');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text)
                .then(() => showVoucherToast(`Đã sao chép ${codes.length} mã giảm giá!`))
                .catch(() => fallbackCopyText(text));
        } else {
            fallbackCopyText(text);
        }
    };

    let currentVoucherKind = 'all';
    window.setVoucherKindFilter = function (kind) {
        currentVoucherKind = kind || 'all';
        document.querySelectorAll('.voucher-filter-pill').forEach((b) => {
            const active = b.dataset.vkind === currentVoucherKind;
            b.classList.toggle('active', active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        window.filterVouchersTable();
    };

    window.filterVouchersTable = function () {
        const q = (document.getElementById('liveSearchVoucher')?.value || '').trim().toLowerCase();
        const minSpendFilter = document.getElementById('voucherMinSpendFilter')?.value || 'all';
        let matched = 0;

        document.querySelectorAll('.voucher-data-row').forEach((r) => {
            const code = r.dataset.code || '';
            const kind = r.dataset.kind || '';
            const minSpend = parseInt(r.dataset.minimum || '0', 10);

            const okQ = !q || code.includes(q);
            const okKind = currentVoucherKind === 'all' || kind === currentVoucherKind;
            let okSpend = true;
            if (minSpendFilter !== 'all') {
                const reqMin = parseInt(minSpendFilter, 10);
                okSpend = reqMin === 0 ? minSpend === 0 : minSpend >= reqMin;
            }

            if (okQ && okKind && okSpend) {
                r.style.display = '';
                matched++;
            } else {
                r.style.display = 'none';
            }
        });

        const countEl = document.getElementById('countFilteredVouchers');
        if (countEl) countEl.textContent = String(matched);
        const emptyEl = document.getElementById('emptyVouchersNotice');
        if (emptyEl) emptyEl.style.display = matched === 0 ? 'flex' : 'none';
    };

    window.resetVoucherFilters = function () {
        const q = document.getElementById('liveSearchVoucher');
        const minSel = document.getElementById('voucherMinSpendFilter');
        if (q) q.value = '';
        if (minSel) minSel.value = 'all';
        window.setVoucherKindFilter('all');
    };

    window.handleVoucherKindChange = function () {
        const kind = document.getElementById('selectVoucherKind')?.value || 'shipping';
        const valLabel = document.getElementById('labelVoucherValue');
        const valInp = document.getElementById('inputVoucherValue');
        const capBox = document.getElementById('boxVoucherCap');
        if (!valLabel || !valInp) return;

        if (kind === 'percentage') {
            valLabel.innerHTML = 'Tỷ lệ chiết khấu (%) <span style="color: #c92127;">*</span>';
            valInp.placeholder = 'Ví dụ: 15 (giảm 15%)';
            valInp.max = '100';
            if (capBox) capBox.style.display = 'block';
        } else {
            valLabel.innerHTML = 'Mức giảm (VNĐ) <span style="color: #c92127;">*</span>';
            valInp.placeholder = kind === 'shipping' ? 'Ví dụ: 25000' : 'Ví dụ: 50000';
            valInp.removeAttribute('max');
            if (capBox) capBox.style.display = 'none';
        }
    };

    window.openVoucherModal = function () {
        const f = document.getElementById('mainVoucherForm');
        if (f) f.reset();
        document.getElementById('voucherModalHeading').textContent = 'Tạo mã giảm giá mới';
        const codeInp = document.getElementById('inputVoucherCode');
        codeInp.readOnly = false;
        codeInp.style.background = '#ffffff';
        document.getElementById('inputVoucherValue').value = '';
        document.getElementById('inputVoucherMinimum').value = 0;
        document.getElementById('inputVoucherCap').value = '';
        document.getElementById('inputVoucherMaxUses').value = 1000;

        const nextYear = new Date();
        nextYear.setFullYear(nextYear.getFullYear() + 1);
        document.getElementById('inputVoucherValidUntil').value = nextYear.toISOString().slice(0, 10);

        window.handleVoucherKindChange();
        openAdminModal(document.getElementById('voucherModalDialog'));
    };

    window.openEditVoucherModal = function (v) {
        const f = document.getElementById('mainVoucherForm');
        if (f) f.reset();
        document.getElementById('voucherModalHeading').textContent = 'Chỉnh sửa mã: ' + (v.code || '');
        const codeInp = document.getElementById('inputVoucherCode');
        codeInp.value = v.code || '';
        codeInp.readOnly = true;
        codeInp.style.background = '#f4f1eb';

        document.getElementById('selectVoucherKind').value = v.kind || 'shipping';
        document.getElementById('inputVoucherValue').value = v.value ?? '';
        document.getElementById('inputVoucherMinimum').value = v.minimum ?? 0;
        document.getElementById('inputVoucherCap').value = v.cap ?? '';
        document.getElementById('inputVoucherMaxUses').value = v.max_uses ?? 1000;

        if (v.valid_until) {
            const d = new Date(parseInt(v.valid_until, 10) * 1000);
            document.getElementById('inputVoucherValidUntil').value = d.toISOString().slice(0, 10);
        } else {
            document.getElementById('inputVoucherValidUntil').value = '';
        }

        window.handleVoucherKindChange();
        openAdminModal(document.getElementById('voucherModalDialog'));
    };

    window.closeVoucherModalDialog = function () {
        closeAdminModal(document.getElementById('voucherModalDialog'));
    };

    window.confirmDeleteVoucher = function (code) {
        if (code && confirm(`Bạn có chắc chắn muốn xóa mã giảm giá "${code}" không?`)) {
            document.getElementById('deleteVoucherCodeInput').value = code;
            document.getElementById('deleteVoucherForm').submit();
        }
    };

    // Thực đơn Café Tầng 6 (#pane-cafe)
    const PLACEHOLDER_CAFE = '/images/menu/placeholder-cafe.svg';
    let currentCafeGroup = 'all';

    function normalizeCafeText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{M}/gu, '')
            .replace(/đ/g, 'd');
    }

    window.setCafeGroupFilter = function (groupKey) {
        currentCafeGroup = groupKey || 'all';
        document.querySelectorAll('.cafe-group-pill').forEach((btn) => {
            const active = (btn.dataset.cgroup || 'all') === currentCafeGroup;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        window.filterCafeAdminTable();
    };

    window.filterCafeAdminTable = function () {
        const q = normalizeCafeText((document.getElementById('cafeAdminSearch')?.value || '').trim());
        const statusFilter = document.getElementById('cafeAdminStatusFilter')?.value || 'all';
        let matched = 0;

        document.querySelectorAll('.cafe-admin-row').forEach((row) => {
            const g = row.dataset.group || '';
            const st = row.dataset.stock || 'in_stock';
            const im = row.dataset.image || 'missing_image';
            const hay = normalizeCafeText(row.dataset.search || '');

            const okGroup = currentCafeGroup === 'all' || g === currentCafeGroup;
            let okStatus = true;
            if (statusFilter === 'in_stock' || statusFilter === 'out_of_stock') {
                okStatus = st === statusFilter;
            } else if (statusFilter === 'missing_image' || statusFilter === 'has_image') {
                okStatus = im === statusFilter;
            }
            const okQ = !q || hay.includes(q);

            const show = okGroup && okStatus && okQ;
            row.style.display = show ? '' : 'none';
            if (show) matched++;
        });

        const emptyBox = document.getElementById('cafeAdminEmpty');
        if (emptyBox) emptyBox.hidden = matched > 0;
    };

    window.resetCafeAdminFilters = function () {
        const qEl = document.getElementById('cafeAdminSearch');
        const stEl = document.getElementById('cafeAdminStatusFilter');
        if (qEl) qEl.value = '';
        if (stEl) stEl.value = 'all';
        window.setCafeGroupFilter('all');
    };

    window.openCafeModalDialog = function () {
        const f = document.getElementById('mainCafeForm');
        if (f) f.reset();
        const heading = document.getElementById('cafeModalHeading');
        if (heading) heading.textContent = 'Thêm món mới vào Thực đơn Café Tầng 6';
        const idInp = document.getElementById('fieldCafeId');
        if (idInp) idInp.value = '';
        const sInp = document.getElementById('inputCafeSizeS');
        const mInp = document.getElementById('inputCafeSizeM');
        const lInp = document.getElementById('inputCafeSizeL');
        if (sInp) sInp.value = '0';
        if (mInp) mInp.value = '6000';
        if (lInp) lInp.value = '12000';
        const sugChk = document.getElementById('checkCafeSugarIce');
        const stkChk = document.getElementById('checkCafeInStock');
        if (sugChk) sugChk.checked = true;
        if (stkChk) stkChk.checked = true;
        const prev = document.getElementById('imgPreviewCafe');
        if (prev) prev.src = PLACEHOLDER_CAFE;
        const hint = document.getElementById('cafeImageTargetHint');
        if (hint) {
            hint.textContent = 'Để trống nếu chưa có ảnh — giao diện sẽ hiện khung kem SVG “Đang cập nhật ảnh” trung thực, không gắn ảnh giả.';
        }
        openAdminModal(document.getElementById('cafeModalDialog'));
    };

    window.editCafeModalDialog = function (item) {
        const f = document.getElementById('mainCafeForm');
        if (f) f.reset();
        document.getElementById('cafeModalHeading').textContent = 'Chỉnh sửa món: ' + (item.title || '');
        document.getElementById('fieldCafeId').value = item.id || '';
        document.getElementById('inputCafeTitle').value = item.title || '';
        document.getElementById('selectCafeGroup').value = item.groupKey || 'cafe-nuoc';
        document.getElementById('inputCafeSlug').value = item.slug || '';
        document.getElementById('inputCafePrice').value = item.price ?? 45000;
        document.getElementById('selectCafeBadge').value = item.badge || '';
        document.getElementById('inputCafePrep').value = item.prepMinutes ?? 4;
        document.getElementById('inputCafeShortDesc').value = item.shortDesc || '';
        document.getElementById('inputCafeIngredients').value = item.ingredients || '';

        const sizes = Array.isArray(item.sizes) ? item.sizes : [];
        const findDelta = (code, fallback) => {
            const found = sizes.find((s) => s.code === code);
            return found ? (Number(found.delta) || 0) : fallback;
        };
        document.getElementById('inputCafeSizeS').value = String(findDelta('S', 0));
        document.getElementById('inputCafeSizeM').value = String(findDelta('M', item.groupKey === 'banh' ? 15000 : 6000));
        document.getElementById('inputCafeSizeL').value = String(findDelta('L', item.groupKey === 'banh' ? 28000 : 12000));

        const toppings = Array.isArray(item.toppings) ? item.toppings : [];
        document.getElementById('inputCafeToppings').value = toppings
            .map((t) => `${t.label} | ${Number(t.price) || 0}`)
            .join('\n');

        document.getElementById('checkCafeSugarIce').checked = Boolean(item.hasSugarIce);
        document.getElementById('checkCafeInStock').checked = Boolean(item.inStock);

        const prev = document.getElementById('imgPreviewCafe');
        if (prev) prev.src = item.hasRealImage && item.displayImage ? item.displayImage : PLACEHOLDER_CAFE;
        const hint = document.getElementById('cafeImageTargetHint');
        if (hint) {
            hint.textContent = item.hasRealImage
                ? `Đang dùng ảnh thật server/public${item.imagePath} (để trống nếu giữ nguyên).`
                : `Đường dẫn đích: server/public${item.imagePath || ''} (chưa có file ảnh thật).`;
        }

        openAdminModal(document.getElementById('cafeModalDialog'));
    };

    window.closeCafeModalDialog = function () {
        closeAdminModal(document.getElementById('cafeModalDialog'));
    };

    window.confirmDeleteCafeItem = function (id, title) {
        if (!id) return;
        if (confirm(`Xóa vĩnh viễn món "${title || id}" khỏi Thực đơn Café Tầng 6?`)) {
            const inp = document.getElementById('deleteCafeIdInput');
            const frm = document.getElementById('deleteCafeItemForm');
            if (inp && frm) {
                inp.value = id;
                frm.submit();
            }
        }
    };

    window.renderLocalCafePreview = function (inp) {
        if (inp && inp.files && inp.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('imgPreviewCafe');
                if (img && e.target?.result) img.src = String(e.target.result);
            };
            reader.readAsDataURL(inp.files[0]);
        }
    };

    /* ----------------------------------------------------------------------
       6. DELEGATED EVENT LISTENERS (ZERO INLINE HANDLERS)
       ---------------------------------------------------------------------- */
    document.addEventListener('click', async (e) => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        // Modal backdrop clicks
        const bookModal = document.getElementById('bookModalDialog');
        if (target === bookModal) {
            window.closeBookModalDialog();
            return;
        }
        const voucherModal = document.getElementById('voucherModalDialog');
        if (target === voucherModal) {
            window.closeVoucherModalDialog();
            return;
        }
        const cafeModal = document.getElementById('cafeModalDialog');
        if (target === cafeModal) {
            window.closeCafeModalDialog();
            return;
        }

        // Admin logout button
        const logoutBtn = target.closest('[data-admin-logout]');
        if (logoutBtn) {
            logoutBtn.disabled = true;
            try {
                await fetch('/api/admin-session.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                    body: JSON.stringify({ action: 'logout' })
                });
            } catch {}
            window.location.replace('/admin');
            return;
        }

        const actionBtn = target.closest('[data-admin-action]');
        if (!actionBtn) return;
        const action = actionBtn.getAttribute('data-admin-action');

        switch (action) {
            case 'toggle-sidebar':
                window.toggleAdminSidebar();
                break;
            case 'close-sidebar':
                window.toggleAdminSidebar(false);
                break;
            case 'select-section':
                window.selectAdminSection(actionBtn.getAttribute('data-section') || actionBtn.getAttribute('data-nav') || 'dashboard');
                break;
            case 'jump-pending-orders':
                window.jumpToPendingOrders();
                break;
            case 'open-book-modal':
                window.openBookModalDialog();
                break;
            case 'close-book-modal':
                window.closeBookModalDialog();
                break;
            case 'chart-range':
                window.switchDashboardChartRange(Number(actionBtn.getAttribute('data-chart-range') || 7));
                break;
            case 'restock-book': {
                const raw = actionBtn.getAttribute('data-book-json');
                if (raw) {
                    try {
                        window.restockBook(JSON.parse(raw));
                    } catch {}
                }
                break;
            }
            case 'print-window':
                window.print();
                break;
            case 'reset-revenue-filter':
                window.resetRevenueFilter();
                break;
            case 'copy-all-vouchers':
                window.copyAllVoucherCodes();
                break;
            case 'open-voucher-modal':
                window.openVoucherModal();
                break;
            case 'close-voucher-modal':
                window.closeVoucherModalDialog();
                break;
            case 'voucher-kind-filter':
                window.setVoucherKindFilter(actionBtn.getAttribute('data-vkind') || 'all');
                break;
            case 'copy-voucher':
                window.copySingleVoucher(actionBtn.getAttribute('data-voucher-code') || '');
                break;
            case 'edit-voucher': {
                const rawV = actionBtn.getAttribute('data-voucher-json');
                if (rawV) {
                    try {
                        window.openEditVoucherModal(JSON.parse(rawV));
                    } catch {}
                }
                break;
            }
            case 'delete-voucher':
                window.confirmDeleteVoucher(actionBtn.getAttribute('data-voucher-code') || '');
                break;
            case 'reset-voucher-filters':
                window.resetVoucherFilters();
                break;
            case 'open-cafe-modal':
                window.openCafeModalDialog();
                break;
            case 'close-cafe-modal':
                window.closeCafeModalDialog();
                break;
            case 'cafe-group-filter':
                window.setCafeGroupFilter(actionBtn.getAttribute('data-cgroup') || 'all');
                break;
            case 'reset-cafe-filters':
                window.resetCafeAdminFilters();
                break;
            case 'edit-cafe-item': {
                const rawCafe = actionBtn.getAttribute('data-cafe-json');
                if (rawCafe) {
                    try {
                        window.editCafeModalDialog(JSON.parse(rawCafe));
                    } catch {}
                }
                break;
            }
            case 'delete-cafe-item':
                window.confirmDeleteCafeItem(
                    actionBtn.getAttribute('data-cafe-id') || '',
                    actionBtn.getAttribute('data-cafe-title') || ''
                );
                break;
            case 'run-ai-brief':
                runAdminAiBrief(actionBtn);
                break;
            case 'run-ai-anomaly':
                runAdminAiAnomaly(actionBtn);
                break;
            case 'ai-write-desc':
                runAdminAiWriteDescription(actionBtn);
                break;
            case 'ai-suggest-cat':
                runAdminAiSuggestCategory(actionBtn);
                break;
        }
    });

    function renderAdminAiSafe(container, rawText) {
        container.textContent = '';
        const text = String(rawText || '')
            .split(/\r?\n/)
            .map((l) => l.replace(/^\s*#{1,4}\s+/, '').replace(/^\s*[\*-]\s+/, '• ').trimEnd())
            .join('\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
        const re = /(\*\*[^*\n]{1,240}\*\*)/g;
        let last = 0;
        let m;
        while ((m = re.exec(text)) !== null) {
            if (m.index > last) container.append(document.createTextNode(text.slice(last, m.index)));
            const b = document.createElement('strong');
            b.textContent = m[0].slice(2, -2);
            container.append(b);
            last = m.index + m[0].length;
        }
        if (last < text.length) container.append(document.createTextNode(text.slice(last)));
    }

    async function runAdminAiBrief(btn) {
        const out = document.getElementById('admAiBriefOutput');
        if (!out || (btn && btn.disabled)) return;
        const origLabel = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang phân tích kho & đơn hàng...';
        }
        out.hidden = false;
        out.textContent = 'Trợ lý AI đang tổng hợp số liệu doanh thu, đơn chờ xử lý và tồn kho thực tế...';
        try {
            const res = await fetch('/api/admin/ai-assist', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1'
                },
                body: JSON.stringify({ task: 'business_brief' })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || data.error || 'Không thể chạy phân tích AI.');
            renderAdminAiSafe(out, data.reply || '');
        } catch (err) {
            out.textContent = err.message || 'Kết nối AI tạm gián đoạn, vui lòng thử lại.';
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = origLabel || '✨ Phân tích lại';
            }
        }
    }

    async function runAdminAiWriteDescription(btn) {
        const titleEl = document.getElementById('inputTitle');
        const authorEl = document.getElementById('inputAuthor');
        const pubEl = document.getElementById('inputPublisher');
        const catEl = document.getElementById('inputCategory');
        const descEl = document.getElementById('inputDescription');
        if (!titleEl || !descEl || (btn && btn.disabled)) return;

        const title = (titleEl.value || '').trim();
        if (!title) {
            titleEl.focus();
            alert('Vui lòng nhập Tên sách trước khi nhờ AI viết mô tả.');
            return;
        }

        const orig = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = '✨ AI đang soạn mô tả...';
        }
        try {
            const res = await fetch('/api/admin/ai-assist', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1'
                },
                body: JSON.stringify({
                    task: 'write_description',
                    title,
                    author: (authorEl?.value || '').trim(),
                    publisher: (pubEl?.value || '').trim(),
                    category: (catEl?.value || '').trim()
                })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || data.error || 'Không thể tạo mô tả tự động.');
            if (data.reply) {
                descEl.value = String(data.reply).trim();
                descEl.focus();
            }
        } catch (err) {
            alert(err.message || 'Kết nối AI tạm gián đoạn.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = orig || '✨ AI Tự Viết Mô Tả Chuẩn SEO';
            }
        }
    }

    async function runAdminAiAnomaly(btn) {
        const out = document.getElementById('admAiBriefOutput');
        if (!out || (btn && btn.disabled)) return;
        const origLabel = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang quét đơn hàng...';
        }
        out.hidden = false;
        out.textContent = 'Đang đối chiếu nội bộ 200 đơn gần nhất theo tần suất đặt, tỷ lệ hủy/COD và giá trị bất thường...';
        try {
            const res = await fetch('/api/admin/ai-assist', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1'
                },
                body: JSON.stringify({ task: 'anomaly_orders' })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || data.error || 'Không thể quét đơn bất thường.');
            out.textContent = '';
            const summary = document.createElement('div');
            summary.className = 'adm-ai-anomaly-summary';
            summary.textContent = data.reply || 'Hoàn tất rà soát đơn hàng.';
            out.append(summary);

            const items = Array.isArray(data.anomalies) ? data.anomalies : [];
            if (items.length > 0) {
                const list = document.createElement('ul');
                list.className = 'adm-ai-anomaly-list';
                items.slice(0, 15).forEach((item) => {
                    const li = document.createElement('li');
                    const codeStrong = document.createElement('strong');
                    codeStrong.textContent = '#' + String(item.orderCode || '—');
                    const totalFmt = new Intl.NumberFormat('vi-VN').format(Number(item.total || 0)) + ' ₫';
                    const meta = document.createTextNode(
                        ' • ' + totalFmt +
                        ' (' + String(item.payment_method || 'COD') + ' / ' + String(item.status || 'pending') + ') — ' +
                        String(item.signal || 'Cần kiểm tra')
                    );
                    li.append(codeStrong, meta);
                    list.append(li);
                });
                out.append(list);
                if (items.length > 15) {
                    const moreNote = document.createElement('div');
                    moreNote.className = 'adm-ai-cat-hint';
                    moreNote.textContent = `Đang hiển thị 15 / ${items.length} đơn cần kiểm tra đầu tiên.`;
                    out.append(moreNote);
                }
            }
        } catch (err) {
            out.textContent = err.message || 'Không thể quét đơn bất thường lúc này.';
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = origLabel || '🚨 Quét đơn bất thường';
            }
        }
    }

    async function runAdminAiSuggestCategory(btn) {
        const titleEl = document.getElementById('inputTitle');
        const authorEl = document.getElementById('inputAuthor');
        const catEl = document.getElementById('inputCategory');
        const descEl = document.getElementById('inputDescription');
        const hintEl = document.getElementById('aiCategoryHint');
        if (!titleEl || !catEl || (btn && btn.disabled)) return;

        const title = (titleEl.value || '').trim();
        const author = (authorEl?.value || '').trim();
        const notes = (descEl?.value || '').trim();
        const reqBookId = document.getElementById('fieldBookId')?.value || '';
        const modalEl = document.getElementById('bookModalDialog');
        if (!title && !author && !notes) {
            titleEl.focus();
            alert('Vui lòng nhập Tên sách hoặc Tác giả để AI gợi ý danh mục.');
            return;
        }

        const orig = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = '✨ Đang phân loại...';
        }
        try {
            const res = await fetch('/api/admin/ai-assist', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1'
                },
                body: JSON.stringify({
                    task: 'suggest_category',
                    title,
                    author,
                    notes
                })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || data.error || 'Không thể gợi ý danh mục.');
            const sameBook = (document.getElementById('fieldBookId')?.value || '') === reqBookId
                && (titleEl.value || '').trim() === title
                && (!modalEl || !modalEl.matches('dialog') || modalEl.open);
            if (!sameBook) return;
            if (data.category) {
                catEl.value = String(data.category).trim();
            }
            if (hintEl) {
                const tags = Array.isArray(data.tags) ? data.tags.map((t) => '#' + String(t)).join(' ') : '';
                hintEl.textContent = [data.reply || '', tags ? 'Thẻ: ' + tags : ''].filter(Boolean).join(' • ');
                hintEl.hidden = hintEl.textContent === '';
            }
        } catch (err) {
            alert(err.message || 'Không thể gợi ý danh mục lúc này.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = orig || '✨ Gợi ý danh mục';
            }
        }
    }

    document.getElementById('searchRevenueOrder')?.addEventListener('input', () => window.filterRevenueTable());
    document.getElementById('liveSearchVoucher')?.addEventListener('input', () => window.filterVouchersTable());
    document.getElementById('voucherMinSpendFilter')?.addEventListener('change', () => window.filterVouchersTable());
    document.getElementById('fileCoverInput')?.addEventListener('change', (e) => window.renderLocalCoverPreview(e.currentTarget));
    document.getElementById('fileCafeImageInput')?.addEventListener('change', (e) => window.renderLocalCafePreview(e.currentTarget));
    document.getElementById('cafeAdminSearch')?.addEventListener('input', () => window.filterCafeAdminTable());
    document.getElementById('cafeAdminStatusFilter')?.addEventListener('change', () => window.filterCafeAdminTable());
    document.getElementById('selectCafeGroup')?.addEventListener('change', (e) => {
        const g = e.currentTarget instanceof HTMLSelectElement ? e.currentTarget.value : '';
        if (!document.getElementById('fieldCafeId')?.value) {
            const isBanh = g === 'banh';
            const mInp = document.getElementById('inputCafeSizeM');
            const lInp = document.getElementById('inputCafeSizeL');
            const sugChk = document.getElementById('checkCafeSugarIce');
            if (mInp) mInp.value = isBanh ? '15000' : '6000';
            if (lInp) lInp.value = isBanh ? '28000' : '12000';
            if (sugChk) sugChk.checked = !isBanh;
        }
    });
    document.getElementById('selectVoucherKind')?.addEventListener('change', () => window.handleVoucherKindChange());
    document.getElementById('inputVoucherCode')?.addEventListener('input', (e) => {
        const inp = e.currentTarget;
        if (inp instanceof HTMLInputElement) inp.value = inp.value.toUpperCase();
    });

    /* ----------------------------------------------------------------------
       7. KEYBOARD ESCAPE, MODAL FOCUS TRAP & INITIAL BOOT
       ---------------------------------------------------------------------- */
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (document.querySelector('dialog[open]')) return;
            setSidebarOpen(false);
            window.closeBookModalDialog();
            window.closeVoucherModalDialog();
            window.closeCafeModalDialog();
            return;
        }
        if (e.key === 'Tab') {
            const activeModal = document.querySelector('.admin-modal-overlay.active');
            if (!activeModal) return;
            const focusables = getFocusableInModal(activeModal);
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

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            const dashPane = document.getElementById('pane-dashboard');
            if (dashPane && dashPane.classList.contains('active')) {
                renderDashboardChart(currentChartDays);
            }
        }, 120);
    });

    function initAdminApp() {
        const hash = location.hash.replace('#', '');
        const ordersPane = document.getElementById('pane-orders');
        const hasOrderQueryParams = ordersPane?.getAttribute('data-has-server-filter') === '1'
            || new URLSearchParams(window.location.search).has('page');

        if (hash && SECTION_TITLES[hash]) {
            window.selectAdminSection(hash);
        } else if (hasOrderQueryParams) {
            window.selectAdminSection('orders');
        }
        runMetricsCountUpOnce();
        renderDashboardChart(currentChartDays);
    }

    if (document.readyState === 'loading') {
        window.addEventListener('DOMContentLoaded', initAdminApp);
    } else {
        initAdminApp();
    }
})();
