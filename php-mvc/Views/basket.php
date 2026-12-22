<?php
$subtotal = 0;
$totalItems = 0;
$selectedSubtotal = 0;
$selectedItemsCount = 0;
$selectedTitlesCount = 0;

foreach ($lines as $line) {
    if (!empty($line['book'])) {
        $qty = (int) $line['quantity'];
        $price = (int) $line['book']['price'];
        $subtotal += $price * $qty;
        $totalItems += $qty;
        $isSelected = !isset($line['selected']) || $line['selected'];
        if ($isSelected) {
            $selectedSubtotal += $price * $qty;
            $selectedItemsCount += $qty;
            $selectedTitlesCount++;
        }
    }
}

$activeSubtotal = $checkout ? $subtotal : $selectedSubtotal;
$activeCount = $checkout ? $totalItems : $selectedItemsCount;

$freeshipThreshold = 250000;
$freeshipRemaining = max(0, $freeshipThreshold - $activeSubtotal);
$freeshipPercent = min(100, round(($activeSubtotal / $freeshipThreshold) * 100));
$isCafeDineInDefault = !empty($onlyCafeItems) && (($purchase['input']['cafeServiceMode'] ?? 'dine_in_6f') === 'dine_in_6f');
$estShipping = ($activeSubtotal >= $freeshipThreshold || (!empty($purchase['input']['paymentMethod']) && $purchase['input']['paymentMethod'] === 'STORE_PICKUP') || $isCafeDineInDefault || $activeCount === 0) ? 0 : 25000;

$defaultName = $purchase['input']['customerName'] ?? ($customerName ?? '');
$defaultPhone = $purchase['input']['phone'] ?? ($customerPhone ?? '');
$defaultEmail = $purchase['input']['email'] ?? ($email ?? '');
$defaultAddress = $purchase['input']['address'] ?? ($customerAddress ?? '');
$defaultVoucher = $purchase['input']['voucherCode'] ?? ($_GET['voucher'] ?? '');
?>

<div class="cart-portal-wrapper">
    <h1 class="sr-only"><?= !$lines ? 'Giỏ hàng của bạn đang trống' : ($checkout ? 'Đặt hàng và thanh toán' : 'Giỏ hàng của bạn') ?></h1>

    <div class="cart-step-bar" aria-label="Các bước đặt hàng">
        <a href="/cart" class="cart-step-item <?= !$checkout ? 'active' : 'completed' ?>"<?= !$checkout ? ' aria-current="step"' : '' ?>>
            <span class="step-num"><?= $checkout ? '✓' : '1' ?></span>
            <span class="step-text">Giỏ Hàng (<span id="step-bar-count"><?= $totalItems ?></span> sản phẩm)</span>
        </a>
        <span class="step-arrow" aria-hidden="true">&rarr;</span>
        <a href="/checkout" class="cart-step-item <?= $checkout ? 'active' : '' ?>"<?= $checkout ? ' aria-current="step"' : '' ?>>
            <span class="step-num">2</span>
            <span class="step-text">Đặt Hàng &amp; Thanh Toán</span>
        </a>
        <span class="step-arrow" aria-hidden="true">&rarr;</span>
        <span class="cart-step-item">
            <span class="step-num">3</span>
            <span class="step-text">Hoàn Tất Đơn</span>
        </span>
    </div>

    <?php if (!$lines): ?>
        <div class="cart-empty-card">
            <div class="empty-cart-icon-wrap">
                <span class="empty-icon">🛒</span>
            </div>
            <h2 class="cart-empty-title">Giỏ Hàng Của Bạn Đang Trống</h2>
            <p class="empty-subtext">Bạn chưa thêm cuốn sách nào vào giỏ hàng. Hãy khám phá hàng trăm tựa sách hay cùng ưu đãi Freeship từ 250.000 ₫!</p>
            <?php if (!empty($_GET['voucher'])): ?>
                <div class="empty-voucher-alert">
                    <span>🎉 Đã ghi nhớ mã ưu đãi: <code><?= $e($_GET['voucher']) ?></code>. Chọn sách ngay để áp dụng tại bước thanh toán!</span>
                </div>
            <?php endif; ?>
            <div class="empty-actions">
                <a href="/books" class="btn-browse-books">Khám Phá Sách Ngay &rarr;</a>
                <a href="/account" class="btn-empty-vouchers"><?= !empty($email) ? 'Xem Kho Voucher &rarr;' : 'Tra Cứu Đơn Hàng &rarr;' ?></a>
            </div>
        </div>
    <?php else: ?>
        <div class="freeship-progress-card">
            <div class="freeship-progress-header">
                <?php if ($freeshipRemaining > 0): ?>
                    <span class="freeship-icon">🚚</span>
                    <span class="freeship-text">
                        Mua thêm <strong id="freeship-remaining-text"><?= $money($freeshipRemaining) ?></strong> để được <strong>MIỄN PHÍ GIAO HÀNG</strong> toàn quốc!
                    </span>
                    <a href="/books" class="freeship-add-btn" id="freeship-add-btn">+ Chọn thêm sách</a>
                <?php else: ?>
                    <span class="freeship-icon success">🎉</span>
                    <span class="freeship-text success">
                        Chúc mừng! Đơn hàng của bạn đã đủ điều kiện <strong>MIỄN PHÍ GIAO HÀNG TOÀN QUỐC</strong> (Freeship 250k)!
                    </span>
                <?php endif; ?>
            </div>
            <div class="freeship-progress-track">
                <div class="freeship-progress-fill" id="freeship-progress-fill" style="width: <?= $freeshipPercent ?>%;"></div>
            </div>
        </div>

        <?php if (!$checkout && $freeshipRemaining > 0 && !empty($freeshipSuggestions)): ?>
            <section class="freeship-booster-card" aria-label="Gợi ý mua thêm để đủ Freeship">
                <div class="freeship-booster-head">
                    <div>
                        <strong>💡 Thêm 1 cuốn vừa vặn để nhận Freeship 250k</strong>
                        <span>Còn thiếu <b><?= $money($freeshipRemaining) ?></b> — gợi ý sản phẩm sẵn kho phù hợp:</span>
                    </div>
                    <a href="/books?collection=under-50k" class="freeship-booster-more">Xem thêm giá tốt →</a>
                </div>
                <div class="freeship-booster-grid">
                    <?php foreach ($freeshipSuggestions as $fsBook):
                        [$fsW, $fsH] = Catalog::imageDimensions((string) $fsBook['cover_path']);
                    ?>
                        <article class="fs-boost-item">
                            <a href="/books/<?= $e($fsBook['id']) ?>" class="fs-boost-thumb">
                                <img src="<?= $e($fsBook['cover_path']) ?>" alt="Bìa <?= $e($fsBook['title']) ?>" width="<?= $fsW ?>" height="<?= $fsH ?>"<?= str_starts_with((string) $fsBook['cover_path'], 'http') ? ' referrerpolicy="no-referrer"' : '' ?> loading="lazy" decoding="async">
                            </a>
                            <div class="fs-boost-info">
                                <a href="/books/<?= $e($fsBook['id']) ?>" class="fs-boost-title"><?= $e($fsBook['title']) ?></a>
                                <div class="fs-boost-foot">
                                    <span class="fs-boost-price"><?= $money((int) $fsBook['price']) ?></span>
                                    <form action="/cart" method="post" data-cart-reload="1">
                                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="book" value="<?= $e($fsBook['id']) ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="fs-boost-add">+ Thêm</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="cart-main-grid">
            <div class="cart-col-left">
                <?php if (!$checkout): ?>
                    <?php require __DIR__ . '/partials/basket-cart-items.php'; ?>
                <?php else: ?>
                    <?php require __DIR__ . '/partials/basket-checkout-form.php'; ?>
                <?php endif; ?>
            </div>
            <div class="cart-col-right">
                <?php require __DIR__ . '/partials/basket-summary.php'; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
