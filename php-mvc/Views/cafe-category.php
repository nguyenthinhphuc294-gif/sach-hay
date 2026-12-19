<?php
// php-mvc/Views/cafe-category.php
declare(strict_types=1);

$bp = is_array($buildingPayload ?? null) ? $buildingPayload : [];
$cfMenu = is_array($bp['cafeMenu'] ?? null) ? $bp['cafeMenu'] : [];
$cfGroups = is_array($bp['cafeGroups'] ?? null) ? $bp['cafeGroups'] : [];
$isCafeCategoryPage = true;

$payloadJson = json_encode(
    $bp,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="cf-cat-page" data-cf-category-page>
    <nav class="cf-cat-crumb" aria-label="Đường dẫn">
        <a href="/">Trang chủ</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page">Café, Trà Sữa &amp; Bánh Ngọt</span>
    </nav>

    <section class="cf-cat-hero" aria-labelledby="cf-cat-heading">
        <div class="cf-cat-hero__copy">
            <span class="cf-cat-hero__kicker">DANH MỤC ĐẶT MÓN TRỰC TUYẾN · NHÀ SÁCH PHÚC THỊNH</span>
            <h1 class="cf-cat-hero__title" id="cf-cat-heading">Thực Đơn Café, Trà Sữa &amp; Bánh Ngọt Tươi</h1>
            <p class="cf-cat-hero__lead">
                Thưởng thức bánh nướng mới mỗi sáng, sinh tố trái cây tươi, trà sữa ủ lá và cà phê Arabica Cầu Đất. Tùy chỉnh Size S/M/L, độ ngọt, mức đá, topping và gộp chung giỏ hàng cùng sách để phục vụ tận bàn Vườn Kính Tầng 6 hoặc mang đi.
            </p>
            <div class="cf-cat-hero__stats" role="list" aria-label="Thông tin danh mục Café">
                <div class="cf-cat-stat" role="listitem">
                    <strong><?= count($cfMenu) ?> Món Tươi Mới</strong>
                    <small><?= count($cfGroups) ?> nhóm bánh &amp; thức uống</small>
                </div>
                <div class="cf-cat-stat" role="listitem">
                    <strong>07:00 – 22:00</strong>
                    <small>Phục vụ tại chỗ 6F &amp; Mang đi</small>
                </div>
                <div class="cf-cat-stat" role="listitem">
                    <strong>Dùng Chung Giỏ Hàng</strong>
                    <small>Áp dụng chung Voucher với sách</small>
                </div>
            </div>
        </div>

        <div class="cf-cat-hero__collage" aria-label="Không gian quầy Bánh Ngọt và Trà Sữa">
            <figure class="cf-cat-hero__shot">
                <img src="/building/plates/floor-6-pastry.webp?v=1" alt="Quầy tủ kính bánh ngọt Tiramisu, Red Velvet, Cheesecake và Croissant" width="640" height="360" fetchpriority="high" decoding="async">
                <span>Quầy Bánh Ngọt Tươi</span>
            </figure>
            <figure class="cf-cat-hero__shot">
                <img src="/building/plates/floor-6-smoothie.webp?v=1" alt="Quầy pha chế sinh tố trái cây, trà sữa và cà phê Barista" width="640" height="360" loading="eager" decoding="async">
                <span>Quầy Sinh Tố &amp; Trà Sữa</span>
            </figure>
        </div>
    </section>

    <?php require __DIR__ . '/partials/cafe-6f-topbar.php'; ?>
    <?php require __DIR__ . '/partials/cafe-6f-menu.php'; ?>
    <?php require __DIR__ . '/partials/cafe-6f-modals.php'; ?>
</div>

<script id="sachhay-cafe-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $payloadJson ?></script>
