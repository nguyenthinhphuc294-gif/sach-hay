<?php
$scenes = $animeScenes ?? [];
$books = $animeBooks ?? [];
$counts = ['all' => count($scenes)];
foreach ($scenes as $sc) {
    $k = (string) ($sc['seriesKey'] ?? 'other');
    $counts[$k] = ($counts[$k] ?? 0) + 1;
}
$filters = [
    ['key' => 'all', 'label' => 'Tất cả', 'count' => $counts['all']],
    ['key' => 'conan', 'label' => 'Thám Tử Conan', 'count' => $counts['conan'] ?? 1],
    ['key' => 'doraemon', 'label' => 'Doraemon', 'count' => $counts['doraemon'] ?? 1],
    ['key' => 'dragon-ball', 'label' => '7 Viên Ngọc Rồng', 'count' => $counts['dragon-ball'] ?? 1],
    ['key' => 'one-piece', 'label' => 'One Piece', 'count' => $counts['one-piece'] ?? 1],
    ['key' => 'naruto', 'label' => 'Naruto', 'count' => $counts['naruto'] ?? 1],
    ['key' => 'shingeki', 'label' => 'Đại Chiến Titan', 'count' => $counts['shingeki'] ?? 1],
    ['key' => 'arena', 'label' => 'Đấu Trường', 'count' => $counts['arena'] ?? 1],
    ['key' => 'jjk-ds', 'label' => 'Chú Thuật & Tử Thần', 'count' => $counts['jjk-ds'] ?? 2],
];
?>
<div class="alhub-shell">
    <div class="alhub-glow" aria-hidden="true"></div>

    <header class="alhub-top">
        <div class="alhub-container alhub-top-row">
            <a href="/" class="alhub-back-store">← Nhà sách Phúc Thịnh</a>
            <div class="alhub-top-actions">
                <a href="/danh-muc/manga-comic" class="alhub-top-link">Tủ sách Manga NXB</a>
                <a href="/cart" class="alhub-cart-pill">Giỏ hàng <span data-hub-cart-count><?= (int) ($cartCount ?? 0) ?></span></a>
            </div>
        </div>
    </header>

    <main class="alhub-container">
        <section class="alhub-hero">
            <p class="alhub-kicker">PHÚC THỊNH INTERACTIVE ARCHIVE · 9 THẾ GIỚI SỐNG</p>
            <h1 class="alhub-title">ANIME LAB</h1>
            <p class="alhub-sub">Chín không gian truyện tranh tương tác sắc nét: phá án phòng kín cùng Conan, mở Cánh Cửa Thần Kỳ Doraemon, dò 7 Viên Ngọc Rồng triệu hồi Shenron, căng buồm One Piece, Naruto Tiên Nhân Thuật và Đại Chiến Titan.</p>

            <nav class="alhub-filters" aria-label="Bộ lọc bộ truyện">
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

        <section id="scenes" class="alhub-bento" aria-label="Danh sách không gian tương tác">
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
                    <span class="alhub-enter-cta">Bước vào <span>→</span></span>
                </div>
            </a>
            <?php endforeach; ?>
        </section>

        <section class="alhub-shelf" aria-label="Ấn bản Manga chính hãng đang có sẵn">
            <div class="alhub-shelf-head">
                <div>
                    <span class="alhub-kicker">ẤN BẢN GIẤY NXB KIM ĐỒNG &amp; NXB TRẺ</span>
                    <h2>Sưu Tầm Tập Truyện Thật Từ Các Thế Giới</h2>
                </div>
                <a href="/danh-muc/manga-comic" class="alhub-view-all">Xem trọn bộ 63 tập Manga →</a>
            </div>

            <div class="alhub-book-grid">
                <?php foreach (array_slice($books, 0, 12) as $b): ?>
                <article class="alhub-book-card">
                    <a href="<?= $e($b['url']) ?>" class="alhub-book-thumb">
                        <img src="<?= $e($b['cover']) ?>" alt="<?= $e($b['title']) ?>" loading="lazy">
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
    </main>

    <footer class="alhub-footer">
        <div class="alhub-container alhub-footer-row">
            <span>Anime Lab · Vũ Trụ Manga Tương Tác Nhà Sách Phúc Thịnh</span>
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
