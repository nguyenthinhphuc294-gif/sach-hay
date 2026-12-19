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
        throw new RuntimeException('CAFE-6F TEST FAILED: ' . $msg);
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

// 2. Kiểm tra Tầng 6 /toa-nha đúng 5 hotspot (1..5, đã xóa Piano hs-6f) & Danh mục riêng /cafe
$bData = FlagshipBuildingStore::build($db, 0, 'test-csrf');
$floors = $bData['buildingPayload']['floors'] ?? [];
$floor6 = null;
foreach ($floors as $fl) {
    if (((int) ($fl['num'] ?? 0)) === 6) {
        $floor6 = $fl;
        break;
    }
}
assertCafe($floor6 !== null, 'Không tìm thấy tầng 6 trong FlagshipBuildingStore.');
$hsIds = array_column($floor6['hotspots'] ?? [], 'id');
assertCafe($hsIds === ['hs-6a', 'hs-6b', 'hs-6c', 'hs-6d', 'hs-6e', 'hs-6f'], 'Tầng 6 phải giữ đủ 6 góc nhìn 4K (bao gồm cảnh ảnh 4K Đại Dương Cầm hs-6f).');
assertCafe(!in_array('piano', array_column($floor6['hotspots'] ?? [], 'kind'), true), 'Đã xóa bàn phím đàn Piano bé (không còn kind=piano).');
assertCafe(count($floor6['scenes'] ?? []) === 4, 'Tầng 6 phải có đủ 4 ảnh không gian 16:9 4K đồng bộ (bao gồm floor-6-piano.webp).');
assertCafe(($floor6['secondaryUrl'] ?? '') === '/cafe', 'Tầng 6 phải liên kết sang danh mục riêng /cafe.');

$catData = FlagshipBuildingStore::buildCafeCategory($db, 0, 'test-csrf', 'banh');
assertCafe(($catData['initialGroup'] ?? '') === 'banh', 'buildCafeCategory phải nhận bộ lọc nhóm ban đầu.');
assertCafe(count($catData['buildingPayload']['cafeMenu'] ?? []) === 27, 'Trang danh mục riêng /cafe phải đủ 27 món.');
assertCafe(count($bData['buildingPayload']['cafePlaylist'] ?? []) >= 5, 'Playlist nhạc chill phải có ít nhất 5 bài.');

// 3. Kiểm tra tính tiền biến thể giỏ hàng (Giá gốc + Size L + nhiều Topping + Đường/Đá/Ghi chú)
$variant = CafeMenuStore::createOrResolveCartVariant($db, [
    'cafe_item_id' => 'cafe-cn-cafe-muoi', // Giá gốc 45.000 ₫
    'size'         => 'L',                 // +12.000 ₫
    'sugar'        => '50%',
    'ice'          => 'Ít đá',
    'toppings'     => ['kem-cheese', 'thach'], // +12.000 ₫ + 8.000 ₫
    'note'         => 'Ít bọt muối, mang lên góc Piano',
    'quantity'     => 2,
]);
assertCafe($variant['unitPrice'] === 77000, 'Đơn giá Cafe Muối Size L + 2 topping phải là 77.000 ₫, nhận ' . $variant['unitPrice']);
assertCafe(str_contains($variant['optionSummary'], '50% đường') && str_contains($variant['optionSummary'], 'Ít đá'), 'Thiếu mức đường/đá trong optionSummary.');

// 4. Kiểm tra Checkout Phục vụ tại tầng 6 (kèm số bàn, 0đ phí ship) & Mang đi
$qInputDineIn = Orders::input([
    'items'            => [['bookId' => $variant['cartKey'], 'quantity' => 2]],
    'paymentMethod'    => 'COD',
    'cafeServiceMode'  => 'dine_in_6f',
    'cafeTableNumber'  => 'Bàn P2 cạnh Piano',
], false);
$quoteDineIn = $orders->quote($qInputDineIn, null);
assertCafe($quoteDineIn['subtotal'] === 154000, 'Tạm tính 2 ly x 77.000 ₫ phải bằng 154.000 ₫.');
assertCafe($quoteDineIn['shippingFee'] === 0, 'Đơn thuần Café phục vụ tại tầng 6 phải miễn phí giao hàng (0 ₫).');
assertCafe($quoteDineIn['total'] === 154000, 'Tổng thanh toán tại tầng 6 phải là 154.000 ₫.');

$placeInput = Orders::input([
    'items'            => [['bookId' => $variant['cartKey'], 'quantity' => 2]],
    'paymentMethod'    => 'COD',
    'cafeServiceMode'  => 'dine_in_6f',
    'cafeTableNumber'  => 'Bàn P2 cạnh Piano',
    'quoteVersion'     => $quoteDineIn['quoteVersion'],
    'customerName'     => 'Nguyễn Phúc Thịnh',
    'phone'            => '0912345678',
    'email'            => 'khach6f@example.com',
], true);
[$placed, $created] = $orders->place($placeInput, null, bin2hex(random_bytes(16)), 'owner-cafe-test');
assertCafe($created === true, 'Đặt đơn Café 6F phải tạo đơn mới.');
assertCafe(($placed['order']['cafeServiceLabel'] ?? '') === 'Phục vụ tại tầng 6 (Số bàn: Bàn P2 cạnh Piano)', 'Sai cafeServiceLabel: ' . ($placed['order']['cafeServiceLabel'] ?? ''));
assertCafe(str_contains((string) ($placed['order']['notes'] ?? ''), '[Café 6F: Phục vụ tại tầng 6 (Số bàn: Bàn P2 cạnh Piano)]'), 'Ghi chú đơn phải đính kèm nhãn phục vụ tầng 6.');

// Hủy đơn Café phải không văng lỗi SQL và hoàn lại sold_count an toàn
$orders->updateStatus((string) $placed['order']['id'], 'cancelled');

// Kiểm tra chế độ Mang đi (Takeaway)
$qTakeaway = Orders::input([
    'items'           => [['bookId' => $variant['cartKey'], 'quantity' => 1]],
    'paymentMethod'   => 'STORE_PICKUP',
    'cafeServiceMode' => 'takeaway',
], false);
assertCafe($qTakeaway['cafeServiceLabel'] === 'Mang đi', 'Chế độ takeaway phải ghi rõ "Mang đi".');

// 5. Kiểm tra Admin Café CRUD + Tải ảnh vuông 1:1 >= 800x800 WebP + Bật/tắt Hết hàng
$tmpPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cafe_test_' . bin2hex(random_bytes(4)) . '.png';
$testWebpDisk = CafeMenuStore::publicDir() . '/images/menu/banh/banh-test-admin-6f.webp';
try {
    $im = imagecreatetruecolor(600, 420);
    $fill = imagecolorallocate($im, 232, 194, 106);
    imagefill($im, 0, 0, $fill);
    imagepng($im, $tmpPng);

    CafeMenuStore::saveFromAdmin($db, [
        'title'         => 'Bánh Test Admin Tầng 6',
        'group_key'     => 'banh',
        'slug'          => 'banh-test-admin-6f',
        'price'         => 52000,
        'prep_minutes'  => 5,
        'badge'         => 'Mới',
        'size_s_delta'  => 0,
        'size_m_delta'  => 15000,
        'size_l_delta'  => 28000,
        'toppings_text' => "Sốt dâu rừng | 10000\nKem tươi | 8000",
        'in_stock'      => '1',
        'short_desc'    => 'Bánh kiểm thử tự động cắt ảnh vuông 1:1 chuẩn WebP.',
        'ingredients'   => 'Bột hạnh nhân, bơ Pháp',
    ], [
        'error'          => UPLOAD_ERR_OK,
        'size'           => filesize($tmpPng),
        'tmp_name'       => $tmpPng,
        'allow_cli_test' => true,
    ]);

    assertCafe(is_file($testWebpDisk), 'Ảnh tải lên phải được lưu vào ' . $testWebpDisk);
    $webpSize = @getimagesize($testWebpDisk);
    assertCafe(is_array($webpSize) && $webpSize[0] >= 800 && $webpSize[0] === $webpSize[1], 'Ảnh món phải được cắt vuông 1:1 tối thiểu 800x800 px.');

    $newId = 'cafe-banh-banh-test-admin-6f';
    $varNew = CafeMenuStore::createOrResolveCartVariant($db, ['cafe_item_id' => $newId, 'size' => 'M', 'toppings' => ['sot-dau-rung'], 'quantity' => 1]);
    assertCafe($varNew['unitPrice'] === 77000, 'Giá món mới 52k + Size M 15k + Sốt dâu 10k phải bằng 77k.');

    // Bật Hết hàng -> Quote phải chặn 409 OUT_OF_STOCK
    $nowStock = CafeMenuStore::toggleStock($db, $newId);
    assertCafe($nowStock === false, 'toggleStock lần 1 phải chuyển sang Hết hàng (false).');
    expectCafeStatus(409, fn() => $orders->quote(Orders::input([
        'items' => [['bookId' => $varNew['cartKey'], 'quantity' => 1]],
        'paymentMethod' => 'COD',
    ], false), null), 'Quote món Hết hàng');

    // Xóa món
    CafeMenuStore::deleteItem($db, $newId);
    assertCafe(count(CafeMenuStore::listForAdmin($db)) === 27, 'Sau khi xóa món test phải còn đúng 27 món gốc.');
} finally {
    if (is_file($tmpPng)) @unlink($tmpPng);
    if (is_file($testWebpDisk)) @unlink($testWebpDisk);
}

// 6. Kiểm tra chức năng Xóa trực tiếp sản phẩm đang bán trong Admin (Catalog::deleteProduct & bulkDeleteProducts)
$db->run('INSERT INTO books(id,title,price,stock,active,cover_path) VALUES(?,?,?,?,1,?)', ['del-active-1', 'Sách Xóa Trực Tiếp 1', 85000, 10, '/cover-placeholder.svg']);
$db->run('INSERT INTO books(id,title,price,stock,active,cover_path) VALUES(?,?,?,?,1,?)', ['del-active-2', 'Sách Xóa Trực Tiếp 2', 95000, 10, '/cover-placeholder.svg']);
$db->run('INSERT INTO books(id,title,price,stock,active,cover_path) VALUES(?,?,?,?,1,?)', ['del-in-order', 'Sách Đang Có Đơn', 110000, 10, '/cover-placeholder.svg']);

// Tạo đơn pending chứa del-in-order -> không được phép xóa cứng khi đơn chưa hoàn tất
$ordBookQ = $orders->quote(Orders::input([
    'items' => [['bookId' => 'del-in-order', 'quantity' => 1]],
    'paymentMethod' => 'STORE_PICKUP',
], false), null);
$orders->place(Orders::input([
    'items' => [['bookId' => 'del-in-order', 'quantity' => 1]],
    'paymentMethod' => 'STORE_PICKUP',
    'quoteVersion' => $ordBookQ['quoteVersion'],
    'customerName' => 'Khách Test Sách',
    'phone' => '0987654321',
    'email' => 'sach@example.com',
], true), null, bin2hex(random_bytes(16)), 'owner-book-del');

expectCafeStatus(409, fn() => $catalog->deleteProduct('del-in-order'), 'Chặn xóa sản phẩm đang nằm trong đơn pending');

$catalog->deleteProduct('del-active-1');
assertCafe($catalog->book('del-active-1') === null, 'deleteProduct phải xóa thẳng sản phẩm đang active=1.');

$bulkDeleted = $catalog->bulkDeleteProducts(['del-active-2']);
assertCafe($bulkDeleted === 1 && $catalog->book('del-active-2') === null, 'bulkDeleteProducts phải xóa danh sách sản phẩm đã chọn.');

// 7. Kiểm tra Phần C: Ảnh sản phẩm thật cục bộ 800x800 WebP + CREDITS.json + kiểm duyệt /admin/menu-images
$srvCreditsFile = CafeMenuImageCurator::serverCreditsPath();
$mirCreditsFile = CafeMenuImageCurator::mirrorCreditsPath();
assertCafe(is_file($srvCreditsFile) && is_file($mirCreditsFile), 'Phải tồn tại CREDITS.json ở cả server/public và public.');

$origCreditsRaw = (string) file_get_contents($srvCreditsFile);
$creditsDecoded = json_decode($origCreditsRaw, true);
assertCafe(is_array($creditsDecoded) && count($creditsDecoded['items'] ?? []) === 27, 'CREDITS.json phải ghi đủ 27 món.');

$reviewList = CafeMenuImageCurator::listForReviewPage($db);
assertCafe(count($reviewList) === 27, 'listForReviewPage phải trả đủ 27 món cho /admin/menu-images.');

$realImgCount = 0;
$waitingCount = 0;
foreach ($reviewList as $rv) {
    if (!empty($rv['fileExists'])) {
        $realImgCount++;
        $diskImg = CafeMenuStore::publicDir() . $rv['imagePath'];
        $dim = @getimagesize($diskImg);
        assertCafe(is_array($dim) && $dim[0] === 800 && $dim[1] === 800 && $dim[2] === IMAGETYPE_WEBP, 'Ảnh món ' . $rv['slug'] . ' phải đúng 800x800 WebP.');
        assertCafe(!empty($rv['license']) && !empty($rv['source']), 'Món có ảnh phải có nguồn & giấy phép trong CREDITS.json: ' . $rv['slug']);
    } else {
        $waitingCount++;
    }
}
assertCafe($realImgCount === 23 && $waitingCount === 4, "Phải có 23 món ảnh thật 800x800 WebP và 4 món khung chờ, nhận {$realImgCount}/{$waitingCount}.");

$pubCredits = CafeMenuImageCurator::publicAttributions($menu);
assertCafe(count($pubCredits) >= 10, 'publicAttributions phải liệt kê đầy đủ các ảnh giấy phép CC BY / CC BY-SA đang hiển thị.');

try {
    CafeMenuImageCurator::setApprovalStatus($db, 'tiramisu', false);
    assertCafe(CafeMenuImageCurator::isApprovedOnMenu('tiramisu') === false, 'Tạm ẩn tiramisu phải trả isApprovedOnMenu=false.');
    $afterHideMenu = CafeMenuStore::listPublicMenu($db);
    $tiraHidden = null;
    foreach ($afterHideMenu as $mIt) {
        if ($mIt['slug'] === 'tiramisu') {
            $tiraHidden = $mIt;
            break;
        }
    }
    assertCafe($tiraHidden !== null && $tiraHidden['hasRealImage'] === false, 'Khi admin tạm ẩn ảnh trong /admin/menu-images, thực đơn ngoài phải rơi về khung chờ.');
} finally {
    file_put_contents($srvCreditsFile, $origCreditsRaw);
    @file_put_contents($mirCreditsFile, $origCreditsRaw);
}

echo "OK — thực đơn Café Tầng 6 (27 món, 23 ảnh thật 800x800 WebP + CREDITS.json, biến thể giá, phục vụ tầng 6/mang đi, Admin CRUD & /admin/menu-images).\n";
