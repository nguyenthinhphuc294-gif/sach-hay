<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';
require_once __DIR__ . '/../php-mvc/Models/Orders.php';
require_once __DIR__ . '/../php-mvc/Models/CafeMenuStore.php';
require_once __DIR__ . '/../php-mvc/Models/CafeMenuImageCurator.php';
require_once __DIR__ . '/../php-mvc/Models/FlagshipBuildingStore.php';

function assertCafe(bool $ok, string $msg): void
{
    if (!$ok) {
        throw new RuntimeException('BUILDING TEST FAILED: ' . $msg);
    }
}

function expectCafeStatus(int $expectedStatus, callable $fn, string $label): void
{
    try {
        $fn();
    } catch (ApiError $e) {
        assertCafe($e->status === $expectedStatus, "$label: mong đợi HTTP $expectedStatus, nhận {$e->status} ({$e->getMessage()})");
        return;
    }
    throw new RuntimeException("$label: phải ném lỗi HTTP $expectedStatus nhưng lại thành công.");
}

assertCafe(putenv('SACHHAY_DB_FILE=:memory:') && Env::get('SACHHAY_DB_FILE') === ':memory:', 'Không bật được SQLite :memory:.');
$db = new Database();
$catalog = new Catalog($db);
$orders = new Orders($db);

// 1. Kiểm tra seed đủ 27 món thuộc 5 nhóm & không có ảnh giả / hotlink ngoài
$menu = CafeMenuStore::listPublicMenu($db);
assertCafe(count($menu) === 27, 'Thực đơn Café 6F phải seed đúng 27 món, nhận ' . count($menu));
$groupCounts = [];
foreach ($menu as $it) {
    $groupCounts[$it['groupKey']] = ($groupCounts[$it['groupKey']] ?? 0) + 1;
    assertCafe(str_starts_with($it['imagePath'], '/images/menu/' . $it['groupKey'] . '/'), 'Đường dẫn ảnh sai chuẩn: ' . $it['imagePath']);
    assertCafe(str_ends_with($it['imagePath'], '.webp'), 'Đuôi ảnh phải là .webp: ' . $it['imagePath']);
    assertCafe(!str_contains($it['imagePath'], 'http'), 'Cấm dùng link hotlink internet: ' . $it['imagePath']);
}
assertCafe(($groupCounts['banh'] ?? 0) === 8, 'Nhóm Bánh ngọt phải đủ 8 món.');
assertCafe(($groupCounts['sinh-to'] ?? 0) === 5, 'Nhóm Sinh tố phải đủ 5 món.');
assertCafe(($groupCounts['tra-sua'] ?? 0) === 5, 'Nhóm Trà sữa phải đủ 5 món.');
assertCafe(($groupCounts['tra-trai-cay'] ?? 0) === 4, 'Nhóm Trà trái cây phải đủ 4 món.');
assertCafe(($groupCounts['cafe-nuoc'] ?? 0) === 5, 'Nhóm Cafe & nước giải khát phải đủ 5 món.');

// Kiểm tra cấu hình đang phục vụ và giỏ cũ.
$bData = FlagshipBuildingStore::build($db, 0, 'test-csrf');
$floors = $bData['buildingPayload']['floors'] ?? [];
$numbers = array_map('intval', array_column($floors, 'num'));
sort($numbers);
assertCafe($numbers === range(1, 5), 'Tòa nhà phải có đủ tầng 1 đến 5.');
foreach ($floors as $floor) {
    assertCafe(!empty($floor['hotspots']), 'Thiếu điểm tương tác.');
}
expectCafeStatus(410, fn() => Orders::input([
    'paymentMethod' => 'COD',
    'items' => [['bookId' => 'cf_test', 'quantity' => 1]],
], false), 'Từ chối món café đã ngừng bán');
echo "OK — tòa nhà 5 tầng và giỏ hàng cũ.\n";
