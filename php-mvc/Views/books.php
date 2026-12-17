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

    $subtagsList = Catalog::categorySubtags((string) ($isModelView ? Catalog::TOY_CATEGORY : ($category ?? '')));
    if ($isModelView) {
        foreach ($seriesPicks as $series => $picks) {
            if (isset($picks['model'])) $subtagsList[] = $series;
        }
    }
    $hasActiveFilters = !empty($q) || (!$isModelView && !empty($category)) || !empty($priceRange) || $minPrice !== null || $maxPrice !== null || !empty($discountOnly) || !empty($inStockOnly) || !empty($publisher) || !empty($authorFilter) || !empty($subtag) || !empty($collection);
    $totalProducts = (int) ($total ?? count($books));
    $fromIdx = (int) ($from ?? ($books ? 1 : 0));
    $toIdx = (int) ($to ?? count($books));
    ?>

    <?php require __DIR__ . '/catalog-showcase.php'; ?>

    <div class="catalog-layout-pro">
        <button type="button" class="mobile-filter-toggle" id="mobileFilterToggle" aria-expanded="false" aria-controls="catalogSidebar" onclick="toggleCatalogSidebar(this)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 7h4m5 0h9M3 17h9m5 0h4"/><circle cx="9.5" cy="7" r="2.5"/><circle cx="14.5" cy="17" r="2.5"/></svg> Bộ lọc &amp; Danh mục <?= $hasActiveFilters ? '<span class="filter-dot"></span>' : '' ?>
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
                    $presets = ['' => 'Tất cả mức giá'] + array_map(static fn($preset) => $preset[0], $presets);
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
                    <summary><?= $isModelView ? 'Thương hiệu' : 'Nhà xuất bản / Thương hiệu' ?></summary>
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
                        <input type="search" name="q" value="<?= $e($q) ?>" placeholder="<?= $isModelView ? 'Tên hoặc thương hiệu' : 'Tên, tác giả, ISBN' ?>" aria-label="Tìm trong danh mục">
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
                                <?php foreach ([12, 16, 24, 36] as $sz): ?>
                                    <option value="<?= $sz ?>"<?= ($perPage ?? 16) === $sz ? ' selected' : '' ?>><?= $sz ?> / trang</option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <div class="view-mode-switch" role="group" aria-label="Chế độ hiển thị">
                            <button type="button" class="view-btn active" data-view-mode="grid" aria-pressed="true" onclick="setCatalogView('grid')" title="Xem dạng lưới" aria-label="Lưới"><svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 2h6v6H2zM12 2h6v6h-6zM2 12h6v6H2zM12 12h6v6h-6z"/></svg><span>Lưới</span></button>
                            <button type="button" class="view-btn" data-view-mode="list" aria-pressed="false" onclick="setCatalogView('list')" title="Xem dạng danh sách chi tiết" aria-label="Chi tiết"><svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 4h2m2 0h12M2 10h2m2 0h12M2 16h2m2 0h12"/></svg><span>Chi tiết</span></button>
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
                        $tagFilters = ['subtag' => $tagLabel];
                        if (!$isModelView && $tagLabel === 'Gundam') $tagFilters['category'] = Catalog::TOY_CATEGORY;
                        $tagUrl = $isTagActive ? $filterUrl([], ['subtag', 'page']) : $filterUrl($tagFilters, ['page']);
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
                            <a href="<?= $e($filterUrl([], ['publisher', 'page'])) ?>" class="filter-chip"><?= $isModelView ? 'Thương hiệu' : 'NXB' ?>: <?= $e($publisher) ?> <span>×</span></a>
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
                    <?php foreach (array_slice($this->catalog->browse('', $isModelView ? Catalog::TOY_CATEGORY : '', 'popular', 1, ['inStock'=>true, 'excludeCategory'=>$isModelView ? '' : Catalog::TOY_CATEGORY])['books'], 0, 4) as $pick): ?>
                        <a class="popular-pick" href="/books/<?= $e($pick['id']) ?>"><?= $e($pick['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="book-grid catalog-grid" id="catalogBookGrid">
                    <?php
                    $catalogDetailed = true;
                    foreach ($books as $cardIdx => $book) {
                        $cardEager = ($cardIdx < ($showcase ? 2 : 4));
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