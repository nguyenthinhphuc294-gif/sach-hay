<?php
$details = Catalog::details($book);
$original = $details['originalPrice'] ?? 0;
$discount = $original > $book['price'] ? (int) round(100 * (1 - $book['price'] / $original)) : 0;
$isDetailed = !empty($catalogDetailed);
$soldCount = (int) ($book['sold_count'] ?? 0);
$stockCount = (int) ($book['stock'] ?? 0);
$authorName = trim((string) ($details['author'] ?? ''));
$publisherName = trim((string) ($details['publisher'] ?? ''));
$categoryName = trim((string) ($details['categoryName'] ?? ''));
$isbnCode = trim((string) ($details['isbn'] ?? ''));
$fullDesc = trim((string) ($details['description'] ?? ''));
$descSnippet = mb_strlen($fullDesc) > 155 ? mb_substr($fullDesc, 0, 152) . '...' : $fullDesc;

$quickPayload = $isDetailed ? [
    'id' => $book['id'],
    'title' => $book['title'],
    'cover' => $book['cover_path'],
    'price' => (int) $book['price'],
    'priceFormatted' => $money($book['price']),
    'originalPrice' => (int) $original,
    'originalFormatted' => $discount ? $money($original) : '',
    'discount' => $discount,
    'savingsFormatted' => $discount ? $money($original - $book['price']) : '',
    'category' => $categoryName,
    'author' => $authorName,
    'publisher' => $publisherName,
    'isbn' => $isbnCode,
    'stock' => $stockCount,
    'soldCount' => $soldCount,
    'description' => $fullDesc ?: 'Ấn phẩm chính hãng được tuyển chọn và phân phối bởi Nhà sách Sách Hay.',
] : null;
?>
<?php
[$coverW, $coverH] = Catalog::imageDimensions((string) $book['cover_path']);
$coverWebp = Catalog::webpAlternate((string) $book['cover_path']);
$isToyCard = ($categoryName === 'Mô Hình - Đồ Chơi' || $categoryName === 'Văn Phòng Phẩm');
?>
<article class="book-card<?= $isDetailed ? ' book-card-detailed' : '' ?><?= $isToyCard ? ' book-card-toy' : '' ?>">
    <div class="book-cover-wrap">
        <a href="/books/<?= $e($book['id']) ?>" class="book-cover-link" tabindex="-1" aria-hidden="true">
            <?php if ($discount): ?><span class="discount">-<?= $discount ?>%</span><?php endif; ?>
            <picture>
                <?php if ($coverWebp): ?><source type="image/webp" srcset="<?= $e($coverWebp) ?>"><?php endif; ?>
                <img src="<?= $e($book['cover_path']) ?>" alt="<?= $isToyCard ? 'Hình sản phẩm ' : 'Bìa ' ?><?= $e($book['title']) ?>" width="<?= $coverW ?>" height="<?= $coverH ?>"<?= !empty($cardEager) ? ' fetchpriority="high"' : ' loading="lazy"' ?> decoding="async">
            </picture>
        </a>
        <button type="button"
                class="btn-wishlist-heart"
                data-wishlist-btn="<?= $e($book['id']) ?>"
                data-wishlist-title="<?= $e($book['title']) ?>"
                aria-pressed="false"
                aria-label="Lưu <?= $e($book['title']) ?> vào yêu thích"
                title="Lưu vào yêu thích">♡</button>
        <?php if ($isDetailed): ?>
            <button type="button"
                    class="btn-quick-view"
                    data-quick-view="<?= $e(json_encode($quickPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                    onclick="openBookQuickView(this)"
                    aria-label="Xem nhanh <?= $e($book['title']) ?>"
                    title="Xem nhanh thông tin sách">
                👁️ Xem nhanh
            </button>
        <?php endif; ?>
    </div>

    <a href="/books/<?= $e($book['id']) ?>" class="book-card-body">
        <?php if ($isDetailed): ?>
            <div class="book-card-tags">
                <?php if ($categoryName): ?><span class="tag-cat"><?= $e($categoryName) ?></span><?php endif; ?>
                <?php if ($stockCount === 0): ?>
                    <span class="tag-status out">Hết hàng</span>
                <?php elseif ($stockCount <= 15): ?>
                    <span class="tag-status low">Còn <?= $stockCount ?></span>
                <?php elseif ($soldCount >= 2500): ?>
                    <span class="tag-status hot">🔥 Bán chạy</span>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="muted book-byline"><?= $e(implode(' · ', array_filter([$categoryName, $authorName]))) ?></p>
        <?php endif; ?>

        <h3><?= $e($book['title']) ?></h3>
        <?php
        $cardRating = isset($ratingMap[$book['id']]) ? $ratingMap[$book['id']] : null;
        if ($cardRating && (int) $cardRating['count'] > 0):
        ?>
            <div class="book-rating-inline" aria-label="Đánh giá <?= $e((string) $cardRating['average']) ?> trên 5 sao từ <?= (int) $cardRating['count'] ?> nhận xét">
                <span aria-hidden="true">★</span>
                <strong><?= $e(number_format((float) $cardRating['average'], 1)) ?></strong>
                <small>(<?= (int) $cardRating['count'] ?>)</small>
            </div>
        <?php endif; ?>

        <?php if ($isDetailed): ?>
            <?php if ($authorName): ?>
                <p class="book-author-line" title="<?= $e($authorName) ?>"><?= $e($authorName) ?></p>
            <?php endif; ?>
            <div class="book-card-meta">
                <?php if ($publisherName): ?><span class="meta-pub" title="<?= $e($publisherName) ?>"><?= $e($publisherName) ?></span><?php endif; ?>
                <span class="meta-sold">Đã bán <?= number_format($soldCount, 0, ',', '.') ?></span>
            </div>
            <?php if ($descSnippet): ?>
                <p class="book-card-desc"><?= $e($descSnippet) ?></p>
            <?php endif; ?>
            <div class="book-card-specs">
                <?php if ($isbnCode): ?><span><?= ($categoryName === 'Mô Hình - Đồ Chơi' || $categoryName === 'Văn Phòng Phẩm') ? 'SKU' : 'ISBN' ?>: <code><?= $e($isbnCode) ?></code></span><?php endif; ?>
                <span>Kho: <strong class="<?= $stockCount > 0 ? 'in-stock' : 'no-stock' ?>"><?= $stockCount > 0 ? $stockCount . ' sản phẩm' : 'Tạm hết' ?></strong></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="book-card-foot">
        <div class="book-prices">
            <span class="price"><?= $money($book['price']) ?></span>
            <?php if ($discount): ?>
                <del class="original-price"><?= $money($original) ?></del>
                <?php if ($isDetailed): ?><span class="price-save">Tiết kiệm <?= $money($original - $book['price']) ?></span><?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if (($shelf['style'] ?? '') === 'sale' || !empty($isFlashSaleCatalog)): ?>
            <?php $sold = $book['sold_count']; $total = max(1, $sold + $book['stock']); ?>
            <div class="flash-progress"><span style="width: <?= (int) round(100 * $sold / $total) ?>%"></span><small>Đã bán <?= number_format($sold, 0, ',', '.') ?></small></div>
        <?php endif; ?>
        <div class="book-card-actions">
            <?php if ($book['stock']): ?>
                <form action="/cart" method="post">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="secondary with-icon"><?php $icon = 'cart'; require __DIR__ . '/store-icon.php'; ?> Thêm vào giỏ</button>
                </form>
            <?php else: ?>
                <p class="muted out-btn">Tạm hết hàng</p>
            <?php endif; ?>
            <?php if ($isDetailed): ?>
                <a href="/books/<?= $e($book['id']) ?>" class="btn-detail-link">Xem chi tiết →</a>
            <?php endif; ?>
        </div>
    </div>
</article>