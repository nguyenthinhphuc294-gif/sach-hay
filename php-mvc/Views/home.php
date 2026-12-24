<?php
require __DIR__ . '/partials/welcome.php';
$slides = [
    ['img-business-3.webp', 'Hội Sách Khuyến Mãi 2026', 'Khám phá các đầu sách văn học và sách kỹ năng tuyển chọn.', ['sort' => 'sale']],
    ['hero-manga.jpg', 'Tuần Lễ Manga & Light Novel Nhật Bản', 'Tìm những bộ truyện tranh đang có tại Sách Hay.', ['category' => 'Manga - Comic']],
    ['hero-stationery.jpg', 'Góc Học Tập & Văn Phòng Phẩm', 'Bút viết, sổ tay, dụng cụ học tập và quà tặng tinh tế.', ['category' => 'Văn Phòng Phẩm']],
    ['flash-sale.jpg', 'Flash Sale Sách Hay — Giảm Đến 50%', 'Săn deal sách bán chạy mỗi ngày với số lượng có hạn.', ['sort' => 'sale']],
    ['about-hero-bg.jpg', 'Không Gian Đọc Sách Sách Hay', 'Khám phá hàng ngàn tựa sách hay và đặt giao nhanh toàn quốc.', ['category' => 'Văn Học']],
];

require_once __DIR__ . '/partials/icons.php';

$campaignQuickIcons = [
    [
        'key'       => 'book-fair',
        'label'     => 'Hội Sách Online',
        'href'      => '/hoi-sach-online?fhs_campaign=homepageicon',
        'badge'     => 'HOT',
        'badgeType' => 'hot',
        'aria'      => 'Hội Sách Online — Đang HOT, săn deal sách thật giảm sâu',
    ],
    [
        'key'       => 'noel-decor',
        'label'     => 'Trang Trí Noel',
        'href'      => '/giang-sinh',
        'badge'     => '-20%',
        'badgeType' => 'sale',
        'aria'      => 'Không gian Trang Trí Noel — Ưu đãi giảm 20%',
    ],
    [
        'key'       => 'lucky-wheel',
        'label'     => 'Vòng Quay 100K',
        'href'      => '#vong-quay-may-man',
        'badge'     => 'FREE',
        'badgeType' => 'free',
        'aria'      => 'Vòng Quay May Mắn trúng coupon 100K — Quay miễn phí',
    ],
    [
        'key'       => 'flash-sale',
        'label'     => 'Flash Sale',
        'href'      => '/books?sort=sale',
        'badge'     => 'LIVE',
        'badgeType' => 'live',
        'aria'      => 'Flash Sale giờ vàng — Đang diễn ra trực tiếp',
    ],
    [
        'key'       => 'coupon-buffet',
        'label'     => 'Mã giảm giá',
        'href'      => '/hoi-sach-online#buffet-coupon',
        'badge'     => '6 MÃ',
        'badgeType' => 'count',
        'aria'      => 'Mã giảm giá — Sẵn 6 mã giảm giá toàn sàn',
    ],
    [
        'key'       => 'manga-universe',
        'label'     => 'Vũ Trụ Manga',
        'href'      => '/manga',
        'badge'     => '9 CỔNG',
        'badgeType' => 'count',
        'aria'      => 'Vũ Trụ Manga — Khám phá 9 cổng truyện tranh bản quyền',
    ],
    [
        'key'       => 'flagship-bldg',
        'label'     => 'Tòa Nhà 5 Tầng',
        'href'      => '/toa-nha',
        'badge'     => '4K THẬT',
        'badgeType' => 'count',
        'aria'      => 'Tham quan Tòa Nhà Nhà Sách 5 Tầng — Không gian 4K chân thực',
    ],
    [
        'key'       => 'figure-zone',
        'label'     => 'Khu Mô Hình',
        'href'      => '/mo-hinh',
        'badge'     => '45 MẪU',
        'badgeType' => 'count',
        'aria'      => 'Khu Mô Hình — Bộ sưu tập 45 mẫu figure chính hãng',
    ],
    [
        'key'       => 'biz-invest',
        'label'     => 'Kinh Tế Đầu Tư',
        'href'      => '/danh-muc/sach-kinh-te',
        'badge'     => '',
        'badgeType' => '',
        'aria'      => 'Tủ sách Kinh Tế & Đầu Tư tuyển chọn',
    ],
    [
        'key'       => 'school-tools',
        'label'     => 'Dụng Cụ Học Tập',
        'href'      => '/danh-muc/van-phong-pham',
        'badge'     => 'SALE',
        'badgeType' => 'sale',
        'aria'      => 'Dụng Cụ Học Tập & Văn Phòng Phẩm — Đang khuyến mãi SALE',
    ],
];

$shortcuts = [
    ['van-hoc', 'Văn Học', ['category' => 'Văn Học'], '📚'],
    ['kinh-te', 'Kinh Tế', ['category' => 'Sách Kinh Tế'], '💼'],
    ['ky-nang-song', 'Kỹ Năng Sống', ['category' => 'Tâm Lý - Kỹ Năng'], '🧠'],
    ['truyen-tranh', 'Truyện Tranh', ['category' => 'Manga - Comic'], '🎌'],
    ['thieu-nhi', 'Thiếu Nhi', ['category' => 'Sách Thiếu Nhi'], '🧸'],
    ['giao-khoa', 'Giáo Khoa', ['category' => 'Sách Giáo Khoa'], '🏫'],
    ['ngoai-van', 'Ngoại Văn', ['category' => 'Sách Ngoại Văn'], '🌍'],
    ['van-phong-pham', 'Dụng Cụ Học Tập', ['category' => 'Văn Phòng Phẩm'], '✏️'],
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

<!-- 2. DẢI 10 ICON DANH MỤC & CHIẾN DỊCH NỔI BẬT (INLINE SVG 48x48 ĐỒNG BỘ) -->
<style>
.fhs-quick-icons .fhs-qicon .fhs-qicon__orb {
    width: 66px; height: 66px; margin-top: 6px; background: white; border: 0; box-shadow: none;
}
.fhs-qicon__orb .quick-product {
    width: 100%; height: 100%; object-fit: contain; border-radius: 10px;
}
.fhs-quick-icons .fhs-qicon__tag { top: -16px; right: -9px; }
@media (max-width: 760px) {
    .fhs-quick-icons .fhs-qicon .fhs-qicon__orb { width: 53px; height: 53px; }
}
</style>
<nav class="fhs-quick-icons" data-quick-icons aria-label="Danh mục nhanh &amp; Chiến dịch nổi bật">
    <?php foreach ($campaignQuickIcons as $qItem):
        $qKey       = $qItem['key'];
        $qBadge     = $qItem['badge'];
        $qBadgeType = $qItem['badgeType'];
    ?>
        <a href="<?= $e($qItem['href']) ?>"
           class="fhs-qicon fhs-qicon--<?= $e($qKey) ?>"
           data-qicon-item
           aria-label="<?= $e($qItem['aria']) ?>">
            <span class="fhs-qicon__orb">
                <img class="quick-product" src="/images/quick-fair/<?= $e($qKey) ?>.jpg" width="192" height="192" alt="">
                <?php if ($qBadge !== ''): ?>
                    <em class="fhs-qicon__tag fhs-qicon__tag--<?= $e($qBadgeType) ?>" aria-hidden="true"><?php if ($qBadgeType === 'live'): ?><i class="fhs-qicon__live-dot"></i><?php endif; ?><?= $e($qBadge) ?></em>
                <?php endif; ?>
            </span>
            <span class="fhs-qicon__txt"><?= $e($qItem['label']) ?></span>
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
                <?php
                    $shelfCat = (string) ($shelf['params']['category'] ?? '');
                    $shelfAllHref = $shelfCat !== '' ? Catalog::categoryUrl($shelfCat) : $browseUrl($shelf['params']);
                ?>
                <a class="with-icon" href="<?= $e($shelfAllHref) ?>">Xem tất cả <?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></a>
            </div>
        </div>
        <div class="book-grid"><?php foreach ($shelf['books'] as $book) require __DIR__ . '/book-card.php'; ?></div>
    </section>
<?php endif; ?>

<!-- 6A. TÒA NHÀ SÁCH PHÚC THỊNH 5 TẦNG KIẾN TRÚC THỰC TẾ (GSAP SCROLLTRIGGER + LENIS) -->
<section class="fhs-flagship-bldg" aria-labelledby="home-flagship-bldg-title">
    <div class="fhs-flagship-bldg__copy">
        <span class="fhs-flagship-bldg__kicker">KHÔNG GIAN NHÀ SÁCH</span>
        <h2 id="home-flagship-bldg-title">Khám phá nhà sách 5 tầng</h2>
        <p>Chọn tầng để xem sách văn học, kinh tế, manga, mô hình và dụng cụ học tập.</p>
        <div class="fhs-flagship-bldg__floors">
            <a href="/toa-nha#ptb-floor-1"><b>1F</b> Đại Sảnh Văn Học</a>
            <a href="/toa-nha#ptb-floor-2"><b>2F</b> Kinh Tế &amp; Kỹ Năng</a>
            <a href="/toa-nha#ptb-floor-3"><b>3F</b> Không Gian Manga</a>
            <a href="/toa-nha#ptb-floor-4"><b>4F</b> Khu Mô Hình (45)</a>
            <a href="/toa-nha#ptb-floor-5"><b>5F</b> Dụng Cụ Học Tập</a>
        </div>
        <div class="fhs-flagship-bldg__actions">
            <a href="/toa-nha" class="fhs-flagship-bldg__cta">🏛️ Bước Vào Tòa Nhà 5 Tầng Ngay →</a>
        </div>
    </div>
    <a href="/toa-nha" class="fhs-flagship-bldg__visual" aria-label="Mở Tòa nhà Sách Phúc Thịnh 5 tầng">
        <img src="/building/plates/facade.webp?v=8" alt="Mặt tiền kính 5 tầng Nhà sách Phúc Thịnh" width="960" height="540" loading="lazy" decoding="async" class="fhs-flagship-bldg__img-main">
        <span class="fhs-flagship-bldg__badge">✨ Cuộn mượt 144fps · 18 kệ sách, mô hình &amp; học cụ thật</span>
    </a>
</section>

<!-- 6B. VŨ TRỤ TRUYỆN TRANH TƯƠNG TÁC (CONAN · DORAEMON · 7 VIÊN NGỌC RỒNG · ONE PIECE · NARUTO · TITAN) -->
<?php
$homeInteractiveWorlds = [
    ['/manga/conan', '🔍 VIDEO 4K 60FPS', 'Thám Tử Lừng Danh Conan', 'Thước phim 4K 60fps cực nét, nhạc nền gốc & lướt xuống mua trọn bộ Conan Tập 1–104', '/anime-lab/classics/conan-hero.webp'],
    ['/manga/doraemon', '🔔 MOVIE 1080P', 'Doraemon Tuổi Thơ', 'Khung hình điện ảnh ấm áp, Bento 3D & kệ sách Doraemon Truyện Ngắn - Dài NXB Kim Đồng', '/anime-lab/classics/doraemon-hero.webp'],
    ['/manga/dragon-ball', '🐉 BẢN NĂNG VÔ CỰC', '7 Viên Ngọc Rồng', 'Đại cảnh Siêu Saiyan 1080p, đọc thử chương Kamehameha & kệ sách Dragon Ball Super', '/anime-lab/worlds/dragonball/about.webp'],
    ['/manga/one-piece#grand%20line', '🏴‍☠️ ĐẠI HẢI TRÌNH', 'One Piece Grand Line', 'Chuyển cảnh video 1080p60 theo con trỏ, nhạc nền Overtaken & kệ truyện One Piece', '/onepiece/img/about.webp'],
    ['/manga/naruto', '🍥 HỎA Ý LÀNG LÁ', 'Naruto Shippuden', 'Đại cảnh quyết chiến 1080p, Tiên Nhân Thuật & kệ sách Naruto - Boruto chính hãng', '/anime-lab/naruto/2.webp'],
    ['/manga/shingeki', '⚔️ EREN & TRINH SÁT', 'Đại Chiến Titan · Shingeki', 'Thước phim Eren Yeager & Levi 1080p, Địa Chấn Rumbling & kệ sách Đại Chiến Titan', '/anime-lab/shingeki/images/scenes/rumbling.webp'],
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
                <?php
                    $shelfCat = (string) ($shelf['params']['category'] ?? '');
                    $shelfAllHref = $shelfCat !== '' ? Catalog::categoryUrl($shelfCat) : $browseUrl($shelf['params']);
                ?>
                <a class="with-icon" href="<?= $e($shelfAllHref) ?>">Xem tất cả <?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></a>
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
