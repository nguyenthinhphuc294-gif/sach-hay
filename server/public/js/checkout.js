/* ==========================================================================
   SÁCH HAY — CART & 1-STEP CHECKOUT (Live Quote, Selection, Order Submit)
   ========================================================================== */
(function () {
    'use strict';

    function formatVND(num) {
        return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(Number(num) || 0))) + ' ₫';
    }

    function showBasketAlert(msg, isLoginHint = false) {
        const alertEl = document.getElementById('basket-inline-alert');
        if (alertEl) {
            alertEl.textContent = '';
            alertEl.append(String(msg || ''));
            if (isLoginHint) {
                alertEl.append(' ');
                const a = document.createElement('a');
                a.href = '/account?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                a.style.textDecoration = 'underline';
                a.style.fontWeight = '700';
                a.textContent = 'Đăng nhập ngay →';
                alertEl.appendChild(a);
            }
            alertEl.hidden = false;
        }
        window.showToast?.(msg, 'error');
    }

    function clearBasketAlert() {
        const alertEl = document.getElementById('basket-inline-alert');
        if (alertEl) {
            alertEl.hidden = true;
            alertEl.textContent = '';
        }
    }

    /* 1. Cart Selection & Totals (/cart) */
    let syncTimer = null;
    function syncSelectedState() {
        clearTimeout(syncTimer);
        syncTimer = setTimeout(() => {
            const checked = Array.from(document.querySelectorAll('.cart-item-checkbox:checked')).map(cb => cb.value);
            fetch('/cart?selected=' + encodeURIComponent(checked.join(',')), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).catch(() => {});
        }, 220);
    }

    function recalcCartTotals() {
        const checkboxes = document.querySelectorAll('.cart-item-checkbox');
        if (!checkboxes.length) return;
        const master = document.getElementById('select-all-checkbox');

        let checkedCount = 0;
        let selectedSubtotal = 0;
        let selectedUnits = 0;

        checkboxes.forEach(cb => {
            const row = cb.closest('.cart-row-item');
            if (row) row.classList.toggle('unselected', !cb.checked);
            if (cb.checked) {
                checkedCount++;
                const price = parseInt(row?.getAttribute('data-price') || '0', 10) || 0;
                const qty = parseInt(row?.getAttribute('data-qty') || '1', 10) || 1;
                selectedSubtotal += price * qty;
                selectedUnits += qty;
            }
        });

        if (master) {
            master.checked = checkedCount === checkboxes.length;
            master.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }

        const selCountEl = document.getElementById('selected-items-count');
        if (selCountEl) selCountEl.textContent = String(selectedUnits);

        const btnProceed = document.getElementById('btn-proceed-checkout');
        if (btnProceed) {
            const disabled = checkedCount === 0;
            btnProceed.classList.toggle('disabled', disabled);
            btnProceed.setAttribute('aria-disabled', disabled ? 'true' : 'false');
            if (!disabled) clearBasketAlert();
        }

        const subtotalEl = document.querySelector('.s-value-subtotal');
        if (subtotalEl) subtotalEl.textContent = formatVND(selectedSubtotal);

        const threshold = 250000;
        const estShipping = (selectedSubtotal >= threshold || selectedUnits === 0) ? 0 : 25000;
        const shipWrap = document.querySelector('.s-shipping-wrap');
        if (shipWrap) {
            shipWrap.textContent = '';
            const st = document.createElement('strong');
            st.className = estShipping === 0 ? 's-value freeship-tag' : 's-value s-value-shipping';
            st.textContent = estShipping === 0 ? 'Miễn phí (Freeship)' : formatVND(estShipping);
            shipWrap.appendChild(st);
        }

        const grandTotalEl = document.querySelector('.grand-total-price');
        if (grandTotalEl) grandTotalEl.textContent = formatVND(selectedSubtotal + estShipping);

        const pointsEl = document.querySelector('.points-val');
        if (pointsEl) {
            const pts = Math.floor(selectedSubtotal / 5000);
            pointsEl.textContent = '+' + new Intl.NumberFormat('vi-VN').format(pts) + ' Sách Xu';
        }

        const fillEl = document.getElementById('freeship-progress-fill');
        const textEl = document.querySelector('.freeship-text');
        const iconEl = document.querySelector('.freeship-icon');
        if (fillEl && textEl && iconEl) {
            const remaining = Math.max(0, threshold - selectedSubtotal);
            const percent = Math.min(100, Math.round((selectedSubtotal / threshold) * 100));
            fillEl.style.width = percent + '%';
            let addBtn = document.getElementById('freeship-add-btn');
            if (remaining > 0) {
                iconEl.className = 'freeship-icon';
                iconEl.textContent = '🚚';
                textEl.className = 'freeship-text';
                textEl.textContent = '';
                const b1 = document.createElement('strong');
                b1.textContent = formatVND(remaining);
                const b2 = document.createElement('strong');
                b2.textContent = 'MIỄN PHÍ GIAO HÀNG';
                textEl.append('Mua thêm ', b1, ' để được ', b2, ' toàn quốc!');
            } else {
                iconEl.className = 'freeship-icon success';
                iconEl.textContent = '🎉';
                textEl.className = 'freeship-text success';
                textEl.textContent = 'Chúc mừng! Đơn hàng đã đủ điều kiện MIỄN PHÍ GIAO HÀNG TOÀN QUỐC (Freeship 250k)!';
                addBtn?.remove();
            }
        }
    }

    document.getElementById('select-all-checkbox')?.addEventListener('change', e => {
        const isChecked = e.target.checked;
        document.querySelectorAll('.cart-item-checkbox').forEach(cb => { cb.checked = isChecked; });
        recalcCartTotals();
        syncSelectedState();
    });

    document.querySelectorAll('.cart-item-checkbox').forEach(cb => {
        cb.addEventListener('change', () => {
            recalcCartTotals();
            syncSelectedState();
        });
    });

    /* 2. Cart Quantity Stepper */
    function stepCartQty(el, delta) {
        const form = el.closest('.qty-stepper-form');
        if (!form) return;
        const input = form.querySelector('.qty-input');
        if (!input) return;
        const val = parseInt(input.value || '1', 10) || 1;
        const max = parseInt(input.max || '99', 10) || 99;
        const newVal = val + delta;
        if (newVal < 1) {
            form.closest('.cart-row-item')?.querySelector('.remove-form')?.submit();
            return;
        }
        if (newVal > max) {
            input.value = String(max);
            showBasketAlert('Số lượng tối đa còn trong kho là ' + max + ' cuốn.');
            return;
        }
        clearBasketAlert();
        input.value = String(newVal);
        const checked = Array.from(document.querySelectorAll('.cart-item-checkbox:checked')).map(cb => cb.value);
        let selInput = form.querySelector('input[name="selected"]');
        if (!selInput) {
            selInput = document.createElement('input');
            selInput.type = 'hidden';
            selInput.name = 'selected';
            form.appendChild(selInput);
        }
        selInput.value = checked.join(',');
        form.submit();
    }

    document.querySelectorAll('.qty-stepper-form .qty-input').forEach(inp => {
        inp.addEventListener('change', () => stepCartQty(inp, 0));
    });

    /* 3. Live /api/checkout/quote on /checkout (1-Step Order Flow) */
    const checkoutForm = document.getElementById('checkout-main-form');
    const summaryCard = document.querySelector('.order-summary-card');

    function getCheckoutItemsPayload() {
        const dataEl = document.getElementById('checkoutItemsData');
        if (!dataEl) return [];
        try {
            const parsed = JSON.parse(dataEl.textContent || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function getCafeServiceState() {
        const card = document.getElementById('checkout-cafe-service-card');
        if (!card) return { present: false, onlyCafe: false, mode: '', table: '' };
        const mode = checkoutForm?.querySelector('input[name="cafeServiceMode"]:checked')?.value || 'dine_in_6f';
        const table = (checkoutForm?.querySelector('input[name="cafeTableNumber"]')?.value || '').trim();
        const onlyCafe = card.getAttribute('data-only-cafe') === '1';
        return { present: true, onlyCafe, mode, table };
    }

    function syncCafeServiceUi() {
        const state = getCafeServiceState();
        if (!state.present) return;
        const tableWrap = document.getElementById('cafe-table-field-wrap');
        if (tableWrap) {
            tableWrap.hidden = state.mode !== 'dine_in_6f';
        }
        document.querySelectorAll('.cafe-service-radio').forEach(card => {
            const radio = card.querySelector('input[name="cafeServiceMode"]');
            card.classList.toggle('selected', Boolean(radio?.checked));
        });
    }

    function toggleAddressSectionByMethod(method) {
        const addrCard = document.getElementById('checkout-address-section');
        if (!addrCard) return;
        const cafe = getCafeServiceState();
        const skipAddress = method === 'STORE_PICKUP' || (cafe.present && cafe.onlyCafe && cafe.mode === 'dine_in_6f');
        addrCard.hidden = skipAddress;
        addrCard.querySelectorAll('input[name="province"], input[name="district"], input[name="ward"], input[name="address"]').forEach(inp => {
            inp.required = !skipAddress;
        });
    }

    let quoteSeq = 0;
    let quoteController = null;
    let isQuoteReady = true;

    async function refreshLiveCheckoutQuote(explicitVoucher = null) {
        if (!checkoutForm) return;
        const seq = ++quoteSeq;
        quoteController?.abort();
        quoteController = null;
        isQuoteReady = false;
        const items = getCheckoutItemsPayload();
        if (!items.length) {
            summaryCard?.classList.remove('is-quoting');
            showBasketAlert('Không có sản phẩm để tính tổng đơn hàng.');
            return;
        }

        const method = checkoutForm.querySelector('input[name="paymentMethod"]:checked')?.value || 'COD';
        const voucherInput = document.getElementById('summary-voucher-input');
        const hiddenVoucher = document.getElementById('hidden-voucher-input');
        const rawCode = explicitVoucher !== null
            ? explicitVoucher
            : (voucherInput ? voucherInput.value.trim().toUpperCase() : (hiddenVoucher?.value || ''));

        const cafe = getCafeServiceState();
        const payload = { items, paymentMethod: method };
        if (cafe.present) {
            payload.cafeServiceMode = cafe.mode;
            if (cafe.table !== '') payload.cafeTableNumber = cafe.table;
        }
        if (rawCode !== '') payload.voucherCode = rawCode;

        quoteController = new AbortController();
        summaryCard?.classList.add('is-quoting');
        clearBasketAlert();
        try {
            const res = await fetch('/api/checkout/quote', {
                signal: quoteController.signal,
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify(payload)
            });
            if (seq !== quoteSeq) return;
            const data = await res.json();
            if (seq !== quoteSeq) return;
            if (!res.ok) {
                const isLoginErr = data.code === 'VOUCHER_LOGIN_REQUIRED' || res.status === 401;
                if (rawCode !== '') {
                    if (hiddenVoucher) hiddenVoucher.value = '';
                    showBasketAlert(data.message || 'Không thể áp dụng mã ưu đãi.', isLoginErr);
                    if (explicitVoucher !== null) {
                        await refreshLiveCheckoutQuote('');
                    }
                } else {
                    showBasketAlert(data.message || 'Không thể tính tổng đơn hàng.');
                }
                return;
            }

            if (data.total == null || !Number.isFinite(Number(data.total)) || Number(data.total) < 0) {
                showBasketAlert('Tổng đơn hàng không hợp lệ. Vui lòng tải lại trang.');
                return;
            }
            if (hiddenVoucher) hiddenVoucher.value = data.voucherCode || '';
            if (voucherInput && data.voucherCode) voucherInput.value = data.voucherCode;

            const subtotalEl = document.querySelector('.s-value-subtotal');
            if (subtotalEl) subtotalEl.textContent = formatVND(data.subtotal);

            const shipWrap = document.querySelector('.s-shipping-wrap');
            if (shipWrap) {
                shipWrap.textContent = '';
                const st = document.createElement('strong');
                st.className = data.shippingFee === 0 ? 's-value freeship-tag' : 's-value s-value-shipping';
                st.textContent = data.shippingFee === 0 ? 'Miễn phí (Freeship)' : formatVND(data.shippingFee);
                shipWrap.appendChild(st);
            }

            const discRow = document.getElementById('checkout-discount-row');
            const discVal = document.getElementById('checkout-discount-val');
            if (discRow && discVal) {
                if (Number(data.discount) > 0) {
                    discVal.textContent = '-' + formatVND(data.discount);
                    discRow.hidden = false;
                } else {
                    discRow.hidden = true;
                }
            }

            const grandTotalEl = document.querySelector('.grand-total-price');
            if (grandTotalEl) grandTotalEl.textContent = formatVND(data.total);

            if (explicitVoucher !== null && data.voucherCode) {
                window.showToast?.('Đã áp dụng mã ưu đãi ' + data.voucherCode + '!');
            }
            isQuoteReady = true;
        } catch (err) {
            if (seq !== quoteSeq || err?.name === 'AbortError') return;
            showBasketAlert('Không thể cập nhật tổng đơn hàng. Vui lòng tải lại trang.');
        } finally {
            if (seq === quoteSeq) {
                quoteController = null;
                summaryCard?.classList.remove('is-quoting');
            }
        }
    }

    function applyCouponCode() {
        const input = document.getElementById('summary-voucher-input');
        const code = input ? input.value.trim().toUpperCase() : '';
        if (!code) {
            if (checkoutForm) {
                const hiddenVoucher = document.getElementById('hidden-voucher-input');
                if (hiddenVoucher) hiddenVoucher.value = '';
                refreshLiveCheckoutQuote('');
                return;
            }
            showBasketAlert('Vui lòng nhập hoặc chọn mã giảm giá trước khi áp dụng.');
            input?.focus();
            return;
        }
        if (checkoutForm) {
            refreshLiveCheckoutQuote(code);
        } else {
            const checked = Array.from(document.querySelectorAll('.cart-item-checkbox:checked')).map(cb => cb.value);
            let url = '/cart?voucher=' + encodeURIComponent(code);
            if (checked.length > 0) url += '&selected=' + encodeURIComponent(checked.join(','));
            window.location.href = url;
        }
    }

    document.querySelectorAll('input[name="paymentMethod"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.payment-radio-card:not(.cafe-service-radio)').forEach(c => c.classList.remove('selected'));
            radio.closest('.payment-radio-card')?.classList.add('selected');
            toggleAddressSectionByMethod(radio.value);
            refreshLiveCheckoutQuote(null);
        });
    });

    document.querySelectorAll('input[name="cafeServiceMode"]').forEach(radio => {
        radio.addEventListener('change', () => {
            syncCafeServiceUi();
            const currMethod = checkoutForm?.querySelector('input[name="paymentMethod"]:checked')?.value || 'COD';
            toggleAddressSectionByMethod(currMethod);
            refreshLiveCheckoutQuote(null);
        });
    });

    /* 4. Delegated Basket & Checkout Actions */
    document.addEventListener('click', e => {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;
        const actionEl = target.closest('[data-action]');
        if (!actionEl) return;
        const action = actionEl.getAttribute('data-action');

        if (action === 'cart-qty-step') {
            stepCartQty(actionEl, parseInt(actionEl.getAttribute('data-step') || '0', 10));
        } else if (action === 'proceed-checkout') {
            const checked = Array.from(document.querySelectorAll('.cart-item-checkbox:checked')).map(cb => cb.value);
            if (!checked.length) {
                showBasketAlert('Vui lòng tích chọn ít nhất 1 sản phẩm để tiến hành đặt hàng.');
                document.querySelector('.cart-item-checkbox')?.focus();
                return;
            }
            clearBasketAlert();
            window.location.href = '/checkout?selected=' + encodeURIComponent(checked.join(','));
        } else if (action === 'apply-coupon') {
            applyCouponCode();
        } else if (action === 'pick-voucher') {
            const code = actionEl.getAttribute('data-code') || '';
            const input = document.getElementById('summary-voucher-input');
            if (input && code) {
                input.value = code;
                applyCouponCode();
            }
        } else if (action === 'submit-checkout') {
            e.preventDefault();
            if (!checkoutForm) return;
            if (!checkoutForm.reportValidity()) return;
            checkoutForm.requestSubmit();
        }
    });

    let pendingSubmit = null;

    function resetSubmit() {
        if (!pendingSubmit) return;
        pendingSubmit.forEach(({ btn, disabled, nodes }) => {
            btn.disabled = disabled;
            btn.replaceChildren(...nodes);
        });
        pendingSubmit = null;
    }

    window.addEventListener('pageshow', resetSubmit);
    checkoutForm?.addEventListener('submit', e => {
        if (e.defaultPrevented) return;
        if (pendingSubmit || !isQuoteReady || quoteController) {
            e.preventDefault();
            if (!pendingSubmit) {
                showBasketAlert(quoteController
                    ? 'Đang cập nhật tổng đơn hàng. Vui lòng đợi rồi đặt hàng lại.'
                    : 'Tổng đơn hàng chưa hợp lệ. Vui lòng kiểm tra mã ưu đãi hoặc tải lại trang.');
            }
            return;
        }
        const submitBtns = document.querySelectorAll('[data-action="submit-checkout"], #checkout-submit-btn');
        pendingSubmit = Array.from(submitBtns, btn => ({ btn, disabled: btn.disabled, nodes: Array.from(btn.childNodes) }));
        setTimeout(() => {
            if (e.defaultPrevented) resetSubmit();
        }, 0);
        submitBtns.forEach(btn => {
            btn.disabled = true;
            btn.textContent = 'Đang xử lý đơn hàng...';
        });
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            recalcCartTotals();
            syncCafeServiceUi();
            const initMethod = checkoutForm?.querySelector('input[name="paymentMethod"]:checked')?.value;
            if (initMethod) toggleAddressSectionByMethod(initMethod);
            if (checkoutForm && (document.getElementById('summary-voucher-input')?.value.trim() || document.getElementById('checkout-cafe-service-card'))) {
                refreshLiveCheckoutQuote(null);
            }
        });
    } else {
        recalcCartTotals();
        syncCafeServiceUi();
        const initMethod = checkoutForm?.querySelector('input[name="paymentMethod"]:checked')?.value;
        if (initMethod) toggleAddressSectionByMethod(initMethod);
        if (checkoutForm && (document.getElementById('summary-voucher-input')?.value.trim() || document.getElementById('checkout-cafe-service-card'))) {
            refreshLiveCheckoutQuote(null);
        }
    }
})();
