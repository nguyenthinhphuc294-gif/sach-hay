<div class="order-summary-card">
    <h2 class="summary-title">Đơn hàng của bạn</h2>

    <?php if ($checkout && !empty($lines)): ?>
        <div class="checkout-selected-items-box">
            <div class="cs-head">
                <span class="cs-title">Sản phẩm (<?= count($lines) ?> mục)</span>
                <a href="/cart" class="cs-edit-link">Thay đổi</a>
            </div>
            <div class="cs-list">
                <?php foreach ($lines as $item):
                    $b = $item['book'];
                    if (!$b) continue;
                    $isCafeSummary = !empty($b['is_cafe_item']);
                    [$csW, $csH] = Catalog::imageDimensions((string) $b['cover_path']);
                ?>
                    <div class="cs-item">
                        <img src="<?= $e($b['cover_path']) ?>" alt="" width="<?= $csW ?>" height="<?= $csH ?>" class="cs-thumb<?= $isCafeSummary ? ' cs-thumb--square' : '' ?>" loading="lazy" decoding="async">
                        <div class="cs-info">
                            <div class="cs-book-title" title="<?= $e($b['title']) ?>"><?= $e($isCafeSummary ? ($b['base_title'] ?? $b['title']) : $b['title']) ?></div>
                            <?php if ($isCafeSummary && !empty($b['option_summary'])): ?>
                                <div class="cs-cafe-opts"><?= $e($b['option_summary']) ?></div>
                            <?php endif; ?>
                            <div class="cs-book-meta"><?= (int) $item['quantity'] ?> × <?= $money($b['price']) ?></div>
                        </div>
                        <div class="cs-line-total"><?= $money($b['price'] * $item['quantity']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- KHUNG VOUCHER TRỰC TIẾP -->
    <div class="summary-voucher-section">
        <label for="summary-voucher-input" class="sv-label">Mã giảm giá</label>
        <div class="sv-input-group">
            <input type="text" id="summary-voucher-input" value="<?= $e(!empty($email) ? $defaultVoucher : '') ?>" placeholder="Nhập mã ưu đãi..." maxlength="40">
            <button type="button" class="btn-apply-coupon" data-action="apply-coupon">Áp dụng</button>
        </div>

        <?php if (empty($email)): ?>
            <p class="guest-voucher-notice">
                Miễn phí vận chuyển từ <strong>250.000 ₫</strong>.
                <a href="/account?redirect=<?= $e(rawurlencode($checkout ? '/checkout' : '/cart')) ?>">Đăng nhập thành viên</a> để áp thêm 6 mã giảm giá.
            </p>
        <?php elseif (!empty($vouchers)): ?>
            <div class="sv-quick-chips">
                <span class="sv-chips-title">Mã hiện có</span>
                <div class="sv-chips-list">
                    <?php foreach (array_slice($vouchers, 0, 8) as $cv):
                        $isShip = $cv['kind'] === 'shipping' || stripos($cv['code'], 'SHIP') !== false;
                    ?>
                        <button type="button" class="sv-mini-chip <?= $isShip ? 'freeship-chip' : '' ?>" data-action="pick-voucher" data-code="<?= $e($cv['code']) ?>" title="Áp dụng mã <?= $e($cv['code']) ?>">
                            <?= $e($cv['code']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- BẢNG TÍNH TIỀN CHI TIẾT -->
    <?php $initDiscount = (int) ($purchase['quote']['discount'] ?? 0); ?>
    <div class="summary-price-lines" aria-live="polite">
        <div class="s-line">
            <span class="s-label">Tạm tính</span>
            <strong class="s-value s-value-subtotal"><?= $money($activeSubtotal) ?></strong>
        </div>

        <div class="s-line">
            <span class="s-label">Phí vận chuyển</span>
            <span class="s-shipping-wrap">
                <?php if ($estShipping === 0): ?>
                    <strong class="s-value freeship-tag">Miễn phí</strong>
                <?php else: ?>
                    <strong class="s-value s-value-shipping"><?= $money($estShipping) ?></strong>
                <?php endif; ?>
            </span>
        </div>

        <div class="s-line discount-line" id="checkout-discount-row"<?= $initDiscount > 0 ? '' : ' hidden' ?>>
            <span class="s-label">Giảm giá</span>
            <strong class="s-value discount-amount" id="checkout-discount-val">-<?= $money($initDiscount) ?></strong>
        </div>

        <div class="s-line points-line">
            <span class="s-label">Điểm tích lũy</span>
            <span class="s-value points-val">+<?= number_format(floor($activeSubtotal / 5000)) ?> Sách Xu</span>
        </div>

        <hr class="summary-divider">

        <div class="s-line grand-total-line">
            <span class="s-label">Tổng thanh toán</span>
            <strong class="s-value grand-total-price">
                <?= $money(($checkout && !empty($purchase['quote']['total'])) ? $purchase['quote']['total'] : max(0, $activeSubtotal - $initDiscount + $estShipping)) ?>
            </strong>
        </div>
        
    </div>

    <p id="basket-inline-alert" class="inline-alert" role="alert" hidden></p>
    <div class="summary-actions">
        <?php if (!$checkout): ?>
            <button type="button" id="btn-proceed-checkout" data-action="proceed-checkout" class="btn-checkout-primary <?= $activeCount === 0 ? 'disabled' : '' ?>" aria-disabled="<?= $activeCount === 0 ? 'true' : 'false' ?>">
                Thanh toán (<span id="selected-items-count"><?= $activeCount ?></span>) &rarr;
            </button>
        <?php else: ?>
            <button type="button" id="checkout-submit-btn" data-action="submit-checkout" class="btn-checkout-primary btn-place-order">
                Đặt hàng
            </button>
        <?php endif; ?>
    </div>

</div>
