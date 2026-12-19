<?php
// php-mvc/Views/partials/cafe-6f-menu.php
declare(strict_types=1);

if (!function_exists('cfPlaceholderIconSvg')) {
    function cfPlaceholderIconSvg(string $groupKey): string
    {
        $path = match ($groupKey) {
            'banh' => '<path d="M5 18h14v2H5v-2Zm2-5h10a2 2 0 0 1 2 2v3H5v-3a2 2 0 0 1 2-2Zm2-4h6a2 2 0 0 1 2 2v2H7v-2a2 2 0 0 1 2-2Zm3-4c1.1 1.1 1.1 2.4 0 3.2-1.1-.8-1.1-2.1 0-3.2Z"/>',
            'sinh-to' => '<path d="M7 9h10l-1.4 11H8.4L7 9Zm-1 0h12M12 4v5m3-4-2 4"/><circle cx="10.5" cy="14.5" r="1"/><circle cx="13.5" cy="16.5" r="1"/>',
            'tra-sua' => '<path d="M7 9h10l-1.3 11H8.3L7 9Zm-1 0h12M13 3l-1.5 6"/><circle cx="9.8" cy="17.2" r="1.1" fill="currentColor"/><circle cx="12.2" cy="17.5" r="1.1" fill="currentColor"/><circle cx="14.4" cy="17.1" r="1.1" fill="currentColor"/>',
            'tra-trai-cay' => '<path d="M7.5 8.5h9l-1.1 11.5H8.6L7.5 8.5Zm-1 0h11M15 4.5a3.5 3.5 0 0 1 2.5 5.8M11 13.5c1.5-1.2 3.2 0 2 2-1.2 1.2-2.8-.2-2-2Z"/>',
            default => '<path d="M5 10h11v5a5.5 5.5 0 0 1-11 0v-5Zm11 1.2h2a2.2 2.2 0 0 1 0 4.4h-2M4 20h13M8.5 6.5c0-1 .8-1.4.8-2.4m3.2 2.4c0-1 .8-1.4.8-2.4"/>',
        };
        return '<svg class="ptb-cf-ph__svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }
}

$cfMenu = is_array($bp['cafeMenu'] ?? null) ? $bp['cafeMenu'] : [];
$cfGroups = is_array($bp['cafeGroups'] ?? null) ? $bp['cafeGroups'] : [];
$cfGroupCounts = [];
foreach ($cfMenu as $mIt) {
    $gk = (string) ($mIt['groupKey'] ?? '');
    $cfGroupCounts[$gk] = ($cfGroupCounts[$gk] ?? 0) + 1;
}
?>

<!-- THỰC ĐƠN ĐẶT MÓN TRỰC TIẾP VƯỜN KÍNH & CAFÉ SÁCH TẦNG 6 -->
<section id="ptb-cafe-menu" class="ptb-cf-section" data-cf-menu-section aria-labelledby="ptb-cf-menu-heading">
    <div class="ptb-cf-head">
        <div class="ptb-cf-head__copy">
            <p class="ptb-kicker">THỰC ĐƠN TRỰC TUYẾN TẦNG 6 · BÁNH TƯƠI · SINH TỐ · TRÀ SỮA · BARISTA</p>
            <h3 id="ptb-cf-menu-heading">Thực Đơn Café 6F — Phục Vụ Tận Bàn Cạnh Kệ Sách Hoặc Mang Đi</h3>
            <p>Tùy chỉnh Size S/M/L, độ ngọt, mức đá và topping cho từng món. Dùng chung giỏ hàng &amp; mã ưu đãi với sách toàn tòa nhà.</p>
        </div>
        <div class="ptb-cf-head__actions">
            <a href="/toa-nha#ptb-floor-6" class="ptb-btn ptb-btn--outline">
                🏛️ Xem Không Gian Vườn Kính 6F
            </a>
            <a href="/cart" class="ptb-btn ptb-btn--primary">
                🛒 Xem Giỏ Hàng &amp; Đặt Món →
            </a>
        </div>
    </div>

    <!-- Thanh lọc nhóm + tìm kiếm + sắp xếp -->
    <div class="ptb-cf-toolbar">
        <div class="ptb-cf-tabs" role="tablist" aria-label="Lọc nhóm món Thực đơn Café 6F">
            <button type="button" class="ptb-cf-tab is-active" data-cf-group="all" role="tab" aria-selected="true">
                Tất cả <span><?= count($cfMenu) ?></span>
            </button>
            <?php foreach ($cfGroups as $gKey => $gLabel): ?>
                <button type="button" class="ptb-cf-tab" data-cf-group="<?= $e($gKey) ?>" role="tab" aria-selected="false">
                    <?= $e($gLabel) ?> <span><?= (int) ($cfGroupCounts[$gKey] ?? 0) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="ptb-cf-controls">
            <label class="ptb-cf-search">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>
                </svg>
                <input
                    type="search"
                    data-cf-search
                    maxlength="100"
                    placeholder="Tìm món: tiramisu, cafe muối, trà đào..."
                    aria-label="Tìm món trong Thực đơn Café 6F"
                >
            </label>

            <label class="ptb-cf-sort">
                <span class="ptb-sr-only">Sắp xếp thực đơn</span>
                <select data-cf-sort aria-label="Sắp xếp thực đơn Café 6F">
                    <option value="popular">Bán chạy nhất</option>
                    <option value="price-asc">Giá thấp → cao</option>
                    <option value="price-desc">Giá cao → thấp</option>
                    <option value="prep-asc">Chuẩn bị nhanh nhất</option>
                </select>
            </label>
        </div>
    </div>

    <!-- Lưới món ăn & đồ uống (Desktop 4 cột, Mobile 2 cột) -->
    <div class="ptb-cf-grid" data-cf-grid>
        <?php foreach ($cfMenu as $item):
            $inStock = !empty($item['inStock']);
            $badge = (string) ($item['badge'] ?? '');
            $badgeClass = match ($badge) {
                'Best seller' => 'ptb-cf-badge--best',
                'Mới' => 'ptb-cf-badge--new',
                'Chay' => 'ptb-cf-badge--vegan',
                default => '',
            };
        ?>
            <article
                class="ptb-cf-card<?= $inStock ? '' : ' is-out' ?>"
                data-cf-card="<?= $e($item['id']) ?>"
                data-group="<?= $e($item['groupKey']) ?>"
                data-price="<?= (int) $item['price'] ?>"
                data-sold="<?= (int) $item['soldCount'] ?>"
                data-prep="<?= (int) $item['prepMinutes'] ?>"
            >
                <div class="ptb-cf-card__media">
                    <?php if ($badge !== ''): ?>
                        <span class="ptb-cf-badge <?= $badgeClass ?>"><?= $e($badge) ?></span>
                    <?php endif; ?>
                    <span class="ptb-cf-prep" title="Thời gian chuẩn bị dự kiến">⏱ <?= (int) $item['prepMinutes'] ?> phút</span>

                    <?php if (!empty($item['hasRealImage'])): ?>
                        <img
                            src="<?= $e($item['displayImage']) ?>"
                            alt="<?= $e($item['title']) ?>"
                            width="800"
                            height="800"
                            loading="lazy"
                            decoding="async"
                        >
                    <?php else: ?>
                        <div class="ptb-cf-ph" aria-label="<?= $e($item['title']) ?> — Đang cập nhật ảnh">
                            <span class="ptb-cf-ph__orb"><?= cfPlaceholderIconSvg((string) $item['groupKey']) ?></span>
                            <strong class="ptb-cf-ph__txt">Đang cập nhật ảnh</strong>
                            <small class="ptb-cf-ph__sub"><?= $e($item['groupLabel']) ?> · 6F</small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="ptb-cf-card__body">
                    <span class="ptb-cf-card__cat"><?= $e($item['groupLabel']) ?></span>
                    <h4 class="ptb-cf-card__title"><?= $e($item['title']) ?></h4>
                    <p class="ptb-cf-card__desc"><?= $e($item['shortDesc']) ?></p>

                    <div class="ptb-cf-card__foot">
                        <strong class="ptb-cf-card__price"><?= $money($item['price']) ?></strong>
                        <?php if ($inStock): ?>
                            <button
                                type="button"
                                class="ptb-buy-btn ptb-cf-order-btn"
                                data-cf-open-order="<?= $e($item['id']) ?>"
                                aria-label="Tùy chỉnh và đặt món <?= $e($item['title']) ?>"
                            >
                                + Chọn món
                            </button>
                        <?php else: ?>
                            <span class="ptb-cf-out-tag">Hết hàng</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="ptb-cf-empty" data-cf-empty hidden>
        <p>Không tìm thấy món phù hợp với bộ lọc hiện tại.</p>
        <button type="button" class="ptb-btn ptb-btn--outline" data-cf-reset>Xem lại toàn bộ 27 món</button>
    </div>

    <?php $cfCredits = is_array($bp['cafeCredits'] ?? null) ? $bp['cafeCredits'] : []; ?>
    <?php if ($cfCredits !== []): ?>
        <details class="ptb-cf-credits">
            <summary>
                <span>Nguồn ảnh &amp; giấy phép thực đơn (<?= count($cfCredits) ?> món ghi công tác giả)</span>
            </summary>
            <ul class="ptb-cf-credits__list">
                <?php foreach ($cfCredits as $cr): ?>
                    <li>
                        <strong><?= $e($cr['title']) ?>:</strong>
                        Ảnh bởi <?= $e($cr['author']) ?>
                        <?php if (!empty($cr['pageUrl'])): ?>
                            (<a href="<?= $e($cr['pageUrl']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($cr['source']) ?></a>)
                        <?php else: ?>
                            (<?= $e($cr['source']) ?>)
                        <?php endif; ?>
                        ·
                        <?php if (!empty($cr['licenseUrl'])): ?>
                            <a href="<?= $e($cr['licenseUrl']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($cr['license']) ?></a>
                        <?php else: ?>
                            <span><?= $e($cr['license']) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</section>
