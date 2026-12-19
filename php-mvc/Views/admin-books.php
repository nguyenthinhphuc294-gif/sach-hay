<?php
$inventoryCategories = array_unique(array_filter(array_column($inventory, 'categoryName')));
sort($inventoryCategories);
$inventoryStates = [
    'active' => ['Đang bán', $totalBooks],
    'hidden' => ['Đã ẩn', count($inventory) - $totalBooks],
    'all' => ['Tất cả', count($inventory)],
];
?>
<section class="admin-view-pane" id="pane-books" aria-label="Kho sản phẩm">
    <script type="application/json" id="inventoryData"><?= json_encode($inventory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
    <div class="inventory-tools">
        <div class="inventory-states" role="group" aria-label="Trạng thái sản phẩm">
            <?php foreach ($inventoryStates as $state => [$label, $count]): ?>
                <button type="button" data-state="<?= $e($state) ?>" aria-pressed="<?= $state === 'active' ? 'true' : 'false' ?>">
                    <?= $e($label) ?> <span><?= $e($count) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="inventory-filters">
            <label class="inventory-search">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                <input type="search" id="inventoryQuery" aria-label="Tìm trong kho" placeholder="Tên, tác giả, ISBN, NXB…" maxlength="160">
            </label>
            <select class="filter-select" id="inventoryCategory" aria-label="Danh mục">
                <option value="">Mọi danh mục</option>
                <?php foreach ($inventoryCategories as $category): ?>
                    <option value="<?= $e($category) ?>"><?= $e($category) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="filter-select" id="inventoryStock" aria-label="Tồn kho">
                <option value="">Mọi mức tồn</option>
                <option value="urgent">Còn 0–10</option>
                <option value="good">Trên 10</option>
                <option value="warn">Sắp hết (1–10)</option>
                <option value="danger">Hết hàng</option>
            </select>
            <select class="filter-select" id="inventorySort" aria-label="Sắp xếp">
                <option value="">Mới nhất</option>
                <option value="title">Tên A–Z</option>
                <option value="price">Giá tăng dần</option>
                <option value="-price">Giá giảm dần</option>
                <option value="stock">Tồn ít nhất</option>
                <option value="-stock">Tồn nhiều nhất</option>
            </select>
            <a href="/admin/export?type=inventory" class="btn-secondary-neutral" style="text-decoration:none; white-space:nowrap;">⬇ Xuất CSV tồn kho</a>
        </div>
    </div>
    <div class="inventory-summary">
        <label class="inventory-check"><input id="inventoryAll" type="checkbox">Chọn cả trang</label>
        <span id="inventoryCount" role="status"></span>
    </div>
    <div id="inventoryBulk" hidden>
        <strong id="inventorySelected" role="status"></strong>
        <button type="button" class="btn-mini-edit" id="inventoryBulkSetStock">Đặt tồn kho</button>
        <button type="button" class="btn-mini-edit" id="inventoryBulkAdjustStock">Cộng/trừ tồn</button>
        <button type="button" class="btn-mini-edit" id="inventoryBulkCategory">Đổi danh mục</button>
        <button type="button" class="btn-mini-edit" id="inventoryHide">Ẩn</button>
        <button type="button" class="btn-mini-edit" id="inventoryRestore">Khôi phục</button>
        <button type="button" class="btn-mini-delete" id="inventoryDelete">Xóa đã chọn</button>
        <button type="button" class="btn-mini-edit" id="inventoryClear">Bỏ chọn</button>
    </div>
    <div class="inventory-list">
        <table class="dash-table" aria-label="Danh sách sản phẩm">
            <thead>
                <tr>
                    <th scope="col" aria-label="Chọn"></th>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Giá bán</th>
                    <th scope="col">Tồn kho</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody id="inventoryRows"></tbody>
        </table>
        <div class="adm-empty-filter-box" id="inventoryEmpty" hidden>
            <strong id="inventoryEmptyTitle"></strong>
            <button type="button" class="btn-secondary-neutral" id="inventoryReset">Xem tất cả sản phẩm</button>
        </div>
    </div>
    <nav class="inventory-pages" aria-label="Phân trang kho sản phẩm" hidden>
        <button type="button" class="btn-secondary-neutral" id="inventoryPrev">‹ Trước</button>
        <span id="inventoryPage"></span>
        <button type="button" class="btn-secondary-neutral" id="inventoryNext">Sau ›</button>
    </nav>

    <template id="inventoryRow">
        <tr>
            <td><label class="inventory-check"><input type="checkbox"></label></td>
            <td>
                <div class="inventory-book">
                    <img class="thumb-preview-img" width="38" height="52" loading="lazy" alt="">
                    <div>
                        <span class="inventory-hidden" hidden>Đã ẩn</span>
                        <strong></strong>
                        <div class="inventory-info"></div>
                        <div class="inventory-isbn"></div>
                    </div>
                </div>
            </td>
            <td><b></b><del hidden></del></td>
            <td><span class="stock-tag"></span></td>
            <td><div class="inventory-actions">
                <button type="button" class="btn-mini-edit"></button>
                <button type="button" class="btn-mini-delete"></button>
                <button type="button" class="btn-mini-delete btn-mini-hard-delete" hidden></button>
            </div></td>
        </tr>
    </template>
    <dialog id="inventoryDialog" aria-labelledby="inventoryHeading" aria-describedby="inventoryTarget inventoryNote">
        <form action="/admin" method="post">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <div id="inventoryFields"></div>
            <h2 id="inventoryHeading"></h2>
            <strong id="inventoryTarget"></strong>
            <div id="inventoryBulkInputWrap" hidden style="margin: 0.75rem 0;"></div>
            <p id="inventoryNote"></p>
            <div class="inventory-actions">
                <button type="button" class="btn-secondary-neutral" id="inventoryCancel" autofocus>Hủy</button>
                <button type="submit" class="btn-topbar-action" id="inventorySubmit"></button>
            </div>
        </form>
    </dialog>
</section>
