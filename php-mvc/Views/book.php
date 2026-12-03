<?php
$author = trim((string)($details['author'] ?? ''));
$publisher = trim((string)($details['publisher'] ?? ''));
$isbn = trim((string)($details['isbn'] ?? ''));
$category = trim((string)($details['categoryName'] ?? ''));
$description = trim((string)($details['description'] ?? ''));
$originalPrice = (int)($details['originalPrice'] ?? 0);
$currentPrice = (int)$book['price'];
$hasDiscount = $originalPrice > $currentPrice;
$discountPct = $hasDiscount ? (int)round(100 * (1 - $currentPrice / $originalPrice)) : 0;
$savings = $hasDiscount ? ($originalPrice - $currentPrice) : 0;
$stock = (int)$book['stock'];
$sold = (int)$book['sold_count'];
$maxQty = max(1, min(99, $stock));
$isToy = ($category === 'Mô Hình - Đồ Chơi');
$isStationery = ($category === 'Văn Phòng Phẩm');
$isNonBook = ($isToy || $isStationery);
$creatorLabel = $isNonBook ? 'Thương hiệu' : 'Tác giả';
$originLabel = $isNonBook ? 'Hãng / Phân phối' : 'Nhà xuất bản';
$codeLabel = $isNonBook ? 'Mã sản phẩm' : 'Mã ISBN';
$formatLabel = $isToy ? 'Dòng sản phẩm' : ($isStationery ? 'Quy cách' : 'Hình thức');
$formatValue = $isToy ? 'Mô hình sưu tầm / Lắp ráp' : ($isStationery ? 'Dụng cụ học tập chính hãng' : 'Bìa mềm · Tiếng Việt');
$unitWord = $isNonBook ? 'sản phẩm' : 'cuốn';
?>

<nav class="crumb pdp-crumb" aria-label="Đường dẫn">
    <a href="/">Trang chủ</a>
    <span aria-hidden="true">/</span>
    <?php if ($isToy): ?>
        <a href="/mo-hinh">MÔ HÌNH</a>
    <?php else: ?>
        <a href="/books">Tất cả sách</a>
        <?php if ($category !== ''): ?>
            <span aria-hidden="true">/</span>
            <a href="<?= $e(Catalog::categoryUrl($category)) ?>"><?= $e($category) ?></a>
        <?php endif; ?>
    <?php endif; ?>
    <span aria-hidden="true">/</span>
    <span class="crumb-current"><?= $e($book['title']) ?></span>
</nav>

<section class="pdp-showcase">
    <!-- Left Column: Cover Showcase -->
    <div class="pdp-gallery-col">
        <div class="pdp-cover-stage">
            <div class="pdp-cover-badges">
                <?php if ($discountPct > 0): ?>
                    <span class="pdp-badge-discount">-<?= $discountPct ?>%</span>
                <?php endif; ?>
                <?php if ($stock <= 0): ?>
                    <span class="pdp-badge-status out">Hết hàng</span>
                <?php elseif ($stock <= 15): ?>
                    <span class="pdp-badge-status low">Sắp hết · Còn <?= $stock ?></span>
                <?php elseif ($sold >= 2500): ?>
                    <span class="pdp-badge-status hot">🔥 Bán chạy</span>
                <?php endif; ?>
            </div>

            <?php
            [$pdpCoverW, $pdpCoverH] = Catalog::imageDimensions((string) $book['cover_path']);
            $pdpCoverWebp = Catalog::webpAlternate((string) $book['cover_path']);
            ?>
            <button type="button" class="pdp-cover-zoom-btn" onclick="openCoverLightbox(this)" aria-label="Phóng to ảnh <?= $e($book['title']) ?>">
                <picture>
                    <?php if ($pdpCoverWebp): ?><source type="image/webp" srcset="<?= $e($pdpCoverWebp) ?>"><?php endif; ?>
                    <img src="<?= $e($book['cover_path']) ?>" alt="<?= $isNonBook ? 'Hình sản phẩm ' : 'Bìa ' ?><?= $e($book['title']) ?>" width="<?= $pdpCoverW ?>" height="<?= $pdpCoverH ?>" fetchpriority="high" decoding="async">
                </picture>
                <span class="pdp-zoom-hint">🔍 <?= $isNonBook ? 'Phóng to ảnh' : 'Phóng to bìa' ?></span>
            </button>
        </div>

        <div class="pdp-gallery-perks">
            <div class="pdp-perk-pill">
                <span>🛡️</span>
                <div>
                    <strong>100% Chính hãng</strong>
                    <small><?= $isNonBook ? 'Tem mác & hộp nguyên seal' : 'Nhập trực tiếp từ NXB' ?></small>
                </div>
            </div>
            <div class="pdp-perk-pill">
                <span>📦</span>
                <div>
                    <strong>Đóng gói kỹ lưỡng</strong>
                    <small>Bọc chống sốc 3 lớp</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Product Info & Buybox -->
    <div class="pdp-buybox-col">
        <div class="pdp-top-meta">
            <?php if ($category !== ''): ?>
                <a href="/books?category=<?= urlencode($category) ?>" class="pdp-cat-pill"><?= $e($category) ?></a>
            <?php endif; ?>
            <span class="pdp-sku-pill">Mã SP: <code><?= $e($book['id']) ?></code></span>
            <span class="pdp-sold-pill">Đã bán <strong><?= number_format($sold, 0, ',', '.') ?></strong></span>
            <?php if ($stock > 0): ?>
                <span class="pdp-stock-pill in-stock">● Còn <?= number_format($stock, 0, ',', '.') ?> <?= $unitWord ?></span>
            <?php else: ?>
                <span class="pdp-stock-pill out-stock">● Tạm hết hàng</span>
            <?php endif; ?>
            <?php if (!empty($reviewsData['count']) && (int) $reviewsData['count'] > 0): ?>
                <a href="#pdpReviewsSection" class="pdp-rating-pill">★ <?= $e(number_format((float) $reviewsData['average'], 1)) ?> (<?= (int) $reviewsData['count'] ?>)</a>
            <?php endif; ?>
        </div>

        <h1 class="pdp-title"><?= $e($book['title']) ?></h1>

        <div class="pdp-byline-grid">
            <?php if ($author !== ''): ?>
                <div class="pdp-byline-item">
                    <span><?= $creatorLabel ?></span>
                    <a href="/books?author=<?= urlencode($author) ?>"><?= $e($author) ?></a>
                </div>
            <?php endif; ?>
            <?php if ($publisher !== ''): ?>
                <div class="pdp-byline-item">
                    <span><?= $originLabel ?></span>
                    <a href="/books?publisher=<?= urlencode($publisher) ?>"><?= $e($publisher) ?></a>
                </div>
            <?php endif; ?>
            <?php if ($isbn !== ''): ?>
                <div class="pdp-byline-item">
                    <span><?= $codeLabel ?></span>
                    <code><?= $e($isbn) ?></code>
                </div>
            <?php endif; ?>
            <div class="pdp-byline-item">
                <span><?= $formatLabel ?></span>
                <strong><?= $formatValue ?></strong>
            </div>
        </div>

        <!-- Price Box -->
        <div class="pdp-price-card<?= $hasDiscount ? ' is-sale' : '' ?>">
            <?php if ($hasDiscount): ?>
                <div class="pdp-price-banner">
                    <span>⚡ GIÁ ƯU ĐÃI TẠI SÁCH HAY</span>
                    <strong>Giảm <?= $discountPct ?>%</strong>
                </div>
            <?php endif; ?>
            <div class="pdp-price-row">
                <span class="pdp-price-now"><?= $money($currentPrice) ?></span>
                <?php if ($hasDiscount): ?>
                    <del class="pdp-price-orig"><?= $money($originalPrice) ?></del>
                    <span class="pdp-price-save">Tiết kiệm <?= $money($savings) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Copyable Promo Vouchers -->
        <?php if (!empty($promoVouchers)): ?>
            <div class="pdp-voucher-box">
                <div class="pdp-voucher-head">🎟️ Mã ưu đãi đang áp dụng (bấm để sao chép):</div>
                <div class="pdp-voucher-list">
                    <?php foreach ($promoVouchers as $v):
                        $vDesc = match ($v['kind']) {
                            'shipping' => 'Freeship ' . $money((int)$v['value']),
                            'percentage' => 'Giảm ' . (int)$v['value'] . '%',
                            default => 'Giảm ' . $money((int)$v['value']),
                        };
                        if ((int)$v['minimum'] > 0) {
                            $vDesc .= ' · Đơn ' . ((int)$v['minimum'] >= 1000 ? ((int)($v['minimum'] / 1000)) . 'k' : $money((int)$v['minimum']));
                        }
                    ?>
                        <button type="button" class="pdp-voucher-chip" data-voucher-code="<?= $e($v['code']) ?>" onclick="copyPdpVoucher(this)" title="Sao chép mã <?= $e($v['code']) ?>">
                            <span class="v-code"><?= $e($v['code']) ?></span>
                            <span class="v-desc"><?= $e($vDesc) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Delivery & Policy Box -->
        <div class="pdp-delivery-box">
            <div class="pdp-delivery-row">
                <span class="pdp-del-icon">🚚</span>
                <div>
                    <strong>Giao hàng nhanh toàn quốc</strong>
                    <span>Miễn phí vận chuyển cho đơn hàng từ 250.000 ₫</span>
                </div>
            </div>
            <div class="pdp-delivery-row">
                <span class="pdp-del-icon">💳</span>
                <div>
                    <strong>Thanh toán linh hoạt</strong>
                    <span>Hỗ trợ COD kiểm tra sách khi nhận &amp; quét mã VietQR</span>
                </div>
            </div>
            <div class="pdp-delivery-row">
                <span class="pdp-del-icon">🔄</span>
                <div>
                    <strong>Đổi trả trong 7 ngày</strong>
                    <span>Hoàn đổi miễn phí nếu sản phẩm bị lỗi in ấn hoặc hư hỏng vận chuyển</span>
                </div>
            </div>
        </div>

        <!-- Actions & Quantity -->
        <div class="pdp-actions-box">
            <?php if ($stock > 0): ?>
                <form action="/cart" method="post" id="pdpAddCartForm" class="pdp-cart-form">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="book" value="<?= $e($book['id']) ?>">

                    <div class="pdp-qty-row">
                        <label for="pdpQtyInput" class="pdp-qty-label">Số lượng</label>
                        <div class="pdp-stepper">
                            <button type="button" class="stepper-btn" onclick="stepPdpQty(-1)" aria-label="Giảm số lượng">−</button>
                            <input type="number" name="quantity" id="pdpQtyInput" min="1" max="<?= $maxQty ?>" value="1" onchange="stepPdpQty(0)" required>
                            <button type="button" class="stepper-btn" onclick="stepPdpQty(1)" aria-label="Tăng số lượng">+</button>
                        </div>
                        <span class="pdp-qty-avail"><?= number_format($stock, 0, ',', '.') ?> sản phẩm có sẵn</span>
                    </div>

                    <div class="pdp-cta-row">
                        <button type="submit" class="pdp-btn-cart">
                            <?php $icon = 'cart'; require __DIR__ . '/store-icon.php'; ?>
                            <span>Thêm vào giỏ hàng</span>
                        </button>
                        <button type="button" class="pdp-btn-buynow" id="pdpBuyNowBtn" onclick="buyNowPdp()">
                            ⚡ Mua ngay
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="pdp-out-banner">
                    <div>
                        <strong>Sản phẩm hiện đang tạm hết hàng</strong>
                        <p>Bạn có thể khám phá thêm các đầu sách tương tự cùng chuyên mục trong khi chờ nhập thêm.</p>
                    </div>
                    <?php if ($isToy): ?>
                        <a href="/mo-hinh" class="pdp-btn-browse">Xem tất cả MÔ HÌNH →</a>
                    <?php elseif ($category !== ''): ?>
                        <a href="<?= $e(Catalog::categoryUrl($category)) ?>" class="pdp-btn-browse">Xem sách <?= $e($category) ?> →</a>
                    <?php else: ?>
                        <a href="/books" class="pdp-btn-browse">Xem tất cả sách →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="pdp-utility-actions">
                <button type="button"
                        class="pdp-btn-wishlist"
                        data-wishlist-btn="<?= $e($book['id']) ?>"
                        data-wishlist-title="<?= $e($book['title']) ?>"
                        aria-pressed="false">♡ Yêu thích</button>
                <button type="button" class="pdp-btn-sample" onclick="openSampleReader(this)">
                    <?= $isNonBook ? '📦 Thông tin &amp; thông số' : '📖 Đọc thử &amp; Tóm tắt' ?>
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Content Description & Detailed Specs -->
<section class="pdp-details-layout">
    <article class="pdp-card pdp-desc-panel">
        <div class="pdp-section-head">
            <h2>📖 Giới thiệu nội dung</h2>
        </div>
        <div class="pdp-desc-body">
            <?php if ($description !== ''): ?>
                <p><?= nl2br($e($description)) ?></p>
            <?php else: ?>
                <p><strong><?= $e($book['title']) ?></strong> là ấn phẩm chính hãng được tuyển chọn kỹ lưỡng tại Nhà sách Sách Hay<?= $author !== '' ? ', tác giả ' . $e($author) : '' ?><?= $publisher !== '' ? ', do ' . $e($publisher) . ' phát hành' : '' ?>.</p>
                <p>Sách được in sắc nét trên giấy chuẩn chất lượng cao, đóng gói chống sốc nhiều lớp trước khi giao tận tay bạn đọc trên toàn quốc.</p>
            <?php endif; ?>
        </div>
    </article>

    <aside class="pdp-side-stack">
        <div class="pdp-card pdp-specs-panel">
            <div class="pdp-section-head">
                <h2>📋 Thông tin chi tiết</h2>
            </div>
            <table class="pdp-specs-table">
                <tbody>
                    <tr>
                        <th>Mã hàng</th>
                        <td><code><?= $e($book['id']) ?></code></td>
                    </tr>
                    <?php if ($author !== ''): ?>
                        <tr>
                            <th><?= $creatorLabel ?></th>
                            <td><a href="/books?author=<?= urlencode($author) ?>"><?= $e($author) ?></a></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($publisher !== ''): ?>
                        <tr>
                            <th><?= $originLabel ?></th>
                            <td><a href="/books?publisher=<?= urlencode($publisher) ?>"><?= $e($publisher) ?></a></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($category !== ''): ?>
                        <tr>
                            <th>Danh mục</th>
                            <td><a href="/books?category=<?= urlencode($category) ?>"><?= $e($category) ?></a></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($isbn !== ''): ?>
                        <tr>
                            <th><?= $codeLabel ?></th>
                            <td><code><?= $e($isbn) ?></code></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?= $formatLabel ?></th>
                        <td><?= $formatValue ?></td>
                    </tr>
                    <?php if (!$isNonBook): ?>
                        <tr>
                            <th>Ngôn ngữ</th>
                            <td>Tiếng Việt</td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Đã bán</th>
                        <td><?= number_format($sold, 0, ',', '.') ?> sản phẩm</td>
                    </tr>
                    <tr>
                        <th>Tình trạng</th>
                        <td>
                            <strong class="<?= $stock > 0 ? 'text-ok' : 'text-err' ?>">
                                <?= $stock > 0 ? 'Còn hàng (' . number_format($stock, 0, ',', '.') . ')' : 'Tạm hết hàng' ?>
                            </strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="pdp-card pdp-trust-card">
            <h3>Cam kết từ Sách Hay</h3>
            <ul>
                <li><span>✓</span> <?= $isNonBook ? 'Kiểm tra ngoại quan hộp và sản phẩm trước khi thanh toán COD.' : 'Kiểm tra ngoại quan sách trước khi thanh toán COD.' ?></li>
                <li><span>✓</span> Đổi trả miễn phí 100% trong vòng 7 ngày nếu có lỗi.</li>
                <li><span>✓</span> Hỗ trợ xuất hóa đơn điện tử khi đặt hàng.</li>
            </ul>
        </div>
    </aside>
</section>

<!-- Same Series Books Shelf -->
<?php if (!empty($seriesBooks)):
    $seriesBatchIds = array_values(array_filter(array_merge([$stock > 0 ? $book['id'] : null], array_map(static fn($sb) => ((int) $sb['stock'] > 0 ? $sb['id'] : null), $seriesBooks))));
?>
    <section class="pdp-card pdp-related-section pdp-series-section">
        <div class="pdp-related-head">
            <div>
                <h2><?= $isNonBook ? '🧩 Cùng bộ sưu tập' : '📚 Các tập trong bộ' ?> “<?= $e($seriesTitle ?: $book['title']) ?>”</h2>
                <p><?= $isNonBook ? 'Đặt lẻ từng mẫu hoặc thêm nhanh trọn bộ đang sẵn hàng vào giỏ' : 'Đặt lẻ từng tập hoặc thêm nhanh trọn bộ đang sẵn hàng vào giỏ' ?></p>
            </div>
            <?php if (count($seriesBatchIds) > 1): ?>
                <form action="/cart" method="post" class="pdp-series-batch-form">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="action" value="add_batch">
                    <?php foreach ($seriesBatchIds as $sBid): ?>
                        <input type="hidden" name="books[]" value="<?= $e($sBid) ?>">
                    <?php endforeach; ?>
                    <button type="submit" class="pdp-btn-series-batch">🛒 Mua trọn bộ (<?= count($seriesBatchIds) ?> <?= $unitWord ?>)</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="book-grid pdp-related-grid">
            <?php foreach ($seriesBooks as $serBook): ?>
                <?php
                (static function ($book, $e, $money, $csrf, $ratingMap) {
                    $catalogDetailed = false;
                    $isFlashSaleCatalog = false;
                    require __DIR__ . '/book-card.php';
                })($serBook, $e, $money, $csrf, $ratingMap ?? []);
                ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Related Books Shelf -->
<?php if (!empty($relatedBooks)): ?>
    <section class="pdp-card pdp-related-section">
        <div class="pdp-related-head">
            <div>
                <h2>📚 Sản phẩm cùng danh mục</h2>
                <?php if ($category !== ''): ?>
                    <p>Gợi ý những tựa sách nổi bật trong chuyên mục <strong><?= $e($category) ?></strong></p>
                <?php endif; ?>
            </div>
            <?php if ($category !== ''): ?>
                <a href="/books?category=<?= urlencode($category) ?>" class="pdp-see-all">Xem tất cả →</a>
            <?php endif; ?>
        </div>
        <div class="book-grid pdp-related-grid">
            <?php foreach ($relatedBooks as $relBook): ?>
                <?php
                (static function ($book, $e, $money, $csrf, $ratingMap) {
                    $catalogDetailed = false;
                    $isFlashSaleCatalog = false;
                    require __DIR__ . '/book-card.php';
                })($relBook, $e, $money, $csrf, $ratingMap ?? []);
                ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Recently Viewed Strip (Populated cleanly by client JS) -->
<section id="pdp-recent-section" class="pdp-card pdp-related-section" data-current-book="<?= $e($book['id']) ?>" hidden>
    <div class="pdp-related-head">
        <div>
            <h2>🕒 Sách bạn vừa xem gần đây</h2>
            <p>Xem lại nhanh những tựa sách bạn vừa lướt qua</p>
        </div>
    </div>
    <div id="pdp-recent-grid" class="book-grid pdp-related-grid"></div>
</section>

<!-- Customer Reviews Section -->
<?php
$revAvg = (float) ($reviewsData['average'] ?? 0);
$revCount = (int) ($reviewsData['count'] ?? 0);
$revDist = $reviewsData['distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$revItems = $reviewsData['items'] ?? [];
?>
<section id="pdpReviewsSection" class="pdp-card pdp-reviews-section" aria-labelledby="pdpReviewsHeading">
    <div class="pdp-section-head">
        <h2 id="pdpReviewsHeading">⭐ Đánh giá &amp; Nhận xét từ bạn đọc (<span id="pdpRevTotalCount"><?= $revCount ?></span>)</h2>
    </div>
    <div class="pdp-reviews-layout">
        <div class="pdp-reviews-summary">
            <div class="pdp-rev-score-box">
                <strong id="pdpRevAvgVal" class="pdp-rev-avg"><?= $revCount > 0 ? number_format($revAvg, 1) : '—' ?></strong>
                <span class="pdp-rev-max">/ 5.0</span>
                <p class="pdp-rev-stars" aria-hidden="true"><?= $revCount > 0 ? str_repeat('★', (int) round($revAvg)) . str_repeat('☆', max(0, 5 - (int) round($revAvg))) : '☆☆☆☆☆' ?></p>
                <small id="pdpRevCountLabel" class="muted"><?= $revCount > 0 ? $revCount . ' lượt đánh giá' : 'Chưa có đánh giá nào' ?></small>
            </div>
            <div class="pdp-rev-bars" id="pdpRevBars">
                <?php foreach ([5, 4, 3, 2, 1] as $starNum):
                    $cntStar = (int) ($revDist[$starNum] ?? 0);
                    $pctStar = $revCount > 0 ? round(($cntStar / $revCount) * 100) : 0;
                ?>
                    <div class="pdp-rev-bar-row">
                        <span><?= $starNum ?>★</span>
                        <div class="pdp-rev-bar-track"><div class="pdp-rev-bar-fill" data-star-bar="<?= $starNum ?>" style="width: <?= $pctStar ?>%;"></div></div>
                        <small data-star-count="<?= $starNum ?>"><?= $cntStar ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pdp-reviews-main">
            <form id="pdpReviewForm" class="pdp-review-form">
                <h3>Viết cảm nhận của bạn</h3>
                <p id="pdpReviewAlert" class="inline-alert" role="alert" hidden></p>
                <div class="pdp-star-picker" role="group" aria-label="Chọn số sao đánh giá">
                    <span class="picker-label">Đánh giá:</span>
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <button type="button"
                                class="pdp-star-btn<?= $s <= 5 ? ' is-selected' : '' ?>"
                                data-star-val="<?= $s ?>"
                                aria-pressed="true"
                                aria-label="<?= $s ?> sao"
                                onclick="selectPdpStar(<?= $s ?>)">★</button>
                    <?php endfor; ?>
                    <input type="hidden" id="pdpRevRating" value="5">
                </div>
                <div class="pdp-review-fields">
                    <div>
                        <label for="pdpRevName">Tên hiển thị <span class="required">*</span></label>
                        <input type="text" id="pdpRevName" required minlength="2" maxlength="60" placeholder="Ví dụ: Minh Anh" value="<?= $e((string) ($_SESSION['customer_name'] ?? '')) ?>">
                    </div>
                    <div>
                        <label for="pdpRevComment">Nhận xét về nội dung &amp; chất lượng sách <span class="required">*</span></label>
                        <textarea id="pdpRevComment" rows="3" required minlength="10" maxlength="1000" placeholder="Chia sẻ cảm nhận sau khi đọc hoặc chất lượng đóng gói (tối thiểu 10 ký tự)..."></textarea>
                    </div>
                </div>
                <button type="submit" id="pdpRevSubmitBtn" class="pdp-rev-submit">Gửi đánh giá</button>
            </form>

            <div id="pdpReviewsList" class="pdp-reviews-list">
                <?php if (!$revItems): ?>
                    <p id="pdpReviewsEmpty" class="tab-empty-state">Hãy là người đầu tiên chia sẻ cảm nhận về cuốn <strong><?= $e($book['title']) ?></strong>!</p>
                <?php else: ?>
                    <?php foreach ($revItems as $rv): ?>
                        <article class="pdp-review-item">
                            <div class="pdp-review-head">
                                <strong><?= $e($rv['name']) ?></strong>
                                <?php if (!empty($rv['verifiedPurchase'])): ?>
                                    <span class="rev-verified-badge">✓ Đã mua tại Sách Hay</span>
                                <?php endif; ?>
                                <span class="rev-stars" aria-label="<?= (int) $rv['rating'] ?> trên 5 sao"><?= str_repeat('★', (int) $rv['rating']) . str_repeat('☆', max(0, 5 - (int) $rv['rating'])) ?></span>
                                <time datetime="<?= $e($rv['createdAt']) ?>"><?= $e(substr((string) $rv['createdAt'], 0, 10)) ?></time>
                            </div>
                            <p class="pdp-review-body"><?= nl2br($e($rv['comment'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Sample Reader & Synopsis Modal -->
<div id="sampleReaderModal" class="pdp-lightbox pdp-sample-modal" hidden role="dialog" aria-modal="true" aria-labelledby="sampleReaderTitle">
    <div class="pdp-lightbox-backdrop" onclick="closeSampleReader()"></div>
    <div class="pdp-sample-sheet">
        <div class="pdp-sample-head">
            <div>
                <span class="pdp-sample-eyebrow"><?= $isNonBook ? '📦 THÔNG TIN &amp; CHI TIẾT SẢN PHẨM' : '📖 ĐỌC THỬ &amp; THÔNG TIN ẤN PHẨM' ?></span>
                <h2 id="sampleReaderTitle"><?= $e($book['title']) ?></h2>
                <p class="muted"><?= $e(implode(' · ', array_filter([$author, $publisher, $category]))) ?></p>
            </div>
            <button type="button" class="pdp-sample-close" onclick="closeSampleReader()" aria-label="Đóng khung xem chi tiết">&times;</button>
        </div>
        <div class="pdp-sample-body">
            <div class="pdp-sample-page">
                <h3><?= $isNonBook ? 'Mô tả sản phẩm' : 'Giới thiệu &amp; Tóm tắt nội dung' ?></h3>
                <?php if ($description !== ''): ?>
                    <p><?= nl2br($e($description)) ?></p>
                <?php else: ?>
                    <p><strong><?= $e($book['title']) ?></strong> là sản phẩm chính hãng được tuyển chọn bởi Nhà sách Sách Hay.</p>
                <?php endif; ?>
                <hr class="pdp-sample-divider">
                <h4><?= $isNonBook ? 'Thông số sản phẩm chính hãng' : 'Thông số ấn phẩm chính hãng' ?></h4>
                <ul class="pdp-sample-specs">
                    <li><strong><?= $formatLabel ?>:</strong> <?= $formatValue ?></li>
                    <?php if ($author !== ''): ?><li><strong><?= $creatorLabel ?>:</strong> <?= $e($author) ?></li><?php endif; ?>
                    <?php if ($publisher !== ''): ?><li><strong><?= $originLabel ?>:</strong> <?= $e($publisher) ?></li><?php endif; ?>
                    <?php if ($isbn !== ''): ?><li><strong><?= $codeLabel ?>:</strong> <?= $e($isbn) ?></li><?php endif; ?>
                    <li><strong>Giá bán hiện tại:</strong> <?= $money($currentPrice) ?></li>
                </ul>
            </div>
        </div>
        <div class="pdp-sample-foot">
            <button type="button" class="secondary" onclick="closeSampleReader()">Đóng lại</button>
            <?php if ($stock > 0): ?>
                <button type="button" class="pdp-btn-cart" onclick="closeSampleReader(); document.getElementById('pdpAddCartForm')?.requestSubmit();">🛒 Thêm vào giỏ hàng</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Cover Zoom Lightbox Modal -->
<div id="coverLightboxModal" class="pdp-lightbox" hidden role="dialog" aria-modal="true" aria-label="Xem ảnh bìa kích thước lớn">
    <div class="pdp-lightbox-backdrop" onclick="closeCoverLightbox()"></div>
    <div class="pdp-lightbox-inner">
        <button type="button" class="pdp-lightbox-close" onclick="closeCoverLightbox()" aria-label="Đóng xem ảnh">&times;</button>
        <picture>
            <?php if ($pdpCoverWebp): ?><source type="image/webp" srcset="<?= $e($pdpCoverWebp) ?>"><?php endif; ?>
            <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>" width="<?= $pdpCoverW ?>" height="<?= $pdpCoverH ?>" decoding="async">
        </picture>
        <p class="pdp-lightbox-caption"><?= $e($book['title']) ?></p>
    </div>
</div>

<script>
function stepPdpQty(delta) {
    var input = document.getElementById('pdpQtyInput');
    if (!input) return;
    var min = parseInt(input.min || '1', 10);
    var max = parseInt(input.max || '99', 10);
    var val = parseInt(input.value || '1', 10);
    if (isNaN(val)) val = min;
    var next = Math.max(min, Math.min(max, val + delta));
    input.value = String(next);
}

function copyPdpVoucher(btn) {
    var code = btn.getAttribute('data-voucher-code');
    if (!code) return;
    var finish = function () {
        btn.classList.add('is-copied');
        var codeEl = btn.querySelector('.v-code');
        var orig = codeEl ? codeEl.textContent : code;
        if (codeEl) codeEl.textContent = '✓ ' + code;
        if (typeof window.showToast === 'function') {
            window.showToast('Đã sao chép mã giảm giá ' + code);
        }
        setTimeout(function () {
            btn.classList.remove('is-copied');
            if (codeEl) codeEl.textContent = orig;
        }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(finish).catch(finish);
    } else {
        finish();
    }
}

function buyNowPdp() {
    var form = document.getElementById('pdpAddCartForm');
    var btn = document.getElementById('pdpBuyNowBtn');
    if (!form || !btn) return;
    btn.disabled = true;
    var originalText = btn.textContent;
    btn.textContent = 'Đang chuyển...';
    fetch('/cart', {
        method: 'POST',
        body: new FormData(form),
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    }).then(function (res) {
        if (!res.ok) throw new Error('Cart error');
        window.location.href = '/cart';
    }).catch(function () {
        btn.disabled = false;
        btn.textContent = originalText;
        form.submit();
    });
}

let lastLightboxTrigger = null;

function openCoverLightbox(trigger) {
    var modal = document.getElementById('coverLightboxModal');
    if (!modal) return;
    lastLightboxTrigger = trigger || document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    var closeBtn = modal.querySelector('.pdp-lightbox-close');
    if (closeBtn) setTimeout(function () { closeBtn.focus(); }, 30);
}

function closeCoverLightbox() {
    var modal = document.getElementById('coverLightboxModal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastLightboxTrigger && typeof lastLightboxTrigger.focus === 'function') {
        lastLightboxTrigger.focus({ preventScroll: true });
    }
    lastLightboxTrigger = null;
}

document.addEventListener('keydown', function (e) {
    var modal = document.getElementById('coverLightboxModal');
    var sample = document.getElementById('sampleReaderModal');
    var activeModal = (modal && !modal.hidden) ? modal : ((sample && !sample.hidden) ? sample : null);
    if (!activeModal) return;
    if (e.key === 'Escape') {
        e.preventDefault();
        if (activeModal === modal) closeCoverLightbox();
        else closeSampleReader();
        return;
    }
    if (e.key === 'Tab') {
        var focusable = Array.from(activeModal.querySelectorAll('button:not([disabled]), [href], input:not([disabled])'));
        if (focusable.length === 0) return;
        var first = focusable[0], last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }
});

var lastSampleTrigger = null;
function openSampleReader(trigger) {
    var modal = document.getElementById('sampleReaderModal');
    if (!modal) return;
    lastSampleTrigger = trigger || document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    var closeBtn = modal.querySelector('.pdp-sample-close');
    if (closeBtn) setTimeout(function () { closeBtn.focus(); }, 30);
}
function closeSampleReader() {
    var modal = document.getElementById('sampleReaderModal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastSampleTrigger && typeof lastSampleTrigger.focus === 'function') {
        lastSampleTrigger.focus({ preventScroll: true });
    }
    lastSampleTrigger = null;
}

function selectPdpStar(val) {
    var ratingInput = document.getElementById('pdpRevRating');
    if (ratingInput) ratingInput.value = String(val);
    document.querySelectorAll('#pdpReviewForm .pdp-star-btn').forEach(function (btn) {
        var bVal = parseInt(btn.getAttribute('data-star-val') || '0', 10);
        var active = bVal <= val;
        btn.classList.toggle('is-selected', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
}

(function () {
    var form = document.getElementById('pdpReviewForm');
    if (!form) return;
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var alertEl = document.getElementById('pdpReviewAlert');
        var submitBtn = document.getElementById('pdpRevSubmitBtn');
        var nameEl = document.getElementById('pdpRevName');
        var commentEl = document.getElementById('pdpRevComment');
        var ratingEl = document.getElementById('pdpRevRating');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

        if (alertEl) alertEl.hidden = true;
        var nameVal = (nameEl?.value || '').trim();
        var commentVal = (commentEl?.value || '').trim();
        var ratingVal = parseInt(ratingEl?.value || '5', 10);
        if (nameVal.length < 2 || commentVal.length < 10) {
            if (alertEl) {
                alertEl.textContent = 'Vui lòng nhập tên (tối thiểu 2 ký tự) và nhận xét từ 10 ký tự trở lên.';
                alertEl.hidden = false;
            }
            return;
        }
        if (submitBtn) submitBtn.disabled = true;
        try {
            var res = await fetch('/api/books/' + encodeURIComponent(<?= json_encode((string) $book['id']) ?>) + '/reviews', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-SachHay-Request': '1' },
                body: JSON.stringify({ name: nameVal, rating: ratingVal, comment: commentVal, csrf: csrf })
            });
            var data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Không thể gửi đánh giá.');

            var emptyEl = document.getElementById('pdpReviewsEmpty');
            if (emptyEl) emptyEl.remove();

            var listEl = document.getElementById('pdpReviewsList');
            if (listEl && data.review) {
                var item = document.createElement('article');
                item.className = 'pdp-review-item';
                var head = document.createElement('div');
                head.className = 'pdp-review-head';
                var strong = document.createElement('strong');
                strong.textContent = data.review.name;
                head.appendChild(strong);
                if (data.review.verifiedPurchase) {
                    var badge = document.createElement('span');
                    badge.className = 'rev-verified-badge';
                    badge.textContent = '✓ Đã mua tại Sách Hay';
                    head.appendChild(badge);
                }
                var stars = document.createElement('span');
                stars.className = 'rev-stars';
                var rNum = Number(data.review.rating) || 5;
                stars.textContent = '★'.repeat(rNum) + '☆'.repeat(Math.max(0, 5 - rNum));
                var tm = document.createElement('time');
                tm.textContent = String(data.review.createdAt || '').slice(0, 10);
                head.append(stars, tm);

                var bodyP = document.createElement('p');
                bodyP.className = 'pdp-review-body';
                bodyP.textContent = data.review.comment;

                item.append(head, bodyP);
                listEl.prepend(item);
            }

            if (data.summary) {
                var avgEl = document.getElementById('pdpRevAvgVal');
                var totalEl = document.getElementById('pdpRevTotalCount');
                var lblEl = document.getElementById('pdpRevCountLabel');
                if (avgEl) avgEl.textContent = Number(data.summary.average || 0).toFixed(1);
                if (totalEl) totalEl.textContent = String(data.summary.count || 0);
                if (lblEl) lblEl.textContent = (data.summary.count || 0) + ' lượt đánh giá';
                var tot = Math.max(1, Number(data.summary.count || 0));
                [5, 4, 3, 2, 1].forEach(function (st) {
                    var cnt = Number((data.summary.distribution || {})[st] || 0);
                    var bar = document.querySelector('[data-star-bar="' + st + '"]');
                    var cntEl = document.querySelector('[data-star-count="' + st + '"]');
                    if (bar) bar.style.width = Math.round((cnt / tot) * 100) + '%';
                    if (cntEl) cntEl.textContent = String(cnt);
                });
            }
            if (commentEl) commentEl.value = '';
            if (typeof window.showToast === 'function') {
                window.showToast('Cảm ơn bạn đã gửi đánh giá sách!');
            }
        } catch (err) {
            if (alertEl) {
                alertEl.textContent = err.message || 'Không thể gửi đánh giá.';
                alertEl.hidden = false;
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
})();
</script>
