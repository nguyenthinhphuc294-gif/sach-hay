<?php
$scenes = $animeScenes ?? [];
$seriesShelves = $animeSeriesShelves ?? [];
$otherBooks = $animeOtherBooks ?? [];
$totalMangaCount = count($animeBooks ?? []);

$shelfBookCounts = [];
foreach ($seriesShelves as $sh) {
    $shelfBookCounts[$sh['key']] = count($sh['books']);
}

$filters = [
    ['key' => 'all', 'label' => 'Tất cả bộ truyện', 'count' => count($seriesShelves)],
    ['key' => 'conan', 'label' => 'Thám Tử Conan', 'count' => $shelfBookCounts['conan'] ?? 5],
    ['key' => 'doraemon', 'label' => 'Doraemon', 'count' => $shelfBookCounts['doraemon'] ?? 6],
    ['key' => 'dragon-ball', 'label' => '7 Viên Ngọc Rồng', 'count' => $shelfBookCounts['dragon-ball'] ?? 4],
    ['key' => 'one-piece', 'label' => 'One Piece', 'count' => $shelfBookCounts['one-piece'] ?? 4],
    ['key' => 'naruto', 'label' => 'Naruto', 'count' => $shelfBookCounts['naruto'] ?? 4],
    ['key' => 'shingeki', 'label' => 'Đại Chiến Titan', 'count' => $shelfBookCounts['shingeki'] ?? 4],
    ['key' => 'jujutsu', 'label' => 'Chú Thuật Hồi Chiến', 'count' => $shelfBookCounts['jujutsu'] ?? 4],
    ['key' => 'demon-slayer', 'label' => 'Thanh Gươm Diệt Quỷ', 'count' => $shelfBookCounts['demon-slayer'] ?? 4],
    ['key' => 'arena', 'label' => 'Đấu Trường', 'count' => 1],
];
?>
<div class="alhub-shell">
    <div class="alhub-glow" aria-hidden="true"></div>

    <header class="alhub-top">
        <div class="alhub-container alhub-top-row">
            <a href="/" class="alhub-back-store">← Nhà sách Phúc Thịnh</a>
            <div class="alhub-top-actions">
                <a href="#tu-truyen-theo-bo" class="alhub-top-link">Kệ truyện theo từng bộ</a>
                <a href="/danh-muc/manga-comic" class="alhub-top-link">Tủ sách Manga (<?= $totalMangaCount ?>)</a>
                <a href="/cart" class="alhub-cart-pill">Giỏ hàng <span data-hub-cart-count><?= (int) ($cartCount ?? 0) ?></span></a>
            </div>
        </div>
    </header>

    <main class="alhub-container">
        <section class="alhub-hero">
            <p class="alhub-kicker">PHÚC THỊNH MANGA SHOWCASE · PHÂN KHU RIÊNG TỪNG BỘ TRUYỆN</p>
            <h1 class="alhub-title">VŨ TRỤ MANGA</h1>
            <p class="alhub-sub">Chọn đúng bộ truyện yêu thích để thưởng thức không gian video 4K/1080p toàn màn hình và lướt xuống mua thẳng trọn bộ truyện giấy chính hãng — mỗi bộ truyện được xếp kệ riêng biệt, không pha trộn lẫn lộn.</p>

            <nav class="alhub-filters" aria-label="Chọn bộ truyện">
                <?php foreach ($filters as $idx => $f): ?>
                <button
                    type="button"
                    class="alhub-filter-pill<?= $idx === 0 ? ' is-active' : '' ?>"
                    data-hub-filter="<?= $e($f['key']) ?>"
                    aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
                >
                    <span><?= $e($f['label']) ?></span>
                    <b><?= (int) $f['count'] ?></b>
                </button>
                <?php endforeach; ?>
            </nav>
        </section>

        <section id="scenes" class="alhub-bento" aria-label="Không gian hình ảnh theo từng bộ truyện">
            <?php foreach ($scenes as $idx => $sc): ?>
            <a
                href="<?= $e($sc['url']) ?>"
                id="s-<?= $e($sc['slug']) ?>"
                class="alhub-tile <?= $sc['layout'] === 'wide' ? 'alhub-tile--wide' : 'alhub-tile--half' ?>"
                data-series="<?= $e($sc['seriesKey']) ?>"
                style="--tile-accent: <?= $e($sc['accent']) ?>;"
            >
                <div class="alhub-tile-media">
                    <img
                        src="<?= $e($sc['poster']) ?>"
                        alt="<?= $e($sc['title']) ?>"
                        class="alhub-tile-img"
                        loading="<?= $idx < 3 ? 'eager' : 'lazy' ?>"
                    >
                    <?php if (!empty($sc['previewVideo'])): ?>
                    <video
                        class="alhub-tile-video"
                        data-preview-src="<?= $e($sc['previewVideo']) ?>"
                        muted
                        loop
                        playsinline
                        preload="none"
                    ></video>
                    <?php endif; ?>
                    <div class="alhub-tile-shade"></div>
                </div>

                <div class="alhub-tile-top">
                    <span class="alhub-series-tag">
                        <i class="alhub-dot"></i>
                        <?= $e($sc['seriesLabel']) ?>
                    </span>
                    <span class="alhub-tech-badge"><?= $e($sc['badge']) ?></span>
                </div>

                <div class="alhub-tile-body">
                    <div class="alhub-tile-copy">
                        <h2><?= $e($sc['title']) ?></h2>
                        <p><?= $e($sc['subtitle']) ?></p>
                    </div>
                    <span class="alhub-enter-cta">Xem &amp; Mua bộ này <span>→</span></span>
                </div>
            </a>
            <?php endforeach; ?>
        </section>

        <div id="tu-truyen-theo-bo" class="alhub-series-groups">
            <?php foreach ($seriesShelves as $sh): ?>
            <section class="alhub-shelf" data-shelf-series="<?= $e($sh['key']) ?>" aria-label="<?= $e($sh['title']) ?>">
                <div class="alhub-shelf-head">
                    <div>
                        <span class="alhub-kicker"><?= $e($sh['publisher']) ?> · <?= count($sh['books']) ?> TẬP SẴN KHO</span>
                        <h2><?= $e($sh['title']) ?></h2>
                    </div>
                    <a href="<?= $e($sh['worldUrl']) ?>" class="alhub-view-all">Vào trang riêng bộ này →</a>
                </div>

                <div class="alhub-book-grid">
                    <?php foreach ($sh['books'] as $b): ?>
                    <article class="alhub-book-card">
                        <a href="<?= $e($b['url']) ?>" class="alhub-book-thumb">
                            <img src="<?= $e($b['cover']) ?>" alt="<?= $e($b['title']) ?>" loading="lazy" referrerpolicy="no-referrer">
                            <?php if ($b['discount'] > 0): ?>
                            <span class="alhub-sale-tag">-<?= (int) $b['discount'] ?>%</span>
                            <?php endif; ?>
                        </a>
                        <div class="alhub-book-info">
                            <span class="alhub-book-pub"><?= $e($b['publisher']) ?></span>
                            <a href="<?= $e($b['url']) ?>" class="alhub-book-name"><?= $e($b['title']) ?></a>
                            <div class="alhub-book-bottom">
                                <div>
                                    <strong class="alhub-book-price"><?= $e($b['priceFormatted']) ?></strong>
                                    <?php if ($b['originalFormatted'] !== ''): ?>
                                    <del class="alhub-book-orig"><?= $e($b['originalFormatted']) ?></del>
                                    <?php endif; ?>
                                </div>
                                <?php if ($b['inStock']): ?>
                                <button
                                    type="button"
                                    class="alhub-add-btn"
                                    data-hub-buy="<?= $e($b['id']) ?>"
                                >+ Giỏ</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endforeach; ?>

            <?php if ($otherBooks !== []): ?>
            <section class="alhub-shelf" data-shelf-series="other" aria-label="Các bộ Manga bản quyền khác">
                <div class="alhub-shelf-head">
                    <div>
                        <span class="alhub-kicker">TUYỂN TẬP MANGA BẢN QUYỀN KHÁC · SẮP XẾP THEO TÊN BỘ</span>
                        <h2>Spy x Family · Slam Dunk · Chainsaw Man · Blue Lock &amp; Bộ Khác</h2>
                    </div>
                    <a href="/danh-muc/manga-comic" class="alhub-view-all">Xem toàn bộ danh mục Manga →</a>
                </div>

                <div class="alhub-book-grid">
                    <?php foreach (array_slice($otherBooks, 0, 18) as $b): ?>
                    <article class="alhub-book-card">
                        <a href="<?= $e($b['url']) ?>" class="alhub-book-thumb">
                            <img src="<?= $e($b['cover']) ?>" alt="<?= $e($b['title']) ?>" loading="lazy" referrerpolicy="no-referrer">
                            <?php if ($b['discount'] > 0): ?>
                            <span class="alhub-sale-tag">-<?= (int) $b['discount'] ?>%</span>
                            <?php endif; ?>
                        </a>
                        <div class="alhub-book-info">
                            <span class="alhub-book-pub"><?= $e($b['publisher']) ?></span>
                            <a href="<?= $e($b['url']) ?>" class="alhub-book-name"><?= $e($b['title']) ?></a>
                            <div class="alhub-book-bottom">
                                <div>
                                    <strong class="alhub-book-price"><?= $e($b['priceFormatted']) ?></strong>
                                    <?php if ($b['originalFormatted'] !== ''): ?>
                                    <del class="alhub-book-orig"><?= $e($b['originalFormatted']) ?></del>
                                    <?php endif; ?>
                                </div>
                                <?php if ($b['inStock']): ?>
                                <button
                                    type="button"
                                    class="alhub-add-btn"
                                    data-hub-buy="<?= $e($b['id']) ?>"
                                >+ Giỏ</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <footer class="alhub-footer">
        <div class="alhub-container alhub-footer-row">
            <span>Vũ Trụ Manga · Phân Khu Riêng Theo Từng Bộ Truyện · Nhà Sách Phúc Thịnh</span>
            <div>
                <a href="/">Trang chủ Nhà sách</a>
                <span>·</span>
                <a href="/hoi-sach-online?fhs_campaign=homepageicon">Hội Sách Online</a>
                <span>·</span>
                <a href="/danh-muc/manga-comic">Danh mục Manga</a>
            </div>
        </div>
    </footer>
</div>
<script id="sachhay-hub-config" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= json_encode(['csrf' => $csrf ?? '', 'cartCount' => (int) ($cartCount ?? 0)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
