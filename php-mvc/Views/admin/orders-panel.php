<?php
/**
 * Admin Partial: Quản lý đơn hàng (#pane-orders)
 * Tìm kiếm & lọc phía server (SQLite), phân trang giữ bộ lọc, xuất CSV đơn hàng và in phiếu giao hàng A5.
 */
$f = $orderFilters ?? ['q' => '', 'status' => '', 'paymentMethod' => '', 'dateFrom' => '', 'dateTo' => ''];
$fQ = (string) ($f['q'] ?? '');
$fStatus = (string) ($f['status'] ?? '');
$fPm = (string) ($f['paymentMethod'] ?? '');
$fFrom = (string) ($f['dateFrom'] ?? '');
$fTo = (string) ($f['dateTo'] ?? '');

$hasActiveOrderFilter = ($fQ !== '' || $fStatus !== '' || $fPm !== '' || $fFrom !== '' || $fTo !== '');
$totalFiltered = (int) ($totalOrdersFiltered ?? count($orders));
$totalOrderPagesCount = max(1, (int) ($orderPages ?? 1));

$filterQueryArgs = array_filter([
    'demo' => $demoRevenue ? 'revenue' : 'off',
    'order_q' => $fQ,
    'order_status' => $fStatus,
    'order_pm' => $fPm,
    'date_from' => $fFrom,
    'date_to' => $fTo,
], static fn(string $val): bool => $val !== '');

$buildOrderPageUrl = static function (int $targetPage) use ($filterQueryArgs): string {
    $params = $filterQueryArgs;
    if ($targetPage > 1) {
        $params['page'] = (string) $targetPage;
    }
    return '/admin' . ($params ? '?' . http_build_query($params) : '') . '#orders';
};

$exportOrdersUrl = '/admin/export?' . http_build_query(['type' => 'orders'] + $filterQueryArgs);
?>
<section class="admin-view-pane" id="pane-orders" data-has-server-filter="<?= $hasActiveOrderFilter ? '1' : '0' ?>">
    <div class="adm-pane-header">
    <div class="adm-demo-switch">
        <?php if ($demoRevenue): ?>
            <strong>DEMO · <?= $totalFiltered ?> / <?= count($demoOrders) ?> đơn minh họa · Chỉ xem</strong>
            <a href="/admin?demo=off#orders">Xem đơn thật</a>
        <?php else: ?>
            <a href="/admin?demo=revenue#orders">Xem đơn minh họa</a>
        <?php endif; ?>
    </div>
        <div>
            <h2>Quản lý đơn đặt hàng</h2>
            <p>Tìm kiếm toàn bộ lịch sử đơn theo mã, tên khách, điện thoại, trạng thái hoặc khoảng ngày.</p>
        </div>
<?php if (!$demoRevenue): ?>        <div class="adm-pane-actions">
            <a href="<?= $e($exportOrdersUrl) ?>" class="btn-secondary-neutral" style="text-decoration:none;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Xuất CSV đơn hàng (<?= number_format($totalFiltered, 0, ',', '.') ?>)</span>
            </a>
        </div><?php endif; ?>
    </div>

    <form method="get" action="/admin#orders" class="table-filter-bar" id="adminOrdersFilterForm" style="gap: 0.65rem; align-items: center;">
        <input type="hidden" name="demo" value="<?= $demoRevenue ? 'revenue' : 'off' ?>">
        <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center; flex: 1;">
            <input type="search"
                   name="order_q"
                   value="<?= $e($fQ) ?>"
                   class="filter-input-search"
                   style="min-width: 210px; flex: 1;"
                   placeholder="Mã đơn, tên khách, SĐT, email..."
                   aria-label="Tìm đơn hàng theo mã, tên khách, SĐT hoặc email">

            <select class="filter-select" name="order_status" id="orderStatusSelect" aria-label="Trạng thái đơn">
                <option value=""<?= $fStatus === '' ? ' selected' : '' ?>>Mọi trạng thái</option>
                <option value="pending"<?= $fStatus === 'pending' ? ' selected' : '' ?>>Chờ xác nhận (<?= $pendingOrdersCount ?>)</option>
                <option value="confirmed"<?= $fStatus === 'confirmed' ? ' selected' : '' ?>>Đã xác nhận</option>
                <option value="processing"<?= $fStatus === 'processing' ? ' selected' : '' ?>>Đang chuẩn bị hàng</option>
                <option value="shipping"<?= $fStatus === 'shipping' ? ' selected' : '' ?>>Đang giao hàng</option>
                <option value="completed"<?= $fStatus === 'completed' ? ' selected' : '' ?>>Hoàn thành</option>
                <option value="cancelled"<?= $fStatus === 'cancelled' ? ' selected' : '' ?>>Đã hủy</option>
            </select>

            <select class="filter-select" name="order_pm" aria-label="Phương thức thanh toán">
                <option value=""<?= $fPm === '' ? ' selected' : '' ?>>Mọi thanh toán</option>
                <option value="COD"<?= $fPm === 'COD' ? ' selected' : '' ?>>COD khi nhận</option>
                <option value="BANK_TRANSFER"<?= $fPm === 'BANK_TRANSFER' ? ' selected' : '' ?>>Chuyển khoản VietQR</option>
                <option value="STORE_PICKUP"<?= $fPm === 'STORE_PICKUP' ? ' selected' : '' ?>>Nhận tại tiệm</option>
            </select>

            <input type="date" name="date_from" value="<?= $e($fFrom) ?>" class="filter-select" aria-label="Từ ngày" title="Từ ngày">
            <input type="date" name="date_to" value="<?= $e($fTo) ?>" class="filter-select" aria-label="Đến ngày" title="Đến ngày">

            <button type="submit" class="btn-primary-red">Lọc đơn</button>
            <?php if ($hasActiveOrderFilter): ?>
                <a href="/admin?demo=<?= $demoRevenue ? 'revenue' : 'off' ?>#orders"  class="btn-secondary-neutral" style="text-decoration:none;">Xóa lọc</a>
            <?php endif; ?>
        </div>

        <div style="font-size: 0.82rem; color: var(--adm-text-muted); white-space: nowrap;">
            <strong><?= number_format($totalFiltered, 0, ',', '.') ?></strong> đơn · Trang <strong><?= (int) $page ?></strong>/<?= $totalOrderPagesCount ?>
        </div>
    </form>

    <?php if (empty($orders)): ?>
        <div class="adm-card">
            <div class="adm-compact-empty">
                <div class="adm-compact-empty-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    </svg>
                    <span><?= $hasActiveOrderFilter
                        ? 'Không tìm thấy đơn hàng nào khớp với bộ lọc hiện tại.'
                        : 'Hiện chưa có đơn đặt hàng nào. Đơn mới từ khách sẽ hiển thị chi tiết địa chỉ và sản phẩm tại đây.' ?></span>
                </div>
                <?php if ($hasActiveOrderFilter): ?>
                    <a href="/admin?demo=<?= $demoRevenue ? 'revenue' : 'off' ?>#orders"  class="btn-secondary-neutral" style="text-decoration:none;">Xem tất cả đơn</a>
                <?php else: ?>
                    <a href="/" target="_blank" rel="noopener" class="btn-secondary-neutral">Xem cửa hàng</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div id="ordersListWrap">
            <?php foreach ($orders as $order):
                $statusK = $order['status'] ?? 'pending';
                $pmCode = $order['paymentMethod'] ?? 'COD';
                $pmLabel = match ($pmCode) {
                    'BANK_TRANSFER' => 'VietQR',
                    'STORE_PICKUP' => 'Tại tiệm',
                    default => 'COD',
                };
                $payPaid = ($order['paymentStatus'] ?? '') === 'paid' || $statusK === 'completed';
                $opts = [
                    'pending' => ['confirmed' => 'Xác nhận đơn', 'cancelled' => 'Hủy đơn'],
                    'confirmed' => ['processing' => 'Chuẩn bị hàng', 'cancelled' => 'Hủy đơn'],
                    'processing' => ['shipping' => 'Giao bưu tá', 'cancelled' => 'Hủy đơn'],
                    'shipping' => ['completed' => 'Giao thành công'],
                ][$statusK] ?? [];
            ?>
                <div class="adm-card order-item-card" data-order-state="<?= $e($statusK) ?>">
                    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--adm-border-soft); padding-bottom: 0.65rem; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                            <strong style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.96rem;">#<?= $e($order['orderCode']) ?></strong>
                            <span class="status-pill <?= $e($statusK) ?>"><?= $e($statusNames[$statusK] ?? $statusK) ?></span>
                            <span class="cat-pill"><?= $e($pmLabel) ?></span>
                            <span class="status-pill <?= $payPaid ? 'good' : 'warn' ?>"><?= $statusK === 'cancelled' ? 'Đã hủy' : ($payPaid ? 'Đã thu tiền' : 'Chờ thu tiền') ?></span>
                            <?php if (!empty($order['cafeServiceLabel'])): ?>
                                <span class="cat-pill" style="background:#fef3c7;color:#92400e;border-color:#fde68a;">☕ <?= $e($order['cafeServiceLabel']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <span style="font-size: 0.8rem; color: var(--adm-text-muted);"><?= $e($order['created_at'] ?? 'Gần đây') ?></span>
<?php if (!$demoRevenue): ?>                            <a href="/admin/orders/<?= $e($order['id']) ?>/print"
                               target="_blank"
                               rel="noopener"
                               class="btn-secondary-neutral"
                               style="text-decoration:none; padding: 0.3rem 0.65rem; font-size: 0.78rem;">
                                In phiếu giao
                            </a><?php endif; ?>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
                        <div>
                            <strong><?= $e($order['customerName'] ?: 'Khách hàng') ?></strong>
<?php if ($demoRevenue): ?><div>Điện thoại: <?= $e($order['phone']) ?></div><?php else: ?>                            <div>Điện thoại: <a href="tel:<?= $e($order['phone']) ?>" style="color: inherit;"><?= $e($order['phone']) ?></a></div>
<?php endif; ?>
                            <?php if (!empty($order['email'])): ?>
                                <div style="color: var(--adm-text-secondary);"><?= $e($order['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span style="font-size: 0.77rem; font-weight: 500; color: var(--adm-text-muted); display: block;">Địa chỉ nhận hàng</span>
                            <div><?= $pmCode === 'STORE_PICKUP'
                                ? 'Nhận trực tiếp tại Nhà sách Sách Hay (Phước Tân, Biên Hòa)'
                                : ($e(implode(', ', array_filter([$order['address'] ?? '', $order['ward'] ?? '', $order['district'] ?? '', $order['province'] ?? '']))) ?: 'Chưa nhập địa chỉ') ?></div>
                            <?php if (!empty($order['notes'])): ?>
                                <div style="font-size: 0.78rem; color: var(--adm-text-secondary); margin-top: 0.25rem;">Ghi chú: <?= $e($order['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <ul style="background: var(--adm-surface-subtle); border: 1px solid var(--adm-border-soft); border-radius: 7px; padding: 0.55rem 0.85rem; margin: 0.65rem 0; list-style: none; font-size: 0.84rem;">
                        <?php foreach (($order['items'] ?? []) as $it): ?>
                            <li style="display: flex; justify-content: space-between; padding: 0.22rem 0;">
                                <span><?= $e($it['title']) ?></span>
                                <strong>× <?= (int) $it['quantity'] ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--adm-border-soft); padding-top: 0.7rem; flex-wrap: wrap; gap: 0.65rem;">
                        <div>
                            <span style="font-size: 0.82rem; color: var(--adm-text-secondary);">Tổng thanh toán:</span>
                            <strong style="font-size: 1.05rem; margin-left: 0.35rem; font-variant-numeric: tabular-nums;"><?= $money($order['total']) ?></strong>
                            <?php if (!empty($order['voucherCode'])): ?>
                                <span class="cat-pill" style="margin-left: 0.4rem;">Mã <?= $e($order['voucherCode']) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!$demoRevenue && !empty($opts)): ?>
                            <form method="post" action="/admin" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= $e($order['id']) ?>">
                                <select name="status" class="filter-select" aria-label="Cập nhật trạng thái đơn">
                                    <?php foreach ($opts as $ov => $ol): ?>
                                        <option value="<?= $e($ov) ?>"><?= $e($ol) ?> (<?= $e($statusNames[$ov] ?? $ov) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="action" value="order" class="btn-primary-red">Cập nhật</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <nav style="display: flex; justify-content: center; align-items: center; gap: 0.6rem; margin-top: 1.25rem;" aria-label="Phân trang đơn hàng">
            <?php if ($page > 1): ?>
                <a href="<?= $e($buildOrderPageUrl($page - 1)) ?>" class="btn-secondary-neutral" style="text-decoration:none;">← Trang trước</a>
            <?php endif; ?>
            <?php if ($page > 1 || !empty($hasNext)): ?>
                <span style="font-size: 0.84rem; color: var(--adm-text-secondary);">Trang <?= (int) $page ?> / <?= $totalOrderPagesCount ?></span>
            <?php endif; ?>
            <?php if (!empty($hasNext)): ?>
                <a href="<?= $e($buildOrderPageUrl($page + 1)) ?>" class="btn-primary-red" style="text-decoration:none;">Trang sau →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
