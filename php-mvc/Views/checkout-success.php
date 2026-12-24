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
$methodLabel = ['COD'=>'Trả tiền khi nhận hàng','STORE_PICKUP'=>'Nhận tại nhà sách','BANK_TRANSFER'=>'Chuyển khoản VietQR'][$ordMethod] ?? $ordMethod;
$history = $ord['statusHistory'] ?? [];
?>
<div class="receipt">
    <header class="receipt-head">
        <div>
            <div class="receipt-caption"><?= $justPlaced ? 'Giỏ hàng  /  Thanh toán  /  Hoàn tất' : 'Sách Hay  /  Đơn hàng' ?></div>
            <h1><?= $justPlaced ? 'Đặt hàng thành công' : 'Chi tiết đơn hàng' ?></h1>
            <div class="receipt-code"><strong><?= $e($ordCode) ?></strong>
                <button type="button" data-action="copy-text" data-copy="<?= $e($ordCode) ?>">Sao chép mã</button>
            </div>
        </div>
        <span class="receipt-status badge-<?= $e($ordStatus) ?>"><?= $e($statusNames[$ordStatus] ?? $ordStatus) ?></span>
    </header>
    <?php if ($justPlaced): ?><p class="receipt-note">Cảm ơn bạn đã đặt hàng. Hãy lưu mã đơn để tra cứu khi cần.</p><?php endif ?>
    <div class="receipt-grid">
        <div>
            <section>
                <h2>Sản phẩm</h2>
                <?php foreach ($ord['items'] ?? [] as $it): ?>
                    <div class="receipt-row">
                        <div><strong><?= $e($it['title']) ?></strong>
                            <small><?= (int) $it['quantity'] ?> × <?= $money((int) $it['price']) ?></small>
                        </div>
                        <strong><?= $money((int) $it['total']) ?></strong>
                    </div>
                <?php endforeach ?>
                <dl>
                    <dt>Tạm tính</dt><dd><?= $money((int) $ord['subtotal']) ?></dd>
                    <dt>Phí vận chuyển</dt><dd><?= empty($ord['shippingFee']) ? 'Miễn phí' : $money((int) $ord['shippingFee']) ?></dd>
                    <?php if (!empty($ord['voucherCode'])): ?>
                        <dt>Mã giảm giá</dt><dd><?= $e($ord['voucherCode']) ?></dd>
                    <?php endif ?>
                    <?php if (!empty($ord['discount'])): ?>
                        <dt>Giảm giá</dt><dd>−<?= $money((int) $ord['discount']) ?></dd>
                    <?php endif ?>
                </dl>
                <div class="receipt-total">Tổng giá trị đơn <strong><?= $money((int) $ord['total']) ?></strong></div>
            </section>
            <section>
                <h2>Thông tin nhận hàng</h2>
                <p><strong><?= $e($ord['customerName'] ?? '') ?></strong> · <?= $e($ord['phone'] ?? '') ?></p>
                <p><?= $ordMethod === 'STORE_PICKUP' ? 'Nhà sách Sách Hay, Phước Tân, Biên Hòa, Đồng Nai' : $e($fullAddr) ?></p>
                <?php if (!empty($ord['cafeServiceLabel'])): ?><p><?= $e($ord['cafeServiceLabel']) ?></p><?php endif ?>
                <?php if (!empty($ord['notes'])): ?><p>Ghi chú: <?= $e($ord['notes']) ?></p><?php endif ?>
            </section>
        </div>
        <aside>
            <section>
                <h2>Lịch sử đơn hàng</h2>
                <ol class="receipt-history">
                <?php foreach (array_reverse($history) as $entry): ?>
                    <li><strong><?= $e($statusNames[$entry['status']] ?? $entry['status']) ?></strong>
                    <time><?= $e((new DateTimeImmutable($entry['timestamp']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i · d/m/Y')) ?></time></li>
                <?php endforeach ?>
                </ol>
                <p class="receipt-method"><?= $e($methodLabel) ?></p>
            <?php if ($ordStatus !== 'cancelled' && $payment && ($payment['status'] ?? '') === 'pending' && !empty($payment['qrUrl'])): ?>
                <h2>Thanh toán qua VietQR</h2>
                <div class="vietqr-live-box"
                     data-payment-url="/api/checkout/orders/<?= $e($ordCode) ?>/payment"
                     data-payment-token="<?= $e($payment['token'] ?? '') ?>">
                    <img src="<?= $e($payment['qrUrl']) ?>" alt="Mã thanh toán VietQR đơn <?= $e($ordCode) ?>" width="220" height="220">
                    <p><span class="vietqr-status-pill" data-payment-pill>Chờ chuyển khoản</span></p>
                    <p style="font-size:.84rem;margin:.55rem 0 .2rem;"><strong><?= $e($payment['bankName']) ?></strong> · STK: <code><?= $e($payment['accountNumber']) ?></code></p>
                    <p style="font-size:.82rem;margin:0 0 .2rem;">Chủ TK: <strong><?= $e($payment['accountName']) ?></strong></p>
                    <p style="font-size:.82rem;margin:0;">Nội dung CK: <code><?= $e($ordCode) ?></code></p>
                </div>
            <?php elseif ($payment && ($payment['status'] ?? '') === 'paid'): ?>
                <h2>Thanh toán</h2>
                <div class="vietqr-live-box">
                    <p><span class="vietqr-status-pill is-paid">Đã nhận chuyển khoản</span></p>
                    <p class="muted" style="font-size:.84rem;margin:.5rem 0 0;">Sách Hay đã ghi nhận khoản thanh toán của bạn.</p>
                </div>
            <?php endif ?>
            </section>
            <div class="receipt-actions">
                <a href="<?= $email ? '/account#orders' : '/account#order-lookup' ?>"><?= $email ? 'Đơn hàng của tôi' : 'Tra cứu đơn hàng' ?></a>
                <a href="/books">Tiếp tục mua sách</a>
            </div>
        </aside>
    </div>
</div>
