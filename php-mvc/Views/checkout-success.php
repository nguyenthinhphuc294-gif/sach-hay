<?php
$ord = $orderRecord['order'] ?? [];
$payment = $orderRecord['payment'] ?? null;
$ordCode = (string) ($ord['orderCode'] ?? '');
$ordMethod = (string) ($ord['paymentMethod'] ?? 'COD');
$ordStatus = (string) ($ord['status'] ?? 'pending');
$fullAddr = implode(', ', array_filter([
    $ord['address'] ?? '',
    $ord['ward'] ?? '',
    $ord['district'] ?? '',
    $ord['province'] ?? '',
]));
?>
<div class="order-success-shell">
    <div class="cart-step-bar" aria-label="Các bước đặt hàng">
        <span class="cart-step-item completed">
            <span class="step-num">✓</span>
            <span class="step-text">Giỏ Hàng</span>
        </span>
        <span class="step-arrow" aria-hidden="true">&rarr;</span>
        <span class="cart-step-item completed">
            <span class="step-num">✓</span>
            <span class="step-text">Đặt Hàng &amp; Thanh Toán</span>
        </span>
        <span class="step-arrow" aria-hidden="true">&rarr;</span>
        <span class="cart-step-item active" aria-current="step">
            <span class="step-num">3</span>
            <span class="step-text">Hoàn Tất Đơn</span>
        </span>
    </div>

    <section class="order-success-hero">
        <div class="order-success-badge" aria-hidden="true">✓</div>
        <h1>Đặt Hàng Thành Công!</h1>
        <p class="muted">Cảm ơn <strong><?= $e($ord['customerName'] ?? 'bạn') ?></strong> đã mua sách tại Nhà sách Sách Hay. Đơn hàng của bạn đang được chuẩn bị.</p>
        <div class="order-code-bar">
            <span>Mã đơn hàng:</span>
            <code>#<?= $e($ordCode) ?></code>
            <button type="button" class="order-code-copy" data-action="copy-text" data-copy="<?= $e($ordCode) ?>">Sao chép mã</button>
        </div>
    </section>

    <div class="order-success-grid">
        <section class="order-success-panel">
            <h2>Chi Tiết Đơn Hàng (<?= count($ord['items'] ?? []) ?> tựa sách)</h2>
            <ul class="lookup-items-list">
                <?php foreach (($ord['items'] ?? []) as $it): ?>
                    <li>
                        <span><?= $e($it['title']) ?> × <strong><?= (int) $it['quantity'] ?></strong></span>
                        <strong><?= $money((int) $it['total']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="summary-price-lines">
                <div class="s-line">
                    <span class="s-label">Tạm tính:</span>
                    <strong><?= $money((int) ($ord['subtotal'] ?? 0)) ?></strong>
                </div>
                <?php if ((int) ($ord['discount'] ?? 0) > 0): ?>
                    <div class="s-line discount-line">
                        <span class="s-label">Voucher (<?= $e($ord['voucherCode'] ?? '') ?>):</span>
                        <strong class="discount-amount">-<?= $money((int) $ord['discount']) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="s-line">
                    <span class="s-label">Phí vận chuyển:</span>
                    <strong><?= (int) ($ord['shippingFee'] ?? 0) === 0 ? 'Miễn phí' : $money((int) $ord['shippingFee']) ?></strong>
                </div>
                <hr class="summary-divider">
                <div class="s-line grand-total-line">
                    <span class="s-label">Tổng thanh toán:</span>
                    <strong class="grand-total-price"><?= $money((int) ($ord['total'] ?? 0)) ?></strong>
                </div>
            </div>

            <div class="order-success-actions">
                <a href="/account" class="button"><?= !empty($email) ? 'Quản lý đơn trong Tài khoản' : 'Tra cứu tiến độ đơn hàng' ?></a>
                <a href="/books" class="button secondary">Tiếp tục khám phá sách</a>
            </div>
        </section>

        <aside class="order-success-panel">
            <?php if ($payment && ($payment['status'] ?? '') === 'pending' && !empty($payment['qrUrl'])): ?>
                <h2>Quét Mã VietQR Để Thanh Toán</h2>
                <div class="vietqr-live-box"
                     data-payment-url="/api/checkout/orders/<?= $e($ordCode) ?>/payment"
                     data-payment-token="<?= $e($payment['token'] ?? '') ?>">
                    <img src="<?= $e($payment['qrUrl']) ?>" alt="Mã thanh toán VietQR đơn <?= $e($ordCode) ?>" width="220" height="220">
                    <p><span class="vietqr-status-pill" data-payment-pill>⏳ Đang chờ nhận chuyển khoản...</span></p>
                    <p style="font-size:.84rem;margin:.55rem 0 .2rem;"><strong><?= $e($payment['bankName']) ?></strong> · STK: <code><?= $e($payment['accountNumber']) ?></code></p>
                    <p style="font-size:.82rem;margin:0 0 .2rem;">Chủ TK: <strong><?= $e($payment['accountName']) ?></strong></p>
                    <p style="font-size:.82rem;margin:0;">Nội dung CK: <code><?= $e($ordCode) ?></code></p>
                </div>
            <?php elseif ($payment && ($payment['status'] ?? '') === 'paid'): ?>
                <h2>Thanh Toán Hoàn Tất</h2>
                <div class="vietqr-live-box">
                    <p><span class="vietqr-status-pill is-paid">✓ Đã nhận thanh toán chuyển khoản</span></p>
                    <p class="muted" style="font-size:.84rem;margin:.5rem 0 0;">Sách Hay đã ghi nhận khoản thanh toán của bạn.</p>
                </div>
            <?php else: ?>
                <h2>Thông Tin Nhận Hàng &amp; Thanh Toán</h2>
                <dl style="font-size:.88rem;row-gap:.55rem;">
                    <dt>Người nhận:</dt>
                    <dd><strong><?= $e($ord['customerName'] ?? '') ?></strong> (<?= $e($ord['phone'] ?? '') ?>)</dd>
                    <dt>Hình thức:</dt>
                    <dd><?= $ordMethod === 'STORE_PICKUP' ? 'Nhận trực tiếp tại Nhà sách Sách Hay' : 'Thanh toán tiền mặt khi nhận hàng (COD)' ?></dd>
                    <dt>Địa điểm:</dt>
                    <dd><?= $ordMethod === 'STORE_PICKUP' ? 'Quầy phục vụ Sách Hay — Phước Tân, Biên Hòa, Đồng Nai' : $e($fullAddr) ?></dd>
                    <?php if (!empty($ord['cafeServiceLabel'])): ?>
                        <dt>Café Tầng 6:</dt>
                        <dd><strong class="cafe-order-service-badge">☕ <?= $e($ord['cafeServiceLabel']) ?></strong></dd>
                    <?php endif; ?>
                    <?php if (!empty($ord['notes'])): ?>
                        <dt>Ghi chú:</dt>
                        <dd><?= $e($ord['notes']) ?></dd>
                    <?php endif; ?>
                </dl>
                <p class="muted" style="font-size:.82rem;margin-top:.95rem;">Quý khách được kiểm tra ngoại quan sách trước khi thanh toán. Đổi trả miễn phí trong 7 ngày nếu có lỗi in ấn.</p>
            <?php endif; ?>
        </aside>
    </div>
</div>
