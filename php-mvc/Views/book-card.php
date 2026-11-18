<?php
$details = Catalog::details($book);
$original = $details['originalPrice'] ?? 0;
$discount = $original > $book['price'] ? (int) round(100 * (1 - $book['price'] / $original)) : 0;
?>
<article class="book-card" style="position:relative">
    <a href="/books/<?= $e($book['id']) ?>">
        <?php if ($discount): ?><span class="discount">-<?= $discount ?>%</span><?php endif; ?>
        <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>" loading="lazy">
        <p class="muted book-byline"><?= $e(implode(' · ', array_filter([$details['categoryName'] ?? '',$details['author'] ?? '']))) ?></p>
        <h3><?= $e($book['title']) ?></h3>
    </a>
    <button class="sh-preview-eye" type="button" aria-haspopup="dialog" aria-label="Xem nhanh <?= $e($book['title']) ?>" data-description="<?= $e($details['description'] ?? '') ?>">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
    </button>
    <div class="book-prices">
        <span class="price"><?= $money($book['price']) ?></span>
        <?php if ($discount): ?><del class="original-price"><?= $money($original) ?></del><?php endif; ?>
    </div>
    <?php if (($shelf['style'] ?? '') === 'sale'): ?>
        <?php $sold = $book['sold_count']; $total = max(1, $sold + $book['stock']); ?>
        <div class="flash-progress"><span style="width: <?= (int) round(100 * $sold / $total) ?>%"></span><small>Đã bán <?= number_format($sold, 0, ',', '.') ?></small></div>
    <?php endif; ?>
    <?php if ($book['stock']): ?>
        <form onsubmit="if (event.submitter?.name === 'buy_now') event.stopPropagation()" action="/cart" method="post">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
            <input type="hidden" name="quantity" value="1">
            <button class="secondary with-icon"><?php $icon = 'cart'; require __DIR__ . '/store-icon.php'; ?> Thêm vào giỏ</button>
            <button type="submit" name="buy_now" value="1" class="book-add">Mua ngay</button>
        </form>
    <?php else: ?><button type="button" disabled>Mua ngay · Hết hàng</button><?php endif; ?>
</article>
