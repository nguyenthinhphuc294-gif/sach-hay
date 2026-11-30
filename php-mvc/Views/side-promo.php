<?php
/**
 * Shared Customer Side Promo Banners Partial (php-mvc/Views/side-promo.php)
 * Included only on customer storefront pages (Trang chủ, Tất cả sách, Về chúng tôi & Liên hệ).
 * Never loaded on /admin.
 */
$sidePromoPublicRoot = dirname(__DIR__, 2) . '/server/public';

$findCustomMascot = static function (array $candidates) use ($sidePromoPublicRoot): ?string {
    foreach ($candidates as $relPath) {
        if (is_file($sidePromoPublicRoot . $relPath)) {
            return $relPath;
        }
    }
    return null;
};

$leftMascotImg = $findCustomMascot([
    '/media/mascot-left.webp',
    '/media/mascot-left.png',
    '/media/mascot-cat.webp',
    '/media/mascot-cat.png',
    '/mascots/mascot-left.webp',
    '/mascots/mascot-left.png',
]);

$rightMascotImg = $findCustomMascot([
    '/media/mascot-right.webp',
    '/media/mascot-right.png',
    '/media/mascot-dog.webp',
    '/media/mascot-dog.png',
    '/mascots/mascot-right.webp',
    '/mascots/mascot-right.png',
]);

$leftPromoHref = !empty($home) ? '#flash-sale-title' : '/books?sort=sale';
$rightPromoHref = '/books';
?>
<link rel="stylesheet" href="/side-promo.css?v=2">

<!-- Dải trang trí & quảng cáo bên trái: Mèo may mắn Sách Hay -->
<aside class="side-promo side-promo--left" data-side-promo="left" aria-label="Khuyến mãi Flash Sale giờ vàng">
    <button type="button" class="side-promo-close" data-side-promo-close aria-label="Đóng quảng cáo" title="Đóng quảng cáo">×</button>

    <a href="<?= $e($leftPromoHref) ?>" class="side-promo-card" data-side-promo-link="left">
        <span class="side-promo-aura" aria-hidden="true"></span>

        <!-- Đốm sáng & đồng xu nhỏ bay nhẹ (pointer-events: none) -->
        <span class="side-promo-sparkles" aria-hidden="true">
            <svg class="side-promo-spark side-promo-spark--1" width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.3 7.2L22 12l-7.7 2.8L12 22l-2.3-7.2L2 12l7.7-2.8Z"/>
            </svg>
            <svg class="side-promo-spark side-promo-spark--2" width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.3 7.2L22 12l-7.7 2.8L12 22l-2.3-7.2L2 12l7.7-2.8Z"/>
            </svg>
            <svg class="side-promo-coin side-promo-coin--1" width="16" height="16" viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="12" r="9" fill="#fde68a" stroke="#d97706" stroke-width="1.8"/>
                <rect x="9.2" y="9.2" width="5.6" height="5.6" rx="1" transform="rotate(45 12 12)" fill="#fffbeb" stroke="#d97706" stroke-width="1.4"/>
            </svg>
            <span class="side-promo-dot side-promo-dot--1"></span>
            <span class="side-promo-dot side-promo-dot--2"></span>
        </span>

        <span class="side-promo-mascot-wrap">
            <span class="side-promo-mascot-float side-promo-mascot-float--left">
                <?php if ($leftMascotImg !== null): ?>
                    <img src="<?= $e($leftMascotImg) ?>"
                         alt="Mèo may mắn Sách Hay ôm sách vẫy tay"
                         width="148"
                         height="148"
                         loading="lazy"
                         decoding="async"
                         class="side-promo-mascot-img">
                <?php else: ?>
                    <svg class="side-promo-mascot-svg"
                         role="img"
                         aria-labelledby="side-promo-cat-title"
                         width="146"
                         height="146"
                         viewBox="0 0 180 180"
                         fill="none"
                         xmlns="http://www.w3.org/2000/svg">
                        <title id="side-promo-cat-title">Mèo may mắn Sách Hay màu đỏ vàng ôm sách và vẫy tay</title>
                        <!-- Đế bóng mờ ấm -->
                        <ellipse cx="90" cy="164" rx="44" ry="8" fill="#991b1b" fill-opacity="0.14"/>
                        <!-- Đuôi mèo tròn -->
                        <path d="M132 136c16-2 24-14 20-26-3-8-11-9-15-3-3 5 0 12-9 16" fill="#fff7e6" stroke="#5b2323" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="151" cy="111" r="6" fill="#c92127"/>
                        <!-- Thân mèo tròn áo choàng đỏ may mắn -->
                        <path d="M52 104c0-18 16-30 38-30s38 12 38 30v36c0 11-9 19-20 19H72c-11 0-20-8-20-19v-36Z" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2"/>
                        <!-- Cổ áo choàng đỏ & viền vàng -->
                        <path d="M53 104c8 10 22 15 37 15s29-5 37-15c-3-13-17-21-37-21s-34 8-37 21Z" fill="#c92127" stroke="#5b2323" stroke-width="3"/>
                        <!-- Chuông vàng may mắn -->
                        <circle cx="90" cy="114" r="8.5" fill="#fbbf24" stroke="#5b2323" stroke-width="2.8"/>
                        <path d="M84 115h12" stroke="#92400e" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="90" cy="118" r="2" fill="#78350f"/>
                        <!-- Tay trái giơ lên vẫy chào -->
                        <g class="side-promo-cat-paw">
                            <path d="M55 106c-14-6-22-21-17-34 3-8 13-10 19-3 5 6 5 17 4 27" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="46" cy="74" r="4" fill="#fca5a5"/>
                            <circle cx="41" cy="80" r="2.2" fill="#fca5a5"/>
                            <circle cx="51" cy="79" r="2.2" fill="#fca5a5"/>
                        </g>
                        <!-- Tai mèo tròn đỏ - kem -->
                        <path d="M53 62 47 28l28 16Z" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2" stroke-linejoin="round"/>
                        <path d="M56 56 52 36l17 10Z" fill="#c92127"/>
                        <path d="M127 62l6-34-28 16Z" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2" stroke-linejoin="round"/>
                        <path d="M124 56l4-20-17 10Z" fill="#c92127"/>
                        <!-- Đầu mèo tròn thân thiện -->
                        <ellipse cx="90" cy="68" rx="42" ry="35" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2"/>
                        <!-- Họa tiết trán vàng đỏ may mắn -->
                        <path d="M82 35c5 6 11 6 16 0" stroke="#c92127" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="90" cy="43" r="3.5" fill="#f59e0b"/>
                        <!-- Mắt cười & má hồng -->
                        <circle cx="73" cy="67" r="4.6" fill="#3f1d1d"/>
                        <circle cx="71.5" cy="65.3" r="1.6" fill="#ffffff"/>
                        <circle cx="107" cy="67" r="4.6" fill="#3f1d1d"/>
                        <circle cx="105.5" cy="65.3" r="1.6" fill="#ffffff"/>
                        <ellipse cx="62" cy="75" rx="6.5" ry="3.8" fill="#fda4af" fill-opacity="0.72"/>
                        <ellipse cx="118" cy="75" rx="6.5" ry="3.8" fill="#fda4af" fill-opacity="0.72"/>
                        <!-- Mũi & miệng mèo ω -->
                        <ellipse cx="90" cy="73" rx="3.2" ry="2.3" fill="#c92127"/>
                        <path d="M83 78c3 4 7 3 7-1 0 4 4 5 7 1" stroke="#5b2323" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <!-- Râu mèo gọn -->
                        <path d="M46 69h10M47 76h10M124 69h10M123 76h10" stroke="#854d4d" stroke-width="2.2" stroke-linecap="round"/>
                        <!-- Cuốn sách đỏ - vàng ôm trước ngực -->
                        <g transform="rotate(-8 96 135)">
                            <rect x="73" y="116" width="44" height="36" rx="5" fill="#c92127" stroke="#5b2323" stroke-width="3"/>
                            <rect x="77" y="112" width="38" height="6" rx="2.5" fill="#fef3c7" stroke="#5b2323" stroke-width="2.4"/>
                            <rect x="83" y="124" width="24" height="18" rx="2.5" fill="#fde68a"/>
                            <path d="M88 131h14M88 136h10" stroke="#991b1b" stroke-width="2.2" stroke-linecap="round"/>
                        </g>
                        <!-- Tay phải ôm sách -->
                        <path d="M126 116c6 9 3 22-9 24-7 1-12-4-10-10 1-5 6-7 10-8" fill="#fff9ef" stroke="#5b2323" stroke-width="3.2" stroke-linecap="round"/>
                        <!-- Hai chân nhỏ -->
                        <ellipse cx="74" cy="158" rx="10" ry="5.5" fill="#fff9ef" stroke="#5b2323" stroke-width="3"/>
                        <ellipse cx="106" cy="158" rx="10" ry="5.5" fill="#fff9ef" stroke="#5b2323" stroke-width="3"/>
                    </svg>
                <?php endif; ?>
            </span>
        </span>

        <span class="side-promo-copy">
            <strong class="side-promo-headline">Flash Sale giờ vàng</strong>
            <span class="side-promo-subline">Hội sách Sách Hay 2026</span>
            <span class="side-promo-cta">Xem ngay</span>
        </span>
    </a>
</aside>

<!-- Dải trang trí & quảng cáo bên phải: Cún nhỏ đeo cặp sách -->
<aside class="side-promo side-promo--right" data-side-promo="right" aria-label="Ưu đãi Freeship từ 250.000đ">
    <button type="button" class="side-promo-close" data-side-promo-close aria-label="Đóng quảng cáo" title="Đóng quảng cáo">×</button>

    <a href="<?= $e($rightPromoHref) ?>" class="side-promo-card" data-side-promo-link="right">
        <span class="side-promo-aura" aria-hidden="true"></span>

        <!-- Đốm sáng & ngôi sao nhỏ bay nhẹ (pointer-events: none) -->
        <span class="side-promo-sparkles" aria-hidden="true">
            <svg class="side-promo-spark side-promo-spark--1" width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.3 7.2L22 12l-7.7 2.8L12 22l-2.3-7.2L2 12l7.7-2.8Z"/>
            </svg>
            <svg class="side-promo-spark side-promo-spark--2" width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.3 7.2L22 12l-7.7 2.8L12 22l-2.3-7.2L2 12l7.7-2.8Z"/>
            </svg>
            <svg class="side-promo-coin side-promo-coin--2" width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5-4.8-4.6 6.6-.9Z"/>
            </svg>
            <span class="side-promo-dot side-promo-dot--1"></span>
            <span class="side-promo-dot side-promo-dot--2"></span>
        </span>

        <span class="side-promo-mascot-wrap">
            <span class="side-promo-mascot-float side-promo-mascot-float--right">
                <?php if ($rightMascotImg !== null): ?>
                    <img src="<?= $e($rightMascotImg) ?>"
                         alt="Cún nhỏ Sách Hay đeo cặp sách vẫy đuôi"
                         width="148"
                         height="148"
                         loading="lazy"
                         decoding="async"
                         class="side-promo-mascot-img">
                <?php else: ?>
                    <svg class="side-promo-mascot-svg"
                         role="img"
                         aria-labelledby="side-promo-dog-title"
                         width="146"
                         height="146"
                         viewBox="0 0 180 180"
                         fill="none"
                         xmlns="http://www.w3.org/2000/svg">
                        <title id="side-promo-dog-title">Cún nhỏ Sách Hay màu kem đỏ vàng đeo cặp sách và vẫy đuôi</title>
                        <!-- Đế bóng mờ ấm -->
                        <ellipse cx="90" cy="164" rx="44" ry="8" fill="#991b1b" fill-opacity="0.14"/>
                        <!-- Đuôi cún vàng kem vẫy nhẹ -->
                        <g class="side-promo-dog-tail">
                            <path d="M126 134c16-4 27-17 23-29-3-7-11-7-15 0-4 7-3 14-12 19" fill="#fde68a" stroke="#5b2323" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>
                        <!-- Cặp sách đỏ phía sau vai -->
                        <rect x="44" y="96" width="92" height="44" rx="12" fill="#c92127" stroke="#5b2323" stroke-width="3.2"/>
                        <rect x="49" y="102" width="82" height="12" rx="6" fill="#ef4444"/>
                        <!-- Thân cún kem ấm -->
                        <path d="M56 104c0-16 15-28 34-28s34 12 34 28v37c0 10-8 18-18 18H74c-10 0-18-8-18-18v-37Z" fill="#fdf2d6" stroke="#5b2323" stroke-width="3.2"/>
                        <!-- Quai cặp sách đỏ - khóa vàng chéo ngực -->
                        <path d="M64 95v42M116 95v42" stroke="#c92127" stroke-width="7.5" stroke-linecap="round"/>
                        <path d="M64 95v42M116 95v42" stroke="#5b2323" stroke-width="2.4" stroke-linecap="round"/>
                        <rect x="59" y="112" width="10" height="8" rx="2" fill="#fbbf24" stroke="#5b2323" stroke-width="2"/>
                        <rect x="111" y="112" width="10" height="8" rx="2" fill="#fbbf24" stroke="#5b2323" stroke-width="2"/>
                        <!-- Khăn quàng nhỏ màu vàng -->
                        <path d="M67 96c7 7 15 10 23 10s16-3 23-10" stroke="#f59e0b" stroke-width="6" stroke-linecap="round"/>
                        <!-- Hai tai cún cụp mềm màu vàng nâu ấm -->
                        <path d="M54 50c-14 4-21 20-16 34 3 8 12 9 17 2 4-6 5-18 5-28" fill="#d97706" stroke="#5b2323" stroke-width="3.2" stroke-linejoin="round"/>
                        <path d="M126 50c14 4 21 20 16 34-3 8-12 9-17 2-4-6-5-18-5-28" fill="#d97706" stroke="#5b2323" stroke-width="3.2" stroke-linejoin="round"/>
                        <!-- Đầu cún tròn màu kem -->
                        <ellipse cx="90" cy="66" rx="40" ry="34" fill="#fdf2d6" stroke="#5b2323" stroke-width="3.2"/>
                        <!-- Mảng trán & mõm trắng kem sáng -->
                        <ellipse cx="90" cy="74" rx="18" ry="13" fill="#fffdf8"/>
                        <!-- Đốm lông mày tròn dễ thương -->
                        <ellipse cx="74" cy="54" rx="4" ry="2.5" fill="#d97706"/>
                        <ellipse cx="106" cy="54" rx="4" ry="2.5" fill="#d97706"/>
                        <!-- Mắt tròn long lanh & má hồng -->
                        <circle cx="74" cy="65" r="4.7" fill="#3f1d1d"/>
                        <circle cx="72.4" cy="63.3" r="1.6" fill="#ffffff"/>
                        <circle cx="106" cy="65" r="4.7" fill="#3f1d1d"/>
                        <circle cx="104.4" cy="63.3" r="1.6" fill="#ffffff"/>
                        <ellipse cx="61" cy="73" rx="6.2" ry="3.6" fill="#fda4af" fill-opacity="0.7"/>
                        <ellipse cx="119" cy="73" rx="6.2" ry="3.6" fill="#fda4af" fill-opacity="0.7"/>
                        <!-- Mũi nâu & nụ cười thân thiện -->
                        <ellipse cx="90" cy="70" rx="4.5" ry="3.2" fill="#5b2323"/>
                        <path d="M84 77c3 4 9 4 12 0" stroke="#5b2323" stroke-width="2.6" stroke-linecap="round"/>
                        <!-- Cuốn sách mở cầm trước ngực -->
                        <path d="M68 124c9-3 17-1 22 3 5-4 13-6 22-3v24c-9-3-17-1-22 3-5-4-13-6-22-3v-24Z" fill="#fffbeb" stroke="#5b2323" stroke-width="2.8" stroke-linejoin="round"/>
                        <path d="M90 127v24" stroke="#c92127" stroke-width="2.6" stroke-linecap="round"/>
                        <path d="M74 133h10M74 139h8M96 133h10M96 139h8" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
                        <!-- Hai tay cún cầm mép sách -->
                        <ellipse cx="67" cy="136" rx="7.5" ry="6" fill="#fdf2d6" stroke="#5b2323" stroke-width="3"/>
                        <ellipse cx="113" cy="136" rx="7.5" ry="6" fill="#fdf2d6" stroke="#5b2323" stroke-width="3"/>
                        <!-- Hai chân nhỏ -->
                        <ellipse cx="75" cy="158" rx="10" ry="5.5" fill="#fdf2d6" stroke="#5b2323" stroke-width="3"/>
                        <ellipse cx="105" cy="158" rx="10" ry="5.5" fill="#fdf2d6" stroke="#5b2323" stroke-width="3"/>
                    </svg>
                <?php endif; ?>
            </span>
        </span>

        <span class="side-promo-copy">
            <strong class="side-promo-headline">Freeship từ 250.000đ</strong>
            <span class="side-promo-subline">Đổi trả miễn phí 7 ngày</span>
            <span class="side-promo-cta">Tất cả sách</span>
        </span>
    </a>
</aside>

<script src="/side-promo.js?v=2" defer></script>
