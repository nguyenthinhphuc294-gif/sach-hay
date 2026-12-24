<?php
/**
 * 404 — Trang không tìm thấy đường dẫn trên Nhà sách Sách Hay.
 * Biến truyền từ PageController::abortNotFound():
 * - string $requestPath
 * - list<array{label:string,url:string}> $quickCategories
 * - list<array<string,mixed>> $popularBooks
 */
$reqPath = (string) ($requestPath ?? '/');
$cats = is_array($quickCategories ?? null) ? $quickCategories : [];
$books = is_array($popularBooks ?? null) ? $popularBooks : [];
?>
<section class="wrap page-404" aria-labelledby="page404Title">
    <div class="panel p404-hero">
        <div class="p404-badge" aria-hidden="true">404</div>
        <h1 id="page404Title">Không tìm thấy trang bạn yêu cầu</h1>
        <p class="p404-desc">
            Đường dẫn <code><?= $e($reqPath) ?></code> không tồn tại hoặc đã được di chuyển sang kệ sách khác.
        </p>

        <form class="p404-search" action="/books" method="get" role="search" aria-label="Tìm sách trong kho">
            <label for="p404SearchInput" class="sr-only">Tìm tên sách, tác giả hoặc ISBN</label>
            <input type="search" id="p404SearchInput" name="q" maxlength="100" placeholder="Tìm tên sách, tác giả, manga..." autocomplete="off">
            <button type="submit">Tìm sách</button>
        </form>

        <div class="p404-actions">
            <a href="/" class="button">Về trang chủ</a>
            <a href="/books" class="button light">Xem toàn bộ tủ sách</a>
            <a href="/cafe" class="button light">Café Vườn Kính 6F</a>
        </div>

        <?php if ($cats !== []): ?>
            <div class="p404-cats" aria-label="Danh mục nổi bật">
                <?php foreach ($cats as $cat): ?>
                    <a href="<?= $e((string) ($cat['url'] ?? '/books')) ?>" class="p404-cat-pill">
                        <?= $e((string) ($cat['label'] ?? '')) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($books !== []): ?>
        <section class="panel p404-popular" aria-labelledby="p404PopularHeading">
            <div class="section-head">
                <h2 id="p404PopularHeading">Có thể bạn đang tìm những tựa sách này</h2>
                <a href="/books?sort=popular" class="link-inline-btn">Xem thêm →</a>
            </div>
            <div class="p404-grid">
                <?php foreach ($books as $b):
                    $id = (string) ($b['id'] ?? '');
                    if ($id === '') continue;
                    $titleText = (string) ($b['title'] ?? 'Sách hay');
                    $cover = (string) ($b['cover_path'] ?? '/cover-placeholder.svg');
                    if ($cover === '') $cover = '/cover-placeholder.svg';
                    $priceVal = (int) ($b['price'] ?? 0);
                ?>
                    <a href="/books/<?= $e(rawurlencode($id)) ?>" class="book-card p404-book-card">
                        <div class="p404-thumb">
                            <img src="<?= $e($cover) ?>" alt="<?= $e($titleText) ?>" width="180" height="240" loading="lazy">
                        </div>
                        <div class="p404-book-meta">
                            <strong class="p404-book-title"><?= $e($titleText) ?></strong>
                            <span class="p404-book-price"><?= $priceVal > 0 ? $money($priceVal) : 'Liên hệ' ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</section>
