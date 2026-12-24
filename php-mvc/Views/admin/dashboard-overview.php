<?php
/**
 * Admin Partials: Bảng điều khiển tổng quan (#pane-dashboard) & Báo cáo doanh thu (#pane-revenue)
 * 0 inline JS handlers — sử dụng data-admin-action delegation trong /admin.js.
 */
?>
<!-- =============================================================
     PANE 1: BẢNG ĐIỀU KHIỂN TỔNG QUAN
     ============================================================= -->
<section class="admin-view-pane active" id="pane-dashboard">
    <div class="adm-demo-switch" role="note">
        <?php if ($demoRevenue): ?>
            <strong>DEMO · Doanh thu và đơn minh họa trong 30 ngày</strong>
            <a href="/admin?demo=off#dashboard">Xem số liệu thật</a>
        <?php else: ?>
            <a href="/admin?demo=revenue#dashboard">Xem doanh thu mẫu 30 ngày</a>
        <?php endif; ?>
    </div>
    <div class="adm-today-header">
        <div>
            <h2 class="adm-greeting-title"><?= $e($greetingText) ?></h2>
            <p class="adm-greeting-date"><?= $e($todayLabel) ?></p>
        </div>

        <div class="adm-tasks-bar" aria-label="Việc cần xử lý hôm nay">
            <?php if ($pendingOrdersCount === 0 && $urgentBooksCount === 0 && $contactsCount === 0): ?>
                <div class="adm-task-empty">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>Hôm nay chưa có việc cần xử lý</span>
                </div>
            <?php else: ?>
                <?php if ($pendingOrdersCount > 0): ?>
                    <button type="button" class="adm-task-pill is-urgent" data-admin-action="jump-pending-orders">
                        <span class="adm-task-dot" aria-hidden="true"></span>
                        <span><?= $pendingOrdersCount ?> đơn chờ xác nhận</span>
                    </button>
                <?php endif; ?>

                <?php if ($urgentBooksCount > 0): ?>
                    <button type="button" class="adm-task-pill is-warn" id="inventoryAlert">
                        <span class="adm-task-dot" aria-hidden="true"></span>
                        <span><?= $e($urgentBooksCount) ?> sản phẩm cần nhập thêm</span>
                    </button>
                <?php endif; ?>

                <?php if ($contactsCount > 0): ?>
                    <button type="button" class="adm-task-pill" data-admin-action="select-section" data-section="contacts">
                        <span class="adm-task-dot" aria-hidden="true"></span>
                        <span><?= $contactsCount ?> tin nhắn chưa đọc</span>
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="adm-kpi-strip" role="region" aria-label="Số liệu kinh doanh chính">
        <button type="button" class="adm-kpi-cell is-primary" data-admin-action="select-section" data-section="revenue">
            <span class="adm-kpi-label">Doanh thu hoàn tất</span>
            <span class="adm-kpi-value" data-countup="<?= $completedRevenue ?>" data-suffix=" ₫"><?= $money($completedRevenue) ?></span>
            <span class="adm-kpi-sub"><?= $revCompareHtml ?></span>
        </button>

        <button type="button" class="adm-kpi-cell" data-admin-action="select-section" data-section="orders">
            <span class="adm-kpi-label">Tổng đơn hàng</span>
            <span class="adm-kpi-value" data-countup="<?= $totalOrdersCount ?>"><?= number_format($totalOrdersCount, 0, ',', '.') ?></span>
            <span class="adm-kpi-sub"><?= $e($ordCompareHtml) ?></span>
        </button>

        <button type="button" class="adm-kpi-cell <?= $pendingOrdersCount > 0 ? 'is-alert' : '' ?>" data-admin-action="jump-pending-orders">
            <span class="adm-kpi-label">Đơn chờ xác nhận</span>
            <span class="adm-kpi-value" data-countup="<?= $pendingOrdersCount ?>"><?= number_format($pendingOrdersCount, 0, ',', '.') ?></span>
            <span class="adm-kpi-sub"><?= $pendingOrdersCount > 0 ? 'Cần duyệt để đóng gói giao hàng' : 'Không có đơn tồn đọng' ?></span>
        </button>

        <button type="button" class="adm-kpi-cell" data-admin-action="select-section" data-section="books">
            <span class="adm-kpi-label">Đầu sách đang bán</span>
            <span class="adm-kpi-value" data-countup="<?= $totalBooks ?>"><?= number_format($totalBooks, 0, ',', '.') ?></span>
            <span class="adm-kpi-sub"><?= $inStockBooks ?> sẵn hàng · <?= count($categoriesList) ?> danh mục</span>
        </button>
    </div>

    <div class="adm-card adm-ai-advisor-card">
        <div class="adm-card-head">
            <div>
                <span class="adm-ai-pill">✨ TRỢ LÝ ĐIỀU HÀNH AI</span>
                <h3 class="adm-card-title">Cố vấn AI phân tích doanh thu, đơn hàng &amp; kế hoạch nhập kho</h3>
                <p class="adm-card-subtitle">Tổng hợp tức thì dữ liệu SQLite thời gian thực và đề xuất 3 việc ưu tiên trong ngày cho quản trị viên</p>
            </div>
            <div class="adm-ai-actions">
                <button type="button" class="btn-primary-red adm-ai-run-btn" id="btnAdminAiBrief" data-admin-action="run-ai-brief">
                    <span>✨ Phân tích dữ liệu ngay</span>
                </button>
                <button type="button" class="btn-secondary adm-ai-run-btn" id="btnAdminAiAnomaly" data-admin-action="run-ai-anomaly">
                    <span>🚨 Quét đơn bất thường</span>
                </button>
            </div>
        </div>
        <div class="adm-ai-brief-body" id="admAiBriefOutput" aria-live="polite" hidden></div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Doanh thu và số đơn theo ngày</h3>
                <p class="adm-card-subtitle">Theo dõi nhịp bán ra hằng ngày của cửa hàng</p>
            </div>

            <div class="adm-chart-controls">
                <div class="adm-chart-legend" aria-hidden="true">
                    <span class="adm-legend-item"><span class="adm-legend-swatch is-rev"></span>Doanh thu</span>
                    <span class="adm-legend-item"><span class="adm-legend-swatch is-ord"></span>Số đơn</span>
                </div>
                <div class="adm-seg-group" role="group" aria-label="Khoảng thời gian biểu đồ">
                    <button type="button" class="adm-seg-btn active" data-chart-range="7" data-admin-action="chart-range" aria-pressed="true">7 ngày</button>
                    <button type="button" class="adm-seg-btn" data-chart-range="30" data-admin-action="chart-range" aria-pressed="false">30 ngày</button>
                </div>
            </div>
        </div>

        <div class="adm-chart-stage">
            <svg id="admRevenueSvg" class="adm-chart-svg" viewBox="0 0 760 228" role="img" aria-label="Biểu đồ doanh thu và số đơn theo ngày"></svg>
            <div class="adm-chart-tooltip" id="admChartTooltip" hidden></div>
            <div class="adm-chart-empty-overlay" id="admChartEmptyOverlay" hidden>
                <div class="adm-chart-empty-box">
                    <p class="adm-chart-empty-text" id="admChartEmptyText">Chưa có đơn hàng nào trong 7 ngày qua</p>
                    <a href="/" target="_blank" rel="noopener" class="btn-secondary-neutral">Xem cửa hàng</a>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h3 class="adm-card-title">Đơn hàng gần đây</h3>
            <button type="button" class="adm-text-link" data-admin-action="select-section" data-section="orders">Mở quản lý đơn hàng</button>
        </div>

        <?php if (empty($demoOrders ?? $orders)): ?>
            <div class="adm-compact-empty">
                <div class="adm-compact-empty-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.29 7 12 12 20.71 7"/>
                    </svg>
                    <span>Chưa có đơn hàng mới. Khi khách đặt sách trên cửa hàng, mã đơn và trạng thái giao nhận sẽ xuất hiện tại đây.</span>
                </div>
                <a href="/" target="_blank" rel="noopener" class="adm-text-link">Kiểm tra trang đặt hàng</a>
            </div>
        <?php else: ?>
            <div class="adm-table-scroll">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($demoOrders ?? $orders, 0, 6) as $ord):
                            $stKey = $ord['status'] ?? 'pending';
                            $timeStr = !empty($ord['created_at']) ? date('d/m/Y H:i', strtotime((string) $ord['created_at'])) : 'Vừa đặt';
                        ?>
                            <tr>
                                <td><strong style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">#<?= $e($ord['orderCode']) ?></strong></td>
                                <td><?= $e($ord['customerName'] ?: 'Khách lẻ') ?></td>
                                <td><strong style="font-variant-numeric: tabular-nums;"><?= $money($ord['total']) ?></strong></td>
                                <td>
                                    <span class="status-pill <?= $e($stKey) ?>">
                                        <?= $e($statusNames[$stKey] ?? $stKey) ?>
                                    </span>
                                </td>
                                <td style="color: var(--adm-text-muted); font-size: 0.8rem; white-space: nowrap;"><?= $e($timeStr) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="adm-bottom-grid">
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Phân bổ danh mục sách</h3>
                    <p class="adm-card-subtitle">Tỷ trọng 5 nhóm chủ lực trên tổng <?= $totalBooks ?> đầu sách</p>
                </div>
                <button type="button" class="adm-text-link" data-admin-action="select-section" data-section="books">Xem kho sách</button>
            </div>

            <?php
            $catColors = ['#c92127', '#c57b27', '#2f6f62', '#496a8f', '#8a6c53'];
            $topCats = array_slice($catCounts, 0, 5, true);
            $sumTopCats = array_sum($topCats);
            $otherCatsCount = max(0, $totalBooks - $sumTopCats);
            ?>

            <div class="adm-stacked-bar" role="img" aria-label="Thanh tỷ lệ các danh mục sách">
                <?php $cIdx = 0; foreach ($topCats as $cName => $cCount):
                    $wPct = round(($cCount / max(1, $totalBooks)) * 100, 1);
                    $col = $catColors[$cIdx % count($catColors)];
                    $cIdx++;
                ?>
                    <div class="adm-stacked-seg" style="width: <?= $wPct ?>%; background: <?= $col ?>;" title="<?= $e($cName) ?>: <?= $cCount ?> đầu sách (<?= $wPct ?>%)"></div>
                <?php endforeach; ?>
                <?php if ($otherCatsCount > 0):
                    $otherPct = round(($otherCatsCount / max(1, $totalBooks)) * 100, 1);
                ?>
                    <div class="adm-stacked-seg" style="width: <?= $otherPct ?>%; background: #d6d1c7;" title="Danh mục khác: <?= $otherCatsCount ?> đầu sách (<?= $otherPct ?>%)"></div>
                <?php endif; ?>
            </div>

            <div class="adm-cat-list">
                <?php $cIdx = 0; foreach ($topCats as $cName => $cCount):
                    $pct = round(($cCount / max(1, $totalBooks)) * 100);
                    $col = $catColors[$cIdx % count($catColors)];
                    $cIdx++;
                ?>
                    <div class="adm-cat-row">
                        <span class="adm-cat-name" title="<?= $e($cName) ?>">
                            <span class="adm-cat-dot" style="background: <?= $col ?>;"></span>
                            <span><?= $e($cName) ?></span>
                        </span>
                        <div class="adm-cat-track" aria-hidden="true">
                            <div class="adm-cat-fill" style="width: <?= $pct ?>%; background: <?= $col ?>;"></div>
                        </div>
                        <span class="adm-cat-count"><strong><?= $cCount ?></strong> (<?= $pct ?>%)</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Cảnh báo tồn kho</h3>
                    <p class="adm-card-subtitle">
                        <?= $urgentBooksCount > 0
                            ? "Có {$urgentBooksCount} đầu sách từ 10 cuốn trở xuống cần nhập bổ sung"
                            : 'Theo dõi các đầu sách có số lượng tồn thấp nhất hiện tại' ?>
                    </p>
                </div>
                <button type="button" class="adm-text-link" data-admin-action="select-section" data-section="books">Quản lý tồn kho</button>
            </div>

            <?php if ($urgentBooksCount === 0): ?>
                <div class="adm-stock-note">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>Chưa có đầu sách nào xuống dưới mức 10 cuốn. Dưới đây là 5 tựa sách có tồn kho thấp nhất:</span>
                </div>
            <?php else: ?>
                <div class="adm-stock-note is-urgent">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Ưu tiên kiểm tra và nhập thêm các tựa sách sắp chạm đáy tồn kho:</span>
                </div>
            <?php endif; ?>

            <div class="adm-stock-list">
                <?php foreach ($stockWatchItems as $wBook):
                    $wStk = (int) ($wBook['stock'] ?? 0);
                    $wTagClass = ($wStk <= 0) ? 'danger' : (($wStk <= 10) ? 'warn' : 'good');
                    $wTagText = ($wStk <= 0) ? 'Hết hàng' : ('Còn ' . $wStk);
                    $wJson = json_encode($wBook, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                ?>
                    <div class="adm-stock-item">
                        <div class="adm-stock-book">
                            <img src="<?= $e($wBook['coverImage'] ?: $placeholderCover) ?>"
                                 alt="<?= $e($wBook['title']) ?>"
                                 class="adm-stock-cover"
                                 width="32"
                                 height="44"
                                 loading="lazy"
                                 data-admin-cover>
                            <div class="adm-stock-meta">
                                <span class="adm-stock-title"><?= $e($wBook['title']) ?></span>
                                <span class="adm-stock-sub"><?= $e($wBook['categoryName'] ?? 'Chưa phân loại') ?> · <?= $money($wBook['price'] ?? 0) ?></span>
                            </div>
                        </div>

                        <div class="adm-stock-actions">
                            <span class="stock-tag <?= $wTagClass ?>"><?= $e($wTagText) ?></span>
                            <button type="button" class="btn-restock" data-admin-action="restock-book" data-book-json="<?= $e($wJson) ?>">Nhập thêm</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- =============================================================
     PANE 2: BÁO CÁO DOANH THU
     ============================================================= -->
<section class="admin-view-pane" id="pane-revenue">
    <div class="adm-demo-switch" role="note">
        <?php if ($demoRevenue): ?>
            <strong>DEMO · Doanh thu và đơn minh họa trong 30 ngày</strong>
            <a href="/admin?demo=off#revenue">Xem số liệu thật</a>
        <?php else: ?>
            <a href="/admin?demo=revenue#revenue">Xem doanh thu mẫu 30 ngày</a>
        <?php endif; ?>
    </div>
    <div class="adm-pane-header">
        <div>
            <h2>Báo cáo doanh thu &amp; dòng tiền</h2>
            <p>Đối soát doanh thu thực thu, phương thức thanh toán và lịch sử giao dịch.</p>
        </div>
        <div class="adm-pane-actions">
            <button type="button" class="btn-secondary-neutral" data-admin-action="print-window">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>In báo cáo</span>
            </button>
            <?php if (!$demoRevenue): ?><a href="/admin/export?type=orders" class="btn-primary-red" style="text-decoration:none;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Xuất CSV toàn bộ đơn</span></a><?php endif; ?>
        </div>
    </div>

    <div class="adm-kpi-strip">
        <div class="adm-kpi-cell is-primary" style="cursor: default;">
            <span class="adm-kpi-label">Doanh thu thực thu</span>
            <span class="adm-kpi-value"><?= $money($completedRevenue) ?></span>
            <span class="adm-kpi-sub">Từ <?= $completedCount ?> đơn hoàn thành</span>
        </div>
        <div class="adm-kpi-cell" style="cursor: default;">
            <span class="adm-kpi-label">Doanh thu đang chờ</span>
            <span class="adm-kpi-value"><?= $money($pendingRevenue) ?></span>
            <span class="adm-kpi-sub">Đơn đang xử lý &amp; vận chuyển</span>
        </div>
        <div class="adm-kpi-cell" style="cursor: default;">
            <span class="adm-kpi-label">Giá trị trung bình / đơn</span>
            <span class="adm-kpi-value"><?= $money($aov) ?></span>
            <span class="adm-kpi-sub">Bình quân mỗi giỏ thanh toán</span>
        </div>
        <div class="adm-kpi-cell" style="cursor: default;">
            <span class="adm-kpi-label">Tỷ lệ hoàn thành</span>
            <span class="adm-kpi-value"><?= $successRate ?>%</span>
            <span class="adm-kpi-sub"><?= $completedCount ?> / <?= $totalOrdersCount ?> đơn hàng</span>
        </div>
    </div>

    <div class="rev-split-layout">
        <div class="adm-card" style="margin-bottom: 0;">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Doanh thu theo ngày có giao dịch</h3>
                    <p class="adm-card-subtitle">Thống kê từ các đơn hàng hoàn tất (VNĐ)</p>
                </div>
                <strong style="font-size: 1rem; font-variant-numeric: tabular-nums;"><?= $money($completedRevenue) ?></strong>
            </div>

            <?php
            $maxDayRev = 1;
            foreach ($revenueDaily as $rd) {
                if ((int) $rd['revenue'] > $maxDayRev) {
                    $maxDayRev = (int) $rd['revenue'];
                }
            }
            $chartCeil = max(500000, (int) ceil($maxDayRev / 100000) * 100000);
            ?>

            <?php if (empty($revenueDaily)): ?>
                <div class="adm-compact-empty" style="margin-top: 1.5rem;">
                    <div class="adm-compact-empty-left">
                        <span>Chưa có dữ liệu giao dịch hoàn tất theo ngày.</span>
                    </div>
                    <a href="/" target="_blank" rel="noopener" class="adm-text-link">Xem cửa hàng</a>
                </div>
            <?php else: ?>
                <div class="rev-bars-track">
                    <?php foreach ($revenueDaily as $rd):
                        $revVal = (int) $rd['revenue'];
                        $barH = max(6, round(($revVal / $chartCeil) * 100));
                        $dayLabel = date('d/m', strtotime((string) $rd['day']));
                    ?>
                        <div class="rev-bar-column">
                            <span class="rev-bar-tag"><?= number_format($revVal / 1000, 0) ?>k</span>
                            <div class="rev-bar-fill" style="height: <?= $barH ?>%;" title="Ngày <?= $e($rd['day']) ?>: <?= $money($revVal) ?> (<?= (int) $rd['orderCount'] ?> đơn)"></div>
                            <span class="rev-bar-date"><?= $e($dayLabel) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="adm-card" style="margin-bottom: 0;">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Kênh thanh toán</h3>
                    <p class="adm-card-subtitle">Tỷ trọng dòng tiền đã đối soát</p>
                </div>
            </div>

            <div class="donut-visual-wrap">
                <svg width="156" height="156" viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="50" r="40" fill="transparent" stroke="#efece6" stroke-width="10"></circle>
                    <?php
                    $c = 2 * M_PI * 40;
                    $dashBank = round(($bankPct / 100) * $c, 2);
                    $dashCod = round(($codPct / 100) * $c, 2);
                    $offsetCod = -$dashBank;
                    ?>
                    <?php if ($bankPct > 0): ?>
                        <circle cx="50" cy="50" r="40" fill="transparent" stroke="#496a8f" stroke-width="10"
                                stroke-dasharray="<?= $dashBank ?> <?= $c - $dashBank ?>"
                                stroke-dashoffset="0"
                                transform="rotate(-90 50 50)"></circle>
                    <?php endif; ?>
                    <?php if ($codPct > 0): ?>
                        <circle cx="50" cy="50" r="40" fill="transparent" stroke="#2f6f62" stroke-width="10"
                                stroke-dasharray="<?= $dashCod ?> <?= $c - $dashCod ?>"
                                stroke-dashoffset="<?= $offsetCod ?>"
                                transform="rotate(-90 50 50)"></circle>
                    <?php endif; ?>
                </svg>
                <div class="donut-center-info">
                    <strong><?= $money($completedRevenue) ?></strong>
                    <span>Đã đối soát</span>
                </div>
            </div>

            <div class="payment-list-items">
                <div class="pay-item-row">
                    <div class="pay-item-left">
                        <span class="pay-dot" style="background: #496a8f;"></span>
                        <span>Chuyển khoản VietQR</span>
                    </div>
                    <div class="pay-item-right">
                        <span class="pay-item-sum"><?= $money($bankRevenue) ?></span>
                        <span class="pay-item-pct"><?= $bankPct ?>%</span>
                    </div>
                </div>
                <div class="pay-item-row">
                    <div class="pay-item-left">
                        <span class="pay-dot" style="background: #2f6f62;"></span>
                        <span>Thu tiền khi giao (COD)</span>
                    </div>
                    <div class="pay-item-right">
                        <span class="pay-item-sum"><?= $money($codRevenue) ?></span>
                        <span class="pay-item-pct"><?= $codPct ?>%</span>
                    </div>
                </div>
                <div class="pay-item-row">
                    <div class="pay-item-left">
                        <span class="pay-dot" style="background: #c57b27;"></span>
                        <span>Nhận tại cửa hàng</span>
                    </div>
                    <div class="pay-item-right">
                        <span class="pay-item-sum"><?= $money($storeRevenue) ?></span>
                        <span class="pay-item-pct"><?= $storePct ?>%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Chi tiết giao dịch &amp; đối soát</h3>
                <p class="adm-card-subtitle">Danh sách giao dịch phát sinh từ đơn hàng thực tế</p>
            </div>
            <div class="search-field-wrap" style="max-width: 280px;">
                <span class="search-field-icon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input type="text" id="searchRevenueOrder" placeholder="Tìm theo mã đơn, khách hàng..." aria-label="Tìm theo mã đơn hoặc khách hàng">
            </div>
        </div>

        <?php if (empty($revenueOrders)): ?>
            <div class="adm-compact-empty">
                <div class="adm-compact-empty-left">
                    <span>Chưa có giao dịch nào để đối soát.</span>
                </div>
            </div>
        <?php else: ?>
            <div class="data-table-card">
                <table class="dash-table" id="revenueDataTable">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Thời gian đặt</th>
                            <th>Khách hàng</th>
                            <th>Hình thức</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái đơn</th>
                            <th>Thanh toán</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenueOrders as $rOrder):
                            $pData = json_decode((string) $rOrder['payload'], true)['order'] ?? [];
                            $ordStatus = $pData['status'] ?? 'pending';
                            $methodName = match ($rOrder['payment_method']) {
                                'BANK_TRANSFER' => 'Chuyển khoản VietQR',
                                'COD' => 'COD khi nhận',
                                'STORE_PICKUP' => 'Nhận tại tiệm',
                                default => (string) $rOrder['payment_method'],
                            };
                        ?>
                            <tr class="revenue-row-item"
                                data-code="<?= mb_strtolower((string) $rOrder['order_code']) ?>"
                                data-customer="<?= mb_strtolower((string) ($pData['customerName'] ?? '')) ?>">
                                <td><strong style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">#<?= $e($rOrder['order_code']) ?></strong></td>
                                <td style="color: var(--adm-text-muted); font-size: 0.8rem;"><?= date('d/m/Y H:i', strtotime((string) $rOrder['created_at'])) ?></td>
                                <td>
                                    <strong><?= $e($pData['customerName'] ?: 'Khách mua sách') ?></strong>
                                    <?php if (!empty($pData['phone'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--adm-text-muted);"><?= $e($pData['phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="cat-pill"><?= $e($methodName) ?></span></td>
                                <td><strong style="font-variant-numeric: tabular-nums;"><?= $money($rOrder['total']) ?></strong></td>
                                <td><span class="status-pill <?= $e($ordStatus) ?>"><?= $e($statusNames[$ordStatus] ?? $ordStatus) ?></span></td>
                                <td>
                                    <?php if ($ordStatus === 'cancelled'): ?>
                                        <span class="status-pill cancelled">Đã hủy</span>
                                    <?php elseif ($rOrder['payment_status'] === 'paid' || $ordStatus === 'completed'): ?>
                                        <span class="status-pill good">Đã thu tiền</span>
                                    <?php else: ?>
                                        <span class="status-pill warn">Chờ thu tiền</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div id="emptyRevenueNotice" class="adm-empty-filter-box" style="display: none;">
                    <strong>Không tìm thấy giao dịch phù hợp</strong>
                    <span>Hãy thử mã đơn hoặc tên khách hàng khác.</span>
                    <button type="button" class="btn-secondary-neutral" data-admin-action="reset-revenue-filter">Đặt lại tìm kiếm</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
