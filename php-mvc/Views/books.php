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
        'franchise' => $franchise ?? '',
        'collection' => $collection ?? '',
        'per_page' => ($perPage ?? 12) !== 12 ? (string) $perPage : '',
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
        if (!$isModelView && !empty($params['category'])) {
            $slug = Catalog::categoryToSlug((string) $params['category']);
            if ($slug !== null) {
                unset($params['category']);
                return '/danh-muc/' . $slug . ($params ? '?' . http_build_query($params) : '');
            }
        }
        return $catalogBasePath . ($params ? '?' . http_build_query($params) : '');
    };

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

    $isFlashSaleCatalog = (($sort ?? '') === 'sale');
    $saleTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $saleWindow = new DateTimeImmutable('tomorrow', $saleTimezone);
    $saleLeft = max(0, $saleWindow->getTimestamp() - time());
    $saleClockParts = [intdiv($saleLeft, 3600), intdiv($saleLeft % 3600, 60), $saleLeft % 60];

    $heroDesc = $isModelView
        ? $catDescriptions[Catalog::TOY_CATEGORY]
        : ($category && isset($catDescriptions[$category])
            ? $catDescriptions[$category]
            : 'Khám phá kho sách đa thể loại và văn phòng phẩm chính hãng — giao nhanh toàn quốc, freeship từ 250.000 ₫.');

    $collectionPresets = Catalog::collectionPresets();
    $subtagsList = Catalog::categorySubtags((string) ($isModelView ? Catalog::TOY_CATEGORY : ($category ?? '')));
    $hasActiveFilters = !empty($q) || (!$isModelView && !empty($category)) || !empty($priceRange) || $minPrice !== null || $maxPrice !== null || !empty($discountOnly) || !empty($inStockOnly) || !empty($publisher) || !empty($authorFilter) || !empty($subtag) || !empty($franchise) || !empty($collection);
    $activeFilterCount = count(array_filter([$q ?? '', !$isModelView ? ($category ?? '') : '', $priceRange ?? '', $minPrice !== null ? '1' : '', $discountOnly ? '1' : '', $inStockOnly ? '1' : '', $publisher ?? '', $authorFilter ?? '', $subtag ?? '', $franchise ?? '', $collection ?? '']));
    $totalProducts = (int) ($total ?? count($books));
    $fromIdx = (int) ($from ?? ($books ? 1 : 0));
    $toIdx = (int) ($to ?? count($books));
    $isAnimeHubScope = ($isModelView || ($category ?? '') === 'Manga - Comic');
    ?>

    <?php require __DIR__ . '/partials/catalog-header.php'; ?>
    <?php if (!empty($correctedQuery)): ?>
        <p role="status">Đang hiển thị kết quả gần đúng cho <strong><?= $e($correctedQuery) ?></strong> thay cho “<?= $e($q) ?>”.</p>
    <?php endif; ?>

    <?php if (($category ?? '') === 'Manga - Comic'):
        $franchisePills = Catalog::animeFranchisePills(false);
        $activeFranchise = (string) ($franchise ?? '');
    ?>
        <nav class="anime-franchise-hub" aria-label="Chọn nhanh bộ truyện Manga">
            <span class="anime-hub-label">Bộ truyện nổi bật:</span>
            <a href="<?= $e($filterUrl([], ['franchise', 'page'])) ?>" class="franchise-pill<?= $activeFranchise === '' ? ' is-active' : '' ?>">Tất cả</a>
            <?php foreach ($franchisePills as $fp):
                $isFpActive = ($activeFranchise === $fp['key']);
                $fpHref = $isFpActive ? $filterUrl([], ['franchise', 'page']) : $filterUrl(['franchise' => $fp['key']], ['page']);
            ?>
                <a href="<?= $e($fpHref) ?>" class="franchise-pill<?= $isFpActive ? ' is-active' : '' ?>"><?= $e($fp['label']) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <div class="catalog-layout-pro">
        <button type="button" class="mobile-filter-toggle" id="mobileFilterToggle" aria-expanded="false" aria-controls="catalogSidebar">
            Bộ lọc<?= $activeFilterCount > 0 ? ' (' . $activeFilterCount . ')' : '' ?> <?= $hasActiveFilters ? '<span class="filter-dot"></span>' : '' ?>
        </button>

        <div class="catalog-filter-backdrop" id="catalogFilterBackdrop" aria-hidden="true"></div>

        <!-- Sticky Scrollable Filter Sidebar / Mobile Bottom-Sheet -->
        <aside class="catalog-sidebar-pro" id="catalogSidebar" aria-label="Bộ lọc sản phẩm">
            <div class="sidebar-head-row">
                <h2><?= $isModelView ? 'Bộ lọc mô hình' : 'Bộ lọc' ?></h2>
                <div style="display:flex;align-items:center;gap:.45rem;">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= $e($catalogBasePath) ?>" class="btn-reset-filters">Đặt lại</a>
                    <?php endif; ?>
                    <button type="button" class="sidebar-close-mobile" data-action="close-catalog-filter" aria-label="Đóng bộ lọc">Đóng ×</button>
                </div>
            </div>

            <?php if ($isModelView): ?>
                <details class="filter-accordion" open>
                    <summary>Khu vực mua sắm</summary>
                    <ul class="cat-filter-list">
                        <li>
                            <a href="/mo-hinh" class="active">
                                <span class="cat-label">Tất cả MÔ HÌNH</span>
                                <span class="cat-count"><?= number_format($catalogSummary['toyCount'] ?? $totalProducts, 0, ',', '.') ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="/books">
                                <span class="cat-label">Tất cả sách</span>
                                <span class="cat-count"><?= number_format($catalogSummary['totalAll'] ?? 0, 0, ',', '.') ?></span>
                            </a>
                        </li>
                    </ul>
                </details>
            <?php else: ?>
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
                <div class="sidebar-model-box">
                    <a href="/hoi-sach-online?fhs_campaign=homepageicon" class="sidebar-model-link">
                        <span class="cat-label"><strong>Hội Sách Online &amp; Vòng Quay</strong></span>
                        <span class="cat-count">100K</span>
                    </a>
                </div>
            <?php endif; ?>

            <!-- Tình trạng kho & Khuyến mãi -->
            <details class="filter-accordion" open>
                <summary>Tình trạng &amp; Ưu đãi</summary>
                <div class="price-presets">
                    <?php
                    $stockHref = !empty($inStockOnly) ? $filterUrl([], ['in_stock', 'page']) : $filterUrl(['in_stock' => '1'], ['page']);
                    $discHref = !empty($discountOnly) ? $filterUrl([], ['discount', 'page']) : $filterUrl(['discount' => '1'], ['page']);
                    ?>
                    <a href="<?= $e($stockHref) ?>" class="price-preset-item<?= !empty($inStockOnly) ? ' active' : '' ?>">
                        <span class="radio-dot"></span>
                        <span>✓ Còn hàng sẵn kho (<?= number_format($catalogSummary['inStockCount'] ?? 0, 0, ',', '.') ?>)</span>
                    </a>
                    <a href="<?= $e($discHref) ?>" class="price-preset-item<?= !empty($discountOnly) ? ' active' : '' ?>">
                        <span class="radio-dot"></span>
                        <span>Đang giảm giá (<?= number_format($catalogSummary['saleCount'] ?? 0, 0, ',', '.') ?>)</span>
                    </a>
                </div>
            </details>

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

            <button type="button" class="sidebar-apply-mobile" data-action="close-catalog-filter">
                Xem <?= number_format($totalProducts, 0, ',', '.') ?> sản phẩm
            </button>
        </aside>

        <!-- Main Results Area -->
        <section class="catalog-main-panel">
            <?php $autoFind = !$isModelView && !$totalProducts && isset($currentFilters['q'])
                && !array_diff(array_keys($currentFilters), ['q', 'per_page']); ?>
            <details class="shelf-finder"<?= $autoFind ? ' open' : '' ?>>
                <summary>Gợi ý sách theo sở thích và ngân sách</summary>
            <div class="cat-ai-finder"  id="catalogAiFinder" data-category="<?= $e($category ?? '') ?>"
                 data-search="<?= $autoFind ? $e($q) : '' ?>">
                <div class="cat-ai-top">
                    <span class="cat-ai-badge">Tìm với AI</span>
                    <div class="cat-ai-DynamicChips">
                        <button type="button" class="cat-ai-chip" data-ai-finder-prompt="Gợi ý sách chữa lành tâm hồn, nhẹ nhàng dễ đọc dưới 100k">Chữa lành dưới 100K</button>
                        <button type="button" class="cat-ai-chip" data-ai-finder-prompt="Gợi ý quà tặng và sách Giáng Sinh ấm áp ý nghĩa">Quà Giáng Sinh</button>
                        <button type="button" class="cat-ai-chip" data-ai-finder-prompt="Gợi ý truyện Manga hoặc tiểu thuyết phiêu lưu kịch tính bán chạy nhất">Truyện kịch tính</button>
                    </div>
                </div>
                <form class="cat-ai-form" id="catalogAiFinderForm" novalidate>
                    <input type="text" id="catalogAiFinderInput" maxlength="240" autocomplete="off" aria-label="Mô tả cuốn sách bạn muốn AI tìm giúp" placeholder="Ví dụ: Truyện trinh thám dưới 150.000đ">
                    <button type="submit" id="catalogAiFinderBtn">Gợi ý sách</button>
                </form>
                <div class="cat-ai-result" id="catalogAiFinderResult" aria-live="polite" hidden>
                    <div class="cat-ai-res-head">
                        <strong>Sách gợi ý</strong>
                        <button type="button" class="cat-ai-close" id="catalogAiFinderClose" aria-label="Đóng gợi ý AI">×</button>
                    </div>
                    <div class="cat-ai-text" id="catalogAiFinderText"></div>
                    <div class="cat-ai-cards" id="catalogAiFinderCards"></div>
                </div>
            </div>
            </details>

            <div class="catalog-toolbar">
                <div class="toolbar-top-row">
                    <form action="<?= $e($catalogBasePath) ?>" method="get" class="catalog-inline-search">
                        <?php foreach ($currentFilters as $fk => $fv):
                            if (in_array($fk, ['q', 'page'], true)) continue;
                        ?>
                            <input type="hidden" name="<?= $e($fk) ?>" value="<?= $e($fv) ?>">
                        <?php endforeach; ?>
                        <input type="search" name="q" value="<?= $e($q) ?>" placeholder="<?= $isModelView ? 'Tìm Gundam, Nendoroid, Keeppley, mã SP...' : 'Tên sách, tác giả hoặc ISBN' ?>" aria-label="Tìm trong danh mục">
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
                            <select id="perPageSelect" name="per_page" aria-label="Số sản phẩm mỗi trang">
                                <?php foreach ([12, 16, 24, 36] as $sz): ?>
                                    <option value="<?= $sz ?>"<?= ($perPage ?? 12) === $sz ? ' selected' : '' ?>><?= $sz ?> sp/trang</option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <div class="view-mode-switch" role="group" aria-label="Chế độ hiển thị">
                            <button type="button" class="view-btn active" data-view-mode="grid" aria-pressed="true" title="Xem dạng lưới">⊞ Lưới</button>
                            <button type="button" class="view-btn" data-view-mode="list" aria-pressed="false" title="Xem dạng danh sách chi tiết">Chi tiết</button>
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
                        'sale' => 'Đang giảm giá',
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
                        <?php if (!empty($franchise)): ?>
                            <a href="<?= $e($filterUrl([], ['franchise', 'page'])) ?>" class="filter-chip">Vũ trụ: <?= $e($franchise) ?> <span>×</span></a>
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
                    <div class="empty-emoji"></div>
                    <h3>Không tìm thấy sản phẩm phù hợp</h3>
                    <p>Hãy thử đổi từ khóa tìm kiếm, mở rộng khoảng giá hoặc xóa bớt bộ lọc đang chọn.</p>
                    <a href="<?= $e($catalogBasePath) ?>" class="button">Xem tất cả <?= number_format($isModelView ? ($catalogSummary['toyCount'] ?? 0) : ($catalogSummary['totalAll'] ?? 0), 0, ',', '.') ?> <?= $isModelView ? 'mẫu MÔ HÌNH' : 'đầu sách' ?></a>
                    <?php if (!empty($emptyPicks)): ?>
                        <h3>Gợi ý bán chạy</h3>
                        <?php foreach ($emptyPicks as $pick): ?>
                            <a class="popular-pick" href="/books/<?= $e($pick['id']) ?>"><?= $e($pick['title']) ?></a>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
    <div class="qv-overlay" id="bookQuickViewModal" aria-hidden="true">
        <div class="qv-dialog" role="dialog" aria-modal="true" aria-labelledby="qvTitle">
            <button type="button" class="qv-close" data-action="close-quick-view" aria-label="Đóng xem nhanh">&times;</button>
            <div class="qv-grid">
                <div class="qv-cover-col">
                    <span class="discount qv-discount" id="qvDiscount" hidden></span>
                    <img id="qvCoverImg" src="/cover-placeholder.svg" alt="" width="240" height="336" decoding="async">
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
                        <a href="/books" id="qvFullLink" class="qv-full-link">Xem chi tiết đầy đủ →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
