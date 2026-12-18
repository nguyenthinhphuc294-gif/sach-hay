<?php if ($stock > 0): ?>
<div id="pdpStickyBar" class="pdp-sticky-bar" aria-label="Thanh đặt mua nhanh">
    <div class="pdp-sticky-price">
        <strong><?= $money($currentPrice) ?></strong>
        <small><?= $hasDiscount ? ('Tiết kiệm ' . $money($savings)) : ('Còn ' . number_format($stock, 0, ',', '.') . ' ' . $unitWord) ?></small>
    </div>
    <div class="pdp-sticky-actions">
        <button type="button" class="pdp-sticky-cart" data-action="pdp-sticky-add">
            🛒 Thêm giỏ
        </button>
        <button type="button" class="pdp-sticky-buy" data-action="pdp-buy-now">
            ⚡ Mua ngay
        </button>
    </div>
</div>
<?php endif; ?>
