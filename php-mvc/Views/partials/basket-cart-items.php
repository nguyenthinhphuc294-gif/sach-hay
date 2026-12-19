<div class="cart-items-panel">
    <div class="cart-table-header">
        <div class="col-head-check">
            <label class="custom-cart-checkbox" title="Chọn / Bỏ chọn tất cả">
                <input type="checkbox" id="select-all-checkbox" <?= ($selectedTitlesCount === count($lines) && count($lines) > 0) ? 'checked' : '' ?>>
                <span class="checkbox-box" aria-hidden="true"></span>
                <span class="sr-only">Chọn tất cả sản phẩm</span>
            </label>
        </div>
        <span class="col-head-product">Tựa Sách &amp; Chi Tiết (<?= count($lines) ?> tựa)</span>
        <span class="col-head-price">Đơn Giá</span>
        <span class="col-head-qty">Số Lượng</span>
        <span class="col-head-total">Thành Tiền</span>
        <span class="col-head-action">Thao Tác</span>
    </div>

    <div class="cart-items-list">
        <?php foreach ($lines as $line):
            $book = $line['book'];
            $linePrice = $book ? ($book['price'] * $line['quantity']) : 0;
            $isLineSelected = !isset($line['selected']) || $line['selected'];
        ?>
            <div class="cart-row-item <?= !$isLineSelected ? 'unselected' : '' ?>"
                 data-book-id="<?= $e($line['bookId']) ?>"
                 data-price="<?= $book ? (int) $book['price'] : 0 ?>"
                 data-qty="<?= (int) $line['quantity'] ?>">
                <div class="item-check-cell">
                    <label class="custom-cart-checkbox" title="Tích chọn để thanh toán sản phẩm này">
                        <input type="checkbox"
                               name="selected_books[]"
                               value="<?= $e($line['bookId']) ?>"
                               class="cart-item-checkbox"
                               <?= $isLineSelected ? 'checked' : '' ?>>
                        <span class="checkbox-box" aria-hidden="true"></span>
                        <span class="sr-only">Chọn <?= $e($book['title'] ?? 'sản phẩm') ?></span>
                    </label>
                </div>

                <div class="item-product-cell">
                    <?php if ($book): ?>
                        <?php
                        $isCafeLine = !empty($book['is_cafe_item']);
                        $lineHref = $isCafeLine ? '/toa-nha#ptb-cafe-menu' : ('/books/' . $e($line['bookId']));
                        [$cartCoverW, $cartCoverH] = Catalog::imageDimensions((string) $book['cover_path']);
                        ?>
                        <a href="<?= $lineHref ?>" class="item-cover-link">
                            <img src="<?= $e($book['cover_path']) ?>" alt="<?= $e($book['base_title'] ?? $book['title']) ?>" width="<?= $cartCoverW ?>" height="<?= $cartCoverH ?>" class="item-cover-img<?= $isCafeLine ? ' item-cover-img--square' : '' ?>" loading="lazy" decoding="async">
                        </a>
                        <div class="item-meta">
                            <?php if ($isCafeLine): ?>
                                <div class="cafe-cart-head">
                                    <span class="cafe-cart-pill">☕ Café 6F</span>
                                    <a href="<?= $lineHref ?>" class="item-title"><?= $e($book['base_title'] ?? $book['title']) ?></a>
                                </div>
                                <?php if (!empty($book['option_summary'])): ?>
                                    <div class="cafe-cart-options"><?= $e($book['option_summary']) ?></div>
                                <?php endif; ?>
                                <div class="item-tags">
                                    <span class="in-stock-tag">✓ Pha chế tươi tại tầng 6</span>
                                </div>
                            <?php else: ?>
                                <a href="<?= $lineHref ?>" class="item-title"><?= $e($book['title']) ?></a>
                                <div class="item-tags">
                                    <span class="in-stock-tag">✓ Còn hàng</span>
                                    <span class="stock-limit-note">Kho: <?= min(99, (int) $book['stock']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="item-meta"><p class="text-danger">Sản phẩm tạm thời ngừng phục vụ</p></div>
                    <?php endif; ?>
                </div>

                <div class="item-price-cell">
                    <span class="cell-label-mobile">Đơn giá:</span>
                    <strong class="unit-price"><?= $book ? $money($book['price']) : '0 ₫' ?></strong>
                </div>

                <div class="item-qty-cell">
                    <span class="cell-label-mobile">Số lượng:</span>
                    <form method="post" action="/cart" class="qty-stepper-form">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="book" value="<?= $e($line['bookId']) ?>">
                        <div class="qty-stepper">
                            <button type="button" class="btn-step" data-action="cart-qty-step" data-step="-1" aria-label="Giảm số lượng <?= $e($book['title'] ?? '') ?>" title="Giảm 1">−</button>
                            <input type="number" name="quantity" min="1" max="<?= min(99, (int) ($book['stock'] ?? 99)) ?>" value="<?= (int) $line['quantity'] ?>" class="qty-input" aria-label="Số lượng <?= $e($book['title'] ?? '') ?>">
                            <button type="button" class="btn-step" data-action="cart-qty-step" data-step="1" aria-label="Tăng số lượng <?= $e($book['title'] ?? '') ?>" title="Tăng 1">+</button>
                        </div>
                    </form>
                </div>

                <div class="item-total-cell">
                    <span class="cell-label-mobile">Thành tiền:</span>
                    <strong class="line-total-price"><?= $money($linePrice) ?></strong>
                </div>

                <div class="item-action-cell">
                    <form method="post" action="/cart" class="remove-form">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="book" value="<?= $e($line['bookId']) ?>">
                        <button type="submit" class="btn-remove-item" name="action" value="remove" title="Xóa cuốn sách này">
                            🗑️ <span class="remove-text">Xóa</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="cart-table-footer">
        <span class="cart-total-badge" style="margin-left: auto;"><?= $totalItems ?> cuốn sách trong giỏ</span>
    </div>
</div>
