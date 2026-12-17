<?php
$slides = [
    ['img-business-3.webp','Hội Sách Khuyến Mãi 2026','Khám phá các đầu sách văn học và sách kỹ năng tuyển chọn.',['sort'=>'sale']],
    ['hero-manga.jpg','Tuần Lễ Manga & Light Novel Nhật Bản','Tìm những bộ truyện tranh đang có tại Sách Hay.',['category'=>'Manga - Comic']],
    ['hero-stationery.jpg','Góc Học Tập & Văn Phòng Phẩm','Bút viết, sổ tay, dụng cụ học tập và quà tặng tinh tế.',['category'=>'Văn Phòng Phẩm']],
    ['flash-sale.jpg','Flash Sale Sách Hay — Giảm Đến 50%','Săn deal sách bán chạy mỗi ngày với số lượng có hạn.',['sort'=>'sale']],
    ['about-hero-bg.jpg','Không Gian Đọc Sách Sách Hay','Khám phá hàng ngàn tựa sách hay và đặt giao nhanh toàn quốc.',['category'=>'Văn Học']],
];
$shortcuts = [
    ['van-hoc', 'Văn Học', ['category'=>'Văn Học'], 'blue'],
    ['kinh-te', 'Kinh Tế', ['category'=>'Sách Kinh Tế'], 'green'],
    ['ky-nang-song', 'Kỹ Năng Sống', ['category'=>'Tâm Lý - Kỹ Năng'], 'purple'],
    ['truyen-tranh', 'Truyện Tranh', ['category'=>'Manga - Comic'], 'pink'],
    ['thieu-nhi', 'Thiếu Nhi', ['category'=>'Sách Thiếu Nhi'], 'amber'],
    ['giao-khoa', 'Giáo Khoa', ['category'=>'Sách Giáo Khoa'], 'cyan'],
    ['ngoai-van', 'Ngoại Văn', ['category'=>'Sách Ngoại Văn'], 'teal'],
    ['van-phong-pham', 'Văn Phòng Phẩm', ['category'=>'Văn Phòng Phẩm'], 'indigo'],
    ['mo-hinh-do-choi', 'MÔ HÌNH', ['category'=>'Mô Hình - Đồ Chơi'], 'orange'],
];
?>

<section class="storefront-banners" aria-label="Khuyến mãi nổi bật">
    <div class="storefront-slider" data-hero-slider>
        <?php foreach ($slides as $index=>[$image,$heading,$caption,$params]):
            $webpImage = preg_replace('/\.jpg$/', '.webp', $image);
            [$slideW, $slideH] = Catalog::imageDimensions('/media/' . $image);
            $headingTag = $index === 0 ? 'h1' : 'h2';
        ?>
            <article class="storefront-slide" data-hero-slide<?= $index ? ' hidden' : '' ?>>
                <picture>
                    <?php if ($webpImage !== $image): ?>
                        <source type="image/webp" srcset="/media/<?= $e($webpImage) ?>">
                    <?php endif; ?>
                    <img src="/media/<?= $e($image) ?>" alt="" width="<?= $slideW ?>" height="<?= $slideH ?>" decoding="async"<?= $index ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
                </picture>
                <div class="banner-copy">
                    <p class="eyebrow">ĐẶC QUYỀN SÁCH HAY</p>
                    <<?= $headingTag ?>><?= $e($heading) ?></<?= $headingTag ?>><p><?= $e($caption) ?></p>
                    <a class="button" href="<?= $e($browseUrl($params)) ?>">Mua ngay</a>
                </div>
            </article>
        <?php endforeach; ?>
        <button type="button" class="slide-arrow previous" data-hero-step="-1" aria-label="Ảnh trước"><?php $icon = 'left'; require __DIR__ . '/store-icon.php'; ?></button>
        <button type="button" class="slide-arrow next" data-hero-step="1" aria-label="Ảnh sau"><?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></button>
        <div class="slide-dots"><?php foreach ($slides as $index=>$_): ?>
            <button type="button" data-hero-dot="<?= $index ?>" aria-label="Ảnh <?= $index + 1 ?>" aria-pressed="<?= $index ? 'false' : 'true' ?>"></button>
        <?php endforeach; ?></div>
    </div>
    <div class="side-banners">
        <a href="<?= $e($browseUrl(['category'=>'Manga - Comic'])) ?>"><picture><source type="image/webp" srcset="/media/hero-manga.webp"><img src="/media/hero-manga.jpg" alt="" width="1200" height="896" loading="lazy" decoding="async"></picture><span><small>Xu hướng trẻ</small>Manga &amp; Comic</span></a>
        <a href="<?= $e($browseUrl(['category'=>'Văn Phòng Phẩm'])) ?>"><picture><source type="image/webp" srcset="/media/hero-stationery.webp"><img src="/media/hero-stationery.jpg" alt="" width="1200" height="896" loading="lazy" decoding="async"></picture><span><small>Góc học tập</small>Văn phòng phẩm</span></a>
    </div>
</section>
<?php
require __DIR__ . '/book-pairs.php';
$catBentoCountMap = [];
foreach ($this->catalog->categoryCounts() as $catCountRow) {
    $catBentoCountMap[(string) $catCountRow['name']] = (int) $catCountRow['count'];
}
$catBentoMeta = [
    'van-hoc' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Tiểu thuyết & tác phẩm kinh điển'],
    'kinh-te' => ['featured' => true, 'badge' => 'Nổi bật', 'unit' => 'đầu sách', 'desc' => 'Quản trị, tài chính & đầu tư giá trị'],
    'ky-nang-song' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Tâm lý & phát triển bản thân'],
    'truyen-tranh' => ['featured' => true, 'badge' => 'Xu hướng', 'unit' => 'đầu sách', 'desc' => 'Manga Nhật Bản & Light Novel bản quyền'],
    'thieu-nhi' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Cổ tích & tri thức trực quan'],
    'giao-khoa' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Bộ sách chuẩn chương trình mới'],
    'ngoai-van' => ['featured' => false, 'unit' => 'đầu sách', 'desc' => 'Ấn bản tiếng Anh nguyên gốc'],
    'van-phong-pham' => ['featured' => false, 'unit' => 'sản phẩm', 'desc' => 'Bút viết, sổ tay & máy tính'],
    'mo-hinh-do-choi' => ['featured' => true, 'badge' => 'Mới lên kệ', 'unit' => 'sản phẩm', 'desc' => 'Gundam, Anime Figure, lắp ráp & xe mô hình chính hãng'],
];
$catBentoPublicDir = __DIR__ . '/../../server/public';
?>
<section class="cat-bento-section" aria-labelledby="cat-bento-heading" data-cat-bento>
    <div class="cat-bento-header">
        <div class="cat-bento-heading-group">
            <h2 id="cat-bento-heading" class="cat-bento-title">Khám phá theo thể loại</h2>
            <p class="cat-bento-subtitle">Tuyển chọn đầu sách bán chạy, góc học tập &amp; mô hình sưu tầm tại Sách Hay</p>
        </div>
        <a href="/books" class="cat-bento-viewall">
            <span>Xem tất cả sách</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>
            </svg>
        </a>
    </div>

    <div class="cat-bento-grid">
        <?php foreach ($shortcuts as $catIdx => [$key, $label, $params, $color]):
            $catDbName = (string) ($params['category'] ?? '');
            $catCardUrl = $catDbName !== '' ? Catalog::categoryUrl($catDbName) : $browseUrl($params);
            $catMeta = $catBentoMeta[$key] ?? ['featured' => false, 'unit' => 'đầu sách', 'desc' => ''];
            $isFeatured = !empty($catMeta['featured']);
            $catCountVal = $catBentoCountMap[$catDbName] ?? 0;

            $popularItems = $this->catalog->browse('', $catDbName, 'popular')['books'];
            $localCovers = [];
            foreach ($popularItems as $popBook) {
                $relCover = '/covers/categories/' . $popBook['id'] . '.webp';
                if (is_file($catBentoPublicDir . $relCover)) {
                    $localCovers[] = $relCover;
                    if (count($localCovers) === 3) {
                        break;
                    }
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
                        <span class="cat-bento-name"><?= $e($label) ?></span>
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
<?php foreach ($homeShelves as $shelf): ?>
    <?php if ($shelf['style'] === 'sale'): ?>
        <?php require __DIR__ . '/flash-sale.php'; continue; ?>
    <?php endif; ?>
    <section class="panel shelf shelf-<?= $e($shelf['style']) ?>">
        <div class="section-head">
            <h2><?= $e($shelf['title']) ?></h2>
            <a class="with-icon" href="<?= $e($browseUrl($shelf['params'])) ?>">Xem tất cả <?php $icon = 'right'; require __DIR__ . '/store-icon.php'; ?></a>
        </div>
        <?php if (!$shelf['books']): ?><p>Chưa có sách trong chương trình này.</p><?php endif; ?>
        <div class="book-grid"><?php foreach ($shelf['books'] as $book) require __DIR__ . '/book-card.php'; ?></div>
    </section>
<?php endforeach; ?>
<?php if ($holiday): ?>
    <a class="holiday-strip" href="/giang-sinh">Quà Giáng Sinh · Khám phá bộ sưu tập Noel →</a>
<?php endif; ?>
<details class="store-media">
    <summary>Video giới thiệu Sách Hay</summary>
    <video controls preload="none" playsinline src="/media/promo.mp4"></video>
</details>
