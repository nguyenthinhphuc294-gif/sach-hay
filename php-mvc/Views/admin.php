<?php
/**
 * Không gian quản trị tiệm sách Sách Hay (/admin)
 * Tập trung vào công việc hằng ngày, thứ bậc số liệu rõ ràng, font nội bộ Be Vietnam Pro,
 * 0 inline JS handlers, 0 stylesheet giữa <body> (nạp chuẩn trong <head> qua PageController).
 */
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$money = static fn(mixed $value): string => number_format((int) ($value ?? 0), 0, ',', '.') . ' ₫';
$placeholderCover = "data:image/svg+xml;utf8,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27100%27 height=%27140%27 viewBox=%270 0 100 140%27%3E%3Crect width=%27100%27 height=%27140%27 rx=%276%27 fill=%27%23efece6%27/%3E%3Cpath d=%27M32 44h36v52H32z%27 fill=%27none%27 stroke=%27%23999287%27 stroke-width=%272%27/%3E%3Cpath d=%27M39 56h22M39 65h15%27 stroke=%27%23999287%27 stroke-width=%272%27 stroke-linecap=%27round%27/%3E%3C/svg%3E";

$statusNames = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'processing' => 'Đang chuẩn bị',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

// 1. Phân tích kho sách & danh mục
$books = array_values(array_filter($inventory, static fn(array $book): bool => $book['active']));
$totalBooks = count($books);
$inStockBooks = 0;
$lowStockBooks = 0;
$outOfStockBooks = 0;
$categoriesList = [];
$catCounts = [];

foreach ($books as $b) {
    $st = (int) ($b['stock'] ?? 0);
    if ($st <= 0) {
        $outOfStockBooks++;
    } elseif ($st <= 10) {
        $lowStockBooks++;
    } else {
        $inStockBooks++;
    }
    $cat = trim($b['categoryName'] ?? '');
    if ($cat !== '') {
        if (!in_array($cat, $categoriesList, true)) {
            $categoriesList[] = $cat;
        }
        $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;
    }
}
sort($categoriesList);
arsort($catCounts);

$sortedByStock = $books;
usort($sortedByStock, static fn(array $a, array $b): int => ((int) ($a['stock'] ?? 0)) <=> ((int) ($b['stock'] ?? 0)));
$urgentStockItems = array_values(array_filter($sortedByStock, static fn(array $b): bool => ((int) ($b['stock'] ?? 0)) <= 10));
$stockWatchItems = !empty($urgentStockItems) ? array_slice($urgentStockItems, 0, 5) : array_slice($sortedByStock, 0, 5);

// 2. Chỉ số đơn hàng & doanh thu
$completedCount = (int) ($stats['completedCount'] ?? 0);
$completedRevenue = (int) ($stats['revenue'] ?? 0);
$pendingRevenue = (int) ($stats['pendingRevenue'] ?? 0);
$totalOrdersCount = (int) ($stats['total'] ?? 0);
$pendingOrdersCount = (int) ($stats['pending'] ?? 0);
$contactsCount = count($contacts);
$urgentBooksCount = $lowStockBooks + $outOfStockBooks;

$aov = $completedCount > 0 ? (int) round($completedRevenue / $completedCount) : 0;
$successRate = $totalOrdersCount > 0 ? round(($completedCount / $totalOrdersCount) * 100, 1) : 0;

$bankRevenue = (int) ($stats['bankRevenue'] ?? 0);
$codRevenue = (int) ($stats['codRevenue'] ?? 0);
$storeRevenue = (int) ($stats['storeRevenue'] ?? 0);
$totalPaidRevenue = max(1, $bankRevenue + $codRevenue + $storeRevenue);

$bankPct = round(($bankRevenue / $totalPaidRevenue) * 100);
$codPct = round(($codRevenue / $totalPaidRevenue) * 100);
$storePct = max(0, 100 - $bankPct - $codPct);

// 3. Lời chào & ngày hôm nay theo múi giờ Việt Nam
$tzVn = new DateTimeZone('Asia/Ho_Chi_Minh');
$nowVn = new DateTimeImmutable('now', $tzVn);
$hourVn = (int) $nowVn->format('G');
$greetingText = match (true) {
    $hourVn >= 5 && $hourVn < 11 => 'Chào buổi sáng, Quản trị viên',
    $hourVn >= 11 && $hourVn < 14 => 'Chào buổi trưa, Quản trị viên',
    $hourVn >= 14 && $hourVn < 18 => 'Chào buổi chiều, Quản trị viên',
    default => 'Chào buổi tối, Quản trị viên',
};
$weekdayNames = [
    1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm',
    5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật',
];
$todayLabel = ($weekdayNames[(int) $nowVn->format('N')] ?? '') . ', ngày ' . $nowVn->format('d/m/Y');

// 4. Chuỗi 7 ngày / 30 ngày & so sánh kỳ trước từ dữ liệu thực
$dailyMap = [];
foreach ($revenueDaily as $rd) {
    $dKey = (string) ($rd['day'] ?? '');
    if ($dKey !== '') {
        $dailyMap[$dKey] = [
            'revenue' => (int) ($rd['revenue'] ?? 0),
            'orders' => (int) ($rd['orderCount'] ?? 0),
        ];
    }
}
$revCurrent7 = 0;
$revPrev7 = 0;
$ordCurrent7 = 0;
$ordPrev7 = 0;
$todayYmd = $nowVn->format('Y-m-d');
$cut7Ymd = $nowVn->modify('-6 days')->format('Y-m-d');
$cut14Ymd = $nowVn->modify('-13 days')->format('Y-m-d');

$perDayFromOrders = [];
foreach ($revenueOrders as $ro) {
    $rawDay = substr((string) ($ro['created_at'] ?? ''), 0, 10);
    if ($rawDay === '') {
        continue;
    }
    $pOrd = json_decode((string) ($ro['payload'] ?? ''), true)['order'] ?? [];
    $stOrd = $pOrd['status'] ?? 'pending';
    $revAdd = ($stOrd === 'completed') ? (int) ($ro['total'] ?? 0) : 0;

    if (!isset($perDayFromOrders[$rawDay])) {
        $perDayFromOrders[$rawDay] = ['revenue' => 0, 'orders' => 0];
    }
    $perDayFromOrders[$rawDay]['revenue'] += $revAdd;
    $perDayFromOrders[$rawDay]['orders'] += 1;

    if ($rawDay >= $cut7Ymd && $rawDay <= $todayYmd) {
        $revCurrent7 += $revAdd;
        $ordCurrent7 += 1;
    } elseif ($rawDay >= $cut14Ymd && $rawDay < $cut7Ymd) {
        $revPrev7 += $revAdd;
        $ordPrev7 += 1;
    }
}
foreach ($perDayFromOrders as $dKey => $vals) {
    if (!isset($dailyMap[$dKey])) {
        $dailyMap[$dKey] = $vals;
    }
}

$series30 = [];
for ($i = 29; $i >= 0; $i--) {
    $dObj = $nowVn->modify("-{$i} days");
    $ymd = $dObj->format('Y-m-d');
    $series30[] = [
        'date' => $ymd,
        'label' => $dObj->format('d/m'),
        'revenue' => $dailyMap[$ymd]['revenue'] ?? 0,
        'orders' => $dailyMap[$ymd]['orders'] ?? 0,
    ];
}
$series7 = array_slice($series30, -7);
$chartJson = json_encode(['days7' => $series7, 'days30' => $series30], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

if ($revPrev7 > 0) {
    $revDeltaPct = round((($revCurrent7 - $revPrev7) / $revPrev7) * 100);
    $revCompareHtml = ($revDeltaPct >= 0)
        ? '<span class="adm-delta-up">+' . $revDeltaPct . '%</span> so với 7 ngày trước'
        : '<span class="adm-delta-down">' . $revDeltaPct . '%</span> so với 7 ngày trước';
} elseif ($revCurrent7 > 0) {
    $revCompareHtml = '<span class="adm-delta-up">+' . $e($money($revCurrent7)) . '</span> trong 7 ngày qua';
} else {
    $revCompareHtml = 'Chưa phát sinh doanh thu so với 7 ngày trước';
}

if ($ordPrev7 > 0) {
    $ordDiff = $ordCurrent7 - $ordPrev7;
    $ordCompareHtml = ($ordDiff >= 0 ? '+' . $ordDiff : (string) $ordDiff) . ' đơn so với 7 ngày trước';
} elseif ($ordCurrent7 > 0) {
    $ordCompareHtml = $ordCurrent7 . ' đơn mới trong 7 ngày qua';
} else {
    $ordCompareHtml = '0 đơn mới trong 7 ngày qua';
}

$serverUrl = Http::configuredAppUrl();
?>
<script type="application/json" id="adminChartData"><?= $chartJson ?></script>

<div class="admin-layout-container">
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop" data-admin-action="close-sidebar"></div>

    <!-- =====================================================================
         1. SIDEBAR QUẢN TRỊ
         ===================================================================== -->
    <aside class="admin-sidebar" id="adminSidebar" aria-label="Điều hướng quản trị">
        <div class="sidebar-brand-box">
            <a href="/admin" class="sidebar-brand-link">
                <span class="sidebar-brand-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </span>
                <span class="sidebar-brand-text">
                    <span class="sidebar-brand-name">Sách <em>Hay</em></span>
                    <span class="sidebar-brand-tag">Quản trị tiệm sách</span>
                </span>
            </a>
            <button type="button" class="sidebar-close-mobile" data-admin-action="close-sidebar" aria-label="Đóng menu">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Danh mục quản lý">
            <span class="sidebar-group-label">Tổng quan</span>
            <button type="button" class="sidebar-item-btn active" data-nav="dashboard" data-admin-action="select-section" data-section="dashboard" aria-current="page">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="9" rx="1.5"/>
                            <rect x="14" y="3" width="7" height="5" rx="1.5"/>
                            <rect x="14" y="12" width="7" height="9" rx="1.5"/>
                            <rect x="3" y="16" width="7" height="5" rx="1.5"/>
                        </svg>
                    </span>
                    <span>Bảng điều khiển</span>
                </span>
            </button>

            <span class="sidebar-group-label">Bán hàng &amp; kho</span>
            <button type="button" class="sidebar-item-btn" data-nav="revenue" data-admin-action="select-section" data-section="revenue">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="m19 9-5 5-4-4-3 3"/>
                        </svg>
                    </span>
                    <span>Báo cáo doanh thu</span>
                </span>
            </button>

            <button type="button" class="sidebar-item-btn" data-nav="orders" data-admin-action="select-section" data-section="orders">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16.5 9.4 7.55 4.24"/>
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            <polyline points="3.29 7 12 12 20.71 7"/>
                            <line x1="12" y1="22" x2="12" y2="12"/>
                        </svg>
                    </span>
                    <span>Quản lý đơn hàng</span>
                </span>
                <?php if ($pendingOrdersCount > 0): ?>
                    <span class="sidebar-badge" title="Đơn chờ xác nhận"><?= $pendingOrdersCount ?></span>
                <?php endif; ?>
            </button>

            <button type="button" class="sidebar-item-btn" data-nav="books" data-admin-action="select-section" data-section="books">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                    </span>
                    <span>Kho sản phẩm</span>
                </span>
            </button>

            <button type="button" class="sidebar-item-btn" data-nav="cafe" data-admin-action="select-section" data-section="cafe">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 8h1a4 4 0 1 1 0 8h-1"/>
                            <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                            <line x1="6" y1="2" x2="6" y2="4"/>
                            <line x1="10" y1="2" x2="10" y2="4"/>
                            <line x1="14" y1="2" x2="14" y2="4"/>
                        </svg>
                    </span>
                    <span>Thực đơn Café 6F</span>
                </span>
                <span class="sidebar-badge" style="background:#fbf3e8;color:#8c3b20;border:1px solid #ead4bc;" title="Tổng số món Café Tầng 6"><?= count($cafeItems ?? []) ?></span>
            </button>

            <span class="sidebar-group-label">Khách hàng &amp; ưu đãi</span>
            <button type="button" class="sidebar-item-btn" data-nav="vouchers" data-admin-action="select-section" data-section="vouchers">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>
                            <path d="M13 5v2M13 17v2M13 11v2"/>
                        </svg>
                    </span>
                    <span>Mã giảm giá</span>
                </span>
            </button>

            <button type="button" class="sidebar-item-btn" data-nav="contacts" data-admin-action="select-section" data-section="contacts">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                    </span>
                    <span>Tin nhắn liên hệ</span>
                </span>
                <?php if ($contactsCount > 0): ?>
                    <span class="sidebar-badge" title="Tin nhắn khách gửi"><?= $contactsCount ?></span>
                <?php endif; ?>
            </button>

            <span class="sidebar-group-label">Hệ thống</span>
            <button type="button" class="sidebar-item-btn" data-nav="settings" data-admin-action="select-section" data-section="settings">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </span>
                    <span>Cấu hình &amp; máy chủ</span>
                </span>
            </button>
        </nav>

        <div class="sidebar-footer">
            <a href="/" target="_blank" rel="noopener" class="btn-visit-store" title="Mở giao diện cửa hàng Sách Hay">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                <span>Xem cửa hàng</span>
            </a>

            <div class="sidebar-user-card">
                <div class="sidebar-user-left">
                    <div class="sidebar-user-avatar" aria-hidden="true">AD</div>
                    <div class="sidebar-user-info">
                        <span class="sidebar-user-name">Quản trị viên</span>
                        <span class="sidebar-user-role">admin</span>
                    </div>
                </div>
                <button type="button" class="btn-sidebar-logout" data-admin-logout aria-label="Đăng xuất khỏi phiên quản trị" title="Đăng xuất">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </button>
            </div>
        </div>
    </aside>

    <!-- =====================================================================
         2. KHUNG LÀM VIỆC CHÍNH
         ===================================================================== -->
    <main class="admin-main-viewport">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="btn-mobile-menu" id="adminMenuToggle" aria-label="Mở menu điều hướng" aria-controls="adminSidebar" aria-expanded="false" data-admin-action="toggle-sidebar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="topbar-page-title" id="pageTitleText">Bảng điều khiển</h1>
            </div>

            <div class="topbar-right">
                <button type="button" class="btn-topbar-action" data-admin-action="open-book-modal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Thêm sách mới</span>
                </button>
            </div>
        </header>

        <div class="admin-page-content">
            <?php if ($flash): ?>
                <div class="admin-alert-banner" role="status">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <span><?= $e($flash) ?></span>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/admin/dashboard-overview.php'; ?>
            <?php require __DIR__ . '/admin-books.php'; ?>
            <?php require __DIR__ . '/admin/cafe-panel.php'; ?>
            <?php require __DIR__ . '/admin/orders-panel.php'; ?>
            <?php require __DIR__ . '/admin/vouchers-contacts.php'; ?>
        </div>

        <footer class="admin-bottom-footer">
            <span>© <?= date('Y') ?> Nhà sách Sách Hay. Bảo lưu mọi quyền.</span>
        </footer>
    </main>
</div>

<!-- =========================================================================
     MODAL THÊM / SỬA SÁCH
     ========================================================================= -->
<div class="admin-modal-overlay" id="bookModalDialog" aria-hidden="true">
    <div class="admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalHeading">
        <div class="modal-head">
            <h3 id="modalHeading">Thêm sách mới vào kho</h3>
            <button type="button" class="modal-btn-close" data-admin-action="close-book-modal" aria-label="Đóng hộp thoại">&times;</button>
        </div>

        <form action="/admin" method="post" enctype="multipart/form-data" id="mainBookForm">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="fieldBookId" value="">
            <input type="hidden" name="expectedStock" id="fieldExpectedStock" value="">

            <div class="modal-form-grid">
                <div class="form-group-field span-2">
                    <label for="inputTitle">Tên tựa sách <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputTitle" name="title" required maxlength="160" placeholder="Ví dụ: Đắc Nhân Tâm (Bìa cứng)">
                </div>

                <div class="form-group-field">
                    <label for="inputAuthor">Tác giả <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputAuthor" name="author" required maxlength="160" placeholder="Ví dụ: Dale Carnegie">
                </div>
                <div class="form-group-field">
                    <label for="inputPublisher">Nhà xuất bản <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputPublisher" name="publisher" required maxlength="160" placeholder="Ví dụ: NXB Tổng Hợp">
                </div>

                <div class="form-group-field">
                    <label for="inputCategory">Danh mục <span style="color: #c92127;">*</span></label>
                    <input list="catDatalistOptions" id="inputCategory" name="categoryName" required maxlength="160" placeholder="Chọn hoặc nhập danh mục">
                    <datalist id="catDatalistOptions">
                        <?php foreach ($categoriesList as $c): ?>
                            <option value="<?= $e($c) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="form-group-field">
                    <label for="inputIsbn">Mã ISBN <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputIsbn" name="isbn" required maxlength="40" placeholder="Ví dụ: 8935244880012">
                </div>

                <div class="form-group-field">
                    <label for="inputPrice">Giá bán (VNĐ) <span style="color: #c92127;">*</span></label>
                    <input type="number" id="inputPrice" name="price" min="0" required placeholder="Ví dụ: 78000">
                </div>
                <div class="form-group-field">
                    <label for="inputOriginalPrice">Giá bìa gốc (VNĐ) <span style="color: #c92127;">*</span></label>
                    <input type="number" id="inputOriginalPrice" name="originalPrice" min="0" required placeholder="Ví dụ: 98000">
                </div>
                <div class="form-group-field span-2">
                    <label for="inputStock">Số lượng tồn kho <span style="color: #c92127;">*</span></label>
                    <input type="number" id="inputStock" name="stock" min="0" required placeholder="Ví dụ: 100">
                </div>

                <div class="form-group-field span-2">
                    <label for="fileCoverInput">Ảnh bìa sách <span id="starCoverMark" style="color: #c92127;">*</span></label>
                    <div style="display: flex; gap: 0.9rem; align-items: center; background: var(--adm-surface-subtle); padding: 0.75rem; border-radius: 8px; border: 1px dashed var(--adm-border);">
                        <img id="imgPreviewCover" src="<?= $placeholderCover ?>" alt="Xem trước bìa" width="54" height="74" style="width: 54px; height: 74px; object-fit: cover; border-radius: 5px; border: 1px solid var(--adm-border); background: #efece6;">
                        <div style="flex: 1; min-width: 0;">
                            <input type="file" id="fileCoverInput" name="cover" accept="image/jpeg,image/png,image/webp">
                            <div style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 0.3rem;">
                                Hỗ trợ JPG, PNG, WebP.
                                <span id="hintCoverEdit" style="display: none; color: var(--adm-slate-text);">(Để trống nếu giữ nguyên bìa hiện tại)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-field span-2">
                    <div class="adm-desc-label-row">
                        <label for="inputDescription">Mô tả tóm tắt nội dung</label>
                        <button type="button" class="adm-ai-write-btn" id="btnAiWriteDesc" data-admin-action="ai-write-desc">✨ AI Tự Viết Mô Tả Chuẩn SEO</button>
                    </div>
                    <textarea id="inputDescription" name="description" rows="4" maxlength="6000" placeholder="Tóm tắt nội dung cuốn sách (hoặc bấm nút AI bên trên để tự động soạn từ Tên sách &amp; Tác giả)..."></textarea>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-modal-cancel" data-admin-action="close-book-modal">Hủy</button>
                <button type="submit" class="btn-topbar-action">Lưu tựa sách</button>
            </div>
        </form>
    </div>
</div>

<!-- =========================================================================
     MODAL THÊM / SỬA MÃ GIẢM GIÁ
     ========================================================================= -->
<div class="admin-modal-overlay" id="voucherModalDialog" aria-hidden="true">
    <div class="admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="voucherModalHeading" style="max-width: 620px;">
        <div class="modal-head">
            <h3 id="voucherModalHeading">Tạo mã giảm giá mới</h3>
            <button type="button" class="modal-btn-close" data-admin-action="close-voucher-modal" aria-label="Đóng hộp thoại">&times;</button>
        </div>

        <form action="/admin" method="post" id="mainVoucherForm">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="save_voucher">

            <div class="modal-form-grid">
                <div class="form-group-field span-2">
                    <label for="inputVoucherCode">Mã giảm giá <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputVoucherCode" name="code" required maxlength="40" placeholder="Ví dụ: SALE50K, FREESHIP30K" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700;">
                    <span style="font-size: 0.74rem; color: var(--adm-text-muted);">Viết liền không dấu để khách nhập tại bước thanh toán.</span>
                </div>

                <div class="form-group-field span-2">
                    <label for="selectVoucherKind">Loại ưu đãi <span style="color: #c92127;">*</span></label>
                    <select id="selectVoucherKind" name="kind" required>
                        <option value="shipping">Miễn phí vận chuyển (trừ phí giao hàng)</option>
                        <option value="percentage">Giảm theo % đơn hàng</option>
                        <option value="fixed">Giảm tiền trực tiếp vào hóa đơn</option>
                    </select>
                </div>

                <div class="form-group-field">
                    <label id="labelVoucherValue" for="inputVoucherValue">Mức giảm (VNĐ) <span style="color: #c92127;">*</span></label>
                    <input type="number" id="inputVoucherValue" name="value" min="1" required placeholder="Ví dụ: 25000">
                </div>

                <div class="form-group-field">
                    <label for="inputVoucherMinimum">Đơn hàng tối thiểu (VNĐ)</label>
                    <input type="number" id="inputVoucherMinimum" name="minimum" min="0" value="0" placeholder="Ví dụ: 150000">
                </div>

                <div class="form-group-field span-2" id="boxVoucherCap" style="display: none;">
                    <label for="inputVoucherCap">Mức giảm tối đa (VNĐ) — áp dụng cho giảm %</label>
                    <input type="number" id="inputVoucherCap" name="cap" min="0" placeholder="Ví dụ: 50000 (để trống nếu không giới hạn)">
                </div>

                <div class="form-group-field">
                    <label for="inputVoucherMaxUses">Giới hạn số lượt dùng</label>
                    <input type="number" id="inputVoucherMaxUses" name="max_uses" min="1" value="1000" placeholder="Ví dụ: 1000">
                </div>

                <div class="form-group-field">
                    <label for="inputVoucherValidUntil">Ngày hết hạn</label>
                    <input type="date" id="inputVoucherValidUntil" name="valid_until">
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-modal-cancel" data-admin-action="close-voucher-modal">Hủy</button>
                <button type="submit" class="btn-topbar-action">Lưu mã giảm giá</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteVoucherForm" action="/admin" method="post" style="display: none;">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="action" value="delete_voucher">
    <input type="hidden" name="code" id="deleteVoucherCodeInput" value="">
</form>

<?php require __DIR__ . '/admin/cafe-modal.php'; ?>

<div class="voucher-toast" id="voucherToastNotification" role="status" aria-live="polite">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
    <span id="voucherToastMessage">Đã sao chép mã vào bộ nhớ tạm!</span>
</div>
