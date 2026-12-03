<?php
/**
 * Không gian quản trị tiệm sách Sách Hay (/admin)
 * Tập trung vào công việc hằng ngày, thứ bậc số liệu rõ ràng, font nội bộ Be Vietnam Pro.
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

// Sắp xếp danh sách sách theo tồn kho tăng dần cho khu Cảnh báo kho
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

// 4. Chuỗi 7 ngày / 30 ngày & so sánh kỳ trước từ dữ liệu thực ($revenueOrders + $revenueDaily)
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
$chartJson = json_encode(['days7' => $series7, 'days30' => $series30], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

// Dòng so sánh kỳ trước cho dải số liệu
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
<link rel="stylesheet" href="/admin.css?v=5">
<script>window.__ADMIN_CHART_DATA = <?= $chartJson ?>;</script>
<script src="/admin.js?v=5" defer></script>

<div class="admin-layout-container">
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

    <!-- =====================================================================
         1. SIDEBAR SÁNG GỌN GÀNG, ICON SVG NÉT MẢNH, VẠCH ĐỎ TRÁI KHI CHỌN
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
            <button type="button" class="sidebar-close-mobile" onclick="toggleAdminSidebar(false)" aria-label="Đóng menu">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Danh mục quản lý">
            <span class="sidebar-group-label">Tổng quan</span>
            <button type="button" class="sidebar-item-btn active" data-nav="dashboard" aria-current="page" onclick="selectAdminSection('dashboard')">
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

            <span class="sidebar-group-label">Bán hàng & kho</span>
            <button type="button" class="sidebar-item-btn" data-nav="revenue" onclick="selectAdminSection('revenue')">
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

            <button type="button" class="sidebar-item-btn" data-nav="orders" onclick="selectAdminSection('orders')">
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

            <button type="button" class="sidebar-item-btn" data-nav="books" onclick="selectAdminSection('books')">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                    </span>
                    <span>Kho sản phẩm</span>
                </span>
            </button>

            <span class="sidebar-group-label">Khách hàng & ưu đãi</span>
            <button type="button" class="sidebar-item-btn" data-nav="vouchers" onclick="selectAdminSection('vouchers')">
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

            <button type="button" class="sidebar-item-btn" data-nav="contacts" onclick="selectAdminSection('contacts')">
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
            <button type="button" class="sidebar-item-btn" data-nav="settings" onclick="selectAdminSection('settings')">
                <span class="sidebar-item-left">
                    <span class="sidebar-item-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </span>
                    <span>Cấu hình & máy chủ</span>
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
                <button type="button" class="btn-mobile-menu" id="adminMenuToggle" aria-label="Mở menu điều hướng" aria-controls="adminSidebar" aria-expanded="false" onclick="toggleAdminSidebar()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="topbar-page-title" id="pageTitleText">Bảng điều khiển</h1>
            </div>

            <div class="topbar-right">
                <button type="button" class="btn-topbar-action" onclick="openBookModalDialog()">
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

            <!-- =============================================================
                 PANE 1: BẢNG ĐIỀU KHIỂN TỔNG QUAN
                 ============================================================= -->
            <section class="admin-view-pane active" id="pane-dashboard">
                <!-- 1. Lời chào + Ngày hôm nay + Việc cần xử lý ngay -->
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
                                <button type="button" class="adm-task-pill is-urgent" onclick="jumpToPendingOrders()">
                                    <span class="adm-task-dot" aria-hidden="true"></span>
                                    <span><?= $pendingOrdersCount ?> đơn chờ xác nhận</span>
                                </button>
                            <?php endif; ?>

                            <?php if ($urgentBooksCount > 0): ?>
                                <button type="button" class="adm-task-pill is-warn" onclick="jumpToLowStockBooks('<?= $lowStockBooks > 0 ? 'warn' : 'danger' ?>')">
                                    <span class="adm-task-dot" aria-hidden="true"></span>
                                    <span><?= $urgentBooksCount ?> đầu sách sắp hết</span>
                                </button>
                            <?php endif; ?>

                            <?php if ($contactsCount > 0): ?>
                                <button type="button" class="adm-task-pill" onclick="selectAdminSection('contacts')">
                                    <span class="adm-task-dot" aria-hidden="true"></span>
                                    <span><?= $contactsCount ?> tin nhắn chưa đọc</span>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Dải số liệu ngang liền mạch, thứ bậc bất đối xứng -->
                <div class="adm-kpi-strip" role="region" aria-label="Số liệu kinh doanh chính">
                    <button type="button" class="adm-kpi-cell is-primary" onclick="selectAdminSection('revenue')">
                        <span class="adm-kpi-label">Doanh thu hoàn tất</span>
                        <span class="adm-kpi-value" data-countup="<?= $completedRevenue ?>" data-suffix=" ₫"><?= $money($completedRevenue) ?></span>
                        <span class="adm-kpi-sub"><?= $revCompareHtml ?></span>
                    </button>

                    <button type="button" class="adm-kpi-cell" onclick="selectAdminSection('orders')">
                        <span class="adm-kpi-label">Tổng đơn hàng</span>
                        <span class="adm-kpi-value" data-countup="<?= $totalOrdersCount ?>"><?= number_format($totalOrdersCount, 0, ',', '.') ?></span>
                        <span class="adm-kpi-sub"><?= $e($ordCompareHtml) ?></span>
                    </button>

                    <button type="button" class="adm-kpi-cell <?= $pendingOrdersCount > 0 ? 'is-alert' : '' ?>" onclick="jumpToPendingOrders()">
                        <span class="adm-kpi-label">Đơn chờ xác nhận</span>
                        <span class="adm-kpi-value" data-countup="<?= $pendingOrdersCount ?>"><?= number_format($pendingOrdersCount, 0, ',', '.') ?></span>
                        <span class="adm-kpi-sub"><?= $pendingOrdersCount > 0 ? 'Cần duyệt để đóng gói giao hàng' : 'Không có đơn tồn đọng' ?></span>
                    </button>

                    <button type="button" class="adm-kpi-cell" onclick="selectAdminSection('books')">
                        <span class="adm-kpi-label">Đầu sách đang bán</span>
                        <span class="adm-kpi-value" data-countup="<?= $totalBooks ?>"><?= number_format($totalBooks, 0, ',', '.') ?></span>
                        <span class="adm-kpi-sub"><?= $inStockBooks ?> sẵn hàng · <?= count($categoriesList) ?> danh mục</span>
                    </button>
                </div>

                <!-- 3. Biểu đồ doanh thu & số đơn theo ngày (7 / 30 ngày, SVG nội bộ) -->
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
                                <button type="button" class="adm-seg-btn active" data-chart-range="7" aria-pressed="true" onclick="switchDashboardChartRange(7)">7 ngày</button>
                                <button type="button" class="adm-seg-btn" data-chart-range="30" aria-pressed="false" onclick="switchDashboardChartRange(30)">30 ngày</button>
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

                <!-- 4. Đơn hàng gần đây: bảng gọn (hoặc thông báo 1 dòng khi trống) -->
                <div class="adm-card">
                    <div class="adm-card-head">
                        <h3 class="adm-card-title">Đơn hàng gần đây</h3>
                        <button type="button" class="adm-text-link" onclick="selectAdminSection('orders')">Mở quản lý đơn hàng</button>
                    </div>

                    <?php if (empty($orders)): ?>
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
                                    <?php foreach (array_slice($orders, 0, 6) as $ord):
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

                <!-- 5. Phân bổ danh mục (thanh liền + thanh mảnh) đặt cạnh Cảnh báo tồn kho -->
                <div class="adm-bottom-grid">
                    <!-- Cột trái: Phân bổ danh mục -->
                    <div class="adm-card">
                        <div class="adm-card-head">
                            <div>
                                <h3 class="adm-card-title">Phân bổ danh mục sách</h3>
                                <p class="adm-card-subtitle">Tỷ trọng 5 nhóm chủ lực trên tổng <?= $totalBooks ?> đầu sách</p>
                            </div>
                            <button type="button" class="adm-text-link" onclick="selectAdminSection('books')">Xem kho sách</button>
                        </div>

                        <?php
                        $catColors = ['#c92127', '#c57b27', '#2f6f62', '#496a8f', '#8a6c53'];
                        $topCats = array_slice($catCounts, 0, 5, true);
                        $sumTopCats = array_sum($topCats);
                        $otherCatsCount = max(0, $totalBooks - $sumTopCats);
                        ?>

                        <!-- Thanh tỷ lệ ngang liền một hàng -->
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

                        <!-- Danh sách chi tiết kèm thanh tỷ lệ mảnh -->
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

                    <!-- Cột phải: Cảnh báo tồn kho & nút Nhập thêm -->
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
                            <button type="button" class="adm-text-link" onclick="selectAdminSection('books')">Quản lý tồn kho</button>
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
                                $wJson = json_encode($wBook, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                            ?>
                                <div class="adm-stock-item">
                                    <div class="adm-stock-book">
                                        <img src="<?= $e($wBook['coverImage'] ?: $placeholderCover) ?>"
                                             alt="<?= $e($wBook['title']) ?>"
                                             class="adm-stock-cover"
                                             width="32"
                                             height="44"
                                             loading="lazy"
                                             onerror="handleAdminCoverError(this)">
                                        <div class="adm-stock-meta">
                                            <span class="adm-stock-title"><?= $e($wBook['title']) ?></span>
                                            <span class="adm-stock-sub"><?= $e($wBook['categoryName'] ?? 'Chưa phân loại') ?> · <?= $money($wBook['price'] ?? 0) ?></span>
                                        </div>
                                    </div>

                                    <div class="adm-stock-actions">
                                        <span class="stock-tag <?= $wTagClass ?>"><?= $e($wTagText) ?></span>
                                        <button type="button" class="btn-restock" onclick='restockBook(<?= $wJson ?>)'>Nhập thêm</button>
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
                <div class="adm-pane-header">
                    <div>
                        <h2>Báo cáo doanh thu & dòng tiền</h2>
                        <p>Đối soát doanh thu thực thu, phương thức thanh toán và lịch sử giao dịch.</p>
                    </div>
                    <div class="adm-pane-actions">
                        <button type="button" class="btn-secondary-neutral" onclick="window.print()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            <span>In báo cáo</span>
                        </button>
                        <button type="button" class="btn-primary-red" onclick="exportRevenueToCsv()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Xuất file CSV</span>
                        </button>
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
                        <span class="adm-kpi-sub">Đơn đang xử lý & vận chuyển</span>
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
                            <h3 class="adm-card-title">Chi tiết giao dịch & đối soát</h3>
                            <p class="adm-card-subtitle">Danh sách giao dịch phát sinh từ đơn hàng thực tế</p>
                        </div>
                        <div class="search-field-wrap" style="max-width: 280px;">
                            <span class="search-field-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            </span>
                            <input type="text" id="searchRevenueOrder" placeholder="Tìm theo mã đơn, khách hàng..." aria-label="Tìm theo mã đơn hoặc khách hàng" oninput="filterRevenueTable()">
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
                                                <?php if ($rOrder['payment_status'] === 'paid' || $ordStatus === 'completed'): ?>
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
                                <button type="button" class="btn-secondary-neutral" onclick="resetRevenueFilter()">Đặt lại tìm kiếm</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- =============================================================
                 PANE 3: KHO SẢN PHẨM
                 ============================================================= -->
            <section class="admin-view-pane" id="pane-books">
                <div class="table-filter-bar">
                    <div class="filter-left-group">
                        <div class="search-field-wrap">
                            <span class="search-field-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            </span>
                            <input type="text" id="liveSearchBook" placeholder="Tìm tên sách, tác giả, ISBN, NXB..." oninput="handleBookFiltering()" aria-label="Tìm kiếm sách trong kho">
                        </div>

                        <select class="filter-select" id="liveCategoryFilter" onchange="handleBookFiltering()" aria-label="Lọc theo danh mục">
                            <option value="">Tất cả danh mục (<?= count($categoriesList) ?>)</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?= $e($cat) ?>"><?= $e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select class="filter-select" id="liveStockFilter" onchange="handleBookFiltering()" aria-label="Lọc theo tình trạng kho">
                            <option value="">Tất cả tồn kho</option>
                            <option value="good">Còn hàng (&gt; 10)</option>
                            <option value="warn">Sắp hết hàng (1 - 10)</option>
                            <option value="danger">Hết hàng (0)</option>
                        </select>
                    </div>

                    <button type="button" class="btn-topbar-action" onclick="openBookModalDialog()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Thêm sách mới</span>
                    </button>
                </div>

                <div style="font-size: 0.82rem; color: var(--adm-text-secondary); margin-bottom: 0.65rem;">
                    Hiển thị <strong id="countFilteredBooks"><?= $totalBooks ?></strong> / <strong><?= $totalBooks ?></strong> đầu sách
                </div>

                <div class="data-table-card">
                    <table class="dash-table" id="tableBooksList">
                        <thead>
                            <tr>
                                <th style="width: 54px;">Bìa</th>
                                <th>Thông tin sách</th>
                                <th>Danh mục</th>
                                <th>Giá bán</th>
                                <th>Tồn kho</th>
                                <th style="text-align: right;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $product):
                                $stk = (int) ($product['stock'] ?? 0);
                                $stkClass = ($stk <= 0) ? 'danger' : (($stk <= 10) ? 'warn' : 'good');
                                $stkLabel = ($stk <= 0) ? 'Hết hàng' : (($stk <= 10) ? 'Sắp hết (' . $stk . ')' : 'Còn ' . $stk);
                                $prodJson = json_encode($product, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                            ?>
                                <tr class="book-data-row"
                                    data-title="<?= mb_strtolower((string) ($product['title'] ?? '')) ?>"
                                    data-author="<?= mb_strtolower((string) ($product['author'] ?? '')) ?>"
                                    data-publisher="<?= mb_strtolower((string) ($product['publisher'] ?? '')) ?>"
                                    data-isbn="<?= mb_strtolower((string) ($product['isbn'] ?? '')) ?>"
                                    data-category="<?= $e($product['categoryName'] ?? '') ?>"
                                    data-stock-state="<?= $stkClass ?>">
                                    <td>
                                        <img src="<?= $e($product['coverImage'] ?: $placeholderCover) ?>"
                                             alt="<?= $e($product['title']) ?>"
                                             class="thumb-preview-img"
                                             width="38"
                                             height="52"
                                             loading="lazy"
                                             onerror="handleAdminCoverError(this)">
                                    </td>
                                    <td class="book-title-cell" style="max-width: 360px;">
                                        <a href="/books/<?= $e($product['id']) ?>" target="_blank" rel="noopener" title="Xem trang sách trên cửa hàng">
                                            <?= $e($product['title']) ?>
                                        </a>
                                        <div class="book-sub-meta">
                                            <span>Tác giả: <strong><?= $e($product['author'] ?? 'Đang cập nhật') ?></strong></span>
                                            <span>NXB: <?= $e($product['publisher'] ?? 'N/A') ?></span>
                                            <?php if (!empty($product['isbn'])): ?>
                                                <span>ISBN: <?= $e($product['isbn']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><span class="cat-pill"><?= $e($product['categoryName'] ?? 'Chưa phân loại') ?></span></td>
                                    <td style="font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        <strong><?= $money($product['price']) ?></strong>
                                        <?php if (($product['originalPrice'] ?? 0) > $product['price']): ?>
                                            <div style="font-size: 0.75rem; color: var(--adm-text-muted); text-decoration: line-through;">
                                                <?= $money($product['originalPrice']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="stock-tag <?= $stkClass ?>"><?= $e($stkLabel) ?></span></td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                            <button type="button" class="btn-mini-edit" onclick='editBookModalDialog(<?= $prodJson ?>)'>Sửa</button>
                                            <form action="/admin" method="post" onsubmit="return confirm('Bạn có chắc muốn ẩn tựa sách này?');" style="margin: 0;">
                                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="id" value="<?= $e($product['id']) ?>">
                                                <button type="submit" name="action" value="remove" class="btn-mini-delete">Ẩn</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div id="emptySearchNotice" class="adm-empty-filter-box" style="display: none;">
                        <strong>Không tìm thấy tựa sách phù hợp</strong>
                        <span>Hãy thử từ khóa khác hoặc chọn lại bộ lọc danh mục.</span>
                        <button type="button" class="btn-secondary-neutral" onclick="resetBookFilters()">Đặt lại bộ lọc</button>
                    </div>
                </div>
            </section>

            <!-- =============================================================
                 PANE 4: QUẢN LÝ ĐƠN HÀNG
                 ============================================================= -->
            <section class="admin-view-pane" id="pane-orders">
                <div class="table-filter-bar">
                    <div class="filter-left-group">
                        <label for="orderStatusSelect" style="font-size: 0.84rem; font-weight: 500; color: var(--adm-text-secondary);">Trạng thái đơn:</label>
                        <select class="filter-select" id="orderStatusSelect" onchange="filterOrdersByStatus(this.value)">
                            <option value="all">Tất cả đơn (<?= count($orders) ?>)</option>
                            <option value="pending">Chờ xác nhận (<?= $pendingOrdersCount ?>)</option>
                            <option value="confirmed">Đã xác nhận</option>
                            <option value="processing">Đang chuẩn bị hàng</option>
                            <option value="shipping">Đang giao hàng</option>
                            <option value="completed">Hoàn thành</option>
                            <option value="cancelled">Đã hủy</option>
                        </select>
                    </div>
                    <div style="font-size: 0.82rem; color: var(--adm-text-muted);">
                        Trang <strong><?= $page ?></strong>
                    </div>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="adm-card">
                        <div class="adm-compact-empty">
                            <div class="adm-compact-empty-left">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                </svg>
                                <span>Hiện chưa có đơn đặt hàng nào. Đơn mới từ khách sẽ hiển thị chi tiết địa chỉ và sản phẩm tại đây.</span>
                            </div>
                            <a href="/" target="_blank" rel="noopener" class="btn-secondary-neutral">Xem cửa hàng</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div id="ordersListWrap">
                        <?php foreach ($orders as $order):
                            $statusK = $order['status'] ?? 'pending';
                            $opts = [
                                'pending' => ['confirmed' => 'Xác nhận đơn', 'cancelled' => 'Hủy đơn'],
                                'confirmed' => ['processing' => 'Chuẩn bị hàng', 'cancelled' => 'Hủy đơn'],
                                'processing' => ['shipping' => 'Giao bưu tá', 'cancelled' => 'Hủy đơn'],
                                'shipping' => ['completed' => 'Giao thành công'],
                            ][$statusK] ?? [];
                        ?>
                            <div class="adm-card order-item-card" data-order-state="<?= $e($statusK) ?>">
                                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--adm-border-soft); padding-bottom: 0.65rem; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                                        <strong style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.96rem;">#<?= $e($order['orderCode']) ?></strong>
                                        <span class="status-pill <?= $e($statusK) ?>"><?= $e($statusNames[$statusK] ?? $statusK) ?></span>
                                    </div>
                                    <span style="font-size: 0.8rem; color: var(--adm-text-muted);"><?= $e($order['created_at'] ?? 'Gần đây') ?></span>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
                                    <div>
                                        <strong><?= $e($order['customerName'] ?: 'Khách hàng') ?></strong>
                                        <div>Điện thoại: <a href="tel:<?= $e($order['phone']) ?>" style="color: inherit;"><?= $e($order['phone']) ?></a></div>
                                        <?php if (!empty($order['email'])): ?>
                                            <div style="color: var(--adm-text-secondary);"><?= $e($order['email']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <span style="font-size: 0.77rem; font-weight: 500; color: var(--adm-text-muted); display: block;">Địa chỉ nhận hàng</span>
                                        <div><?= $e(implode(', ', array_filter([$order['address'] ?? '', $order['ward'] ?? '', $order['district'] ?? '', $order['province'] ?? '']))) ?: 'Chưa nhập địa chỉ' ?></div>
                                    </div>
                                </div>

                                <ul style="background: var(--adm-surface-subtle); border: 1px solid var(--adm-border-soft); border-radius: 7px; padding: 0.55rem 0.85rem; margin: 0.65rem 0; list-style: none; font-size: 0.84rem;">
                                    <?php foreach ($order['items'] as $it): ?>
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
                                    </div>

                                    <?php if (!empty($opts)): ?>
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

                    <div id="emptyOrdersFilterNotice" class="adm-card adm-empty-filter-box" style="display: none;">
                        <strong>Không có đơn hàng nào ở trạng thái này</strong>
                        <span>Bạn có thể chuyển sang trạng thái khác hoặc xem tất cả đơn hàng hiện có.</span>
                        <button type="button" class="btn-secondary-neutral" onclick="resetOrderStatusFilter()">Xem tất cả đơn</button>
                    </div>

                    <nav style="display: flex; justify-content: center; gap: 0.6rem; margin-top: 1.25rem;" aria-label="Phân trang đơn hàng">
                        <?php if ($page > 1): ?>
                            <a href="/admin?page=<?= $page - 1 ?>#orders" class="btn-secondary-neutral">Trang trước</a>
                        <?php endif; ?>
                        <?php if ($hasNext): ?>
                            <a href="/admin?page=<?= $page + 1 ?>#orders" class="btn-primary-red">Trang sau</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>

            <!-- =============================================================
                 PANE 5: MÃ GIẢM GIÁ
                 ============================================================= -->
            <section class="admin-view-pane" id="pane-vouchers">
                <?php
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

                <div class="adm-pane-header">
                    <div>
                        <h2>Mã giảm giá & khuyến mãi</h2>
                        <p>Quản lý điều kiện đơn tối thiểu, hạn mức giảm và lượt sử dụng thực tế.</p>
                    </div>
                    <div class="adm-pane-actions">
                        <button type="button" class="btn-secondary-neutral" onclick="copyAllVoucherCodes()">Sao chép tất cả mã</button>
                        <button type="button" class="btn-primary-red" onclick="openVoucherModal()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Tạo mã giảm giá</span>
                        </button>
                    </div>
                </div>

                <div class="adm-kpi-strip">
                    <button type="button" class="adm-kpi-cell is-primary" onclick="setVoucherKindFilter('all')">
                        <span class="adm-kpi-label">Tổng mã đang mở</span>
                        <span class="adm-kpi-value"><?= $countTotalV ?></span>
                        <span class="adm-kpi-sub">Đã áp dụng <?= number_format($sumUsed, 0, ',', '.') ?> lượt</span>
                    </button>
                    <button type="button" class="adm-kpi-cell" onclick="setVoucherKindFilter('shipping')">
                        <span class="adm-kpi-label">Hỗ trợ vận chuyển</span>
                        <span class="adm-kpi-value"><?= $countShipV ?></span>
                        <span class="adm-kpi-sub">Trừ trực tiếp phí giao hàng</span>
                    </button>
                    <button type="button" class="adm-kpi-cell" onclick="setVoucherKindFilter('percentage')">
                        <span class="adm-kpi-label">Chiết khấu theo %</span>
                        <span class="adm-kpi-value"><?= $countPctV ?></span>
                        <span class="adm-kpi-sub">Có trần giảm tối đa</span>
                    </button>
                    <button type="button" class="adm-kpi-cell" onclick="setVoucherKindFilter('fixed')">
                        <span class="adm-kpi-label">Giảm tiền trực tiếp</span>
                        <span class="adm-kpi-value"><?= $countFixV ?></span>
                        <span class="adm-kpi-sub">Trừ cố định vào hóa đơn</span>
                    </button>
                </div>

                <div class="table-filter-bar">
                    <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                        <button type="button" class="voucher-filter-pill active" data-vkind="all" onclick="setVoucherKindFilter('all')">Tất cả (<?= $countTotalV ?>)</button>
                        <button type="button" class="voucher-filter-pill" data-vkind="shipping" onclick="setVoucherKindFilter('shipping')">Miễn phí giao (<?= $countShipV ?>)</button>
                        <button type="button" class="voucher-filter-pill" data-vkind="percentage" onclick="setVoucherKindFilter('percentage')">Giảm % (<?= $countPctV ?>)</button>
                        <button type="button" class="voucher-filter-pill" data-vkind="fixed" onclick="setVoucherKindFilter('fixed')">Giảm tiền mặt (<?= $countFixV ?>)</button>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                        <input type="text" id="liveSearchVoucher" class="filter-input-search" style="width: 200px;" placeholder="Tìm mã giảm giá..." oninput="filterVouchersTable()" aria-label="Tìm mã giảm giá">
                        <select id="voucherMinSpendFilter" class="filter-select" onchange="filterVouchersTable()" aria-label="Lọc mức đơn tối thiểu">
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
                                <th>Mức giảm & điều kiện</th>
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
                                $vJson = json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                            ?>
                                <tr class="voucher-data-row"
                                    data-code="<?= mb_strtolower($e($v['code'])) ?>"
                                    data-kind="<?= $e($kind) ?>"
                                    data-minimum="<?= $minSpend ?>">
                                    <td>
                                        <button type="button" class="voucher-ticket-code" title="Bấm để sao chép mã" onclick="copySingleVoucher('<?= $e($v['code']) ?>')">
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
                                            <button type="button" class="btn-voucher-action" title="Sao chép mã" aria-label="Sao chép mã <?= $e($v['code']) ?>" onclick="copySingleVoucher('<?= $e($v['code']) ?>')">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                            </button>
                                            <button type="button" class="btn-voucher-action" title="Chỉnh sửa" aria-label="Chỉnh sửa mã <?= $e($v['code']) ?>" onclick='openEditVoucherModal(<?= $vJson ?>)'>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            </button>
                                            <button type="button" class="btn-voucher-action delete" title="Xóa mã" aria-label="Xóa mã <?= $e($v['code']) ?>" onclick="confirmDeleteVoucher('<?= $e($v['code']) ?>')">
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
                        <button type="button" class="btn-secondary-neutral" onclick="resetVoucherFilters()">Đặt lại bộ lọc</button>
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
                            <h3 class="adm-card-title">Tin nhắn & câu hỏi từ khách hàng</h3>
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
                 PANE 7: CẤU HÌNH & MÁY CHỦ (CHỨA THÔNG TIN HOST & MÔI TRƯỜNG)
                 ============================================================= -->
            <section class="admin-view-pane" id="pane-settings">
                <div class="adm-card">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Cấu hình & môi trường máy chủ</h3>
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
        </div>

        <!-- Chân trang tối giản: chỉ giữ bản quyền -->
        <footer class="admin-bottom-footer">
            <span>© <?= date('Y') ?> Nhà sách Sách Hay. Bảo lưu mọi quyền.</span>
        </footer>
    </main>
</div>

<!-- =========================================================================
     MODAL THÊM / SỬA SÁCH
     ========================================================================= -->
<div class="admin-modal-overlay" id="bookModalDialog" aria-hidden="true" onclick="checkModalBackdrop(event)">
    <div class="admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalHeading">
        <div class="modal-head">
            <h3 id="modalHeading">Thêm sách mới vào kho</h3>
            <button type="button" class="modal-btn-close" onclick="closeBookModalDialog()" aria-label="Đóng hộp thoại">&times;</button>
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
                            <input type="file" id="fileCoverInput" name="cover" accept="image/jpeg,image/png,image/webp" onchange="renderLocalCoverPreview(this)">
                            <div style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 0.3rem;">
                                Hỗ trợ JPG, PNG, WebP.
                                <span id="hintCoverEdit" style="display: none; color: var(--adm-slate-text);">(Để trống nếu giữ nguyên bìa hiện tại)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-field span-2">
                    <label for="inputDescription">Mô tả tóm tắt nội dung</label>
                    <textarea id="inputDescription" name="description" rows="4" maxlength="6000" placeholder="Tóm tắt nội dung cuốn sách..."></textarea>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-modal-cancel" onclick="closeBookModalDialog()">Hủy</button>
                <button type="submit" class="btn-topbar-action">Lưu tựa sách</button>
            </div>
        </form>
    </div>
</div>

<!-- =========================================================================
     MODAL THÊM / SỬA MÃ GIẢM GIÁ
     ========================================================================= -->
<div class="admin-modal-overlay" id="voucherModalDialog" aria-hidden="true" onclick="checkVoucherModalBackdrop(event)">
    <div class="admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="voucherModalHeading" style="max-width: 620px;">
        <div class="modal-head">
            <h3 id="voucherModalHeading">Tạo mã giảm giá mới</h3>
            <button type="button" class="modal-btn-close" onclick="closeVoucherModalDialog()" aria-label="Đóng hộp thoại">&times;</button>
        </div>

        <form action="/admin" method="post" id="mainVoucherForm">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="save_voucher">

            <div class="modal-form-grid">
                <div class="form-group-field span-2">
                    <label for="inputVoucherCode">Mã giảm giá <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputVoucherCode" name="code" required maxlength="40" placeholder="Ví dụ: SALE50K, FREESHIP30K" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700;" oninput="this.value = this.value.toUpperCase()">
                    <span style="font-size: 0.74rem; color: var(--adm-text-muted);">Viết liền không dấu để khách nhập tại bước thanh toán.</span>
                </div>

                <div class="form-group-field span-2">
                    <label for="selectVoucherKind">Loại ưu đãi <span style="color: #c92127;">*</span></label>
                    <select id="selectVoucherKind" name="kind" required onchange="handleVoucherKindChange()">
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
                <button type="button" class="btn-modal-cancel" onclick="closeVoucherModalDialog()">Hủy</button>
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

<div class="voucher-toast" id="voucherToastNotification" role="status" aria-live="polite">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
    <span id="voucherToastMessage">Đã sao chép mã vào bộ nhớ tạm!</span>
</div>
