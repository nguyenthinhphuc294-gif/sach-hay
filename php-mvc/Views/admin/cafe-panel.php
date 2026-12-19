<?php
/**
 * Admin Partial: Quản trị Thực đơn Café Tầng 6 (#pane-cafe)
 * Thêm/sửa/xóa món, tải ảnh 1:1 >= 800x800 WebP, bật/tắt Hết hàng, chỉnh giá, size S/M/L & topping.
 */
$cafeList = is_array($cafeItems ?? null) ? $cafeItems : [];
$cafeGroupMap = is_array($cafeGroups ?? null) ? $cafeGroups : [];

$cafeTotalCount = count($cafeList);
$cafeInStockCount = 0;
$cafeOutStockCount = 0;
$cafeRealImgCount = 0;

foreach ($cafeList as $ci) {
    if (!empty($ci['inStock'])) {
        $cafeInStockCount++;
    } else {
        $cafeOutStockCount++;
    }
    if (!empty($ci['hasRealImage'])) {
        $cafeRealImgCount++;
    }
}
?>
<section class="admin-view-pane" id="pane-cafe" aria-label="Thực đơn Café Tầng 6">
    <div class="adm-pane-header">
        <div>
            <h2>Thực đơn Vườn Kính &amp; Café Sách (Tầng 6)</h2>
            <p>Quản lý toàn bộ bánh ngọt, sinh tố, trà sữa, trà trái cây &amp; cà phê tại danh mục <code>/cafe</code>. Ảnh tải lên tự động cắt vuông 1:1 chuẩn ≥ 800×800 WebP.</p>
        </div>
        <div class="adm-pane-actions" style="display:flex;gap:0.55rem;flex-wrap:wrap;">
            <a href="/admin/menu-images" class="btn-secondary-neutral" style="text-decoration:none;border-color:#d8bda1;background:#fbf3e8;color:#7c3a1d;font-weight:600;">
                <span>Kiểm duyệt ảnh món (/admin/menu-images)</span>
            </a>
            <a href="/cafe" target="_blank" rel="noopener" class="btn-secondary-neutral" style="text-decoration:none;">
                <span>Xem Café Tầng 6 ↗</span>
            </a>
            <button type="button" class="btn-topbar-action" data-admin-action="open-cafe-modal">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Thêm món mới</span>
            </button>
        </div>
    </div>

    <div class="cafe-adm-kpis">
        <div class="cafe-adm-kpi">
            <span>Tổng thực đơn</span>
            <strong><?= $cafeTotalCount ?> món</strong>
        </div>
        <div class="cafe-adm-kpi is-good">
            <span>Đang phục vụ</span>
            <strong><?= $cafeInStockCount ?> món</strong>
        </div>
        <div class="cafe-adm-kpi <?= $cafeOutStockCount > 0 ? 'is-warn' : '' ?>">
            <span>Tạm hết hàng</span>
            <strong><?= $cafeOutStockCount ?> món</strong>
        </div>
        <div class="cafe-adm-kpi">
            <span>Ảnh thật 1:1 WebP</span>
            <strong><?= $cafeRealImgCount ?> / <?= $cafeTotalCount ?> file</strong>
        </div>
    </div>

    <div class="adm-card" style="padding: 0.95rem 1.1rem; margin-bottom: 1rem;">
        <div class="cafe-adm-toolbar">
            <div class="cafe-adm-pills" role="group" aria-label="Lọc theo nhóm món">
                <button type="button" class="voucher-filter-pill cafe-group-pill active" data-admin-action="cafe-group-filter" data-cgroup="all" aria-pressed="true">
                    Tất cả (<?= $cafeTotalCount ?>)
                </button>
                <?php foreach ($cafeGroupMap as $gKey => $gLabel):
                    $gCnt = count(array_filter($cafeList, static fn(array $x): bool => ($x['groupKey'] ?? '') === $gKey));
                ?>
                    <button type="button" class="voucher-filter-pill cafe-group-pill" data-admin-action="cafe-group-filter" data-cgroup="<?= $e($gKey) ?>" aria-pressed="false">
                        <?= $e($gLabel) ?> (<?= $gCnt ?>)
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="cafe-adm-filters">
                <input type="search"
                       id="cafeAdminSearch"
                       class="filter-input-search"
                       placeholder="Tìm tên món, slug, thành phần..."
                       aria-label="Tìm món trong thực đơn Café 6F">
                <select id="cafeAdminStatusFilter" class="filter-select" aria-label="Trạng thái món & ảnh">
                    <option value="all">Mọi trạng thái</option>
                    <option value="in_stock">Đang còn món</option>
                    <option value="out_of_stock">Tạm hết hàng</option>
                    <option value="missing_image">Chưa có ảnh thật</option>
                    <option value="has_image">Đã có ảnh thật</option>
                </select>
            </div>
        </div>
    </div>

    <div class="adm-card" style="padding: 0; overflow: hidden;">
        <div style="overflow-x: auto;">
            <table class="dash-table cafe-admin-table" aria-label="Danh sách món Thực đơn Café Tầng 6">
                <thead>
                    <tr>
                        <th scope="col" style="width:74px;">Ảnh 1:1</th>
                        <th scope="col">Tên món &amp; Đường dẫn ảnh</th>
                        <th scope="col" style="width:210px;">Giá &amp; Size / Topping</th>
                        <th scope="col" style="width:140px;">Tình trạng</th>
                        <th scope="col" style="width:150px;text-align:right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="cafeAdminTableBody">
                    <?php foreach ($cafeList as $ci):
                        $sizesSummary = implode(' · ', array_map(
                            static fn(array $sz): string => ($sz['code'] ?? 'S') . ((int) ($sz['delta'] ?? 0) > 0 ? (' +' . number_format((int) $sz['delta'] / 1000, 0) . 'k') : ' +0đ'),
                            $ci['sizes'] ?? []
                        ));
                        $topCount = count($ci['toppings'] ?? []);
                        $searchText = mb_strtolower(implode(' ', [
                            $ci['title'] ?? '',
                            $ci['slug'] ?? '',
                            $ci['groupLabel'] ?? '',
                            $ci['shortDesc'] ?? '',
                            $ci['ingredients'] ?? '',
                            $ci['badge'] ?? '',
                        ]), 'UTF-8');
                        $itemJson = json_encode($ci, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
                    ?>
                        <tr class="cafe-admin-row <?= empty($ci['inStock']) ? 'is-out' : '' ?>"
                            data-group="<?= $e($ci['groupKey']) ?>"
                            data-stock="<?= !empty($ci['inStock']) ? 'in_stock' : 'out_of_stock' ?>"
                            data-image="<?= !empty($ci['hasRealImage']) ? 'has_image' : 'missing_image' ?>"
                            data-search="<?= $e($searchText) ?>">
                            <td>
                                <?php if (!empty($ci['hasRealImage'])): ?>
                                    <img src="<?= $e($ci['displayImage']) ?>"
                                         alt="<?= $e($ci['title']) ?>"
                                         width="54"
                                         height="54"
                                         loading="lazy"
                                         class="cafe-adm-thumb">
                                <?php else: ?>
                                    <div class="cafe-adm-placeholder" title="Đang chờ bổ sung file server/public<?= $e($ci['imagePath']) ?>">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M17 8h1a4 4 0 1 1 0 8h-1"/>
                                            <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                                            <line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/>
                                        </svg>
                                        <span>Chờ ảnh</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="cafe-adm-title-row">
                                    <strong><?= $e($ci['title']) ?></strong>
                                    <?php if (!empty($ci['badge'])): ?>
                                        <span class="cafe-adm-badge"><?= $e($ci['badge']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="cafe-adm-meta">
                                    <span class="cat-pill"><?= $e($ci['groupLabel']) ?></span>
                                    <span>⏱ <?= (int) $ci['prepMinutes'] ?> phút</span>
                                    <span>Đã bán: <?= number_format((int) $ci['soldCount'], 0, ',', '.') ?></span>
                                </div>
                                <div class="cafe-adm-path">
                                    <code>server/public<?= $e($ci['imagePath']) ?></code>
                                    <?php if (!empty($ci['hasRealImage'])): ?>
                                        <span class="cafe-img-ok">✓ Đã có ảnh</span>
                                    <?php else: ?>
                                        <span class="cafe-img-wait">⏳ Đang cập nhật ảnh</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <strong style="font-size:0.95rem;color:var(--adm-brand);"><?= $money($ci['price']) ?></strong>
                                <div style="font-size:0.76rem;color:var(--adm-text-secondary);margin-top:0.2rem;"><?= $e($sizesSummary) ?></div>
                                <div style="font-size:0.75rem;color:var(--adm-text-muted);margin-top:0.12rem;">
                                    <?= $topCount > 0 ? ($topCount . ' topping tùy chọn') : 'Không dùng topping' ?>
                                    <?= !empty($ci['hasSugarIce']) ? ' · Đường/Đá' : '' ?>
                                </div>
                            </td>
                            <td>
                                <form method="post" action="/admin" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="toggle_cafe_stock">
                                    <input type="hidden" name="cafe_id" value="<?= $e($ci['id']) ?>">
                                    <button type="submit"
                                            class="cafe-stock-toggle-btn <?= !empty($ci['inStock']) ? 'is-in' : 'is-out' ?>"
                                            title="Bấm để chuyển đổi Còn món / Hết hàng">
                                        <?= !empty($ci['inStock']) ? '✓ Còn món' : '✕ Hết hàng' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="inventory-actions">
                                    <button type="button"
                                            class="btn-mini-edit"
                                            data-admin-action="edit-cafe-item"
                                            data-cafe-json="<?= $e($itemJson) ?>">
                                        Sửa
                                    </button>
                                    <button type="button"
                                            class="btn-mini-delete"
                                            data-admin-action="delete-cafe-item"
                                            data-cafe-id="<?= $e($ci['id']) ?>"
                                            data-cafe-title="<?= $e($ci['title']) ?>">
                                        Xóa
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="adm-empty-filter-box" id="cafeAdminEmpty" hidden style="padding:1.5rem;text-align:center;">
            <strong>Không có món nào khớp với bộ lọc hiện tại.</strong>
            <div style="margin-top:0.6rem;">
                <button type="button" class="btn-secondary-neutral" data-admin-action="reset-cafe-filters">Xem toàn bộ <?= $cafeTotalCount ?> món</button>
            </div>
        </div>
    </div>
</section>
