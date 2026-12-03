<?php
$booksList = $wishlistBooks ?? [];
?>
<div class="wishlist-portal-wrap">
    <section class="wishlist-hero-panel">
        <div class="wishlist-hero-copy">
            <h1>❤️ Danh Sách Sách Yêu Thích (<span id="wishlist-page-count"><?= count($booksList) ?></span>)</h1>
            <p class="muted">Lưu nhanh những tựa sách hợp gu để xem lại, so sánh giá và cho vào giỏ hàng bất cứ lúc nào.</p>
        </div>
        <div class="wishlist-hero-actions">
            <a href="/books" class="button">Khám phá thêm sách</a>
            <a href="/cart" class="button secondary">Xem giỏ hàng</a>
        </div>
    </section>

    <div id="wishlist-empty-state" class="tab-empty-state wishlist-empty-card"<?= $booksList ? ' hidden' : '' ?>>
        <p style="font-size: 2rem; margin-bottom: .35rem;" aria-hidden="true">💝</p>
        <h2>Chưa có cuốn sách nào trong danh sách yêu thích</h2>
        <p class="muted">Nhấn biểu tượng trái tim ở bất kỳ thẻ sách nào để lưu lại đọc sau hoặc săn Flash Sale.</p>
        <div style="margin-top: 1rem;">
            <a href="/books" class="button">Tìm sách hay ngay →</a>
        </div>
    </div>

    <div id="wishlist-books-grid" class="book-grid catalog-grid"<?= !$booksList ? ' hidden' : '' ?>>
        <?php if ($booksList): ?>
            <?php
            $catalogDetailed = false;
            foreach ($booksList as $rawBk) {
                $book = [
                    'id' => $rawBk['id'],
                    'title' => $rawBk['title'],
                    'price' => $rawBk['price'],
                    'stock' => $rawBk['stock'],
                    'sold_count' => $rawBk['soldCount'] ?? 0,
                    'cover_path' => $rawBk['coverImage'],
                    'catalog' => json_encode([
                        'author' => $rawBk['author'] ?? '',
                        'publisher' => $rawBk['publisher'] ?? '',
                        'isbn' => $rawBk['isbn'] ?? '',
                        'categoryName' => $rawBk['categoryName'] ?? '',
                        'originalPrice' => $rawBk['originalPrice'] ?? $rawBk['price'],
                        'description' => $rawBk['description'] ?? '',
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ];
                require __DIR__ . '/book-card.php';
            }
            ?>
        <?php endif; ?>
    </div>
</div>
