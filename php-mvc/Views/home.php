<?php
$slides = [
    ['img-business-3.webp', 'Hội Sách Khuyến Mãi 2026', 'Khám phá các đầu sách văn học và sách kỹ năng tuyển chọn.', ['sort' => 'sale']],
    ['hero-manga.jpg', 'Tuần Lễ Manga & Light Novel Nhật Bản', 'Tìm những bộ truyện tranh đang có tại Sách Hay.', ['category' => 'Manga - Comic']],
    ['hero-stationery.jpg', 'Góc Học Tập & Văn Phòng Phẩm', 'Bút viết, sổ tay, dụng cụ học tập và quà tặng tinh tế.', ['category' => 'Văn Phòng Phẩm']],
    ['flash-sale.jpg', 'Flash Sale Sách Hay — Giảm Đến 50%', 'Săn deal sách bán chạy mỗi ngày với số lượng có hạn.', ['sort' => 'sale']],
    ['about-hero-bg.jpg', 'Không Gian Đọc Sách Sách Hay', 'Khám phá hàng ngàn tựa sách hay và đặt giao nhanh toàn quốc.', ['category' => 'Văn Học']],
];

$campaignQuickIcons = [
    ['/hoi-sach-online?fhs_campaign=homepageicon', '🎪', 'Hội Sách Online', 'HOT', 'red'],
    ['/giang-sinh', '🎄', 'Trang Trí Noel', '-20%', 'green'],
    ['#vong-quay-may-man', '🎡', 'Vòng Quay 100K', 'FREE', 'gold'],
    ['/books?sort=sale', '⚡', 'Flash Sale', 'LIVE', 'orange'],
    ['/hoi-sach-online#buffet-coupon', '🎟️', 'Buffet Coupon', '43 MÃ', 'rose'],
    ['/manga', '🎌', 'Vũ Trụ Manga', '9 THẾ GIỚI', 'crimson'],
    ['/danh-muc/van-hoc', '📖', 'Văn Học Hay', '', 'amber'],
    ['/danh-muc/sach-kinh-te', '💼', 'Kinh Tế Đầu Tư', '', 'teal'],
    ['/danh-muc/sach-thieu-nhi', '🧸', 'Thiếu Nhi', '', 'purple'],
    ['/danh-muc/van-phong-pham', '✏️', 'Dụng Cụ Học Tập', 'SALE', 'emerald'],
];

$shortcuts = [
    ['van-hoc', 'Văn Học', ['category' => 'Văn Học'], '📚'],
    ['kinh-te', 'Kinh Tế', ['category' => 'Sách Kinh Tế'], '💼'],
    ['ky-nang-song', 'Kỹ Năng Sống', ['category' => 'Tâm Lý - Kỹ Năng'], '🧠'],
    ['truyen-tranh', 'Truyện Tranh', ['category' => 'Manga - Comic'], '🎌'],
    ['thieu-nhi', 'Thiếu Nhi', ['category' => 'Sách Thiếu Nhi'], '🧸'],
    ['giao-khoa', 'Giáo Khoa', ['category' => 'Sách Giáo Khoa'], '🏫'],
    ['ngoai-van', 'Ngoại Văn', ['category' => 'Sách Ngoại Văn'], '🌍'],
    ['van-phong-pham', 'Văn Phòng Phẩm', ['category' => 'Văn Phòng Phẩm'], '✏️'],
];

$trustItems = [
    ['truck', '🚚 Freeship từ 250.000 ₫', 'Giao nhanh toàn quốc 1–3 ngày'],
    ['shield', '✨ 100% Sách thật NXB', 'Bảo hành chất lượng in ấn'],
    ['return', '🎁 Đổi trả miễn phí 7 ngày', 'Đóng gói chống sốc 3 lớp'],
    ['card', '💳 Thanh toán linh hoạt', 'Hỗ trợ COD & quét mã VietQR'],
];

$catBentoCountMap = is_array($catCountMap ?? null) ? $catCountMap : [];
$catBentoTopIds = is_array($catTopIds ?? null) ? $catTopIds : [];
$catBentoMeta = [
    'van-hoc' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Tiểu thuyết & tác phẩm kinh điển'],
    'kinh-te' => ['featured' => true, 'badge' => '🔥 Nổi bật', 'unit' => 'đầu sách', 'desc' => 'Quản trị, tài chính & đầu tư giá trị'],
    'ky-nang-song' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Tâm lý & phát triển bản thân'],
    'truyen-tranh' => ['featured' => true, 'badge' => '🎌 Xu hướng', 'unit' => 'đầu sách', 'desc' => 'Manga Nhật Bản & Light Novel bản quyền'],
    'thieu-nhi' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Cổ tích & tri thức trực quan'],
    'giao-khoa' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Bộ sách chuẩn chương trình mới'],
    'ngoai-van' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Ấn bản tiếng Anh nguyên gốc'],
    'van-phong-pham' => ['featured' => false, 'unit' => 'sản phẩm', 'desc' => 'Bút viết, sổ tay & đồ trang trí Noel'],
];
$catBentoPublicDir = __DIR__ . '/../../server/public';
?>

<!-- 1. HERO SHOWCASE GỐC -->
<section class="storefront-banners" aria-label="Khuyến mãi nổi bật">
    <div class="storefront-slider" data-hero-slider>
        <?php foreach ($slides as $index => [$image, $heading, $caption, $params]):
            $webpImage = preg_replace('/\.jpg$/', '.webp', $image);
            [$slideW, $slideH] = Catalog::imageDimensions('/media/' . $image);
            $headingTag = $index === 0 ? 'h1' : 'h2';
        ?>
            <article class="storefront-slide" data-hero-slide<?= $index ? ' hidden' : '' ?>>
                <picture>
                    <?php if ($webpImage !== $image): ?>
                        <source type="image/webp" srcset="/media/<?= $e($webpImage) ?>">
                    <?php endif; ?>
                    <img src="/media/<?= $e($image) ?>" alt="<?= $e($heading) ?>" width="<?= $slideW ?>" height="<?= $slideH ?>" decoding="async"<?= $index ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
                </picture>
                <div class="banner-copy">
                    <p class="eyebrow">ĐẶC QUYỀN SÁCH HAY</p>
                    <<?= $headingTag ?>><?= $e($heading) ?></<?= $headingTag ?>>
                    <p><?= $e($caption) ?></p>
                    <a class="button" href="<?= $e($browseUrl($params)) ?>">Mua ngay</a>
                </div>
            </article>
        <?php endforeach; ?>
        <button type="button" class="slide-arrow previous" data-hero-step="-1" aria-label="Ảnh trước"><?php $icon = 'left'; require __DIR__ . '/store-icon.php'; ?></button>
        <button type="button" class="slide-arrow next" data-hero-step="1" aria-label="Ảnh sau"><?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></button>
        <div class="slide-dots"><?php foreach ($slides as $index => $_): ?>
            <button type="button" data-hero-dot="<?= $index ?>" aria-label="Ảnh <?= $index + 1 ?>" aria-pressed="<?= $index ? 'false' : 'true' ?>"></button>
        <?php endforeach; ?></div>
    </div>
    <div class="side-banners">
        <a href="<?= $e(Catalog::categoryUrl('Manga - Comic')) ?>"><picture><source type="image/webp" srcset="/media/hero-manga.webp"><img src="/media/hero-manga.jpg" alt="Manga & Comic" width="1200" height="896" decoding="async"></picture><span><small>Xu hướng trẻ</small>Manga &amp; Comic</span></a>
        <a href="<?= $e(Catalog::categoryUrl('Văn Phòng Phẩm')) ?>"><picture><source type="image/webp" srcset="/media/hero-stationery.webp"><img src="/media/hero-stationery.jpg" alt="Văn phòng phẩm" width="1200" height="896" decoding="async"></picture><span><small>Góc học tập</small>Văn phòng phẩm</span></a>
    </div>
</section>

<!-- 2. DẢI 10 ICON CHIẾN DỊCH NỔI BẬT CHUẨN FAHASA -->
<nav class="fhs-quick-icons" aria-label="Tiện ích &amp; Chiến dịch nổi bật">
    <?php foreach ($campaignQuickIcons as [$qHref, $qEmo, $qLabel, $qBadge, $qTone]): ?>
        <a href="<?= $e($qHref) ?>" class="fhs-qicon fhs-qicon--<?= $e($qTone) ?>">
            <span class="fhs-qicon__orb">
                <?php if ($qBadge !== ''): ?>
                    <em class="fhs-qicon__tag"><?= $e($qBadge) ?></em>
                <?php endif; ?>
                <i aria-hidden="true"><?= $qEmo ?></i>
            </span>
            <span class="fhs-qicon__txt"><?= $e($qLabel) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<!-- 3. CAM KẾT DỊCH VỤ -->
<section class="home-trust-strip" aria-label="Cam kết dịch vụ">
    <?php foreach ($trustItems as [$icon, $tHead, $tSub]): ?>
        <div class="home-trust-item">
            <span class="home-trust-icon"><?php require __DIR__ . '/store-icon.php'; ?></span>
            <div>
                <strong><?= $e($tHead) ?></strong>
                <small><?= $e($tSub) ?></small>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<!-- 4. FLASH SALE GIỜ VÀNG -->
<?php
$primaryShelves = array_slice($homeShelves, 0, 2);
$secondaryShelves = array_slice($homeShelves, 2);
if (!empty($primaryShelves[0]) && $primaryShelves[0]['style'] === 'sale') {
    $shelf = $primaryShelves[0];
    require __DIR__ . '/flash-sale.php';
}
?>

<!-- 5. KHÔNG GIAN TRANG TRÍ GIÁNG SINH CHUẨN 100% FAHASA NGAY TRÊN TRANG CHỦ -->
<?php require __DIR__ . '/partials/fahasa-noel-space.php'; ?>

<!-- 6. SÁCH BÁN CHẠY NHẤT TUẦN -->
<?php if (!empty($primaryShelves[1])):
    $shelf = $primaryShelves[1];
?>
    <section class="panel shelf shelf-<?= $e($shelf['style']) ?>">
        <div class="section-head">
            <h2><?= $e($shelf['title']) ?></h2>
            <div style="display:flex;align-items:center;gap:.9rem">
                <?php if (($shelf['params']['category'] ?? '') === 'Manga - Comic'): ?>
                    <a class="with-icon" href="/manga#grand%20line">🏴‍☠️ Đọc Truyện Manga</a>
                <?php endif; ?>
                <a class="with-icon" href="<?= $e($browseUrl($shelf['params'])) ?>">Xem tất cả <?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></a>
            </div>
        </div>
        <div class="book-grid"><?php foreach ($shelf['books'] as $book) require __DIR__ . '/book-card.php'; ?></div>
    </section>
<?php endif; ?>

<!-- 6B. VŨ TRỤ TRUYỆN TRANH TƯƠNG TÁC (CONAN · DORAEMON · 7 VIÊN NGỌC RỒNG · ONE PIECE · NARUTO · TITAN) -->
<?php
$homeInteractiveWorlds = [
    ['/manga/conan', '🔍 PHÁ ÁN PHÒNG KÍN', 'Thám Tử Lừng Danh Conan', 'Soi vật chứng lật tẩy hung thủ & vận hành 5 bảo bối Agasa', '/anime-lab/classics/conan-hero.webp'],
    ['/manga/doraemon', '🔔 TÚI THẦN KỲ 4 CHIỀU', 'Doraemon & Cánh Cửa Thần Kỳ', 'Mở cửa 3D du hành 5 miền đất & rút bảo bối Thế Kỷ 22', '/anime-lab/classics/doraemon-hero.webp'],
    ['/manga/dragon-ball', '🐉 RADAR NGỌC RỒNG', '7 Viên Ngọc Rồng Shenron', 'Dò đủ 7 viên ngọc triệu hồi Rồng Thần ước voucher Freeship', '/anime-lab/classics/dragonball-hero.svg'],
    ['/manga/one-piece#grand%20line', '🏴‍☠️ ĐẠI HẢI TRÌNH', 'One Piece Grand Line', 'Chuyển cảnh video theo con trỏ, nhạc nền & đọc thử Chương 1', '/onepiece/img/about.webp'],
    ['/manga/naruto', '🍥 TIÊN NHÂN THUẬT', 'Naruto Shippuden', 'Tia chớp thời gian thực xé mở 3 tầng biến hình Chakra', '/anime-lab/naruto/2.webp'],
    ['/manga/shingeki', '⚔️ TRINH SÁT ĐOÀN', 'Đại Chiến Titan · Shingeki', '10 phân cảnh sử thi, hồ sơ 13 chiến binh & bản vẽ ODM Gear', '/anime-lab/shingeki/images/scenes/rumbling.webp'],
];
?>
<section class="fhs-manga-worlds" aria-labelledby="home-manga-worlds-title">
    <div class="fhs-manga-worlds__head">
        <div>
            <span class="fhs-manga-worlds__kicker">🎌 TRẢI NGHIỆM ĐỘC QUYỀN PHÚC THỊNH · 9 THẾ GIỚI SỐNG</span>
            <h2 id="home-manga-worlds-title">Vũ Trụ Truyện Tranh Tương Tác — Chơi Thử &amp; Khám Phá Ngay</h2>
        </div>
        <a href="/manga" class="fhs-manga-worlds__all">Vào đủ 9 thế giới Anime Lab →</a>
    </div>
    <div class="fhs-manga-worlds__grid">
        <?php foreach ($homeInteractiveWorlds as [$wHref, $wTag, $wTitle, $wDesc, $wImg]): ?>
            <a href="<?= $e($wHref) ?>" class="fhs-mworld-card">
                <div class="fhs-mworld-card__media">
                    <img src="<?= $e($wImg) ?>" alt="<?= $e($wTitle) ?>" width="480" height="300" loading="lazy" decoding="async">
                    <span class="fhs-mworld-card__tag"><?= $e($wTag) ?></span>
                </div>
                <div class="fhs-mworld-card__body">
                    <strong><?= $e($wTitle) ?></strong>
                    <p><?= $e($wDesc) ?></p>
                    <span class="fhs-mworld-card__cta">Khám phá ngay →</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- 7. VÒNG QUAY MAY MẮN MINIGAME SĂN VOUCHER 100K & FREESHIP 0Đ -->
<?php require __DIR__ . '/partials/lucky-wheel.php'; ?>

<!-- 8. KHÁM PHÁ THEO THỂ LOẠI BENTO (8 THỂ LOẠI SÁCH & HỌC CỤ CÂN ĐỐI) -->
<section class="cat-bento-section" aria-labelledby="cat-bento-heading" data-cat-bento>
    <div class="cat-bento-header">
        <div class="cat-bento-heading-group">
            <h2 id="cat-bento-heading" class="cat-bento-title">📚 Khám phá theo thể loại ✨</h2>
            <p class="cat-bento-subtitle">Tuyển chọn đầu sách bán chạy, góc học tập &amp; quà tặng mùa lễ hội</p>
        </div>
        <a href="/books" class="cat-bento-viewall">
            <span>Xem tất cả sách</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>
            </svg>
        </a>
    </div>

    <div class="cat-bento-grid">
        <?php foreach ($shortcuts as $catIdx => [$key, $label, $params, $catEmoji]):
            $catDbName = (string) ($params['category'] ?? '');
            $catCardUrl = $catDbName !== '' ? Catalog::categoryUrl($catDbName) : $browseUrl($params);
            $catMeta = $catBentoMeta[$key] ?? ['featured' => false, 'unit' => 'đầu sách', 'desc' => ''];
            $isFeatured = !empty($catMeta['featured']);
            $catCountVal = $catBentoCountMap[$catDbName] ?? 0;

            $localCovers = [];
            foreach (($catBentoTopIds[$catDbName] ?? []) as $popId) {
                $relCover = '/covers/categories/' . $popId . '.webp';
                if (is_file($catBentoPublicDir . $relCover)) {
                    $localCovers[] = $relCover;
                    if (count($localCovers) === 3) break;
                }
            }
            $coverCenter = $localCovers[0] ?? '';
            $coverLeft = $localCovers[1] ?? $coverCenter;
            $coverRight = $localCovers[2] ?? $coverCenter;
        ?>
            <a href="<?= $e($catCardUrl) ?>"
               class="cat-bento-card cat-bento-theme--<?= $e($key) ?> cat-bento-card--<?= $e($key) ?><?= $isFeatured ? ' cat-bento-card--featured' : '' ?>"
               style="--cat-idx: <?= (int) $catIdx ?>;">
                <span class="cat-bento-sheen" aria-hidden="true"></span>

                <span class="cat-bento-fan" aria-hidden="true">
                    <?php if ($coverLeft !== ''): ?>
                        <span class="cat-bento-book cat-bento-book--left">
                            <img src="<?= $e($coverLeft) ?>" alt="" width="120" height="168" loading="lazy" decoding="async">
                        </span>
                    <?php endif; ?>
                    <?php if ($coverRight !== ''): ?>
                        <span class="cat-bento-book cat-bento-book--right">
                            <img src="<?= $e($coverRight) ?>" alt="" width="120" height="168" loading="lazy" decoding="async">
                        </span>
                    <?php endif; ?>
                    <?php if ($coverCenter !== ''): ?>
                        <span class="cat-bento-book cat-bento-book--center">
                            <img src="<?= $e($coverCenter) ?>" alt="" width="120" height="168" loading="lazy" decoding="async">
                        </span>
                    <?php endif; ?>
                </span>

                <span class="cat-bento-body">
                    <span class="cat-bento-copy">
                        <?php if ($isFeatured && !empty($catMeta['badge'])): ?>
                            <span class="cat-bento-badge"><?= $e($catMeta['badge']) ?></span>
                        <?php endif; ?>
                        <span class="cat-bento-name"><?= $catEmoji ?> <?= $e($label) ?></span>
                        <?php if ($isFeatured && !empty($catMeta['desc'])): ?>
                            <span class="cat-bento-desc"><?= $e($catMeta['desc']) ?></span>
                        <?php endif; ?>
                        <span class="cat-bento-count"><?= number_format($catCountVal, 0, ',', '.') ?> <?= $e($catMeta['unit']) ?></span>
                    </span>

                    <span class="cat-bento-arrow" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>
                        </svg>
                    </span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- 9. CÁC KỆ SÁCH THEO CHUYÊN MỤC -->
<?php foreach ($secondaryShelves as $shelf): ?>
    <section class="panel shelf shelf-<?= $e($shelf['style']) ?>">
        <div class="section-head">
            <h2><?= $e($shelf['title']) ?></h2>
            <div style="display:flex;align-items:center;gap:.9rem">
                <?php if (($shelf['params']['category'] ?? '') === 'Manga - Comic'): ?>
                    <a class="with-icon" href="/manga#grand%20line">🏴‍☠️ Đọc Truyện Manga</a>
                <?php endif; ?>
                <a class="with-icon" href="<?= $e($browseUrl($shelf['params'])) ?>">Xem tất cả <?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></a>
            </div>
        </div>
        <?php if (!$shelf['books']): ?><p>Chưa có sách trong chương trình này.</p><?php endif; ?>
        <div class="book-grid"><?php foreach ($shelf['books'] as $book) require __DIR__ . '/book-card.php'; ?></div>
    </section>
<?php endforeach; ?>

<!-- 10. MINIGAME THỨ 2: LẬT SÁCH MỞ QUÀ -->
<div class="home-voucher-zone">
    <?php require __DIR__ . '/book-pairs.php'; ?>
</div>

<details class="store-media">
    <summary>🎬 Video không gian Nhà sách &amp; Góc đọc sách</summary>
    <video controls preload="none" playsinline src="/media/promo.mp4"></video>
</details>
