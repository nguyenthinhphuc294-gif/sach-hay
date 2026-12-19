<div class="order-summary-card">
    <h2 class="summary-title">Tóm Tắt Đơn Hàng</h2>

    <?php if ($checkout && !empty($lines)): ?>
        <div class="checkout-selected-items-box">
            <div class="cs-head">
                <span class="cs-title">Sách thanh toán (<?= count($lines) ?> tựa)</span>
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
        <label for="summary-voucher-input" class="sv-label">Mã Giảm Giá &amp; Freeship</label>
        <div class="sv-input-group">
            <input type="text" id="summary-voucher-input" value="<?= $e(!empty($email) ? $defaultVoucher : '') ?>" placeholder="Nhập mã ưu đãi..." maxlength="40">
            <button type="button" class="btn-apply-coupon" data-action="apply-coupon">Áp Dụng</button>
        </div>

        <?php if (empty($email)): ?>
            <p class="guest-voucher-notice">
                🚚 Đơn từ <strong>250.000 ₫</strong> được <strong>Freeship tự động</strong> không cần mã.
                <a href="/account?redirect=<?= $e(rawurlencode($checkout ? '/checkout' : '/cart')) ?>">Đăng nhập thành viên</a> để áp thêm 43 mã giảm giá.
            </p>
        <?php elseif (!empty($vouchers)): ?>
            <div class="sv-quick-chips">
                <span class="sv-chips-title">Chọn nhanh mã thành viên:</span>
                <div class="sv-chips-list">
                    <?php foreach (array_slice($vouchers, 0, 8) as $cv):
                        $isShip = $cv['kind'] === 'shipping' || stripos($cv['code'], 'SHIP') !== false;
                    ?>
                        <button type="button" class="sv-mini-chip <?= $isShip ? 'freeship-chip' : '' ?>" data-action="pick-voucher" data-code="<?= $e($cv['code']) ?>" title="Áp dụng mã <?= $e($cv['code']) ?>">
                            <?= $isShip ? '🚚 ' : '🏷️ ' ?><?= $e($cv['code']) ?>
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
            <span class="s-label">Tạm tính tiền sách:</span>
            <strong class="s-value s-value-subtotal"><?= $money($activeSubtotal) ?></strong>
        </div>

        <div class="s-line">
            <span class="s-label">Phí vận chuyển:</span>
            <span class="s-shipping-wrap">
                <?php if ($estShipping === 0): ?>
                    <strong class="s-value freeship-tag">Miễn phí (Freeship)</strong>
                <?php else: ?>
                    <strong class="s-value s-value-shipping"><?= $money($estShipping) ?></strong>
                <?php endif; ?>
            </span>
        </div>

        <div class="s-line discount-line" id="checkout-discount-row"<?= $initDiscount > 0 ? '' : ' hidden' ?>>
            <span class="s-label">Giảm giá voucher:</span>
            <strong class="s-value discount-amount" id="checkout-discount-val">-<?= $money($initDiscount) ?></strong>
        </div>

        <div class="s-line points-line">
            <span class="s-label">Tích lũy Sách Xu:</span>
            <span class="s-value points-val">+<?= number_format(floor($activeSubtotal / 5000)) ?> Sách Xu</span>
        </div>

        <hr class="summary-divider">

        <div class="s-line grand-total-line">
            <span class="s-label">Tổng thanh toán:</span>
            <strong class="s-value grand-total-price">
                <?= $money(($checkout && !empty($purchase['quote']['total'])) ? $purchase['quote']['total'] : max(0, $activeSubtotal - $initDiscount + $estShipping)) ?>
            </strong>
        </div>
        <small class="vat-note">(Đã bao gồm VAT và ưu đãi giao hàng)</small>
    </div>

    <p id="basket-inline-alert" class="inline-alert" role="alert" hidden></p>
    <div class="summary-actions">
        <?php if (!$checkout): ?>
            <button type="button" id="btn-proceed-checkout" data-action="proceed-checkout" class="btn-checkout-primary <?= $activeCount === 0 ? 'disabled' : '' ?>" aria-disabled="<?= $activeCount === 0 ? 'true' : 'false' ?>">
                Tiến Hành Đặt Hàng (<span id="selected-items-count"><?= $activeCount ?></span>) &rarr;
            </button>
        <?php else: ?>
            <button type="button" id="checkout-submit-btn" data-action="submit-checkout" class="btn-checkout-primary btn-place-order">
                Đặt Hàng Ngay &rarr;
            </button>
        <?php endif; ?>
    </div>

    <div class="trust-perks-box">
        <div class="perk-row">
            <span class="p-icon">🚚</span>
            <div class="p-text"><strong>Giao Hàng Nhanh Toàn Quốc</strong><span>Nhận sách từ 1 - 3 ngày</span></div>
        </div>
        <div class="perk-row">
            <span class="p-icon">🛡️</span>
            <div class="p-text"><strong>100% Sách Thật Chính Hãng</strong><span>Bảo hành in ấn trực tiếp từ NXB</span></div>
        </div>
        <div class="perk-row">
            <span class="p-icon">🔄</span>
            <div class="p-text"><strong>Đổi Trả Miễn Phí Trong 7 Ngày</strong><span>Nếu phát hiện lỗi đóng gói hoặc in ấn</span></div>
        </div>
    </div>
</div>
