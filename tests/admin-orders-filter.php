<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';
require_once __DIR__ . '/../php-mvc/Models/Orders.php';

function assertAdminTest(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

assertAdminTest(putenv('SACHHAY_DB_FILE=:memory:') && Env::get('SACHHAY_DB_FILE') === ':memory:', 'Cần SQLite :memory:.');
$db = new Database();
$catalog = new Catalog($db);
$orders = new Orders($db);

// 1. Seed 45 đơn hàng trải dài nhiều trạng thái, phương thức thanh toán và ngày tháng
$statuses = ['pending', 'confirmed', 'processing', 'shipping', 'completed', 'cancelled'];
$methods = ['COD', 'BANK_TRANSFER', 'STORE_PICKUP'];

for ($i = 1; $i <= 45; $i++) {
    $st = $statuses[$i % count($statuses)];
    $pm = $methods[$i % count($methods)];
    $day = sprintf('2026-11-%02dT10:15:00+00:00', min(28, max(1, (int) ceil($i / 2))));
    $code = sprintf('SH-TEST%04d', $i);
    $customerName = $i === 3 ? 'Trần Hoàng Bảo Ngọc' : "Khách Hàng Số $i";
    $phone = sprintf('090100%04d', $i);

    $payload = json_encode([
        'order' => [
            'id' => "ord-$i",
            'orderCode' => $code,
            'status' => $st,
            'paymentMethod' => $pm,
            'customerName' => $customerName,
            'phone' => $phone,
            'email' => "khach$i@example.com",
            'province' => 'Đồng Nai',
            'district' => 'Biên Hòa',
            'ward' => 'Phước Tân',
            'address' => "Số $i Đường Sách",
            'subtotal' => 120000,
            'discount' => 0,
            'shippingFee' => 0,
            'total' => 120000 + $i * 1000,
            'createdAt' => $day,
            'items' => [['bookId' => 'book-02', 'title' => 'Nhà Giả Kim', 'quantity' => 1, 'price' => 120000, 'total' => 120000]],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    $db->run(
        'INSERT INTO orders(id,request_key,request_hash,owner_key,order_code,payment_method,total,payload,created_at)
         VALUES(?,?,?,?,?,?,?,?,?)',
        ["ord-$i", "rk-$i", "rh-$i", "ow-$i", $code, $pm, 120000 + $i * 1000, $payload, $day]
    );
}

// 2. Kiểm chứng phân trang trên 45 đơn (3 trang, 20 đơn/trang)
$page1 = $orders->adminOrdersFiltered([], 1, 20);
$page3 = $orders->adminOrdersFiltered([], 3, 20);
assertAdminTest($page1['totalOrdersFiltered'] === 45 && $page1['orderPages'] === 3 && count($page1['orders']) === 20, 'Phân trang trang 1 (45 đơn) sai.');
assertAdminTest(count($page3['orders']) === 5 && $page3['hasPrev'] === true && $page3['hasNext'] === false, 'Phân trang trang 3 (5 đơn cuối) sai.');

// 3. Tìm kiếm không dấu xuyên suốt DB (đơn ord-3 nằm ở trang 3 khi sắp xếp mới -> cũ)
$searchNgoc = $orders->adminOrdersFiltered(['q' => 'tran hoang bao ngoc'], 1, 20);
assertAdminTest($searchNgoc['totalOrdersFiltered'] === 1 && $searchNgoc['orders'][0]['orderCode'] === 'SH-TEST0003', 'Tìm kiếm không dấu đơn ở trang 3 thất bại.');

// 4. Lọc kết hợp theo trạng thái + phương thức + khoảng ngày
$filteredRange = $orders->adminOrdersFiltered([
    'status' => 'completed',
    'dateFrom' => '2026-11-05',
    'dateTo' => '2026-11-15',
], 1, 20);
assertAdminTest($filteredRange['totalOrdersFiltered'] > 0, 'Lọc đơn completed trong khoảng 05/11..15/11 phải có kết quả.');
foreach ($filteredRange['orders'] as $ord) {
    $d = substr((string) $ord['createdAt'], 0, 10);
    assertAdminTest($ord['status'] === 'completed' && $d >= '2026-11-05' && $d <= '2026-11-15', 'Đơn trả về vượt ngoài điều kiện lọc.');
}

// 5. Chống CSV Formula Injection
foreach (['=CMD()', '+84912345678', '-1+1', '@SUM(A1:A2)', "\t=1"] as $dangerous) {
    $safe = Orders::sanitizeCsvCell($dangerous);
    assertAdminTest(str_starts_with($safe, "'"), "Chuỗi nguy hiểm [$dangerous] phải được gắn dấu nháy đơn đầu dòng khi xuất CSV.");
}
assertAdminTest(Orders::sanitizeCsvCell('Nguyễn Văn A') === 'Nguyễn Văn A', 'Chuỗi tiếng Việt bình thường không được bị biến đổi.');

// 6. Cập nhật tồn kho & danh mục theo lô (bulkUpdateInventory) + rollback nguyên tử khi có ID lỗi
$batchIds = ['bulk-b1', 'bulk-b2', 'bulk-b3'];
foreach ($batchIds as $bid) {
    $db->run('INSERT INTO books(id,title,price,stock,cover_path,catalog) VALUES(?,?,?,?,?,?)', [
        $bid, "Sách Lô $bid", 90000, 12, '/cover-placeholder.svg',
        json_encode(['categoryName' => 'Văn Học', 'author' => 'Tác Giả'], JSON_UNESCAPED_UNICODE),
    ]);
}

$catalog->bulkUpdateInventory('set_stock', $batchIds, 40);
foreach ($batchIds as $bid) {
    assertAdminTest((int) $catalog->book($bid)['stock'] === 40, 'set_stock phải đặt tồn kho về 40.');
}

$catalog->bulkUpdateInventory('adjust_stock', $batchIds, -50);
foreach ($batchIds as $bid) {
    assertAdminTest((int) $catalog->book($bid)['stock'] === 0, 'adjust_stock âm vượt mức phải chặn ở 0.');
}

$catalog->bulkUpdateInventory('set_category', $batchIds, 'Sách Kinh Tế');
foreach ($batchIds as $bid) {
    $det = Catalog::details($catalog->book($bid));
    assertAdminTest(($det['categoryName'] ?? '') === 'Sách Kinh Tế', 'set_category phải cập nhật danh mục đồng loạt.');
}

// Lô có 1 ID không tồn tại phải rollback toàn bộ
$rolledBack = false;
try {
    $catalog->bulkUpdateInventory('set_stock', ['bulk-b1', 'id-khong-ton-tai'], 99);
} catch (ApiError $e) {
    $rolledBack = ($e->status === 404);
}
assertAdminTest($rolledBack && (int) $catalog->book('bulk-b1')['stock'] === 0, 'Lô bulkUpdateInventory lỗi phải rollback nguyên tử.');

// 6. Kiểm tra tổng hợp doanh thu 30 ngày gần nhất theo giờ Việt Nam (+07:00) & > 100 đơn
require_once __DIR__ . '/../php-mvc/Controllers/Pages/AdminPage.php';
$refVn = new DateTimeImmutable('2026-12-20 12:00:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
// Chèn 140 đơn gần đây (35 ngày * 4 đơn/ngày = 140 đơn > LIMIT 100 & > 30 ngày)
for ($d = 0; $d < 35; $d++) {
    $vnDate = $refVn->modify("-{$d} days")->format('Y-m-d');
    // UTC 18:00 ngày hôm trước == 01:00 sáng +07:00 của $vnDate
    $utcIso = (new DateTimeImmutable("{$vnDate} 01:00:00", new DateTimeZone('Asia/Ho_Chi_Minh')))
        ->setTimezone(new DateTimeZone('UTC'))
        ->format(DATE_ATOM);
    for ($k = 1; $k <= 4; $k++) {
        $idx = $d * 10 + $k;
        $p = json_encode([
            'order' => ['orderCode' => "SH-WIN-$idx", 'status' => 'completed', 'total' => 50000, 'createdAt' => $utcIso],
        ], JSON_THROW_ON_ERROR);
        $db->run(
            'INSERT INTO orders(id,request_key,request_hash,owner_key,order_code,payment_method,total,payload,created_at) VALUES(?,?,?,?,?,?,?,?,?)',
            ["win-$idx", "rk-w-$idx", "rh-w-$idx", "ow-w-$idx", "SH-WIN-$idx", 'COD', 50000, $p, $utcIso]
        );
    }
}
$win = AdminPage::aggregateRevenueWindow($db, $refVn);
$byDay = [];
foreach ($win['revenueDaily'] as $entry) {
    $byDay[$entry['day']] = $entry;
}
assertAdminTest(count($byDay) === 30, 'Cửa sổ doanh thu phải đủ đúng 30 ngày gần nhất (không lấy 30 ngày cũ nhất).');
assertAdminTest(($byDay['2026-12-20']['revenue'] ?? 0) === 200000, 'Đơn 01:00 sáng giờ VN (18:00 UTC hôm trước) phải được tính đúng vào ngày 2026-12-20.');
assertAdminTest(($byDay['2026-11-21']['revenue'] ?? 0) === 200000, 'Ngày thứ 30 gần nhất phải có mặt kể cả khi tổng số đơn > 100.');
assertAdminTest(!isset($byDay['2026-11-18']), 'Đơn cũ hơn 30 ngày không được lọt vào cửa sổ 30 ngày gần nhất.');

echo "OK — kiểm tra lọc/tìm kiếm 45 đơn phía server, chống CSV Formula Injection, doanh thu 30 ngày VN & cập nhật kho theo lô.\n";
