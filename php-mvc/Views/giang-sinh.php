<?php
$csrfVal = (string) ($csrf ?? '');

$renderGsCard = static function (array $book, array $ratingMap, string $csrfVal) use ($e, $money): void {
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
    <article class="sh-gs__card<?= $stockCount === 0 ? ' is-soldout' : '' ?>">
        <div class="sh-gs__card-media">
            <a href="/books/<?= $e($book['id']) ?>" class="sh-gs__card-link" tabindex="-1" aria-hidden="true">
                <picture>
                    <?php if ($coverWebp): ?><source type="image/webp" srcset="<?= $e($coverWebp) ?>"><?php endif; ?>
                    <img src="<?= $e($book['cover_path']) ?>" alt="<?= $e($isToyCard ? 'Hình ' . $book['title'] : 'Bìa ' . $book['title']) ?>" width="<?= $coverW ?>" height="<?= $coverH ?>" loading="lazy" decoding="async">
                </picture>
            </a>
            <?php if ($discount > 0): ?>
                <span class="sh-gs__badge-sale">-<?= $discount ?>%</span>
            <?php endif; ?>
            <?php if ($book['id'] === 'book-394'): ?>
                <span class="sh-gs__badge-xmas">🎄 Chủ đề Noel</span>
            <?php elseif ($stockCount === 0): ?>
                <span class="sh-gs__badge-out">Hết hàng</span>
            <?php elseif ($soldCount >= 2500): ?>
                <span class="sh-gs__badge-hot">Bán chạy</span>
            <?php endif; ?>
        </div>

        <div class="sh-gs__card-body">
            <span class="sh-gs__card-cat"><?= $e($catName) ?></span>
            <h4 class="sh-gs__card-title">
                <a href="/books/<?= $e($book['id']) ?>"><?= $e($book['title']) ?></a>
            </h4>

            <div class="sh-gs__card-meta">
                <?php if ($rating['count'] > 0): ?>
                    <span class="sh-gs__stars">★ <?= number_format((float) $rating['average'], 1) ?> <small>(<?= (int) $rating['count'] ?>)</small></span>
                <?php else: ?>
                    <span class="sh-gs__stars is-new">★ Mới lên kệ</span>
                <?php endif; ?>
                <span class="sh-gs__sold">Đã bán <?= number_format($soldCount, 0, ',', '.') ?></span>
            </div>

            <div class="sh-gs__card-price">
                <strong><?= $money($price) ?></strong>
                <?php if ($discount > 0): ?>
                    <del><?= $money($original) ?></del>
                <?php endif; ?>
            </div>

            <form action="/cart" method="post" class="sh-gs__cart-form">
                <input type="hidden" name="csrf" value="<?= $e($csrfVal) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="sh-gs__add-btn"<?= $stockCount === 0 ? ' disabled' : '' ?>>
                    <?= $stockCount === 0 ? 'Tạm hết hàng' : 'Thêm giỏ hàng' ?>
                </button>
            </form>
        </div>
    </article>
    <?php
};

$heroDelay = max(0, (int) ($xmasTargetTs - time()));
$heroD = intdiv($heroDelay, 86400);
$heroH = intdiv($heroDelay % 86400, 3600);
$heroM = intdiv($heroDelay % 3600, 60);
$heroS = $heroDelay % 60;

$flashLeft = max(0, (int) ($saleWindowTs - time()));
$fH = intdiv($flashLeft, 3600);
$fM = intdiv($flashLeft % 3600, 60);
$fS = $flashLeft % 60;
?>
<link rel="stylesheet" href="/giang-sinh.css?v=4">

<div class="sh-gs" id="shGsRoot">
    <!-- Tuyết rơi nhẹ giới hạn trong trang Giáng Sinh -->
    <canvas id="shGsSnow" class="sh-gs__snow" aria-hidden="true"></canvas>

    <!-- Đường dẫn điều hướng -->
    <nav class="sh-gs__crumb" aria-label="Đường dẫn">
        <a href="/">Trang chủ</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page">Giáng Sinh An Lành Cùng Phúc Thịnh</span>
    </nav>

    <!-- ================================================================
         1. HERO NOEL BANNER + ĐỒNG HỒ ĐẾM NGƯỢC + BENTO 5 Ô ĐẶC SẮC
         ================================================================ -->
    <section class="sh-gs__hero" aria-labelledby="sh-gs-title">
        <div class="sh-gs__fairy-lights" aria-hidden="true">
            <?php for ($i = 0; $i < 16; $i++): ?>
                <span class="sh-gs__bulb sh-gs__bulb--<?= $i % 4 ?>"></span>
            <?php endfor; ?>
        </div>

        <div class="sh-gs__hero-deco sh-gs__hero-deco--left" aria-hidden="true">
            <picture>
                <source type="image/webp" srcset="/christmas/tree-3d.webp">
                <img src="/christmas/tree-3d.png" alt="" width="414" height="675" class="sh-gs__tree-img" fetchpriority="high" decoding="async">
            </picture>
            <picture>
                <source type="image/webp" srcset="/christmas/reindeer-3d.webp">
                <img src="/christmas/reindeer-3d.png" alt="" width="288" height="437" class="sh-gs__reindeer-img" decoding="async">
            </picture>
        </div>

        <div class="sh-gs__hero-center">
            <span class="sh-gs__hero-brand">❄️ NHÀ SÁCH PHÚC THỊNH · NOEL 2026</span>
            <h1 id="sh-gs-title">GIÁNG SINH AN LÀNH<span>CÙNG PHÚC THỊNH</span></h1>
            <p class="sh-gs__hero-sub">
                Biến góc đọc sách ngày thường thành không gian Giáng Sinh ấm áp — tuyển chọn mô hình lắp ráp Noel, văn phòng phẩm gói quà và hàng trăm tựa sách hay giảm tới <?= (int) $maxDiscount ?>%.
            </p>

            <div class="sh-gs__countdown-wrap" aria-label="Đếm ngược tới đêm Giáng Sinh 25 tháng 12">
                <span class="sh-gs__countdown-label">🎄 Đếm ngược đón Giáng Sinh 25/12</span>
                <div class="sh-gs__countdown" data-gs-countdown="<?= (int) $xmasTargetTs ?>">
                    <div class="sh-gs__cd-box"><strong data-cd-d><?= str_pad((string) $heroD, 2, '0', STR_PAD_LEFT) ?></strong><span>Ngày</span></div>
                    <span class="sh-gs__cd-sep">:</span>
                    <div class="sh-gs__cd-box"><strong data-cd-h><?= str_pad((string) $heroH, 2, '0', STR_PAD_LEFT) ?></strong><span>Giờ</span></div>
                    <span class="sh-gs__cd-sep">:</span>
                    <div class="sh-gs__cd-box"><strong data-cd-m><?= str_pad((string) $heroM, 2, '0', STR_PAD_LEFT) ?></strong><span>Phút</span></div>
                    <span class="sh-gs__cd-sep">:</span>
                    <div class="sh-gs__cd-box"><strong data-cd-s><?= str_pad((string) $heroS, 2, '0', STR_PAD_LEFT) ?></strong><span>Giây</span></div>
                </div>
            </div>

            <div class="sh-gs__hero-actions">
                <a href="#sh-gs-inspiration" class="sh-gs__btn sh-gs__btn--gold">Góc Nhà Noel Before / After ↓</a>
                <a href="#sh-gs-sale" class="sh-gs__btn sh-gs__btn--ghost">Săn Deal Giảm Tới <?= (int) $maxDiscount ?>% →</a>
            </div>
        </div>

        <div class="sh-gs__hero-deco sh-gs__hero-deco--right" aria-hidden="true">
            <picture>
                <source type="image/webp" srcset="/christmas/santa-3d.webp">
                <img src="/christmas/santa-3d.png" alt="" width="863" height="658" class="sh-gs__santa-img" fetchpriority="high" decoding="async">
            </picture>
            <picture>
                <source type="image/webp" srcset="/christmas/snowman-3d.webp">
                <img src="/christmas/snowman-3d.png" alt="" width="311" height="418" class="sh-gs__snowman-img" decoding="async">
            </picture>
        </div>

        <svg viewBox="0 0 1440 72" preserveAspectRatio="none" class="sh-gs__snow-wave" aria-hidden="true">
            <path d="M0,38 C240,76 480,4 720,42 C960,78 1200,12 1440,36 L1440,72 L0,72 Z" fill="#fff8ec"/>
            <path d="M0,52 C320,16 640,72 980,36 C1180,14 1340,56 1440,46 L1440,72 L0,72 Z" fill="#ffffff" opacity="0.65"/>
        </svg>
    </section>

    <!-- Bento 3 cột / 5 thẻ nổi bật (100% sản phẩm & trang thật) -->
    <section class="sh-gs__bento" aria-label="Điểm nhấn Giáng Sinh Phúc Thịnh" data-gs-reveal>
        <!-- Cột trái: Spotlight sản phẩm Noel thật -->
        <?php if (!empty($bentoPrimary)):
            $bpDet = Catalog::details($bentoPrimary);
            $bpOrig = (int) ($bpDet['originalPrice'] ?? 0);
            $bpDisc = $bpOrig > $bentoPrimary['price'] ? (int) round(100 * (1 - $bentoPrimary['price'] / $bpOrig)) : 0;
            ?>
            <a href="/books/<?= $e($bentoPrimary['id']) ?>" class="sh-gs__bento-hero">
                <div class="sh-gs__bento-hero-bg">
                    <picture>
                        <source type="image/webp" srcset="/christmas/noel-banner.webp">
                        <img src="/christmas/noel-banner.jpg" alt="" width="1280" height="800" loading="lazy" decoding="async">
                    </picture>
                </div>
                <div class="sh-gs__bento-hero-content">
                    <span class="sh-gs__bento-kicker">🎁 BEST-DEAL CHỦ ĐỀ NOEL</span>
                    <h2><?= $e($bentoPrimary['title']) ?></h2>
                    <p>Mô hình lắp ráp đồng hồ chủ đề Giáng Sinh cực xinh để decor bàn làm việc &amp; kệ sách Phúc Thịnh.</p>
                    <div class="sh-gs__bento-price-row">
                        <span class="sh-gs__bento-price"><?= $money($bentoPrimary['price']) ?></span>
                        <?php if ($bpDisc > 0): ?><span class="sh-gs__bento-tag">-<?= $bpDisc ?>%</span><?php endif; ?>
                    </div>
                </div>
                <div class="sh-gs__bento-thumb">
                    <img src="<?= $e($bentoPrimary['cover_path']) ?>" alt="<?= $e($bentoPrimary['title']) ?>" width="220" height="220" loading="lazy" decoding="async">
                </div>
            </a>
        <?php endif; ?>

        <!-- Cột giữa: 2 thẻ định hướng trải nghiệm -->
        <div class="sh-gs__bento-stack">
            <a href="#sh-gs-inspiration" class="sh-gs__bento-tile sh-gs__bento-tile--green">
                <span class="sh-gs__tile-tag">✨ BEFORE &amp; AFTER</span>
                <h3>Gợi Ý Góc Nhà Đón Noel</h3>
                <p>Trượt so sánh trực tiếp góc phòng trước và sau khi trang trí tại Phúc Thịnh.</p>
                <span class="sh-gs__tile-arrow">Trải nghiệm ngay →</span>
            </a>

            <a href="#sh-gs-sale" class="sh-gs__bento-tile sh-gs__bento-tile--red">
                <span class="sh-gs__tile-tag">⚡ FLASH SALE HÔM NAY</span>
                <h3>Săn Sách Giảm Tới <?= (int) $maxDiscount ?>%</h3>
                <p>Kèm mã FREESHIP &amp; voucher thật từ kho Phúc Thịnh áp dụng ngay khi thanh toán.</p>
                <span class="sh-gs__tile-arrow">Lấy mã ưu đãi →</span>
            </a>
        </div>

        <!-- Cột phải: 2 thẻ danh mục thật -->
        <div class="sh-gs__bento-stack">
            <a href="/danh-muc/sach-thieu-nhi" class="sh-gs__bento-tile sh-gs__bento-tile--cream">
                <span class="sh-gs__tile-tag is-dark">📚 QUÀ TẶNG TRI THỨC</span>
                <h3>Sách Thiếu Nhi &amp; Truyện Cổ</h3>
                <p>Tuyển chọn đầu sách thiếu nhi bán chạy để gói quà đêm Giáng Sinh cho bé.</p>
                <span class="sh-gs__tile-arrow">Xem kệ sách bé →</span>
            </a>

            <a href="/danh-muc/van-phong-pham" class="sh-gs__bento-tile sh-gs__bento-tile--gold">
                <span class="sh-gs__tile-tag is-dark">🎀 GÓI QUÀ CHỈN CHU</span>
                <h3>Văn Phòng Phẩm &amp; Bút Sổ</h3>
                <p>Sổ vẽ màu nước, bút gel cao cấp, kéo &amp; băng keo đa năng cho hộp quà tự tay gói.</p>
                <span class="sh-gs__tile-arrow">Khám phá ngay →</span>
            </a>
        </div>
    </section>

    <!-- ================================================================
         2. KHU VỰC 1: CHRISTMAS HOME INSPIRATION (THANH TRƯỢT BEFORE / AFTER)
         ================================================================ -->
    <section id="sh-gs-inspiration" class="sh-gs__inspire" aria-labelledby="sh-gs-inspire-heading" data-gs-reveal>
        <div class="sh-gs__section-title">
            <span class="sh-gs__eyebrow">CHRISTMAS HOME INSPIRATION</span>
            <h2 id="sh-gs-inspire-heading">Gợi ý góc nhà xinh – Lung linh mùa Giáng Sinh</h2>
            <p>Kéo thanh trượt sang trái hoặc phải để ngắm trọn khoảnh khắc biến hóa từ góc phòng ngày thường thành không gian Giáng Sinh ấm cúng mang dấu ấn Nhà sách Phúc Thịnh.</p>
        </div>

        <div class="sh-gs__ba-shell">
            <div class="sh-gs__ba-stage" id="shGsBaStage" style="--pos: 50%;">
                <!-- Lớp sau: Góc nhà sau trang trí Noel -->
                <picture class="sh-gs__ba-pic sh-gs__ba-pic--after">
                    <source type="image/webp" srcset="/christmas/room-after.webp">
                    <img src="/christmas/room-after.jpg" alt="Góc phòng đọc sách sau khi trang trí Giáng Sinh cùng Nhà sách Phúc Thịnh" width="1200" height="750" decoding="async" draggable="false">
                </picture>
                <span class="sh-gs__ba-label sh-gs__ba-label--after">🎄 GÓC NHÀ ĐÓN NOEL · PHÚC THỊNH</span>

                <!-- Lớp trước: Góc nhà ngày thường (cùng góc máy, bị cắt theo thanh kéo) -->
                <div class="sh-gs__ba-before-wrap" aria-hidden="true">
                    <picture class="sh-gs__ba-pic">
                        <source type="image/webp" srcset="/christmas/room-before.webp">
                        <img src="/christmas/room-before.jpg" alt="" width="1200" height="750" decoding="async" draggable="false">
                    </picture>
                    <span class="sh-gs__ba-label sh-gs__ba-label--before">GÓC NHÀ NGÀY THƯỜNG</span>
                </div>

                <!-- Đường chia & nút kéo -->
                <div class="sh-gs__ba-divider" aria-hidden="true">
                    <span class="sh-gs__ba-knob">◄ ►</span>
                </div>

                <label class="sr-only" for="shGsBaRange">Thanh trượt so sánh góc nhà trước và sau khi trang trí Giáng Sinh</label>
                <input
                    id="shGsBaRange"
                    type="range"
                    min="4"
                    max="96"
                    value="50"
                    class="sh-gs__ba-range"
                    aria-label="Tỷ lệ hiển thị góc nhà trước và sau trang trí Noel"
                >
            </div>

            <div class="sh-gs__ba-controls">
                <button type="button" class="sh-gs__ba-preset" data-ba-set="88">Xem góc ngày thường</button>
                <button type="button" class="sh-gs__ba-preset is-active" data-ba-set="50">So sánh 50 / 50</button>
                <button type="button" class="sh-gs__ba-preset" data-ba-set="12">Xem trọn không gian Noel ✨</button>
            </div>
        </div>
    </section>

    <!-- ================================================================
         3. KHU VỰC 5: BANNER KHUYẾN MÃI ĐỎ + VOUCHER THẬT + FLASH SALE CAROUSEL
         ================================================================ -->
    <section id="sh-gs-sale" class="sh-gs__sale-stage" aria-labelledby="sh-gs-sale-heading" data-gs-reveal>
        <div class="sh-gs__sale-header">
            <div class="sh-gs__sale-title">
                <span class="sh-gs__sale-pill">❄️ KHUYẾN MÃI GIÁNG SINH PHÚC THỊNH</span>
                <h2 id="sh-gs-sale-heading">Sale Tưng Bừng Mùa Lễ Hội — Giảm Tới <?= (int) $maxDiscount ?>%</h2>
                <p>Toàn bộ giá giảm &amp; mã ưu đãi được đồng bộ trực tiếp từ hệ thống Nhà sách Phúc Thịnh.</p>
            </div>

            <div class="sh-gs__sale-right">
                <div class="sh-gs__flash-box">
                    <small>⏰ Flash Sale Giờ Vàng kết thúc sau</small>
                    <div class="sh-gs__flash-clock" data-gs-flash="<?= (int) $saleWindowTs ?>">
                        <b data-fc-h><?= str_pad((string) $fH, 2, '0', STR_PAD_LEFT) ?></b>:
                        <b data-fc-m><?= str_pad((string) $fM, 2, '0', STR_PAD_LEFT) ?></b>:
                        <b data-fc-s><?= str_pad((string) $fS, 2, '0', STR_PAD_LEFT) ?></b>
                    </div>
                </div>
                <a href="/books?sort=sale" class="sh-gs__btn sh-gs__btn--cream">Xem tất cả ưu đãi →</a>
            </div>
        </div>

        <!-- Dải Voucher thật từ bảng vouchers trong SQLite -->
        <?php if (!empty($vouchers)): ?>
            <div class="sh-gs__voucher-grid" aria-label="Mã giảm giá thật đang hoạt động">
                <?php foreach ($vouchers as $v):
                    $code = (string) $v['code'];
                    $kind = (string) $v['kind'];
                    $val = (int) $v['value'];
                    $min = (int) $v['minimum'];
                    $cap = $v['cap'] !== null ? (int) $v['cap'] : null;
                    if ($kind === 'percentage') {
                        $headline = 'Giảm ' . $val . '%' . ($cap ? ' tối đa ' . number_format($cap, 0, ',', '.') . 'đ' : '');
                    } elseif ($kind === 'shipping') {
                        $headline = 'Freeship đến ' . number_format($val, 0, ',', '.') . 'đ';
                    } else {
                        $headline = 'Giảm thẳng ' . number_format($val, 0, ',', '.') . 'đ';
                    }
                    $minTxt = $min > 0 ? 'Đơn từ ' . number_format($min, 0, ',', '.') . 'đ' : 'Mọi đơn hàng';
                    $hsd = date('d/m/Y', (int) $v['valid_until']);
                    ?>
                    <div class="sh-gs__voucher">
                        <div class="sh-gs__voucher-tag"><?= $kind === 'shipping' ? 'SHIP' : 'SALE' ?></div>
                        <div class="sh-gs__voucher-body">
                            <strong><?= $e($headline) ?></strong>
                            <span><?= $e($minTxt) ?> · HSD <?= $e($hsd) ?></span>
                            <div class="sh-gs__voucher-foot">
                                <code><?= $e($code) ?></code>
                                <button type="button" class="sh-gs__copy-btn" data-copy-code="<?= $e($code) ?>">Sao chép</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Carousel sản phẩm Flash Sale & Bán chạy Noel -->
        <div class="sh-gs__shelf-panel" data-gs-shelf>
            <div class="sh-gs__shelf-toolbar">
                <div class="sh-gs__tabs" role="tablist" aria-label="Sản phẩm khuyến mãi Giáng Sinh">
                    <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="sale-hot" data-gs-more-url="/books?sort=sale" aria-selected="true">Giảm Tới <?= (int) $maxDiscount ?>%</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="sale-best" data-gs-more-url="/books?sort=popular" aria-selected="false">Sách Bán Chạy Mùa Noel</button>
                </div>
                <div class="sh-gs__nav-controls">
                    <button type="button" class="sh-gs__scroll-btn" data-gs-prev aria-label="Xem trước">‹</button>
                    <button type="button" class="sh-gs__scroll-btn" data-gs-next aria-label="Xem tiếp">›</button>
                    <a href="/books?sort=sale" class="sh-gs__panel-more" data-gs-more-link>Xem thêm →</a>
                </div>
            </div>

            <div class="sh-gs__track" data-gs-panel="sale-hot" data-gs-track>
                <?php foreach ($saleBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="sale-best" data-gs-track hidden>
                <?php foreach ($bestsellerBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         4. KHU VỰC 2: DANH MỤC GIÁNG SINH PHÚC THỊNH (DỮ LIỆU KHO THẬT)
         ================================================================ -->
    <div class="sh-gs__catalog-intro" data-gs-reveal>
        <span class="sh-gs__eyebrow">DANH MỤC GIÁNG SINH PHÚC THỊNH</span>
        <h2>Nhóm Quà Tặng, Mô Hình &amp; Sách Có Sẵn Tại Kho</h2>
        <p>Chỉ hiển thị các nhóm sản phẩm đang có sẵn thật trong hệ thống Nhà sách Phúc Thịnh — đặt là có hàng, giao nhanh đúng hẹn.</p>
    </div>

    <!-- NHÓM A: QUÀ TẶNG ĐỒ CHƠI & MÔ HÌNH TRANG TRÍ -->
    <section id="sh-gs-toys" class="sh-gs__cat-block" aria-labelledby="sh-gs-toys-h" data-gs-reveal>
        <header class="sh-gs__pine-header">
            <div class="sh-gs__pine-title">
                <span class="sh-gs__pine-icon" aria-hidden="true">🧸</span>
                <div>
                    <h3 id="sh-gs-toys-h">ĐỒ CHƠI LẮP RÁP NOEL &amp; MÔ HÌNH TRANG TRÍ</h3>
                    <p>Nổi bật Đồng hồ Giáng sinh JAKI-LK005 cùng Keeppley, Gundam &amp; mô hình sưu tầm chính hãng.</p>
                </div>
            </div>
            <a href="/mo-hinh" class="sh-gs__pine-cta">Vào khu Mô Hình →</a>
        </header>
        <div class="sh-gs__candy-stripe" aria-hidden="true"></div>

        <div class="sh-gs__shelf-panel" data-gs-shelf>
            <div class="sh-gs__shelf-toolbar">
                <div class="sh-gs__tabs" role="tablist" aria-label="Nhóm mô hình đồ chơi">
                    <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="toy-build" data-gs-more-url="/mo-hinh" aria-selected="true">Đồ Chơi Giáng Sinh &amp; Lắp Ráp</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="toy-decor" data-gs-more-url="/mo-hinh" aria-selected="false">Mô Hình Nhân Vật &amp; Decor</button>
                </div>
                <div class="sh-gs__nav-controls">
                    <button type="button" class="sh-gs__scroll-btn" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__scroll-btn" data-gs-next aria-label="Cuộn phải">›</button>
                    <a href="/mo-hinh" class="sh-gs__panel-more" data-gs-more-link>Xem tất cả (50) →</a>
                </div>
            </div>

            <div class="sh-gs__track" data-gs-panel="toy-build" data-gs-track>
                <?php foreach ($toyBuild as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="toy-decor" data-gs-track hidden>
                <?php foreach ($toyDecor as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
        </div>
    </section>

    <!-- NHÓM B: VĂN PHÒNG PHẨM & DỤNG CỤ GÓI QUÀ -->
    <section id="sh-gs-stationery" class="sh-gs__cat-block" aria-labelledby="sh-gs-stn-h" data-gs-reveal>
        <header class="sh-gs__pine-header">
            <div class="sh-gs__pine-title">
                <span class="sh-gs__pine-icon" aria-hidden="true">🎁</span>
                <div>
                    <h3 id="sh-gs-stn-h">VĂN PHÒNG PHẨM &amp; DỤNG CỤ GÓI QUÀ</h3>
                    <p>Sổ vẽ, bút gel, màu pastel làm quà tặng kèm kéo, băng keo hai mặt tiện tự gói quà Noel.</p>
                </div>
            </div>
            <a href="/danh-muc/van-phong-pham" class="sh-gs__pine-cta">Xem tất cả VPP →</a>
        </header>
        <div class="sh-gs__candy-stripe" aria-hidden="true"></div>

        <div class="sh-gs__shelf-panel" data-gs-shelf>
            <div class="sh-gs__shelf-toolbar">
                <div class="sh-gs__tabs" role="tablist" aria-label="Nhóm văn phòng phẩm">
                    <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="stn-notes" data-gs-more-url="/danh-muc/van-phong-pham" aria-selected="true">Sổ Tay &amp; Bút Viết Quà Tặng</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="stn-tools" data-gs-more-url="/danh-muc/van-phong-pham" aria-selected="false">Dụng Cụ Gói Quà &amp; Học Tập</button>
                </div>
                <div class="sh-gs__nav-controls">
                    <button type="button" class="sh-gs__scroll-btn" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__scroll-btn" data-gs-next aria-label="Cuộn phải">›</button>
                    <a href="/danh-muc/van-phong-pham" class="sh-gs__panel-more" data-gs-more-link>Xem tất cả (51) →</a>
                </div>
            </div>

            <div class="sh-gs__track" data-gs-panel="stn-notes" data-gs-track>
                <?php foreach ($stnNotes as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="stn-tools" data-gs-track hidden>
                <?php foreach ($stnTools as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
        </div>
    </section>

    <!-- NHÓM C: LƯỚI 2 HÀNG SÁCH THIẾU NHI MÙA GIÁNG SINH -->
    <section id="sh-gs-children" class="sh-gs__cat-block" aria-labelledby="sh-gs-child-h" data-gs-reveal>
        <header class="sh-gs__pine-header sh-gs__pine-header--crimson">
            <div class="sh-gs__pine-title">
                <span class="sh-gs__pine-icon" aria-hidden="true">🛷</span>
                <div>
                    <h3 id="sh-gs-child-h">KỆ SÁCH THIẾU NHI MÙA GIÁNG SINH</h3>
                    <p>Quà tặng nuôi dưỡng trí tưởng tượng cho các bạn nhỏ dịp lễ cuối năm.</p>
                </div>
            </div>
            <a href="/danh-muc/sach-thieu-nhi" class="sh-gs__pine-cta">Xem cả 46 tựa sách →</a>
        </header>
        <div class="sh-gs__candy-stripe" aria-hidden="true"></div>

        <div class="sh-gs__grid-panel">
            <div class="sh-gs__grid-10">
                <?php foreach ($childBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__grid-footer">
                <a href="/danh-muc/sach-thieu-nhi" class="sh-gs__btn sh-gs__btn--red">Xem Thêm Sách Thiếu Nhi →</a>
            </div>
        </div>
    </section>

    <!-- NHÓM D: TRI THỨC & ĐỌC SÁCH ĐÊM ĐÔNG (4 TABS THỂ LOẠI THẬT) -->
    <section id="sh-gs-books" class="sh-gs__cat-block" aria-labelledby="sh-gs-books-h" data-gs-reveal>
        <header class="sh-gs__pine-header">
            <div class="sh-gs__pine-title">
                <span class="sh-gs__pine-icon" aria-hidden="true">📖</span>
                <div>
                    <h3 id="sh-gs-books-h">SÁCH TRI THỨC, VĂN HỌC &amp; NGOẠI VĂN</h3>
                    <p>Chuyển nhanh giữa Sách Ngoại Văn, Văn Học, Tâm Lý - Kỹ Năng và Manga - Comic.</p>
                </div>
            </div>
            <a href="/books" class="sh-gs__pine-cta">Toàn bộ thư viện sách →</a>
        </header>
        <div class="sh-gs__candy-stripe" aria-hidden="true"></div>

        <div class="sh-gs__shelf-panel" data-gs-shelf>
            <div class="sh-gs__shelf-toolbar">
                <div class="sh-gs__tabs" role="tablist" aria-label="Danh mục sách đọc mùa đông">
                    <button type="button" role="tab" class="sh-gs__tab is-active" data-gs-tab="cat-foreign" data-gs-more-url="/danh-muc/sach-ngoai-van" aria-selected="true">Sách Ngoại Văn</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-lit" data-gs-more-url="/danh-muc/van-hoc" aria-selected="false">Văn Học</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-skill" data-gs-more-url="/danh-muc/tam-ly-ky-nang" aria-selected="false">Tâm Lý - Kỹ Năng</button>
                    <button type="button" role="tab" class="sh-gs__tab" data-gs-tab="cat-manga" data-gs-more-url="/danh-muc/manga-comic" aria-selected="false">Manga - Comic</button>
                </div>
                <div class="sh-gs__nav-controls">
                    <button type="button" class="sh-gs__scroll-btn" data-gs-prev aria-label="Cuộn trái">‹</button>
                    <button type="button" class="sh-gs__scroll-btn" data-gs-next aria-label="Cuộn phải">›</button>
                    <a href="/danh-muc/sach-ngoai-van" class="sh-gs__panel-more" data-gs-more-link>Xem thêm →</a>
                </div>
            </div>

            <div class="sh-gs__track" data-gs-panel="cat-foreign" data-gs-track>
                <?php foreach ($foreignBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="cat-lit" data-gs-track hidden>
                <?php foreach ($litBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="cat-skill" data-gs-track hidden>
                <?php foreach ($skillBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
            <div class="sh-gs__track" data-gs-panel="cat-manga" data-gs-track hidden>
                <?php foreach ($mangaBooks as $item): $renderGsCard($item, $ratingMap, $csrfVal); endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         5. KHU VỰC 4: VIDEO GIÁNG SINH CÙNG PHÚC THỊNH (SELF-HOSTED MP4)
         ================================================================ -->
    <section id="sh-gs-videos" class="sh-gs__videos" aria-labelledby="sh-gs-vid-h" data-gs-reveal>
        <div class="sh-gs__section-title">
            <span class="sh-gs__eyebrow">VIDEO GIÁNG SINH</span>
            <h2 id="sh-gs-vid-h">Cảm Nhận Không Khí Noel Tại Phúc Thịnh</h2>
            <p>Xem nhanh không gian trang trí, 3 bước dựng góc cây thông đọc sách và gợi ý quà tặng thật tại hệ thống.</p>
        </div>

        <div class="sh-gs__video-grid">
            <?php
            $gsVideos = [
                [
                    'src' => '/christmas/videos/noel-space.mp4',
                    'poster' => '/christmas/videos/poster-space.webp',
                    'tag' => 'KHÔNG GIAN',
                    'title' => 'Không Gian Trang Trí Noel Phúc Thịnh',
                    'desc' => 'Toàn cảnh kệ sách lung linh ánh đèn vàng cùng góc phòng đọc ấm áp mùa lễ hội.',
                ],
                [
                    'src' => '/christmas/videos/noel-tree-guide.mp4',
                    'poster' => '/christmas/videos/poster-tree.webp',
                    'tag' => 'HƯỚNG DẪN',
                    'title' => '3 Bước Trang Trí Cây Thông & Góc Đọc',
                    'desc' => 'Dựng tán thông, quấn dây đèn châu vàng và sắp đặt tuần lộc – người tuyết thật gọn đẹp.',
                ],
                [
                    'src' => '/christmas/videos/noel-gift-guide.mp4',
                    'poster' => '/christmas/videos/poster-gift.webp',
                    'tag' => 'GỢI Ý QUÀ',
                    'title' => 'Chọn Quà Sách & Mô Hình Ý Nghĩa',
                    'desc' => 'Điểm danh Đắc Nhân Tâm, Hoàng Tử Bé & Đồng Hồ Giáng Sinh JAKI-LK005 sẵn kho.',
                ],
            ];
            foreach ($gsVideos as $vIdx => $vid): ?>
                <article class="sh-gs__video-card" data-gs-video-card>
                    <div class="sh-gs__video-frame">
                        <video
                            class="sh-gs__video-el"
                            src="<?= $e($vid['src']) ?>"
                            poster="<?= $e($vid['poster']) ?>"
                            preload="metadata"
                            playsinline
                            muted
                            loop
                            width="720"
                            height="460"
                        ></video>
                        <button type="button" class="sh-gs__play-btn" data-gs-play aria-label="Phát hoặc tạm dừng video: <?= $e($vid['title']) ?>">
                            <span class="sh-gs__play-icon">▶</span>
                        </button>
                        <div class="sh-gs__video-bar">
                            <span class="sh-gs__video-time" data-gs-vtime>0:00 / 0:05</span>
                            <div class="sh-gs__video-progress"><span data-gs-vprog></span></div>
                        </div>
                    </div>
                    <div class="sh-gs__video-info">
                        <span class="sh-gs__video-tag"><?= $e($vid['tag']) ?></span>
                        <h3><?= $e($vid['title']) ?></h3>
                        <p><?= $e($vid['desc']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Dải kết & CTA cuối trang -->
    <section class="sh-gs__outro" data-gs-reveal>
        <div class="sh-gs__outro-text">
            <span>🎄 NHÀ SÁCH PHÚC THỊNH · BIÊN HÒA, ĐỒNG NAI</span>
            <h2>Sẵn Sàng Cho Đêm Giáng Sinh Ấm Áp Bên Trang Sách Hay?</h2>
            <p>Đặt hàng ngay hôm nay để nhận trọn ưu đãi giảm giá tới <?= (int) $maxDiscount ?>%, miễn phí vận chuyển từ mã thật tại giỏ hàng và hỗ trợ đổi trả trong 7 ngày.</p>
        </div>
        <div class="sh-gs__outro-actions">
            <a href="/books" class="sh-gs__btn sh-gs__btn--gold">Vào Kho Sách Chính →</a>
            <a href="/cart" class="sh-gs__btn sh-gs__btn--ghost">Kiểm Tra Giỏ Hàng</a>
        </div>
    </section>

    <!-- Nút lên đầu trang bên trái (tách biệt hoàn toàn với hộp chat ở góc phải dưới) -->
    <button type="button" class="sh-gs__backtop" id="shGsBackTop" aria-label="Quay lên đầu trang Giáng Sinh" hidden>
        <span aria-hidden="true">🎅</span>
        <span>Lên đầu</span>
    </button>
</div>

<script src="/giang-sinh.js?v=1" defer></script>
