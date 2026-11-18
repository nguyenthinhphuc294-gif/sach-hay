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
?>

<nav class="crumb pdp-crumb" aria-label="Đường dẫn">
    <a href="/">Trang chủ</a>
    <span aria-hidden="true">/</span>
    <a href="/books">Tất cả sách</a>
    <?php if ($category !== ''): ?>
        <span aria-hidden="true">/</span>
        <a href="/books?category=<?= urlencode($category) ?>"><?= $e($category) ?></a>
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

            <button type="button" class="pdp-cover-zoom-btn" onclick="openCoverLightbox()" aria-label="Phóng to ảnh bìa <?= $e($book['title']) ?>">
                <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>">
                <span class="pdp-zoom-hint">🔍 Phóng to bìa</span>
            </button>
        </div>

        <div class="pdp-gallery-perks">
            <div class="pdp-perk-pill">
                <span>🛡️</span>
                <div>
                    <strong>100% Chính hãng</strong>
                    <small>Nhập trực tiếp từ NXB</small>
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
                <span class="pdp-stock-pill in-stock">● Còn <?= number_format($stock, 0, ',', '.') ?> cuốn</span>
            <?php else: ?>
                <span class="pdp-stock-pill out-stock">● Tạm hết hàng</span>
            <?php endif; ?>
        </div>

        <h1 class="pdp-title"><?= $e($book['title']) ?></h1>

        <div class="pdp-byline-grid">
            <?php if ($author !== ''): ?>
                <div class="pdp-byline-item">
                    <span>Tác giả</span>
                    <a href="/books?q=<?= urlencode($author) ?>"><?= $e($author) ?></a>
                </div>
            <?php endif; ?>
            <?php if ($publisher !== ''): ?>
                <div class="pdp-byline-item">
                    <span>Nhà xuất bản</span>
                    <a href="/books?publisher=<?= urlencode($publisher) ?>"><?= $e($publisher) ?></a>
                </div>
            <?php endif; ?>
            <?php if ($isbn !== ''): ?>
                <div class="pdp-byline-item">
                    <span>Mã ISBN</span>
                    <code><?= $e($isbn) ?></code>
                </div>
            <?php endif; ?>
            <div class="pdp-byline-item">
                <span>Hình thức</span>
                <strong>Bìa mềm · Tiếng Việt</strong>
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
                            <input type="number" name="quantity" id="pdpQtyInput" min="1" max="<?= $maxQty ?>" value="1" required>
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
                    <?php if ($category !== ''): ?>
                        <a href="/books?category=<?= urlencode($category) ?>" class="pdp-btn-browse">Xem sách <?= $e($category) ?> →</a>
                    <?php else: ?>
                        <a href="/books" class="pdp-btn-browse">Xem tất cả sách →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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
                            <th>Tác giả</th>
                            <td><a href="/books?q=<?= urlencode($author) ?>"><?= $e($author) ?></a></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($publisher !== ''): ?>
                        <tr>
                            <th>Nhà xuất bản</th>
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
                            <th>Mã ISBN</th>
                            <td><code><?= $e($isbn) ?></code></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Hình thức</th>
                        <td>Bìa mềm</td>
                    </tr>
                    <tr>
                        <th>Ngôn ngữ</th>
                        <td>Tiếng Việt</td>
                    </tr>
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
                <li><span>✓</span> Kiểm tra ngoại quan sách trước khi thanh toán COD.</li>
                <li><span>✓</span> Đổi trả miễn phí 100% trong vòng 7 ngày nếu có lỗi.</li>
                <li><span>✓</span> Hỗ trợ xuất hóa đơn điện tử khi đặt hàng.</li>
            </ul>
        </div>
    </aside>
</section>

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
                (static function ($book, $e, $money, $csrf) {
                    $catalogDetailed = false;
                    $isFlashSaleCatalog = false;
                    require __DIR__ . '/book-card.php';
                })($relBook, $e, $money, $csrf);
                ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Cover Zoom Lightbox Modal -->
<div id="coverLightboxModal" class="pdp-lightbox" hidden role="dialog" aria-modal="true" aria-label="Xem ảnh bìa kích thước lớn">
    <div class="pdp-lightbox-backdrop" onclick="closeCoverLightbox()"></div>
    <div class="pdp-lightbox-inner">
        <button type="button" class="pdp-lightbox-close" onclick="closeCoverLightbox()" aria-label="Đóng xem ảnh">&times;</button>
        <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>">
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

function openCoverLightbox() {
    var modal = document.getElementById('coverLightboxModal');
    if (!modal) return;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
}

function closeCoverLightbox() {
    var modal = document.getElementById('coverLightboxModal');
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeCoverLightbox();
});
</script>
