<?php
/**
 * Admin Partials: Mã giảm giá (#pane-vouchers), Tin nhắn liên hệ (#pane-contacts),
 * Cấu hình máy chủ (#pane-settings), và các hộp thoại Modal thêm/sửa sách & voucher.
 * 0 inline JS handlers — ủy quyền sự kiện qua data-admin-action trong /admin.js.
 */
$countTotalV = count($vouchers);
$countShipV = 0;
$countPctV = 0;
$countFixV = 0;
$sumUsed = 0;
foreach ($vouchers as $vc) {
    $k = $vc['kind'] ?? '';
    if ($k === 'shipping') $countShipV++;
    elseif ($k === 'percentage') $countPctV++;
    elseif ($k === 'fixed') $countFixV++;
    $sumUsed += (int) ($vc['used'] ?? 0);
}
?>
<!-- =============================================================
     PANE 5: MÃ GIẢM GIÁ
     ============================================================= -->
<section class="admin-view-pane" id="pane-vouchers">
    <div class="adm-pane-header">
        <div>
            <h2>Mã giảm giá &amp; khuyến mãi</h2>
            <p>Quản lý điều kiện đơn tối thiểu, hạn mức giảm và lượt sử dụng thực tế.</p>
        </div>
        <div class="adm-pane-actions">
            <button type="button" class="btn-secondary-neutral" data-admin-action="copy-all-vouchers">Sao chép tất cả mã</button>
            <button type="button" class="btn-primary-red" data-admin-action="open-voucher-modal">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Tạo mã giảm giá</span>
            </button>
        </div>
    </div>

    <div class="adm-kpi-strip">
        <button type="button" class="adm-kpi-cell is-primary" data-admin-action="voucher-kind-filter" data-vkind="all">
            <span class="adm-kpi-label">Tổng mã đang mở</span>
            <span class="adm-kpi-value"><?= $countTotalV ?></span>
            <span class="adm-kpi-sub">Đã áp dụng <?= number_format($sumUsed, 0, ',', '.') ?> lượt</span>
        </button>
        <button type="button" class="adm-kpi-cell" data-admin-action="voucher-kind-filter" data-vkind="shipping">
            <span class="adm-kpi-label">Hỗ trợ vận chuyển</span>
            <span class="adm-kpi-value"><?= $countShipV ?></span>
            <span class="adm-kpi-sub">Trừ trực tiếp phí giao hàng</span>
        </button>
        <button type="button" class="adm-kpi-cell" data-admin-action="voucher-kind-filter" data-vkind="percentage">
            <span class="adm-kpi-label">Chiết khấu theo %</span>
            <span class="adm-kpi-value"><?= $countPctV ?></span>
            <span class="adm-kpi-sub">Có trần giảm tối đa</span>
        </button>
        <button type="button" class="adm-kpi-cell" data-admin-action="voucher-kind-filter" data-vkind="fixed">
            <span class="adm-kpi-label">Giảm tiền trực tiếp</span>
            <span class="adm-kpi-value"><?= $countFixV ?></span>
            <span class="adm-kpi-sub">Trừ cố định vào hóa đơn</span>
        </button>
    </div>

    <div class="table-filter-bar">
        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
            <button type="button" class="voucher-filter-pill active" data-vkind="all" data-admin-action="voucher-kind-filter">Tất cả (<?= $countTotalV ?>)</button>
            <button type="button" class="voucher-filter-pill" data-vkind="shipping" data-admin-action="voucher-kind-filter">Miễn phí giao (<?= $countShipV ?>)</button>
            <button type="button" class="voucher-filter-pill" data-vkind="percentage" data-admin-action="voucher-kind-filter">Giảm % (<?= $countPctV ?>)</button>
            <button type="button" class="voucher-filter-pill" data-vkind="fixed" data-admin-action="voucher-kind-filter">Giảm tiền mặt (<?= $countFixV ?>)</button>
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            <input type="text" id="liveSearchVoucher" class="filter-input-search" style="width: 200px;" placeholder="Tìm mã giảm giá..." aria-label="Tìm mã giảm giá">
            <select id="voucherMinSpendFilter" class="filter-select" aria-label="Lọc mức đơn tối thiểu">
                <option value="all">Mọi mức đơn hàng</option>
                <option value="0">Đơn từ 0 ₫</option>
                <option value="50000">Đơn từ 50.000 ₫</option>
                <option value="150000">Đơn từ 150.000 ₫</option>
                <option value="250000">Đơn từ 250.000 ₫</option>
            </select>
            <span style="font-size: 0.8rem; color: var(--adm-text-muted); white-space: nowrap;">
                Hiển thị <strong id="countFilteredVouchers" style="color: var(--adm-text);"><?= $countTotalV ?></strong> / <?= $countTotalV ?>
            </span>
        </div>
    </div>

    <div class="data-table-card">
        <table class="dash-table" id="vouchersTable">
            <thead>
                <tr>
                    <th>Mã giảm giá</th>
                    <th>Loại ưu đãi</th>
                    <th>Mức giảm &amp; điều kiện</th>
                    <th>Lượt dùng</th>
                    <th>Thời hạn</th>
                    <th>Trạng thái</th>
                    <th style="text-align: right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vouchers as $v):
                    $kind = $v['kind'] ?? '';
                    $maxUses = (int) ($v['max_uses'] ?? 1000);
                    $usedUses = (int) ($v['used'] ?? 0);
                    $percentUsed = min(100, (int) round(($usedUses / max(1, $maxUses)) * 100));
                    $minSpend = (int) ($v['minimum'] ?? 0);
                    $capVal = !empty($v['cap']) ? (int) $v['cap'] : null;
                    $validUntil = !empty($v['valid_until']) ? (int) $v['valid_until'] : null;
                    $daysRemaining = $validUntil ? (int) ceil(($validUntil - time()) / 86400) : null;
                    $barColor = ($percentUsed > 80) ? '#c92127' : (($percentUsed > 40) ? '#c57b27' : '#2f6f62');

                    $kindLabel = match ($kind) {
                        'shipping' => 'Miễn phí vận chuyển',
                        'percentage' => 'Giảm theo %',
                        'fixed' => 'Giảm tiền trực tiếp',
                        default => 'Khác',
                    };
                    $valDisplay = ($kind === 'percentage') ? $v['value'] . '%' : '-' . $money($v['value']);
                    $vJson = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                ?>
                    <tr class="voucher-data-row"
                        data-code="<?= mb_strtolower($e($v['code'])) ?>"
                        data-kind="<?= $e($kind) ?>"
                        data-minimum="<?= $minSpend ?>">
                        <td>
                            <button type="button" class="voucher-ticket-code" title="Bấm để sao chép mã" data-admin-action="copy-voucher" data-voucher-code="<?= $e($v['code']) ?>">
                                <span class="voucher-code-text"><?= $e($v['code']) ?></span>
                            </button>
                        </td>
                        <td><span class="voucher-kind-badge <?= $e($kind) ?>"><?= $e($kindLabel) ?></span></td>
                        <td>
                            <strong style="font-variant-numeric: tabular-nums;"><?= $e($valDisplay) ?></strong>
                            <div style="font-size: 0.76rem; color: var(--adm-text-muted);">
                                <?= $minSpend > 0 ? 'Đơn từ ' . $money($minSpend) : 'Không giới hạn đơn tối thiểu' ?>
                                <?php if ($kind === 'percentage' && $capVal): ?>
                                    · Tối đa <?= $money($capVal) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div style="min-width: 120px;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.76rem; color: var(--adm-text-secondary); margin-bottom: 0.25rem; font-variant-numeric: tabular-nums;">
                                    <span><?= number_format($usedUses, 0, ',', '.') ?> / <?= number_format($maxUses, 0, ',', '.') ?></span>
                                    <span><?= $percentUsed ?>%</span>
                                </div>
                                <div style="height: 5px; background: #efece6; border-radius: 999px; overflow: hidden;">
                                    <div style="width: <?= max(3, $percentUsed) ?>%; height: 100%; background: <?= $barColor ?>; border-radius: 999px;"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 0.82rem; font-weight: 500;"><?= $validUntil ? date('d/m/Y', $validUntil) : 'Không thời hạn' ?></div>
                            <?php if ($daysRemaining !== null): ?>
                                <div style="font-size: 0.73rem; color: <?= $daysRemaining < 15 ? 'var(--adm-brand)' : 'var(--adm-text-muted)' ?>;">
                                    <?= $daysRemaining > 0 ? "Còn {$daysRemaining} ngày" : 'Đã hết hạn' ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><span class="status-pill good">Đang áp dụng</span></td>
                        <td style="text-align: right; white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <button type="button" class="btn-voucher-action" title="Sao chép mã" aria-label="Sao chép mã <?= $e($v['code']) ?>" data-admin-action="copy-voucher" data-voucher-code="<?= $e($v['code']) ?>">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                </button>
                                <button type="button" class="btn-voucher-action" title="Chỉnh sửa" aria-label="Chỉnh sửa mã <?= $e($v['code']) ?>" data-admin-action="edit-voucher" data-voucher-json="<?= $e($vJson) ?>">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </button>
                                <button type="button" class="btn-voucher-action delete" title="Xóa mã" aria-label="Xóa mã <?= $e($v['code']) ?>" data-admin-action="delete-voucher" data-voucher-code="<?= $e($v['code']) ?>">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div id="emptyVouchersNotice" class="adm-empty-filter-box" style="display: none;">
            <strong>Không tìm thấy mã giảm giá phù hợp</strong>
            <span>Hãy thử từ khóa khác hoặc đặt lại bộ lọc.</span>
            <button type="button" class="btn-secondary-neutral" data-admin-action="reset-voucher-filters">Đặt lại bộ lọc</button>
        </div>
    </div>
</section>

<!-- =============================================================
     PANE 6: TIN NHẮN LIÊN HỆ
     ============================================================= -->
<section class="admin-view-pane" id="pane-contacts">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Tin nhắn &amp; câu hỏi từ khách hàng</h3>
                <p class="adm-card-subtitle">20 tin nhắn gần nhất gửi qua biểu mẫu trang Giới thiệu</p>
            </div>
        </div>

        <?php if (empty($contacts)): ?>
            <div class="adm-compact-empty">
                <div class="adm-compact-empty-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                    </svg>
                    <span>Chưa có tin nhắn liên hệ nào từ khách hàng.</span>
                </div>
                <a href="/about" target="_blank" rel="noopener" class="adm-text-link">Xem trang Liên hệ</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($contacts as $cnt): ?>
                    <div style="background: var(--adm-surface-subtle); border: 1px solid var(--adm-border-soft); border-radius: 8px; padding: 0.9rem 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 0.35rem;">
                            <div>
                                <strong><?= $e($cnt['name']) ?></strong>
                                <span style="color: var(--adm-text-secondary); font-size: 0.82rem; margin-left: 0.45rem;"><?= $e($cnt['email']) ?></span>
                            </div>
                            <span style="font-size: 0.76rem; color: var(--adm-text-muted);"><?= $e($cnt['created_at'] ?? '') ?></span>
                        </div>
                        <div style="font-size: 0.86rem; color: var(--adm-text); line-height: 1.55;">
                            <?= nl2br($e($cnt['message'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =============================================================
     PANE 7: CẤU HÌNH & MÁY CHỦ
     ============================================================= -->
<section class="admin-view-pane" id="pane-settings">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Cấu hình &amp; môi trường máy chủ</h3>
                <p class="adm-card-subtitle">Thông tin vận hành máy chủ cục bộ và tài khoản quản trị</p>
            </div>
            <span class="status-pill good">Máy chủ sẵn sàng</span>
        </div>

        <div class="adm-settings-grid">
            <div class="adm-settings-box">
                <h4>Môi trường vận hành</h4>
                <ul class="adm-kv-list">
                    <li><span>Địa chỉ máy chủ</span><code><?= $e($serverUrl) ?></code></li>
                    <li><span>Phiên bản PHP</span><span><?= $e(PHP_VERSION) ?> (<?= $e(PHP_SAPI) ?>)</span></li>
                    <li><span>Cơ sở dữ liệu</span><span>SQLite (PDO)</span></li>
                    <li><span>Tệp dữ liệu</span><code>php-mvc/storage/sachhay.sqlite</code></li>
                    <li><span>Tệp mật khẩu băm</span><code>.sachhay-admin.hash</code></li>
                </ul>
            </div>

            <div class="adm-settings-box">
                <h4>Đổi mật khẩu quản trị viên</h4>
                <p style="font-size: 0.84rem; color: var(--adm-text-secondary); line-height: 1.55; margin: 0 0 0.75rem;">
                    Để đặt lại mật khẩu tài khoản <code>admin</code>, chạy tiện ích dòng lệnh có sẵn trong thư mục gốc dự án:
                </p>
                <pre style="background: #1c1b19; color: #f6f5f2; padding: 0.7rem 0.85rem; border-radius: 6px; font-size: 0.8rem; overflow-x: auto; margin: 0;">php scripts/set-admin-password.php</pre>
            </div>
        </div>
    </div>
</section>
