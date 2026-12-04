<?php
$csrfVal = (string) ($csrf ?? '');

$renderFhsCard = static function (array $book, array $ratingMap, string $csrfVal) use ($e, $money): void {
    $details = Catalog::details($book);
    $original = (int) ($details['originalPrice'] ?? 0);
    $price = (int) ($book['price'] ?? 0);
    $discount = $original > $price && $original > 0 ? (int) round(100 * (1 - $price / $original)) : 0;
    $soldCount = (int) ($book['sold_count'] ?? 0);
    $stockCount = (int) ($book['stock'] ?? 0);
    $catName = (string) ($details['categoryName'] ?? 'Sách Hay');
    $rating = $ratingMap[$book['id']] ?? ['average' => 0.0, 'count' => 0];
    [$coverW, $coverH] = Catalog::imageDimensions((string) $book['cover_path']);
    $coverWebp = Catalog::webpAlternate((string) $book['cover_path']);
    $isToyCard = $catName === Catalog::TOY_CATEGORY;
    ?>
    <article class="sh-gs__prod<?= $stockCount === 0 ? ' is-soldout' : '' ?>">
        <a href="/books/<?= $e($book['id']) ?>" class="sh-gs__prod-img" tabindex="-1" aria-hidden="true">
            <picture>
                <?php if ($coverWebp): ?><source type="image/webp" srcset="<?= $e($coverWebp) ?>"><?php endif; ?>
                <img src="<?= $e($book['cover_path']) ?>" alt="<?= $e($isToyCard ? 'Hình ' . $book['title'] : 'Bìa ' . $book['title']) ?>" width="<?= $coverW ?>" height="<?= $coverH ?>" loading="lazy" decoding="async">
            </picture>
            <?php if ($book['id'] === 'book-394'): ?>
                <span class="sh-gs__prod-corner is-xmas">CHỦ ĐỀ NOEL</span>
            <?php elseif ($stockCount === 0): ?>
                <span class="sh-gs__prod-corner is-out">TẠM HẾT</span>
            <?php endif; ?>
        </a>

        <h4 class="sh-gs__prod-title">
            <a href="/books/<?= $e($book['id']) ?>">
                <?php if ($soldCount >= 3000): ?><span class="sh-gs__hot-tag">Hot</span><?php endif; ?>
                <?= $e($book['title']) ?>
            </a>
        </h4>

        <div class="sh-gs__prod-price-row">
            <span class="sh-gs__prod-price"><?= $money($price) ?></span>
            <?php if ($discount > 0): ?>
                <span class="sh-gs__prod-disc">-<?= $discount ?>%</span>
            <?php endif; ?>
        </div>

        <div class="sh-gs__prod-orig">
            <?php if ($discount > 0): ?>
                <del><?= $money($original) ?></del>
            <?php else: ?>
                <span class="sh-gs__orig-spacer" aria-hidden="true">&nbsp;</span>
            <?php endif; ?>
        </div>

        <div class="sh-gs__prod-meta">
            <?php if ($rating['count'] > 0): ?>
                <span class="sh-gs__meta-stars" aria-label="Đánh giá <?= number_format((float) $rating['average'], 1) ?> sao">★★★★★</span>
                <span class="sh-gs__meta-sep">|</span>
            <?php endif; ?>
            <span>Đã bán <?= number_format($soldCount, 0, ',', '.') ?></span>
        </div>

        <form action="/cart" method="post" class="sh-gs__prod-form">
            <input type="hidden" name="csrf" value="<?= $e($csrfVal) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" class="sh-gs__add-btn"<?= $stockCount === 0 ? ' disabled' : '' ?>>
                <?= $stockCount === 0 ? 'Tạm hết hàng' : 'Thêm giỏ hàng' ?>
            </button>
        </form>
    </article>
    <?php
};

$renderTagBanner = static function (string $title, string $leftImg, string $rightImg): void {
    ?>
    <div class="sh-gs__tag-wrap">
        <div class="sh-gs__tag-candy">
            <div class="sh-gs__tag-pill">
                <svg class="sh-gs__tag-snow" viewBox="0 0 1000 32" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,18 Q40,2 90,14 Q140,26 200,10 Q260,0 320,16 Q380,26 440,12 Q510,0 580,15 Q650,26 720,11 Q790,0 860,15 Q930,26 1000,12 L1000,0 L0,0 Z" fill="#ffffff"/>
                </svg>
                <h3><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
        </div>
        <img src="<?= htmlspecialchars($leftImg, ENT_QUOTES, 'UTF-8') ?>" alt="" class="sh-gs__tag-mascot sh-gs__tag-mascot--left" width="140" height="140" loading="lazy" decoding="async" aria-hidden="true">
        <img src="<?= htmlspecialchars($rightImg, ENT_QUOTES, 'UTF-8') ?>" alt="" class="sh-gs__tag-mascot sh-gs__tag-mascot--right" width="140" height="140" loading="lazy" decoding="async" aria-hidden="true">
    </div>
    <?php
};

$heroDelay = max(0, (int) ($xmasTargetTs - time()));
$heroD = intdiv($heroDelay, 86400);
$heroH = intdiv($heroDelay % 86400, 3600);
$heroM = intdiv($heroDelay % 3600, 60);
$heroS = $heroDelay % 60;

// 18 chấm LED lấp lánh trên tán cây thông trung tâm Bento (theo .gs-light của trang mẫu)
$treeLeds = [
    [47, 17, '#ffe66d', 0.0], [43, 25, '#ff4545', 0.3], [52, 27, '#50ff8b', 0.6],
    [39, 34, '#55c9ff', 0.2], [48, 36, '#ffe66d', 0.9], [56, 38, '#ff4545', 0.4],
    [35, 44, '#50ff8b', 0.8], [44, 46, '#ffe66d', 0.1], [54, 47, '#55c9ff', 0.5],
    [60, 49, '#ff4545', 1.1], [32, 55, '#ffe66d', 0.4], [41, 56, '#50ff8b', 1.0],
    [50, 57, '#ff4545', 0.2], [58, 58, '#ffe66d', 0.7], [63, 61, '#55c9ff', 0.3],
    [29, 64, '#ff4545', 0.9], [39, 65, '#ffe66d', 0.5], [53, 66, '#50ff8b', 0.1],
];

// 11 ngôi sao sáng nhấp nháy trên Hero
$heroSparkles = [
    [20, 14], [38, 12], [56, 18], [67, 15], [76, 11],
    [90, 22], [15, 42], [61, 45], [82, 38], [52, 74], [93, 68],
];
?>
<link rel="stylesheet" href="/giang-sinh.css?v=14">

<div class="sh-gs" id="shGsRoot">
    <!-- 50 Bông tuyết nhẹ trên nền đỏ (chế độ fixed pointer-events: none) -->
    <div class="sh-gs__snow-layer" id="shGsSnow" aria-hidden="true"></div>

    <!-- Breadcrumb y chang trang gốc -->
    <div class="sh-gs__crumb-bar">
        <nav class="sh-gs__crumb-inner" aria-label="Đường dẫn">
            <a href="/">TRANG CHỦ</a>
            <span aria-hidden="true">›</span>
            <span class="is-current" aria-current="page">GIÁNG SINH</span>
        </nav>
    </div>

    <!-- ================================================================
         1. TOP HERO BANNER FULL-BLEED + ĐỒNG HỒ ĐẾM NGƯỢC + BENTO 5 THẺ
         ================================================================ -->
    <section class="sh-gs__hero-band" aria-labelledby="sh-gs-heading">
        <h1 id="sh-gs-heading" class="sr-only">Giáng Sinh An Lành Cùng Phúc Thịnh — Trang Trí Noel &amp; Quà Tặng Sách</h1>

        <div class="sh-gs__hero-stage">
            <picture>
                <source type="image/webp" srcset="/christmas/v2/hero-noel-main.webp">
                <img
                    src="/christmas/v2/hero-noel-main.jpg"
                    alt="Giáng Sinh An Lành Cùng Phúc Thịnh — Quà tặng sách, mô hình và trang trí Noel"
                    width="1920"
                    height="671"
                    class="sh-gs__hero-img"
                    fetchpriority="high"
                    decoding="async"
                >
            </picture>

            <div class="sh-gs__hero-overlay" aria-hidden="true">
                <?php foreach ($heroSparkles as $sIdx => [$sx, $sy]): ?>
                    <span class="sh-gs__sparkle" style="left: <?= $sx ?>%; top: <?= $sy ?>%; animation-delay: <?= number_format(($sIdx * 0.27), 2) ?>s;"></span>
                <?php endforeach; ?>
            </div>

            <!-- Đồng hồ đếm ngược chấm đèn y chang .gs_c.gs_c--web đặt vừa khít ô đỏ dưới biển gỗ -->
            <div class="sh-gs__cd-pill" data-gs-countdown="<?= (int) $xmasTargetTs ?>" aria-label="Đếm ngược tới đêm Giáng Sinh 25 tháng 12">
                <div class="sh-gs__cd-unit">
                    <strong data-cd-d><?= str_pad((string) $heroD, 2, '0', STR_PAD_LEFT) ?></strong>
                    <span>ngày</span>
                </div>
                <div class="sh-gs__cd-unit">
                    <strong data-cd-h><?= str_pad((string) $heroH, 2, '0', STR_PAD_LEFT) ?></strong>
                    <span>giờ</span>
                </div>
                <div class="sh-gs__cd-unit">
                    <strong data-cd-m><?= str_pad((string) $heroM, 2, '0', STR_PAD_LEFT) ?></strong>
                    <span>phút</span>
                </div>
                <div class="sh-gs__cd-unit is-gold">
                    <strong data-cd-s><?= str_pad((string) $heroS, 2, '0', STR_PAD_LEFT) ?></strong>
                    <span>giây</span>
                </div>
            </div>
        </div>

        <!-- Bento 3 cột / 5 thẻ ảnh studio đóng khung viền xanh thông + viền trắng -->
        <div class="sh-gs__container sh-gs__bento">
            <!-- Cột trái: 2 thẻ vuông -->
            <div class="sh-gs__bento-side">
                <a href="#sh-gs-toys" class="sh-gs__bento-tile">
                    <picture>
                        <source type="image/webp" srcset="/christmas/v2/bento-1-decor.webp">
                        <img src="/christmas/v2/bento-1-decor.jpg" alt="Trang trí Giáng Sinh Phúc Thịnh" width="640" height="640" loading="eager" decoding="async">
                    </picture>
                    <span class="sh-gs__bento-ribbon">TRANG TRÍ GIÁNG SINH</span>
                </a>

                <a href="#sh-gs-stationery" class="sh-gs__bento-tile">
                    <picture>
                        <source type="image/webp" srcset="/christmas/v2/bento-2-gifts.webp">
                        <img src="/christmas/v2/bento-2-gifts.jpg" alt="Văn phòng phẩm và phụ kiện gói quà Giáng Sinh" width="640" height="640" loading="eager" decoding="async">
                    </picture>
                    <span class="sh-gs__bento-ribbon">QUÀ TẶNG LƯU NIỆM</span>
                </a>
            </div>

            <!-- Cột giữa: Thẻ vuông khổng lồ cây thông + 18 LED nhấp nháy -->
            <a href="#sh-gs-inspiration" class="sh-gs__bento-center" aria-label="Phúc Thịnh chúc bạn Giáng Sinh An Lành — Khám phá gợi ý góc nhà">
                <picture>
                    <source type="image/webp" srcset="/christmas/v2/bento-center-tree.webp">
                    <img src="/christmas/v2/bento-center-tree.jpg" alt="Phúc Thịnh chúc bạn Giáng Sinh An Lành" width="940" height="940" fetchpriority="high" decoding="async">
                </picture>
                <?php foreach ($treeLeds as [$lx, $ly, $lColor, $lDelay]): ?>
                    <span class="sh-gs__tree-led" style="left: <?= $lx ?>%; top: <?= $ly ?>%; color: <?= $lColor ?>; background: <?= $lColor ?>; animation-delay: <?= $lDelay ?>s;" aria-hidden="true"></span>
                <?php endforeach; ?>
            </a>

            <!-- Cột phải: 2 thẻ vuông -->
            <div class="sh-gs__bento-side">
                <a href="#sh-gs-toys" class="sh-gs__bento-tile">
                    <picture>
                        <source type="image/webp" srcset="/christmas/v2/bento-4-toys.webp">
                        <img src="/christmas/v2/bento-4-toys.jpg" alt="Quà tặng đồ chơi lắp ráp và mô hình Giáng Sinh" width="640" height="640" loading="eager" decoding="async">
                    </picture>
                    <span class="sh-gs__bento-ribbon">QUÀ TẶNG ĐỒ CHƠI</span>
                </a>

                <a href="#sh-gs-books" class="sh-gs__bento-tile">
                    <picture>
                        <source type="image/webp" srcset="/christmas/v2/bento-5-books.webp">
                        <img src="/christmas/v2/bento-5-books.jpg" alt="Sách hay chủ đề Giáng Sinh tại Phúc Thịnh" width="640" height="640" loading="eager" decoding="async">
                    </picture>
                    <span class="sh-gs__bento-ribbon">SÁCH GIÁNG SINH</span>
                </a>
            </div>
        </div>
    </section>

    <!-- ================================================================
         2. KHU VỰC 1: CHRISTMAS HOME INSPIRATION (THANH TRƯỢT BEFORE / AFTER)
         ================================================================ -->
    <div class="sh-gs__container">
        <section id="sh-gs-inspiration" class="sh-gs__compare" aria-labelledby="sh-gs-compare-h" data-gs-reveal>
            <span class="sh-gs__c-ornament is-left" aria-hidden="true">✧</span>
            <span class="sh-gs__c-ornament is-right" aria-hidden="true">✧</span>

            <p class="sh-gs__c-season">CHRISTMAS HOME INSPIRATION</p>
            <h2 id="sh-gs-compare-h" class="sh-gs__c-title">Gợi ý góc nhà xinh – Lung linh mùa Giáng Sinh</h2>
            <p class="sh-gs__c-sub">Kéo thanh chia trái / phải để khám phá góc nhà đón Noel</p>

            <div class="sh-gs__c-stage" id="shGsBaStage" style="--split: 50%;">
                <!-- Lớp sau: Góc nhà đón Noel (khớp từng pixel với ảnh gốc) -->
                <picture class="sh-gs__c-img sh-gs__c-img--after">
                    <source type="image/webp" srcset="/christmas/v2/ba-room-after.webp">
                    <img src="/christmas/v2/ba-room-after.jpg" alt="Góc nhà sau khi trang trí Giáng Sinh với cây thông Noel và hộp quà" width="1200" height="633" decoding="async" draggable="false">
                </picture>
                <div class="sh-gs__c-after-decor" aria-hidden="true">
                    <!-- Ánh sáng ấm & tuyết nhẹ phía Noel -->
                    <div class="sh-gs__c-warm-glow"></div>

                    <!-- Vòng hoa nguyệt quế treo tường trái -->
                    <svg class="sh-gs__c-wreath" viewBox="0 0 120 120" fill="none">
                        <circle cx="60" cy="62" r="38" stroke="#165b33" stroke-width="18"/>
                        <circle cx="60" cy="62" r="38" stroke="#237a46" stroke-width="10" stroke-dasharray="10 7"/>
                        <circle cx="60" cy="62" r="38" stroke="#2e8b57" stroke-width="4" stroke-dasharray="4 9"/>
                        <circle cx="32" cy="40" r="5" fill="#d62828"/>
                        <circle cx="88" cy="42" r="5" fill="#f6c453"/>
                        <circle cx="24" cy="72" r="4.5" fill="#f6c453"/>
                        <circle cx="94" cy="74" r="5" fill="#d62828"/>
                        <circle cx="46" cy="96" r="4.5" fill="#d62828"/>
                        <circle cx="74" cy="95" r="4.5" fill="#f6c453"/>
                        <path d="M44 26 C34 12 52 8 60 23 C68 8 86 12 76 26 L60 32 Z" fill="#c81e2b"/>
                        <path d="M55 30 L45 48 L53 45 Z" fill="#b11622"/>
                        <path d="M65 30 L75 48 L67 45 Z" fill="#b11622"/>
                    </svg>

                    <!-- Dây thông & đèn LED treo ngang khung cửa sổ -->
                    <svg class="sh-gs__c-garland" viewBox="0 0 420 96" fill="none">
                        <path d="M8 14 Q105 56 210 22 Q315 56 412 14" stroke="#14532d" stroke-width="16" stroke-linecap="round"/>
                        <path d="M8 14 Q105 56 210 22 Q315 56 412 14" stroke="#1f7a44" stroke-width="9" stroke-dasharray="10 6" stroke-linecap="round"/>
                        <!-- Ngôi sao & quả châu treo cửa sổ -->
                        <line x1="88" y1="36" x2="88" y2="66" stroke="#f6d365" stroke-width="1.5"/>
                        <polygon points="88,66 91,73 98,73 92,77 94,84 88,80 82,84 84,77 78,73 85,73" fill="#ffe082"/>
                        <line x1="210" y1="26" x2="210" y2="62" stroke="#f6d365" stroke-width="1.5"/>
                        <circle cx="210" cy="70" r="8" fill="#c81e2b" stroke="#f6d365" stroke-width="1.5"/>
                        <line x1="332" y1="36" x2="332" y2="66" stroke="#f6d365" stroke-width="1.5"/>
                        <polygon points="332,66 335,73 342,73 336,77 338,84 332,80 326,84 328,77 322,73 329,73" fill="#ffe082"/>
                        <!-- Bóng đèn LED ấm -->
                        <circle class="sh-gs__c-bulb is-a" cx="44" cy="28" r="4.5" fill="#ffe484"/>
                        <circle class="sh-gs__c-bulb is-b" cx="122" cy="36" r="4.5" fill="#ff6b6b"/>
                        <circle class="sh-gs__c-bulb is-a" cx="168" cy="29" r="4.5" fill="#ffe484"/>
                        <circle class="sh-gs__c-bulb is-b" cx="252" cy="29" r="4.5" fill="#ffe484"/>
                        <circle class="sh-gs__c-bulb is-a" cx="298" cy="36" r="4.5" fill="#4ade80"/>
                        <circle class="sh-gs__c-bulb is-b" cx="376" cy="28" r="4.5" fill="#ffe484"/>
                    </svg>

                    <!-- Tất Giáng Sinh đỏ treo cạnh kệ tủ phải -->
                    <svg class="sh-gs__c-stocking" viewBox="0 0 84 110" fill="none">
                        <rect x="20" y="10" width="38" height="16" rx="5" fill="#fffaf0" stroke="#e5dcc5" stroke-width="1.5"/>
                        <path d="M24 26 H54 V66 C54 78 68 80 68 91 C68 100 58 104 46 104 H28 C20 104 16 96 18 86 L24 64 Z" fill="#c81e2b"/>
                        <path d="M22 86 C20 96 24 102 32 103" stroke="#fffaf0" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="39" cy="48" r="5" fill="#f6c453"/>
                    </svg>

                    <!-- Hộp quà & nến thơm Noel trên bàn trà -->
                    <svg class="sh-gs__c-table-decor" viewBox="0 0 180 80" fill="none">
                        <rect x="14" y="34" width="38" height="32" rx="4" fill="#b91c1c"/>
                        <rect x="30" y="34" width="6" height="32" fill="#f6c453"/>
                        <rect x="14" y="47" width="38" height="6" fill="#f6c453"/>
                        <path d="M24 34 C18 24 30 24 33 34 C36 24 48 24 42 34 Z" fill="#f6c453"/>
                        <ellipse cx="145" cy="40" rx="6" ry="10" fill="#ffe082" opacity="0.75"/>
                        <ellipse cx="145" cy="41" rx="3" ry="6" fill="#fff7d6"/>
                    </svg>

                    <!-- Các hạt ánh sáng lấp lánh trên góc nhà Noel -->
                    <span class="sh-gs__c-sparkle" style="left: 19%; top: 18%; animation-delay: 0s;"></span>
                    <span class="sh-gs__c-sparkle" style="left: 47%; top: 22%; animation-delay: -0.9s;"></span>
                    <span class="sh-gs__c-sparkle" style="left: 61%; top: 29%; animation-delay: -1.7s;"></span>
                    <span class="sh-gs__c-sparkle" style="left: 76%; top: 44%; animation-delay: -0.5s;"></span>
                    <span class="sh-gs__c-sparkle" style="left: 84%; top: 32%; animation-delay: -1.3s;"></span>
                    <span class="sh-gs__c-sparkle" style="left: 26%; top: 58%; animation-delay: -2.1s;"></span>
                </div>
                <span class="sh-gs__c-pill sh-gs__c-pill--right">GÓC NHÀ ĐÓN NOEL</span>

                <!-- Lớp trước: Góc nhà ngày thường -->
                <div class="sh-gs__c-before-wrap" aria-hidden="true">
                    <picture class="sh-gs__c-img">
                        <source type="image/webp" srcset="/christmas/v2/ba-room-before.webp">
                        <img src="/christmas/v2/ba-room-before.jpg" alt="" width="1200" height="633" decoding="async" draggable="false">
                    </picture>
                    <span class="sh-gs__c-pill sh-gs__c-pill--left">GÓC NHÀ NGÀY THƯỜNG</span>
                </div>

                <!-- Đường chia & nút kéo 58x58px xanh thông viền vàng kem -->
                <div class="sh-gs__c-line" aria-hidden="true">
                    <span class="sh-gs__c-handle" id="shGsBaHandle">◀ ▶</span>
                </div>

                <label class="sr-only" for="shGsBaRange">Thanh trượt so sánh góc nhà ngày thường và góc nhà đón Noel</label>
                <input id="shGsBaRange" type="range" min="3" max="97" value="50" class="sh-gs__c-range">
            </div>

            <div class="sh-gs__c-bottom">
                <span class="sh-gs__c-sprig" aria-hidden="true">❦ ✧</span>
                <span class="sh-gs__c-note">↔ Kéo để khám phá · Một góc nhà, hai mùa cảm hứng</span>
                <span class="sh-gs__c-sprig" aria-hidden="true">✧ ❦</span>
            </div>
        </section>
    </div>

    <!-- ================================================================
         3. KHU VỰC 5: BANNER "SALE TƯNG BỪNG" + KỆ TRẮNG 5 CỘT + MÃ THẬT
         ================================================================ -->
    <section id="sh-gs-sale" class="sh-gs__sale-section" aria-label="Sale Tưng Bừng Giáng Sinh Phúc Thịnh" data-gs-reveal>
        <div class="sh-gs__container sh-gs__sale-banner-wrap">
            <picture>
                <source type="image/webp" srcset="/christmas/v2/sale-banner-3d.webp">
                <img src="/christmas/v2/sale-banner-3d.jpg" alt="Sale Tưng Bừng Mùa Giáng Sinh Giảm Tới 25% Tại Phúc Thịnh" width="1230" height="446" class="sh-gs__sale-banner-img" loading="lazy" decoding="async">
            </picture>
        </div>

        <div class="sh-gs__container">
            <div class="sh-gs__white-shelf" data-gs-shelf>
                <div class="sh-gs__shelf-head">
                    <div class="sh-gs__tabs" role="tablist" aria-label="Nhóm khuyến mãi Giáng Sinh">
                        <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="sale-hot" data-gs-more-url="/books?sort=sale" aria-selected="true">Giảm Tới <?= (int) $maxDiscount ?>%</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="sale-best" data-gs-more-url="/books?sort=popular" aria-selected="false">Sách Bán Chạy Noel</button>
                    </div>

                    <?php if (!empty($vouchers)): ?>
                        <div class="sh-gs__coupon-strip" aria-label="Mã giảm giá thật áp dụng khi thanh toán">
                            <span class="sh-gs__coupon-cap">🎟 Mã ưu đãi thật:</span>
                            <?php foreach (array_slice($vouchers, 0, 4) as $v):
                                $code = (string) $v['code'];
                                ?>
                                <button type="button" class="sh-gs__coupon-chip" data-copy-code="<?= $e($code) ?>" title="Bấm để sao chép mã <?= $e($code) ?>">
                                    <b><?= $e($code) ?></b>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sh-gs__slider-shell">
                    <div class="sh-gs__row-5" data-gs-panel="sale-hot" data-gs-track>
                        <?php foreach ($saleBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="sale-best" data-gs-track hidden>
                        <?php foreach ($bestsellerBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <button type="button" class="sh-gs__arrow-prev" data-gs-prev aria-label="Xem trước">‹</button>
                    <button type="button" class="sh-gs__arrow-next" data-gs-next aria-label="Xem tiếp">›</button>
                </div>

                <div class="sh-gs__shelf-foot">
                    <a href="/books?sort=sale" class="sh-gs__more-btn" data-gs-more-link>Xem Thêm</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         4. NHÓM DANH MỤC 1: ĐỒ CHƠI LẮP RÁP NOEL & MÔ HÌNH TRANG TRÍ
         ================================================================ -->
    <section id="sh-gs-toys" class="sh-gs__cat-section" aria-label="Đồ chơi Giáng Sinh và Mô hình trang trí" data-gs-reveal>
        <div class="sh-gs__container">
            <?php $renderTagBanner('Đồ Chơi & Mô Hình Trang Trí', '/christmas/reindeer-3d.webp', '/christmas/tree-3d.webp'); ?>

            <div class="sh-gs__white-shelf" data-gs-shelf>
                <div class="sh-gs__shelf-head">
                    <div class="sh-gs__tabs" role="tablist" aria-label="Đồ chơi Giáng Sinh và Mô hình">
                        <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="toy-build" data-gs-more-url="/mo-hinh" aria-selected="true">Đồ chơi Giáng Sinh &amp; Lắp Ráp</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="toy-decor" data-gs-more-url="/mo-hinh" aria-selected="false">Mô Hình Nhân Vật &amp; Decor</button>
                    </div>
                </div>

                <div class="sh-gs__slider-shell">
                    <div class="sh-gs__row-5" data-gs-panel="toy-build" data-gs-track>
                        <?php foreach ($toyBuild as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="toy-decor" data-gs-track hidden>
                        <?php foreach ($toyDecor as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <button type="button" class="sh-gs__arrow-prev" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__arrow-next" data-gs-next aria-label="Cuộn phải">›</button>
                </div>

                <div class="sh-gs__shelf-foot">
                    <a href="/mo-hinh" class="sh-gs__more-btn" data-gs-more-link>Xem Thêm</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         5. NHÓM DANH MỤC 2: VĂN PHÒNG PHẨM & DỤNG CỤ GÓI QUÀ
         ================================================================ -->
    <section id="sh-gs-stationery" class="sh-gs__cat-section" aria-label="Văn phòng phẩm và Phụ kiện gói quà" data-gs-reveal>
        <div class="sh-gs__container">
            <?php $renderTagBanner('Văn Phòng Phẩm & Gói Quà', '/christmas/snowman-3d.webp', '/christmas/santa-3d.webp'); ?>

            <div class="sh-gs__white-shelf" data-gs-shelf>
                <div class="sh-gs__shelf-head">
                    <div class="sh-gs__tabs" role="tablist" aria-label="Nhóm văn phòng phẩm">
                        <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="stn-notes" data-gs-more-url="/danh-muc/van-phong-pham" aria-selected="true">Văn Phòng Phẩm &amp; Bút Sổ</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="stn-tools" data-gs-more-url="/danh-muc/van-phong-pham" aria-selected="false">Dụng Cụ Gói Quà &amp; Học Tập</button>
                    </div>
                </div>

                <div class="sh-gs__slider-shell">
                    <div class="sh-gs__row-5" data-gs-panel="stn-notes" data-gs-track>
                        <?php foreach ($stnNotes as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="stn-tools" data-gs-track hidden>
                        <?php foreach ($stnTools as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <button type="button" class="sh-gs__arrow-prev" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__arrow-next" data-gs-next aria-label="Cuộn phải">›</button>
                </div>

                <div class="sh-gs__shelf-foot">
                    <a href="/danh-muc/van-phong-pham" class="sh-gs__more-btn" data-gs-more-link>Xem Thêm</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Banner Khuyến mãi Giữa Trang Thương Hiệu Phúc Thịnh -->
    <div class="sh-gs__container" data-gs-reveal>
        <div class="sh-gs__mid-promo">
            <div class="sh-gs__mid-copy">
                <span class="sh-gs__mid-kicker">✨ HỘI SÁCH GIÁNG SINH PHÚC THỊNH 2026</span>
                <h3>Trao Sách Tri Thức — Đón Lễ An Lành</h3>
                <p>Nhập ngay mã thật <strong>SACHHAY20K</strong> hoặc <strong>GIAM30</strong> ở giỏ hàng &amp; miễn phí giao hàng cho đơn từ 250.000đ.</p>
                <div class="sh-gs__mid-actions">
                    <button type="button" class="sh-gs__mid-btn is-gold" data-copy-code="SACHHAY20K">Lấy mã SACHHAY20K</button>
                    <a href="/books?sort=sale" class="sh-gs__mid-btn is-outline">Săn sách giảm tới <?= (int) $maxDiscount ?>% →</a>
                </div>
            </div>
            <div class="sh-gs__mid-books" aria-hidden="true">
                <?php foreach (array_slice($bestsellerBooks, 0, 3) as $mb): ?>
                    <img src="<?= $e($mb['cover_path']) ?>" alt="" width="110" height="150" loading="lazy" decoding="async">
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ================================================================
         6. NHÓM DANH MỤC 3: SÁCH GIÁNG SINH (LƯỚI 2 HÀNG + TỦ SÁCH 4 TABS)
         ================================================================ -->
    <section id="sh-gs-books" class="sh-gs__cat-section" aria-label="Sách Giáng Sinh Phúc Thịnh" data-gs-reveal>
        <div class="sh-gs__container">
            <?php $renderTagBanner('Sách Giáng Sinh', '/christmas/tree-3d.webp', '/christmas/reindeer-3d.webp'); ?>

            <!-- Hộp 1: Lưới 2 hàng 10 sách Thiếu Nhi y chang #categorytab-noel7 -->
            <div class="sh-gs__white-shelf sh-gs__white-shelf--spaced">
                <div class="sh-gs__shelf-head">
                    <div class="sh-gs__tabs">
                        <span class="sh-gs__tab is-active">Sách thiếu nhi mùa Giáng Sinh</span>
                    </div>
                </div>

                <div class="sh-gs__grid-2x5">
                    <?php foreach ($childBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                </div>

                <div class="sh-gs__shelf-foot">
                    <a href="/danh-muc/sach-thieu-nhi" class="sh-gs__more-btn">Xem Thêm</a>
                </div>
            </div>

            <!-- Hộp 2: Sách Ngoại Văn / Văn Học / Tâm Lý - Kỹ Năng / Manga -->
            <div class="sh-gs__white-shelf" data-gs-shelf>
                <div class="sh-gs__shelf-head">
                    <div class="sh-gs__tabs" role="tablist" aria-label="Danh mục sách đọc mùa đông">
                        <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="cat-foreign" data-gs-more-url="/danh-muc/sach-ngoai-van" aria-selected="true">Sách ngoại văn</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-lit" data-gs-more-url="/danh-muc/van-hoc" aria-selected="false">Sách Văn Học</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-skill" data-gs-more-url="/danh-muc/tam-ly-ky-nang" aria-selected="false">Tâm Lý - Kỹ Năng</button>
                        <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-manga" data-gs-more-url="/danh-muc/manga-comic" aria-selected="false">Manga - Comic</button>
                    </div>
                </div>

                <div class="sh-gs__slider-shell">
                    <div class="sh-gs__row-5" data-gs-panel="cat-foreign" data-gs-track>
                        <?php foreach ($foreignBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="cat-lit" data-gs-track hidden>
                        <?php foreach ($litBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="cat-skill" data-gs-track hidden>
                        <?php foreach ($skillBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <div class="sh-gs__row-5" data-gs-panel="cat-manga" data-gs-track hidden>
                        <?php foreach ($mangaBooks as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>
                    <button type="button" class="sh-gs__arrow-prev" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__arrow-next" data-gs-next aria-label="Cuộn phải">›</button>
                </div>

                <div class="sh-gs__shelf-foot">
                    <a href="/danh-muc/sach-ngoai-van" class="sh-gs__more-btn" data-gs-more-link>Xem Thêm</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         7. KHU VỰC 4: 2 VIDEO NGANG CẠNH NHAU (col-sm-6)
         ================================================================ -->
    <section id="sh-gs-videos" class="sh-gs__videos-section" aria-label="Video Giáng Sinh Phúc Thịnh" data-gs-reveal>
        <div class="sh-gs__container sh-gs__videos-grid">
            <?php
            $pairVideos = [
                [
                    'src' => '/christmas/videos/noel-space.mp4',
                    'poster' => '/christmas/videos/poster-space.webp',
                    'title' => 'Không Gian Trang Trí Noel Tại Nhà Sách Phúc Thịnh',
                ],
                [
                    'src' => '/christmas/videos/noel-tree-guide.mp4',
                    'poster' => '/christmas/videos/poster-tree.webp',
                    'title' => 'Hướng Dẫn Trang Trí Cây Thông & Góc Đọc Sách',
                ],
            ];
            foreach ($pairVideos as $vid): ?>
                <article class="sh-gs__vid-card" data-gs-video-card>
                    <div class="sh-gs__vid-frame">
                        <video
                            class="sh-gs__vid-el"
                            src="<?= $e($vid['src']) ?>"
                            poster="<?= $e($vid['poster']) ?>"
                            preload="metadata"
                            playsinline
                            muted
                            loop
                            width="720"
                            height="460"
                        ></video>
                        <button type="button" class="sh-gs__vid-play" data-gs-play aria-label="Phát hoặc tạm dừng: <?= $e($vid['title']) ?>">
                            <span class="sh-gs__play-sym">▶</span>
                        </button>
                        <div class="sh-gs__vid-bar">
                            <span><?= $e($vid['title']) ?></span>
                            <div class="sh-gs__vid-meta">
                                <em data-gs-vtime>0:00 / 0:05</em>
                                <div class="sh-gs__vid-prog"><span data-gs-vprog></span></div>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ================================================================
         8. DẢI XANH LÁ MẠ "GỢI Ý CHO BẠN" + LƯỚI 5x2 + XEM TẤT CẢ
         ================================================================ -->
    <?php if (!empty($suggestedMix)): ?>
        <section class="sh-gs__suggest-section" aria-labelledby="sh-gs-suggest-h" data-gs-reveal>
            <div class="sh-gs__container">
                <div class="sh-gs__suggest-head">
                    <span aria-hidden="true">✦</span>
                    <h2 id="sh-gs-suggest-h">Gợi ý cho bạn</h2>
                    <span aria-hidden="true">✦</span>
                </div>

                <div class="sh-gs__white-shelf sh-gs__white-shelf--attached">
                    <div class="sh-gs__grid-2x5">
                        <?php foreach ($suggestedMix as $item): $renderFhsCard($item, $ratingMap, $csrfVal); endforeach; ?>
                    </div>

                    <div class="sh-gs__shelf-foot">
                        <a href="/books" class="sh-gs__more-btn">Xem tất cả ›</a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Nút Back-to-Top Ông Già Noel nổi gọn phía trên Chatbox (không che khuất chatbox) -->
    <button type="button" class="sh-gs__backtop" id="shGsBackTop" aria-label="Quay lên đầu trang Giáng Sinh" hidden>
        <picture>
            <source type="image/webp" srcset="/christmas/santa-3d.webp">
            <img src="/christmas/santa-3d.png" alt="" width="863" height="658" loading="lazy" decoding="async" aria-hidden="true">
        </picture>
        <span class="sh-gs__backtop-pill">Back to top ↑</span>
    </button>
</div>

<script src="/giang-sinh.js?v=2" defer></script>
