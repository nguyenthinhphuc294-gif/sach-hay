<?php
$browseUrl = static function (array $params = []): string {
    if (($params['category'] ?? '') === Catalog::TOY_CATEGORY) {
        unset($params['category']);
        return '/mo-hinh' . ($params ? '?' . http_build_query($params) : '');
    }
    return '/books' . ($params ? '?' . http_build_query($params) : '');
};
?>
<?php if ($home): ?>
    <?php require __DIR__ . '/home.php'; ?>
<?php else: ?>
    <?php
    $isModelView = !empty($isModelSection);
    $catalogBasePath = $isModelView ? '/mo-hinh' : '/books';
    $currentFilters = array_filter([
        'q' => $q ?? '',
        'category' => $isModelView ? '' : ($category ?? ''),
        'sort' => $sort ?? '',
        'price' => $priceRange ?? '',
        'min_price' => ($minPrice !== null && empty($priceRange)) ? (string) $minPrice : '',
        'max_price' => ($maxPrice !== null && empty($priceRange)) ? (string) $maxPrice : '',
        'discount' => !empty($discountOnly) ? '1' : '',
        'in_stock' => !empty($inStockOnly) ? '1' : '',
        'publisher' => $publisher ?? '',
        'author' => $authorFilter ?? '',
        'subtag' => $subtag ?? '',
        'collection' => $collection ?? '',
        'per_page' => ($perPage ?? 16) !== 16 ? (string) $perPage : '',
    ], static fn($v) => $v !== '' && $v !== null);

    $filterUrl = static function (array $merge = [], array $drop = []) use ($currentFilters, $isModelView, $catalogBasePath): string {
        $params = array_merge($currentFilters, $merge);
        foreach ($drop as $k) {
            unset($params[$k]);
        }
        if ($isModelView) {
            unset($params['category']);
        } elseif (($params['category'] ?? '') === Catalog::TOY_CATEGORY) {
            unset($params['category']);
            $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
            return '/mo-hinh' . ($params ? '?' . http_build_query($params) : '');
        }
        $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
        if (!$isModelView && count($params) === 1 && !empty($params['category'])) {
            $slug = Catalog::categoryToSlug((string) $params['category']);
            if ($slug !== null) {
                return '/danh-muc/' . $slug;
            }
        }
        return $catalogBasePath . ($params ? '?' . http_build_query($params) : '');
    };

    $catIcons = [
        'Manga - Comic' => '🎌',
        'Mô Hình - Đồ Chơi' => '🤖',
        'Sách Giáo Khoa' => '🏫',
        'Sách Kinh Tế' => '💼',
        'Sách Ngoại Văn' => '🌍',
        'Sách Thiếu Nhi' => '🧸',
        'Tâm Lý - Kỹ Năng' => '🧠',
        'Văn Học' => '📖',
        'Văn Phòng Phẩm' => '✏️',
    ];

    $catDescriptions = [
        'Manga - Comic' => 'Truyện tranh Nhật Bản bản quyền, Light Novel & Comic tuyển chọn từ NXB Kim Đồng, NXB Trẻ.',
        'Mô Hình - Đồ Chơi' => 'Mô hình Gundam Bandai, Anime Figure, lắp ráp Keeppley, xe mô hình diecast & Blind Box sưu tầm chính hãng.',
        'Sách Giáo Khoa' => 'Đầy đủ bộ Kết Nối Tri Thức, Cánh Diều, Chân Trời Sáng Tạo chuẩn Bộ GD&ĐT lớp 1–12.',
        'Sách Kinh Tế' => 'Quản trị doanh nghiệp, đầu tư tài chính, khởi nghiệp & chiến lược kinh doanh hiện đại.',
        'Sách Ngoại Văn' => 'Ấn bản tiếng Anh nguyên gốc nổi tiếng về văn học, kỹ năng sống và phát triển bản thân.',
        'Sách Thiếu Nhi' => 'Thế giới cổ tích, bách khoa tri thức trực quan & kỹ năng sống cho trẻ em.',
        'Tâm Lý - Kỹ Năng' => 'Rèn luyện thói quen, giao tiếp, quản trị cảm xúc & phát triển tư duy tích cực.',
        'Văn Học' => 'Tác phẩm văn học kinh điển Việt Nam và thế giới tuyển chọn tinh hoa.',
        'Văn Phòng Phẩm' => 'Bút viết, sổ tay, máy tính khoa học & dụng cụ học tập chính hãng Deli, Casio.',
    ];

    $isFlashSaleCatalog = ($sort === 'sale');
    $saleTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $saleWindow = new DateTimeImmutable('tomorrow', $saleTimezone);
    $saleLeft = max(0, $saleWindow->getTimestamp() - time());
    $saleClockParts = [intdiv($saleLeft, 3600), intdiv($saleLeft % 3600, 60), $saleLeft % 60];

    $heroTitle = $q
        ? 'Kết quả cho "' . $q . '"'
        : ($isModelView ? 'Khu Vực MÔ HÌNH' : ($category ?: 'Tất Cả Sách'));
    $heroDesc = $isModelView
        ? $catDescriptions[Catalog::TOY_CATEGORY]
        : ($category && isset($catDescriptions[$category])
            ? $catDescriptions[$category]
            : 'Khám phá kho sách đa thể loại và văn phòng phẩm chính hãng — giao nhanh toàn quốc, freeship từ 250.000 ₫.');

    $collectionPresets = Catalog::collectionPresets();
    $subtagsList = Catalog::categorySubtags((string) ($isModelView ? Catalog::TOY_CATEGORY : ($category ?? '')));
    $hasActiveFilters = !empty($q) || (!$isModelView && !empty($category)) || !empty($priceRange) || $minPrice !== null || $maxPrice !== null || !empty($discountOnly) || !empty($inStockOnly) || !empty($publisher) || !empty($authorFilter) || !empty($subtag) || !empty($collection);
    $totalProducts = (int) ($total ?? count($books));
    $fromIdx = (int) ($from ?? ($books ? 1 : 0));
    $toIdx = (int) ($to ?? count($books));
    ?>

    <!-- Unified Crimson Textured Banner (Flash Sale Giờ Vàng Style) -->
    <header class="catalog-banner-compact catalog-banner-flash<?= $isModelView ? ' catalog-banner-models' : '' ?>">
        <div class="catalog-banner-left">
            <nav class="catalog-crumb-inline" aria-label="Đường dẫn">
                <a href="/">Trang chủ</a>
                <span>/</span>
                <?php if ($isModelView): ?>
                    <a href="/mo-hinh">MÔ HÌNH</a>
                <?php else: ?>
                    <a href="/books">Tất cả sách</a>
                <?php endif; ?>
                <?php if ($isFlashSaleCatalog): ?>
                    <span>/</span>
                    <span>Flash Sale Giờ Vàng</span>
                <?php endif; ?>
                <?php if (!$isModelView && $category): ?>
                    <span>/</span>
                    <span><?= $e($category) ?></span>
                <?php elseif ($q): ?>
                    <span>/</span>
                    <span>Tìm kiếm</span>
                <?php endif; ?>
            </nav>
            <div class="flash-banner-title-row">
                <span class="flash-bolt"><?php $icon = 'bolt'; require __DIR__ . '/store-icon.php'; ?></span>
                <?php if ($isFlashSaleCatalog): ?>
                    <h1>Flash Sale <span><?= $isModelView ? 'MÔ HÌNH' : 'Giờ Vàng' ?></span></h1>
                    <span class="flash-live-pill">🔥 ĐANG DIỄN RA</span>
                <?php elseif ($q): ?>
                    <h1><?= $isModelView ? 'Tìm MÔ HÌNH: ' : 'Kết Quả ' ?><span>"<?= $e($q) ?>"</span></h1>
                    <span class="flash-live-pill"><?= $isModelView ? '🤖 MÔ HÌNH CHÍNH HÃNG' : '⚡ GIỜ VÀNG GIÁ SỐC' ?></span>
                <?php elseif (!empty($authorFilter)): ?>
                    <h1>Tác giả: <span><?= $e($authorFilter) ?></span></h1>
                    <span class="flash-live-pill">✍️ TUYỂN TẬP TÁC GIẢ</span>
                <?php elseif (!empty($collection) && isset($collectionPresets[$collection])): ?>
                    <h1><?= $isModelView ? 'MÔ HÌNH · ' : '' ?><span><?= $e($collectionPresets[$collection]) ?></span></h1>
                    <span class="flash-live-pill">✨ BỘ SƯU TẬP CHỌN LỌC</span>
                <?php elseif ($isModelView): ?>
                    <h1>Khu Vực <span>MÔ HÌNH</span></h1>
                    <span class="flash-live-pill">🤖 MÔ HÌNH CHÍNH HÃNG</span>
                <?php elseif ($category): ?>
                    <h1><span><?= $e($category) ?></span></h1>
                    <span class="flash-live-pill">⚡ GIỜ VÀNG GIÁ SỐC</span>
                <?php else: ?>
                    <h1>Tất Cả <span>Sách</span></h1>
                    <span class="flash-live-pill">⚡ GIỜ VÀNG GIÁ SỐC</span>
                <?php endif; ?>
            </div>
            <?php if ($isFlashSaleCatalog): ?>
                <p><?= $isModelView
                    ? 'Săn ngay ' . number_format($totalProducts, 0, ',', '.') . ' mẫu MÔ HÌNH chính hãng giảm giá sốc mỗi ngày — freeship toàn quốc đơn từ 250.000 ₫.'
                    : 'Săn ngay ' . number_format($totalProducts, 0, ',', '.') . ' tựa sách &amp; văn phòng phẩm giảm giá sốc mỗi ngày — freeship toàn quốc đơn từ 250.000 ₫.' ?></p>
            <?php else: ?>
                <p><?= $e($heroDesc) ?></p>
            <?php endif; ?>
        </div>
        <div class="catalog-banner-flash-right">
            <div class="flash-clock flash-clock-banner" data-flash-end="<?= $saleWindow->getTimestamp() ?>">
                <span class="flash-clock-label"><?php $icon = 'clock'; require __DIR__ . '/store-icon.php'; ?> Kết thúc sau:</span>
                <?php foreach ($saleClockParts as $index => $part): ?>
                    <?php if ($index): ?><span class="flash-separator" aria-hidden="true">:</span><?php endif; ?>
                    <span class="flash-digit" data-flash-digit><?= sprintf('%02d', $part) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="catalog-banner-metrics">
                <?php if ($isFlashSaleCatalog): ?>
                    <div class="banner-metric-card highlight">
                        <strong><?= number_format($totalProducts, 0, ',', '.') ?></strong>
                        <span>Deal giờ vàng</span>
                    </div>
                    <div class="banner-metric-card">
                        <strong>-35%</strong>
                        <span>Giảm tối đa</span>
                    </div>
                <?php else: ?>
                    <div class="banner-metric-card">
                        <strong><?= number_format($totalProducts, 0, ',', '.') ?></strong>
                        <span>Sản phẩm</span>
                    </div>
                    <a href="<?= $e($filterUrl(['sort' => 'sale'], ['page'])) ?>" class="banner-metric-card highlight banner-metric-link" title="Mở trang Flash Sale Giờ Vàng">
                        <strong><?= number_format($catalogSummary['saleCount'] ?? 0, 0, ',', '.') ?></strong>
                        <span>Deal giờ vàng →</span>
                    </a>
                <?php endif; ?>
                <div class="banner-metric-card">
                    <strong>250k+</strong>
                    <span>Freeship</span>
                </div>
            </div>
        </div>
    </header>

    <div class="catalog-layout-pro">
        <button type="button" class="mobile-filter-toggle" id="mobileFilterToggle" aria-expanded="false" aria-controls="catalogSidebar" onclick="toggleCatalogSidebar(this)">
            🎛️ Bộ lọc &amp; Danh mục <?= $hasActiveFilters ? '<span class="filter-dot"></span>' : '' ?>
        </button>

        <!-- Sticky Scrollable Filter Sidebar -->
        <aside class="catalog-sidebar-pro" id="catalogSidebar">
            <div class="sidebar-head-row">
                <h2><?= $isModelView ? 'Bộ Lọc Mô Hình' : 'Bộ Lọc Sản Phẩm' ?></h2>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= $e($catalogBasePath) ?>" class="btn-reset-filters">Đặt lại</a>
                <?php endif; ?>
            </div>

            <?php if ($isModelView): ?>
                <details class="filter-accordion" open>
                    <summary>Khu vực mua sắm</summary>
                    <ul class="cat-filter-list">
                        <li>
                            <a href="/mo-hinh" class="active">
                                <span class="cat-label">🤖 Tất cả MÔ HÌNH</span>
                                <span class="cat-count"><?= number_format($catalogSummary['toyCount'] ?? $totalProducts, 0, ',', '.') ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="/books">
                                <span class="cat-label">📚 Sang Tất Cả Sách</span>
                                <span class="cat-count"><?= number_format($catalogSummary['totalAll'] ?? 0, 0, ',', '.') ?></span>
                            </a>
                        </li>
                    </ul>
                </details>
            <?php else: ?>
                <!-- Category Tree -->
                <details class="filter-accordion" open>
                    <summary>Danh mục sách</summary>
                    <ul class="cat-filter-list">
                        <li>
                            <a href="<?= $e($filterUrl([], ['category', 'page', 'publisher'])) ?>" class="<?= !$category ? 'active' : '' ?>">
                                <span class="cat-label">Tất cả sách</span>
                                <span class="cat-count"><?= number_format($catalogSummary['totalAll'] ?? 0, 0, ',', '.') ?></span>
                            </a>
                        </li>
                        <?php foreach ($categoryCounts as $catRow):
                            $cName = $catRow['name'];
                            $cCount = (int) $catRow['count'];
                        ?>
                            <li>
                                <a href="<?= $e($filterUrl(['category' => $cName], ['page', 'publisher'])) ?>" class="<?= $category === $cName ? 'active' : '' ?>">
                                    <span class="cat-label"><?= $e($cName) ?></span>
                                    <span class="cat-count"><?= number_format($cCount, 0, ',', '.') ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <?php if (($catalogSummary['toyCount'] ?? 0) > 0): ?>
                    <div class="sidebar-model-box">
                        <a href="/mo-hinh" class="sidebar-model-link">
                            <span class="cat-label">🤖 Khu vực riêng: <strong>MÔ HÌNH</strong></span>
                            <span class="cat-count"><?= number_format($catalogSummary['toyCount'] ?? 0, 0, ',', '.') ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Curated Collections -->
            <details class="filter-accordion" open>
                <summary>Bộ sưu tập gợi ý</summary>
                <div class="price-presets">
                    <?php foreach ($collectionPresets as $cKey => $cLabel):
                        $isColActive = ($collection ?? '') === $cKey;
                        $colHref = $isColActive ? $filterUrl([], ['collection', 'page']) : $filterUrl(['collection' => $cKey], ['page']);
                    ?>
                        <a href="<?= $e($colHref) ?>" class="price-preset-item<?= $isColActive ? ' active' : '' ?>">
                            <span class="radio-dot"></span>
                            <span><?= $e($cLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>

            <!-- Price Range -->
            <details class="filter-accordion" open>
                <summary>Khoảng giá</summary>
                <div class="price-presets">
                    <?php
                    $presets = [
                        '' => 'Tất cả mức giá',
                        'under-50k' => 'Dưới 50.000 ₫',
                        '50k-100k' => '50.000 ₫ – 100.000 ₫',
                        '100k-200k' => '100.000 ₫ – 200.000 ₫',
                        'over-200k' => 'Trên 200.000 ₫',
                    ];
                    foreach ($presets as $pKey => $pLabel):
                        $isActivePreset = ($priceRange ?? '') === $pKey && ($pKey !== '' || ($minPrice === null && $maxPrice === null));
                        $url = $pKey === ''
                            ? $filterUrl([], ['price', 'min_price', 'max_price', 'page'])
                            : $filterUrl(['price' => $pKey], ['min_price', 'max_price', 'page']);
                    ?>
                        <a href="<?= $e($url) ?>" class="price-preset-item<?= $isActivePreset ? ' active' : '' ?>">
                            <span class="radio-dot"></span>
                            <span><?= $e($pLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form action="<?= $e($catalogBasePath) ?>" method="get" class="custom-price-form">
                    <?php foreach ($currentFilters as $fk => $fv):
                        if (in_array($fk, ['price', 'min_price', 'max_price', 'page'], true)) continue;
                    ?>
                        <input type="hidden" name="<?= $e($fk) ?>" value="<?= $e($fv) ?>">
                    <?php endforeach; ?>
                    <div class="custom-price-inputs">
                        <input type="number" name="min_price" min="0" step="1000" placeholder="Từ ₫" value="<?= $minPrice !== null && empty($priceRange) ? $e((string) $minPrice) : '' ?>" aria-label="Giá tối thiểu">
                        <span>–</span>
                        <input type="number" name="max_price" min="0" step="1000" placeholder="Đến ₫" value="<?= $maxPrice !== null && empty($priceRange) ? $e((string) $maxPrice) : '' ?>" aria-label="Giá tối đa">
                    </div>
                    <button type="submit" class="secondary btn-apply-price">Áp dụng giá</button>
                </form>
            </details>

            <!-- Publishers -->
            <?php if (!empty($catalogSummary['publishers'])): ?>
                <details class="filter-accordion" open>
                    <summary>Nhà xuất bản / Thương hiệu</summary>
                    <ul class="cat-filter-list pub-list">
                        <?php foreach ($catalogSummary['publishers'] as $pubRow):
                            $pubName = $pubRow['name'];
                            $pubCount = (int) $pubRow['count'];
                            $isPubActive = ($publisher ?? '') === $pubName;
                            $pubHref = $isPubActive
                                ? $filterUrl([], ['publisher', 'page'])
                                : $filterUrl(['publisher' => $pubName], ['page']);
                        ?>
                            <li>
                                <a href="<?= $e($pubHref) ?>" class="<?= $isPubActive ? 'active' : '' ?>">
                                    <span><?= $e($pubName) ?></span>
                                    <span class="cat-count"><?= $pubCount ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        </aside>

        <!-- Main Results Area -->
        <section class="catalog-main-panel">
            <!-- Toolbar -->
            <div class="catalog-toolbar">
                <div class="toolbar-top-row">
                    <form action="<?= $e($catalogBasePath) ?>" method="get" class="catalog-inline-search">
                        <?php foreach ($currentFilters as $fk => $fv):
                            if (in_array($fk, ['q', 'page'], true)) continue;
                        ?>
                            <input type="hidden" name="<?= $e($fk) ?>" value="<?= $e($fv) ?>">
                        <?php endforeach; ?>
                        <input type="search" name="q" value="<?= $e($q) ?>" placeholder="<?= $isModelView ? 'Tìm Gundam, Nendoroid, Keeppley, mã SP...' : 'Tìm nhanh tên sách, tác giả, NXB, ISBN...' ?>" aria-label="Tìm trong danh mục">
                        <button type="submit">Lọc</button>
                    </form>

                    <div class="toolbar-right-controls">
                        <span class="result-summary">
                            <strong><?= $fromIdx ?>–<?= $toIdx ?></strong> / <?= number_format($totalProducts, 0, ',', '.') ?>
                        </span>

                        <form action="<?= $e($catalogBasePath) ?>" method="get" class="per-page-form">
                            <?php foreach ($currentFilters as $fk => $fv):
                                if (in_array($fk, ['per_page', 'page'], true)) continue;
                            ?>
                                <input type="hidden" name="<?= $e($fk) ?>" value="<?= $e($fv) ?>">
                            <?php endforeach; ?>
                            <select id="perPageSelect" name="per_page" onchange="this.form.submit()" aria-label="Số sản phẩm mỗi trang">
                                <?php foreach ([16, 24, 36] as $sz): ?>
                                    <option value="<?= $sz ?>"<?= ($perPage ?? 16) === $sz ? ' selected' : '' ?>><?= $sz ?> sp/trang</option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <div class="view-mode-switch" role="group" aria-label="Chế độ hiển thị">
                            <button type="button" class="view-btn active" data-view-mode="grid" aria-pressed="true" onclick="setCatalogView('grid')" title="Xem dạng lưới">⊞ Lưới</button>
                            <button type="button" class="view-btn" data-view-mode="list" aria-pressed="false" onclick="setCatalogView('list')" title="Xem dạng danh sách chi tiết">☰ Chi tiết</button>
                        </div>
                    </div>
                </div>

                <!-- Quick Sort Pills -->
                <div class="quick-sort-bar">
                    <span class="sort-label">Sắp xếp:</span>
                    <?php
                    $sortOptions = [
                        '' => 'Mới cập nhật',
                        'popular' => 'Bán chạy nhất',
                        'sale' => '⚡ Flash Sale Giờ Vàng',
                        'price' => 'Giá thấp → cao',
                        'price-desc' => 'Giá cao → thấp',
                        'title' => 'Tên A–Z',
                    ];
                    foreach ($sortOptions as $sKey => $sLabel):
                        $isSortActive = ($sort ?? '') === $sKey;
                        $sUrl = $sKey === ''
                            ? $filterUrl([], ['sort', 'page'])
                            : $filterUrl(['sort' => $sKey], ['page']);
                    ?>
                        <a href="<?= $e($sUrl) ?>" class="sort-pill<?= $isSortActive ? ' active' : '' ?>"><?= $e($sLabel) ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Subcategory / Topic Quick Tags -->
                <div class="quick-subtag-bar" aria-label="Chủ đề nổi bật">
                    <span class="sort-label">Chủ đề:</span>
                    <?php foreach ($subtagsList as $tagLabel):
                        $isTagActive = ($subtag ?? '') === $tagLabel;
                        $tagUrl = $isTagActive ? $filterUrl([], ['subtag', 'page']) : $filterUrl(['subtag' => $tagLabel], ['page']);
                    ?>
                        <a href="<?= $e($tagUrl) ?>" class="subtag-pill<?= $isTagActive ? ' active' : '' ?>"><?= $e($tagLabel) ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Active Filter Chips -->
                <?php if ($hasActiveFilters): ?>
                    <div class="active-chips-bar">
                        <span class="chips-label">Đang lọc:</span>
                        <?php if ($q): ?>
                            <a href="<?= $e($filterUrl([], ['q', 'page'])) ?>" class="filter-chip">Từ khóa: "<?= $e($q) ?>" <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!$isModelView && $category): ?>
                            <a href="<?= $e($filterUrl([], ['category', 'page', 'publisher'])) ?>" class="filter-chip"><?= $e($category) ?> <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($priceRange)): ?>
                            <a href="<?= $e($filterUrl([], ['price', 'page'])) ?>" class="filter-chip"><?= $e($presets[$priceRange] ?? $priceRange) ?> <span>×</span></a>
                        <?php elseif ($minPrice !== null || $maxPrice !== null): ?>
                            <a href="<?= $e($filterUrl([], ['min_price', 'max_price', 'page'])) ?>" class="filter-chip">
                                <?= $minPrice !== null ? $money($minPrice) : '0 ₫' ?> – <?= $maxPrice !== null ? $money($maxPrice) : '∞' ?> <span>×</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($discountOnly)): ?>
                            <a href="<?= $e($filterUrl([], ['discount', 'page'])) ?>" class="filter-chip">Đang giảm giá <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($inStockOnly)): ?>
                            <a href="<?= $e($filterUrl([], ['in_stock', 'page'])) ?>" class="filter-chip">Còn hàng <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($publisher)): ?>
                            <a href="<?= $e($filterUrl([], ['publisher', 'page'])) ?>" class="filter-chip">NXB: <?= $e($publisher) ?> <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($authorFilter)): ?>
                            <a href="<?= $e($filterUrl([], ['author', 'page'])) ?>" class="filter-chip">Tác giả: <?= $e($authorFilter) ?> <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($subtag)): ?>
                            <a href="<?= $e($filterUrl([], ['subtag', 'page'])) ?>" class="filter-chip">Chủ đề: <?= $e($subtag) ?> <span>×</span></a>
                        <?php endif; ?>
                        <?php if (!empty($collection) && isset($collectionPresets[$collection])): ?>
                            <a href="<?= $e($filterUrl([], ['collection', 'page'])) ?>" class="filter-chip"><?= $e($collectionPresets[$collection]) ?> <span>×</span></a>
                        <?php endif; ?>
                        <a href="<?= $e($catalogBasePath) ?>" class="chip-clear-all">Xóa tất cả</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$books): ?>
                <div class="catalog-empty-state">
                    <div class="empty-emoji">📭</div>
                    <h3>Không tìm thấy sản phẩm phù hợp</h3>
                    <p>Hãy thử đổi từ khóa tìm kiếm, mở rộng khoảng giá hoặc xóa bớt bộ lọc đang chọn.</p>
                    <a href="<?= $e($catalogBasePath) ?>" class="button">Xem tất cả <?= number_format($isModelView ? ($catalogSummary['toyCount'] ?? 0) : ($catalogSummary['totalAll'] ?? 0), 0, ',', '.') ?> <?= $isModelView ? 'mẫu MÔ HÌNH' : 'đầu sách' ?></a>
                    <h3>Gợi ý bán chạy</h3>
                    <?php foreach (array_slice($this->catalog->browse('', $isModelView ? Catalog::TOY_CATEGORY : '', 'popular')['books'], 0, 4) as $pick): ?>
                        <a class="popular-pick" href="/books/<?= $e($pick['id']) ?>"><?= $e($pick['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="book-grid catalog-grid" id="catalogBookGrid">
                    <?php
                    $catalogDetailed = true;
                    foreach ($books as $cardIdx => $book) {
                        $cardEager = ($cardIdx < 4);
                        require __DIR__ . '/book-card.php';
                    }
                    $cardEager = false;
                    ?>
                </div>
            <?php endif; ?>

            <?php if ($pages > 1): ?>
                <nav class="pagination catalog-pagination" aria-label="Phân trang">
                    <div class="page-summary">Trang <strong><?= $page ?></strong> / <?= $pages ?> · Tổng <?= number_format($totalProducts, 0, ',', '.') ?> sản phẩm</div>
                    <div class="page-links">
                        <?php if ($page > 1): ?>
                            <a href="<?= $e($filterUrl(['page' => 1])) ?>" title="Trang đầu">«</a>
                            <a href="<?= $e($filterUrl(['page' => $page - 1])) ?>" title="Trang trước">‹ Trước</a>
                        <?php endif; ?>
                        <?php for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++): ?>
                            <a href="<?= $e($filterUrl(['page' => $number])) ?>"<?= $page === $number ? ' aria-current="page"' : '' ?>><?= $number ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?>
                            <a href="<?= $e($filterUrl(['page' => $page + 1])) ?>" title="Trang sau">Sau ›</a>
                            <a href="<?= $e($filterUrl(['page' => $pages])) ?>" title="Trang cuối">»</a>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </section>
    </div>

    <!-- Quick View Modal -->
    <div class="qv-overlay" id="bookQuickViewModal" onclick="if (event.target === this) closeBookQuickView()" aria-hidden="true">
        <div class="qv-dialog" role="dialog" aria-modal="true" aria-labelledby="qvTitle">
            <button type="button" class="qv-close" onclick="closeBookQuickView()" aria-label="Đóng xem nhanh">&times;</button>
            <div class="qv-grid">
                <div class="qv-cover-col">
                    <span class="discount qv-discount" id="qvDiscount" hidden></span>
                    <img id="qvCoverImg" src="" alt="" width="240" height="336" decoding="async">
                </div>
                <div class="qv-info-col">
                    <div class="qv-badges">
                        <span class="tag-cat" id="qvCategory"></span>
                        <span class="tag-status" id="qvStockBadge"></span>
                    </div>
                    <h2 id="qvTitle"></h2>
                    <div class="qv-meta-grid">
                        <div><span>Tác giả</span><strong id="qvAuthor"></strong></div>
                        <div><span>Nhà xuất bản</span><strong id="qvPublisher"></strong></div>
                        <div><span>Mã ISBN</span><code id="qvIsbn"></code></div>
                        <div><span>Lượt bán</span><strong id="qvSold"></strong></div>
                    </div>
                    <div class="qv-price-row">
                        <span class="qv-price" id="qvPrice"></span>
                        <del class="qv-orig" id="qvOrigPrice" hidden></del>
                        <span class="qv-save" id="qvSavings" hidden></span>
                    </div>
                    <p class="qv-desc" id="qvDesc"></p>

                    <div class="qv-actions">
                        <form action="/cart" method="post" id="qvCartForm" class="qv-cart-form">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="book" id="qvBookId" value="">
                            <div class="qv-qty-wrap">
                                <label for="qvQtyInput">Số lượng</label>
                                <input type="number" id="qvQtyInput" name="quantity" value="1" min="1" max="99">
                            </div>
                            <button type="submit" id="qvAddBtn" class="qv-submit-btn">Thêm vào giỏ hàng</button>
                        </form>
                        <a href="#" id="qvFullLink" class="qv-full-link">Xem chi tiết đầy đủ →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function toggleCatalogSidebar(btn) {
        const sidebar = document.getElementById('catalogSidebar');
        if (!sidebar) return;
        const isOpen = sidebar.classList.toggle('open');
        if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function setCatalogView(mode) {
        const grid = document.getElementById('catalogBookGrid');
        if (!grid) return;
        const isList = mode === 'list';
        grid.classList.toggle('is-list-view', isList);
        document.querySelectorAll('.view-btn').forEach(btn => {
            const active = btn.dataset.viewMode === mode;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        try {
            localStorage.setItem('sachhay_catalog_view', mode);
        } catch (e) {}
    }
    (function () {
        try {
            const saved = localStorage.getItem('sachhay_catalog_view');
            if (saved === 'list') setCatalogView('list');
        } catch (e) {}
    })();

    let lastQuickViewTrigger = null;

    function openBookQuickView(btn) {
        const raw = btn.getAttribute('data-quick-view');
        if (!raw) return;
        lastQuickViewTrigger = btn;
        const d = JSON.parse(raw);
        document.getElementById('qvTitle').textContent = d.title || '';
        const img = document.getElementById('qvCoverImg');
        img.src = d.cover || '';
        img.alt = d.title || '';
        document.getElementById('qvCategory').textContent = d.category || 'Sách Hay';
        document.getElementById('qvAuthor').textContent = d.author || 'Đang cập nhật';
        document.getElementById('qvPublisher').textContent = d.publisher || 'Đang cập nhật';
        document.getElementById('qvIsbn').textContent = d.isbn || '—';
        document.getElementById('qvSold').textContent = (d.soldCount || 0).toLocaleString('vi-VN') + ' lượt';
        document.getElementById('qvDesc').textContent = d.description || '';
        document.getElementById('qvPrice').textContent = d.priceFormatted || '';
        document.getElementById('qvBookId').value = d.id || '';
        document.getElementById('qvFullLink').href = '/books/' + encodeURIComponent(d.id || '');

        const discEl = document.getElementById('qvDiscount');
        const origEl = document.getElementById('qvOrigPrice');
        const saveEl = document.getElementById('qvSavings');
        if (d.discount > 0) {
            discEl.textContent = '-' + d.discount + '%';
            discEl.hidden = false;
            origEl.textContent = d.originalFormatted;
            origEl.hidden = false;
            saveEl.textContent = 'Tiết kiệm ' + d.savingsFormatted;
            saveEl.hidden = false;
        } else {
            discEl.hidden = true;
            origEl.hidden = true;
            saveEl.hidden = true;
        }

        const stockEl = document.getElementById('qvStockBadge');
        const addBtn = document.getElementById('qvAddBtn');
        const qtyInput = document.getElementById('qvQtyInput');
        if (d.stock > 0) {
            stockEl.textContent = 'Còn ' + d.stock + ' sản phẩm';
            stockEl.className = 'tag-status in';
            addBtn.disabled = false;
            addBtn.textContent = 'Thêm vào giỏ hàng';
            qtyInput.max = Math.min(99, d.stock);
            qtyInput.value = 1;
        } else {
            stockEl.textContent = 'Tạm hết hàng';
            stockEl.className = 'tag-status out';
            addBtn.disabled = true;
            addBtn.textContent = 'Tạm hết hàng';
        }

        const modal = document.getElementById('bookQuickViewModal');
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        const dialog = modal.querySelector('.qv-dialog');
        if (dialog) dialog.scrollTop = 0;
        const closeBtn = modal.querySelector('.qv-close');
        if (closeBtn) setTimeout(() => closeBtn.focus(), 30);
    }

    function closeBookQuickView() {
        const modal = document.getElementById('bookQuickViewModal');
        if (!modal || !modal.classList.contains('open')) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (lastQuickViewTrigger && typeof lastQuickViewTrigger.focus === 'function') {
            lastQuickViewTrigger.focus({ preventScroll: true });
        }
        lastQuickViewTrigger = null;
    }

    document.addEventListener('keydown', (e) => {
        const modal = document.getElementById('bookQuickViewModal');
        if (!modal || !modal.classList.contains('open')) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeBookQuickView();
            return;
        }
        if (e.key === 'Tab') {
            const focusables = Array.from(modal.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled)'));
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });
    </script>
<?php endif; ?>