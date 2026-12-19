<?php
/**
 * Header Banner giàu hình ảnh, bìa sách nổi & icon/emote sinh động cho /books và /danh-muc/*
 * Xóa bỏ hoàn toàn kiểu khung chữ trơn thiếu ảnh!
 */
$catEmojiMap = [
    'Văn Học' => '📖',
    'Sách Kinh Tế' => '💼',
    'Tâm Lý - Kỹ Năng' => '🧠',
    'Manga - Comic' => '🎌',
    'Sách Thiếu Nhi' => '🧸',
    'Sách Giáo Khoa' => '🏫',
    'Sách Ngoại Văn' => '🌍',
    'Văn Phòng Phẩm' => '✏️',
];
$activeCatName = (string) ($category ?? '');
$headerEmoji = $isModelView ? '🎁' : ($catEmojiMap[$activeCatName] ?? '📚');

// Trích tối đa 3 ảnh bìa thật từ danh sách sản phẩm hiện tại để dựng cụm ảnh showcase nổi bên phải banner
$bannerCovers = [];
foreach (($books ?? []) as $bRow) {
    $cp = (string) ($bRow['cover_path'] ?? '');
    if ($cp !== '') {
        $bannerCovers[] = [
            'id' => (string) $bRow['id'],
            'title' => (string) ($bRow['title'] ?? ''),
            'cover' => $cp,
        ];
        if (count($bannerCovers) === 3) {
            break;
        }
    }
}
if (count($bannerCovers) < 3) {
    $fallbacks = [
        ['id' => 'book-02', 'title' => 'Nhà Giả Kim', 'cover' => '/covers/categories/book-02.webp'],
        ['id' => 'book-03', 'title' => 'Đắc Nhân Tâm', 'cover' => '/covers/categories/book-03.webp'],
        ['id' => 'book-06', 'title' => 'Mắt Biếc', 'cover' => '/covers/categories/book-06.webp'],
    ];
    foreach ($fallbacks as $fb) {
        if (count($bannerCovers) >= 3) break;
        $bannerCovers[] = $fb;
    }
}
?>
<?php if ($isFlashSaleCatalog):
    $unitLabels = ['Giờ', 'Phút', 'Giây'];
?>
    <header class="catalog-banner-compact catalog-banner-flash">
        <div class="catalog-banner-left">
            <nav class="catalog-crumb-inline" aria-label="Đường dẫn">
                <a href="/">🏠 Trang chủ</a>
                <span>/</span>
                <a href="/books">📚 Tất cả sách</a>
                <span>/</span>
                <span>⚡ Flash Sale Giờ Vàng</span>
            </nav>
            <div class="flash-banner-title-row">
                <span class="flash-bolt-glow" aria-hidden="true">⚡</span>
                <h1>FLASH SALE <span>GIỜ VÀNG</span></h1>
                <span class="flash-title-emos" aria-hidden="true">🔥🎁</span>
                <span class="flash-live-pill">⚡ ĐANG DIỄN RA</span>
            </div>
            <p class="flash-banner-sub">
                Săn ngay <strong><?= number_format($totalProducts, 0, ',', '.') ?></strong> tựa sách, học cụ &amp; quà tặng Giáng Sinh ưu đãi sâu mỗi ngày — freeship toàn quốc đơn từ <strong>250.000 ₫</strong>! ✨
            </p>
            <div class="catalog-ed-metrics catalog-flash-pills">
                <div class="banner-metric-card highlight">
                    <span class="bm-emo" aria-hidden="true">🔥</span>
                    <div class="bm-copy">
                        <strong><?= number_format($totalProducts, 0, ',', '.') ?></strong>
                        <span>Deal giảm sâu</span>
                    </div>
                </div>
                <div class="banner-metric-card">
                    <span class="bm-emo" aria-hidden="true">🚚</span>
                    <div class="bm-copy">
                        <strong>250k+</strong>
                        <span>Freeship toàn quốc</span>
                    </div>
                </div>
                <a href="/hoi-sach-online#vong-quay-may-man" class="banner-metric-card banner-metric-link">
                    <span class="bm-emo" aria-hidden="true">🎡</span>
                    <div class="bm-copy">
                        <strong>Quay 100K</strong>
                        <span>Vòng quay may mắn →</span>
                    </div>
                </a>
            </div>
        </div>

        <div class="catalog-banner-flash-right">
            <div class="fs-lux-board" data-flash-end="<?= $saleWindow->getTimestamp() ?>" aria-label="Thời gian còn lại của Flash Sale Giờ Vàng">
                <div class="fs-lux-board__tab">
                    <span class="fs-lux-board__clock" aria-hidden="true"><?php $icon = 'clock'; require __DIR__ . '/../store-icon.php'; ?></span>
                    <span>Kết thúc sau</span>
                </div>
                <div class="fs-lux-board__frame">
                    <div class="fs-lux-board__inner">
                        <?php foreach ($saleClockParts as $index => $part): ?>
                            <?php if ($index): ?><span class="fs-lux-sep" aria-hidden="true">:</span><?php endif; ?>
                            <div class="fs-lux-unit">
                                <span class="fs-lux-box" data-flash-digit><?= sprintf('%02d', $part) ?></span>
                                <small class="fs-lux-lbl"><?= $unitLabels[$index] ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="flash-pedestal-fan" aria-hidden="true">
                <?php foreach ($bannerCovers as $fIdx => $bc): ?>
                    <a href="/books/<?= $e($bc['id']) ?>" class="flash-pedestal-book flash-pedestal-book--<?= $fIdx ?>" tabindex="-1">
                        <img src="<?= $e($bc['cover']) ?>" alt="" width="96" height="136" decoding="async">
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </header>
<?php else: ?>
    <header class="catalog-editorial-header">
        <div class="catalog-ed-left">
            <nav class="catalog-ed-crumb" aria-label="Đường dẫn">
                <a href="/">🏠 Trang chủ</a>
                <span aria-hidden="true">/</span>
                <?php if (!empty($category)): ?>
                    <a href="/books">📚 Tất cả sách</a>
                    <span aria-hidden="true">/</span>
                    <span><?= $headerEmoji ?> <?= $e($category) ?></span>
                <?php elseif (!empty($q)): ?>
                    <a href="/books">📚 Tất cả sách</a>
                    <span aria-hidden="true">/</span>
                    <span>🔍 Tìm kiếm</span>
                <?php else: ?>
                    <span>📚 Tất cả sách</span>
                <?php endif; ?>
            </nav>

            <div class="catalog-ed-kicker-row">
                <span class="catalog-ed-fest-pill">🎄 HỘI SÁCH &amp; LỄ HỘI GIÁNG SINH</span>
                <?php if ($activeCatName === 'Manga - Comic'): ?>
                    <a href="/manga" class="catalog-ed-wheel-pill">⚡ Vào Anime Lab · 6 Thế Giới Manga Tương Tác →</a>
                <?php else: ?>
                    <a href="/hoi-sach-online?fhs_campaign=homepageicon" class="catalog-ed-wheel-pill">🎡 Quay trúng Voucher 100K →</a>
                <?php endif; ?>
            </div>

            <div class="catalog-ed-title-row">
                <span class="catalog-ed-icon-orb" aria-hidden="true"><?= $headerEmoji ?></span>
                <h1><?php
                    if ($q !== '') {
                        echo 'Kết quả cho “' . $e($q) . '”';
                    } elseif (!empty($authorFilter)) {
                        echo 'Tác giả: ' . $e($authorFilter);
                    } elseif (!empty($collection) && isset($collectionPresets[$collection])) {
                        echo $e($collectionPresets[$collection]);
                    } elseif ($isModelView) {
                        echo 'Quà Tặng & Đồ Chơi Sưu Tầm';
                    } elseif (!empty($category)) {
                        echo $e($category);
                    } else {
                        echo 'Tủ Sách Tuyển Chọn';
                    }
                ?></h1>
                <span class="catalog-ed-count-pill">✨ <?= number_format($totalProducts, 0, ',', '.') ?> sản phẩm</span>
            </div>

            <p class="catalog-ed-desc"><?= $e($heroDesc) ?> 🌟🎁</p>

            <div class="catalog-ed-metrics">
                <div class="catalog-ed-stat">
                    <strong>📦 <?= number_format($catalogSummary['inStockCount'] ?? $totalProducts, 0, ',', '.') ?></strong>
                    <span>Sẵn hàng giao ngay</span>
                </div>
                <a href="<?= $e($filterUrl(['sort' => 'sale'], ['page'])) ?>" class="catalog-ed-stat is-sale-link" title="Xem các đầu sách đang ưu đãi">
                    <strong>🔥 <?= number_format($catalogSummary['saleCount'] ?? 0, 0, ',', '.') ?></strong>
                    <span>Đang ưu đãi →</span>
                </a>
                <div class="catalog-ed-stat is-ship-stat">
                    <strong>🚚 250k+</strong>
                    <span>Freeship toàn quốc</span>
                </div>
                <a href="/giang-sinh" class="catalog-ed-stat is-noel-link">
                    <strong>🎄 Noel -20%</strong>
                    <span>Góc trang trí ấm áp →</span>
                </a>
            </div>
        </div>

        <!-- Cụm ảnh nền lễ hội + 3 bìa sách thật xếp quạt 3D & huy hiệu emote sinh động -->
        <div class="catalog-ed-visual" aria-hidden="true">
            <div class="catalog-ed-photo-card">
                <picture>
                    <source type="image/webp" srcset="/media/hero-hoisach.webp">
                    <img src="/media/hero-hoisach.jpg" alt="" width="440" height="248" class="catalog-ed-bgimg" decoding="async">
                </picture>
                <span class="catalog-ed-emote catalog-ed-emote--1">✨</span>
                <span class="catalog-ed-emote catalog-ed-emote--2">🎁</span>
                <span class="catalog-ed-emote catalog-ed-emote--3">🎄</span>
                <div class="catalog-ed-fan">
                    <?php foreach ($bannerCovers as $fIdx => $bc): ?>
                        <a href="/books/<?= $e($bc['id']) ?>" class="catalog-ed-book catalog-ed-book--<?= $fIdx ?>" tabindex="-1">
                            <img src="<?= $e($bc['cover']) ?>" alt="" width="96" height="134" decoding="async">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </header>
<?php endif; ?>
