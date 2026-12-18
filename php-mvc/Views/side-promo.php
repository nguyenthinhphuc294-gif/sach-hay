<?php
/**
 * Shared Customer Side Promo Banners Partial (php-mvc/Views/side-promo.php)
 * Mascot artwork served as external cacheable SVGs (/mascots/*.svg) to keep HTML lightweight.
 */
$sidePromoPublicRoot = dirname(__DIR__, 2) . '/server/public';
$findCustomMascot = static function (array $candidates, string $fallback) use ($sidePromoPublicRoot): string {
    foreach ($candidates as $relPath) {
        if (is_file($sidePromoPublicRoot . $relPath)) {
            return $relPath;
        }
    }
    return $fallback;
};

$leftMascotImg = $findCustomMascot(['/media/mascot-left.webp', '/media/mascot-left.png', '/mascots/mascot-left.webp'], '/mascots/mascot-left.svg');
$rightMascotImg = $findCustomMascot(['/media/mascot-right.webp', '/media/mascot-right.png', '/mascots/mascot-right.webp'], '/mascots/mascot-right.svg');
$leftPromoHref = !empty($home) ? '#flash-sale-title' : '/books?sort=sale';
$rightPromoHref = '/books';
?>
<aside class="side-promo side-promo--left" data-side-promo="left" aria-label="Khuyến mãi Flash Sale giờ vàng">
    <button type="button" class="side-promo-close" data-side-promo-close aria-label="Đóng quảng cáo" title="Đóng quảng cáo">×</button>
    <a href="<?= $e($leftPromoHref) ?>" class="side-promo-card" data-side-promo-link="left">
        <span class="side-promo-aura" aria-hidden="true"></span>
        <span class="side-promo-mascot-wrap">
            <span class="side-promo-mascot-float side-promo-mascot-float--left">
                <img src="<?= $e($leftMascotImg) ?>" alt="Mèo may mắn Sách Hay" width="146" height="146" loading="lazy" decoding="async" class="side-promo-mascot-img">
            </span>
        </span>
        <span class="side-promo-copy">
            <strong class="side-promo-headline">Flash Sale giờ vàng</strong>
            <span class="side-promo-subline">Hội sách Sách Hay 2026</span>
            <span class="side-promo-cta">Xem ngay</span>
        </span>
    </a>
</aside>

<aside class="side-promo side-promo--right" data-side-promo="right" aria-label="Ưu đãi Freeship từ 250.000đ">
    <button type="button" class="side-promo-close" data-side-promo-close aria-label="Đóng quảng cáo" title="Đóng quảng cáo">×</button>
    <a href="<?= $e($rightPromoHref) ?>" class="side-promo-card" data-side-promo-link="right">
        <span class="side-promo-aura" aria-hidden="true"></span>
        <span class="side-promo-mascot-wrap">
            <span class="side-promo-mascot-float side-promo-mascot-float--right">
                <img src="<?= $e($rightMascotImg) ?>" alt="Cún nhỏ Sách Hay" width="146" height="146" loading="lazy" decoding="async" class="side-promo-mascot-img">
            </span>
        </span>
        <span class="side-promo-copy">
            <strong class="side-promo-headline">Freeship từ 250.000đ</strong>
            <span class="side-promo-subline">Đổi trả miễn phí 7 ngày</span>
            <span class="side-promo-cta">Tất cả sách</span>
        </span>
    </a>
</aside>
