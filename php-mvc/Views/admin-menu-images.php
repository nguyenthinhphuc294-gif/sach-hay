<?php
/**
 * Trang kiểm duyệt nội bộ /admin/menu-images (Chỉ Quản trị viên mới xem được)
 * - Lưới toàn bộ 27 món Thực đơn Café Tầng 6 cạnh ảnh 800×800 WebP đã chọn
 * - Nút "Đổi ảnh khác" (lấy ứng viên tiếp theo từ nguồn bản quyền), "Tải ảnh của tôi lên", "Duyệt công khai / Tạm ẩn", "Gỡ về khung chờ"
 * - 0 inline JS handlers, 0 body CSS, 0 View SQL.
 */
$items = is_array($reviewItems ?? null) ? $reviewItems : [];
$groups = is_array($cafeGroups ?? null) ? $cafeGroups : [];

$totalCount = count($items);
$highCount = 0;
$lowCount = 0;
$missingCount = 0;
$approvedCount = 0;

foreach ($items as $it) {
    if (empty($it['fileExists'])) {
        $missingCount++;
    } elseif (($it['confidence'] ?? '') === 'low') {
        $lowCount++;
    } else {
        $highCount++;
    }
    if (!empty($it['approved'])) {
        $approvedCount++;
    }
}
?>
<div class="ami-shell">
    <header class="ami-topbar">
        <div class="ami-topbar__inner">
            <div class="ami-topbar__title">
                <a href="/admin#cafe" class="btn-secondary-neutral" style="text-decoration:none;">← Quản trị Café 6F</a>
                <div>
                    <h1>Kiểm Duyệt Ảnh Thực Đơn Café Tầng 6</h1>
                    <p>Tất cả ảnh lưu cục bộ <code>800×800 WebP</code> (0 hotlink) · Kèm thông tin bản quyền trong <code>/images/menu/CREDITS.json</code></p>
                </div>
            </div>
            <div class="ami-topbar__actions">
                <a href="/images/menu/CREDITS.json" target="_blank" rel="noopener" class="btn-secondary-neutral" style="text-decoration:none;">Xem CREDITS.json ↗</a>
                <a href="/cafe" target="_blank" rel="noopener" class="btn-topbar-action" style="text-decoration:none;">Xem Danh Mục Café ↗</a>
            </div>
        </div>
    </header>

    <main class="ami-main">
        <?php if (!empty($flash)): ?>
            <div class="admin-alert-banner" role="status">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <span><?= $e($flash) ?></span>
            </div>
        <?php endif; ?>

        <section class="cafe-adm-kpis" aria-label="Tổng quan trạng thái ảnh thực đơn">
            <div class="cafe-adm-kpi is-good">
                <span>Đạt chuẩn · Tin cậy cao</span>
                <strong><?= $highCount ?> / <?= $totalCount ?> món</strong>
            </div>
            <div class="cafe-adm-kpi <?= $lowCount > 0 ? 'is-warn' : '' ?>">
                <span>Độ tin cậy thấp · Cần xem lại</span>
                <strong><?= $lowCount ?> món</strong>
            </div>
            <div class="cafe-adm-kpi">
                <span>Chưa có ảnh · Hiện khung chờ</span>
                <strong><?= $missingCount ?> món</strong>
            </div>
            <div class="cafe-adm-kpi">
                <span>Đang bật công khai ngoài 6F</span>
                <strong><?= $approvedCount ?> / <?= $totalCount ?> món</strong>
            </div>
        </section>

        <section class="adm-card ami-filter-card" aria-label="Bộ lọc kiểm duyệt ảnh">
            <div class="ami-filter-pills" role="group" aria-label="Lọc theo mức độ tin cậy">
                <button type="button" class="voucher-filter-pill active" data-ami-conf="all" aria-pressed="true">Tất cả (<?= $totalCount ?>)</button>
                <button type="button" class="voucher-filter-pill" data-ami-conf="low" aria-pressed="false">Cần xem lại (<?= $lowCount ?>)</button>
                <button type="button" class="voucher-filter-pill" data-ami-conf="missing" aria-pressed="false">Còn thiếu ảnh (<?= $missingCount ?>)</button>
                <button type="button" class="voucher-filter-pill" data-ami-conf="high" aria-pressed="false">Độ tin cậy cao (<?= $highCount ?>)</button>
            </div>
            <div class="ami-filter-inputs">
                <select id="amiGroupSelect" class="filter-select" aria-label="Lọc theo nhóm món">
                    <option value="all">Mọi nhóm món</option>
                    <?php foreach ($groups as $gk => $gl): ?>
                        <option value="<?= $e($gk) ?>"><?= $e($gl) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="search" id="amiSearchInput" class="filter-input-search" placeholder="Tìm món, slug, tác giả..." aria-label="Tìm kiếm món">
            </div>
        </section>

        <section class="ami-grid" id="amiCardsGrid" aria-label="Danh sách 27 món và ảnh đã chọn">
            <?php foreach ($items as $it):
                $slug = (string) $it['slug'];
                $conf = (string) ($it['confidence'] ?? 'missing');
                $hasImg = !empty($it['fileExists']);
                $approved = !empty($it['approved']);
                $candIdx = (int) ($it['candidateIndex'] ?? 0) + 1;
                $candTotal = max(1, (int) ($it['candidateCount'] ?? 0));
                $searchHay = mb_strtolower($it['title'] . ' ' . $slug . ' ' . $it['groupLabel'] . ' ' . ($it['author'] ?? ''), 'UTF-8');
            ?>
                <article class="ami-card ami-card--<?= $e($conf) ?>"
                         id="card-<?= $e($slug) ?>"
                         data-conf="<?= $e($conf) ?>"
                         data-group="<?= $e($it['groupKey']) ?>"
                         data-search="<?= $e($searchHay) ?>">
                    <div class="ami-card__media">
                        <?php if ($hasImg): ?>
                            <img src="<?= $e($it['previewUrl']) ?>"
                                 alt="<?= $e($it['title']) ?>"
                                 width="400"
                                 height="400"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="ami-card__waiting">
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17 8h1a4 4 0 1 1 0 8h-1"/>
                                    <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                                    <line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/>
                                </svg>
                                <strong>Đang cập nhật ảnh</strong>
                                <small>Không dùng ảnh gần giống cho có</small>
                            </div>
                        <?php endif; ?>

                        <span class="ami-conf-badge ami-conf-badge--<?= $e($conf) ?>">
                            <?php if ($conf === 'high'): ?>
                                ✓ Đạt chuẩn
                            <?php elseif ($conf === 'low'): ?>
                                ⚠ Cần xem lại
                            <?php else: ?>
                                ⏳ Thiếu ảnh
                            <?php endif; ?>
                        </span>

                        <?php if ($hasImg): ?>
                            <span class="ami-vis-badge <?= $approved ? 'is-live' : 'is-hidden' ?>">
                                <?= $approved ? 'Đang công khai' : 'Đang tạm ẩn' ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="ami-card__body">
                        <div class="ami-card__meta">
                            <span class="cat-pill"><?= $e($it['groupLabel']) ?></span>
                            <strong><?= $money($it['price']) ?></strong>
                        </div>
                        <h2 class="ami-card__title"><?= $e($it['title']) ?></h2>
                        <code class="ami-card__path">server/public<?= $e($it['imagePath']) ?></code>

                        <?php if (!empty($it['confidenceNote'])): ?>
                            <p class="ami-card__note"><?= $e($it['confidenceNote']) ?></p>
                        <?php endif; ?>

                        <?php if ($hasImg && !empty($it['source'])): ?>
                            <div class="ami-card__credit">
                                <div><strong>Nguồn:</strong> <?= $e($it['source']) ?> · <strong>Giấy phép:</strong> <?= $e($it['license'] ?: 'Hợp lệ') ?></div>
                                <div><strong>Tác giả:</strong> <?= $e($it['author'] ?: 'Không ghi') ?>
                                    <?php if ((int) $it['originalWidth'] > 0): ?>
                                        (Gốc <?= (int) $it['originalWidth'] ?>×<?= (int) $it['originalHeight'] ?>px)
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($it['pageUrl'])): ?>
                                    <a href="<?= $e($it['pageUrl']) ?>" target="_blank" rel="noopener noreferrer">Mở trang ảnh gốc kiểm tra giấy phép ↗</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- 1. NÚT ĐỔI ẢNH KHÁC (LẤY ỨNG VIÊN TIẾP THEO HOẶC TÌM TỪ KHÓA MỚI) -->
                        <form action="/admin/menu-images" method="post" class="ami-cycle-form">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="action" value="cycle_candidate">
                            <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                            <div class="ami-cycle-row">
                                <input type="text"
                                       name="custom_query"
                                       class="filter-input-search"
                                       placeholder="Từ khóa EN khác (tùy chọn)..."
                                       aria-label="Từ khóa tiếng Anh tìm ứng viên mới cho <?= $e($it['title']) ?>">
                                <button type="submit" class="btn-secondary-neutral ami-btn-cycle">
                                    🔄 Đổi ảnh khác<?= (int) $it['candidateCount'] > 1 ? " ({$candIdx}/{$candTotal})" : '' ?>
                                </button>
                            </div>
                        </form>

                        <!-- 2. TẢI ẢNH CỦA TÔI LÊN + DUYỆT / TẠM ẨN / GỠ ẢNH -->
                        <div class="ami-bottom-actions">
                            <form action="/admin/menu-images" method="post" enctype="multipart/form-data" class="ami-upload-form">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="action" value="upload_owner_image">
                                <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                <label class="btn-topbar-action ami-upload-btn">
                                    <span>⬆ Tải ảnh của tôi lên</span>
                                    <input type="file" name="owner_image" accept="image/webp,image/jpeg,image/png" data-ami-auto-upload hidden>
                                </label>
                            </form>

                            <?php if ($hasImg): ?>
                                <form action="/admin/menu-images" method="post" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="toggle_approve">
                                    <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                    <input type="hidden" name="approved" value="<?= $approved ? '0' : '1' ?>">
                                    <button type="submit" class="btn-mini-edit">
                                        <?= $approved ? 'Tạm ẩn' : '✓ Duyệt hiển thị' ?>
                                    </button>
                                </form>

                                <form action="/admin/menu-images" method="post" style="margin:0;" data-ami-confirm-clear="<?= $e($it['title']) ?>">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="clear_image">
                                    <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                    <button type="submit" class="btn-mini-delete" title="Gỡ ảnh này về khung chờ Đang cập nhật ảnh">Gỡ</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="adm-card" id="amiEmptyNotice" hidden style="text-align:center;padding:1.5rem;">
            <strong>Không có món nào khớp với bộ lọc hiện tại.</strong>
        </div>
    </main>
</div>
