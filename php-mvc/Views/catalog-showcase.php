<?php
$isManga = $category === 'Manga - Comic';
$figures = $isManga || $isModelView;
$theme = $isManga ? 'friends' : ($isModelView ? 'heroes' : 'hoi-an');
$label = $isModelView ? 'Mô hình' : ($category ?: 'Tất cả sách');
$landingUrl = $category ? Catalog::categoryUrl($category) : '/books';
$available = (int) ($catalogSummary['inStockCount'] ?? 0);
$discounted = (int) ($catalogSummary['saleCount'] ?? 0);
$canShowBooks = $showcase && !$figures && $category !== 'Văn Phòng Phẩm' && $available > 0;
$headline = match (true) {
    $q !== '' => 'Kết quả cho “' . $q . '”',
    $authorFilter !== '' => 'Tác giả ' . $authorFilter,
    $collection !== '' => $collectionPresets[$collection],
    $subtag !== '' => $subtag,
    $sort === 'sale' || $discountOnly => 'Đang giảm giá',
    default => $label,
};
?>
<header class="collection-hero<?= $showcase ? '' : ' is-compact' ?>" data-scene="<?= $e($theme) ?>">
    <div class="collection-copy">
        <nav aria-label="Đường dẫn">
            <a href="/">Trang chủ</a><span aria-hidden="true">/</span>
            <?php if ($category && !$isModelView): ?>
                <a href="/books">Sách</a><span aria-hidden="true">/</span>
            <?php endif; ?>
            <a href="<?= $e($landingUrl) ?>"><?= $e($label) ?></a>
        </nav>
        <h1><?php if (!$showcase): ?>
            <?= $e($headline) ?>
        <?php elseif ($isModelView): ?>
            Góc <em>Mô Hình</em>
        <?php elseif ($isManga): ?>
            Thế Giới <em>Manga</em>
        <?php elseif (!$category): ?>
            Tủ Sách <em>Tuyển Chọn</em>
        <?php else: ?>
            <?= $e($label) ?>
        <?php endif; ?></h1>
        <div class="collection-facts">
            <span><b><?= $e(number_format($totalProducts, 0, ',', '.')) ?></b> sản phẩm<?= $available === $totalProducts && $totalProducts ? ' có sẵn' : '' ?></span>
            <?php if ($available > 0 && $available < $totalProducts && !$inStockOnly): ?>
                <a href="<?= $e($filterUrl(['in_stock'=>'1'])) ?>"><b><?= $e($available) ?></b> còn hàng</a>
            <?php endif; ?>
            <?php if ($discounted > 0 && $sort !== 'sale' && !$discountOnly): ?>
                <a href="<?= $e($filterUrl(['discount'=>'1'])) ?>">
                    <?php if ($discounted === $totalProducts): ?>Giảm đến <?= $e((int) $catalogSummary['maxDiscount']) ?>%<?php else: ?><b><?= $e($discounted) ?></b> đang giảm giá<?php endif; ?>
                    <span aria-hidden="true">↗</span>
                </a>
            <?php endif; ?>
        </div>
        <?php if ($showcase): ?>
            <div class="collection-actions">
                <?php if ($figures): ?>
                    <button type="button" class="collection-primary" data-browse hidden>
                        <?php $icon = 'search'; require __DIR__ . '/store-icon.php'; ?> Xem cận cảnh
                    </button>
                    <button type="button" data-switch hidden>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 8h17l-5-5M21 16H4l5 5"/></svg>
                        Đổi bộ tượng
                    </button>
                    <noscript><a href="<?= $isManga ? '/mo-hinh' : '/danh-muc/manga-comic' ?>"><?= $isManga ? 'Xem mô hình' : 'Xem manga' ?></a></noscript>
                <?php else: ?>
                    <?php if ($canShowBooks): ?>
                        <button type="button" class="collection-primary" data-browse hidden>
                            <?php $icon = 'book'; require __DIR__ . '/store-icon.php'; ?> Mở kệ sách 3D
                        </button>
                    <?php endif; ?>
                    <a href="<?= $e($filterUrl(['sort'=>'popular'])) ?>">Bán chạy <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div>
            <p class="collection-note">
                <?php if ($figures): ?>
                    <span data-names aria-live="polite"><?= $isManga ? 'Naruto · Doraemon · Anya' : 'Conan · Luffy · Goku' ?></span> <span>Ảnh minh họa</span>
                <?php else: ?>
                    <?php $icon = 'truck'; require __DIR__ . '/store-icon.php'; ?> Miễn phí vận chuyển từ 250.000 ₫
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
    <?php if ($showcase): ?>
        <div class="collection-art">
            <?php if ($figures): ?>
                <?php foreach (['heroes'=>['Conan', 'Luffy', 'Goku'], 'friends'=>['Naruto', 'Doraemon', 'Anya']] as $scene=>$names): ?>
                    <div data-group="<?= $e($scene) ?>" <?= $scene !== $theme ? 'hidden' : '' ?>>
                        <img <?= $scene === $theme ? 'src' : 'data-src' ?>="/collections/<?= $e($scene) ?>-720.webp"
                             <?= $scene === $theme ? 'srcset' : 'data-srcset' ?>="/collections/<?= $e($scene) ?>-720.webp 720w, /collections/<?= $e($scene) ?>-1344.webp 1344w"
                             sizes="(max-width: 760px) 100vw, 54vw" width="1344" height="<?= $scene === 'heroes' ? 640 : 626 ?>"
                             alt="Minh họa tượng <?= $e(implode(', ', $names)) ?>" fetchpriority="<?= $scene === $theme ? 'high' : 'auto' ?>">
                        <?php foreach ($names as $pos=>$name): ?>
                            <button type="button" data-figure="<?= $e($pos + ($scene === 'friends' ? 3 : 0)) ?>" aria-label="Xem <?= $e($name) ?>" hidden></button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <img src="/collections/hoi-an-720.webp" srcset="/collections/hoi-an-720.webp 720w, /collections/hoi-an-1344.webp 1344w"
                     sizes="(max-width: 760px) 100vw, 56vw" width="1344" height="597" fetchpriority="high"
                     alt="Cuốn sách mở ra phố cổ Hội An bằng giấy với sông Hoài và đèn lồng">
            <?php endif; ?>
        </div>
    <?php endif; ?>
</header>
<?php if ($showcase && ($figures || $canShowBooks)): ?>
    <?php require __DIR__ . '/collection-viewer.php'; ?>
<?php endif; ?>
