<?php
$scenes = $animeScenes ?? [];
$seriesShelves = $animeSeriesShelves ?? [];

$totalMangaCount = count($animeBooks ?? []);

$clips = array_column($scenes, 'previewVideo', 'seriesKey');
$clips['dragon-ball-super'] = '/anime-lab/worlds/dragonball/hero-2.mp4';
$clips['doraemon-long'] = '/anime-lab/worlds/doraemon/hero-2.mp4';
$trailers = require __DIR__.'/../Models/manga-trailers.php';
$shelfBookCounts = [];
foreach ($seriesShelves as $sh) {
    $family = ['dragon-ball-super'=>'dragon-ball','doraemon-long'=>'doraemon'][$sh['key']] ?? $sh['key'];
    $shelfBookCounts[$family] = ($shelfBookCounts[$family] ?? 0) + count($sh['books']);
}

$filters = [
    ['key' => 'all', 'label' => 'Tất cả bộ truyện', 'count' => count($seriesShelves)],
    ['key' => 'conan', 'label' => 'Thám Tử Conan', 'count' => $shelfBookCounts['conan'] ?? 0],
    ['key' => 'doraemon', 'label' => 'Doraemon', 'count' => $shelfBookCounts['doraemon'] ?? 0],
    ['key' => 'dragon-ball', 'label' => '7 Viên Ngọc Rồng', 'count' => $shelfBookCounts['dragon-ball'] ?? 0],
    ['key' => 'one-piece', 'label' => 'One Piece', 'count' => $shelfBookCounts['one-piece'] ?? 0],
    ['key' => 'naruto', 'label' => 'Naruto', 'count' => $shelfBookCounts['naruto'] ?? 0],
    ['key' => 'shingeki', 'label' => 'Đại Chiến Titan', 'count' => $shelfBookCounts['shingeki'] ?? 0],
    ['key' => 'jujutsu', 'label' => 'Chú Thuật Hồi Chiến', 'count' => $shelfBookCounts['jujutsu'] ?? 0],
    ['key' => 'demon-slayer', 'label' => 'Thanh Gươm Diệt Quỷ', 'count' => $shelfBookCounts['demon-slayer'] ?? 0],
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
            <p class="alhub-sub"><?= count($seriesShelves) ?> bộ truyện · <?= $totalMangaCount ?> tập. Tìm theo tên bộ, tác giả hoặc chọn một thế giới bên dưới.</p>

            <div class="series-picker">
                <input type="search" id="findSeries" aria-label="Tìm bộ truyện hoặc tác giả" placeholder="Tìm bộ truyện hoặc tác giả…">
                <select id="pickSeries" aria-label="Chọn kệ truyện">
                    <option value="all">Tất cả <?= count($seriesShelves) ?> bộ truyện</option>
                    <?php foreach ($seriesShelves as $sh): ?>
                    <option value="<?= $e($sh['key']) ?>"><?= $e(str_replace('Tủ Truyện ', '', $sh['title'])) ?> (<?= count($sh['books']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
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

        <p id="noSeries" role="status" hidden>Không tìm thấy bộ truyện phù hợp.</p>
        <div id="tu-truyen-theo-bo" class="alhub-series-groups">
            <?php foreach ($seriesShelves as $sh): ?>
            <section class="alhub-shelf" data-shelf-series="<?= $e($sh['key']) ?>" aria-label="<?= $e($sh['title']) ?>">
                <div class="alhub-shelf-head">
                    <div>
                        <span class="alhub-kicker"><?= $e($sh['publisher']) ?> · <?= count($sh['books']) ?> TẬP</span>
                        <h2><?= $e($sh['title']) ?></h2>
                    </div>
                    <?php if ($sh['worldUrl']): ?><a href="<?= $e($sh['worldUrl']) ?>" class="alhub-view-all">Vào trang riêng bộ này →</a><?php endif; ?>
                </div>

                <?php $clip = $clips[$sh['key']] ?? ''; $yt = $trailers[$sh['key']] ?? ''; ?>
                <?php if ($clip || $yt): ?>
                <div class="shelf-cinema" data-clip="<?= $e($clip) ?>" data-yt="<?= $e($yt) ?>" data-name="<?= $e($sh['title']) ?>">
                    <div class="shelf-screen">
                        <img loading="lazy" alt="" src="<?= $e($yt ? "https://i.ytimg.com/vi/$yt/hqdefault.jpg" : $sh['books'][0]['cover']) ?>">
                    </div>
                    <div class="shelf-actions">
                        <button type="button">Phát video</button>
                        <?php if ($yt): ?><a href="https://www.youtube.com/watch?v=<?= $e($yt) ?>" target="_blank" rel="noopener">Mở YouTube ↗</a><?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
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
