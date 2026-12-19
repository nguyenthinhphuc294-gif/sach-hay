<?php
// scripts/fetch_menu_images.php
declare(strict_types=1);

/**
 * CLI Script một lần (có thể chạy lại bất cứ lúc nào):
 * Tìm ảnh sản phẩm thật đúng món & đúng bản quyền (Unsplash / Pexels / Pixabay API -> Wikimedia Commons CC0/CC-BY/CC-BY-SA),
 * tải về cục bộ (0 hotlink), cắt vuông 1:1, cân chỉnh tông ấm đồng bộ, nén WebP 800x800,
 * lưu vào server/public/images/menu/<nhom>/<slug>.webp (đồng bộ sang public/images/menu/<nhom>/<slug>.webp),
 * ghi CREDITS.json và in báo cáo chi tiết 3 nhóm: Đã có ảnh chuẩn · Độ tin cậy thấp (cần xem lại) · Còn thiếu.
 *
 * Cách chạy:
 *   .\.php-runtime\php.exe -c .\.php-runtime\php.ini scripts\fetch_menu_images.php
 *   .\.php-runtime\php.exe -c .\.php-runtime\php.ini scripts\fetch_menu_images.php --force
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/php-mvc/Models/Env.php';
require_once $root . '/php-mvc/Http.php';
require_once $root . '/php-mvc/Models/Database.php';
require_once $root . '/php-mvc/Models/CafeMenuStore.php';
require_once $root . '/php-mvc/Models/CafeMenuImageCurator.php';

$force = in_array('--force', $argv ?? [], true);
$db = new Database();
CafeMenuStore::ensureSchemaAndSeed($db);

echo "=========================================================================\n";
echo "  TẢI & CHUẨN HÓA ẢNH THẬT THỰC ĐƠN CAFÉ TẦNG 6 (800x800 WEBP + CREDITS)\n";
echo "=========================================================================\n";

$apiStatus = [
    'UNSPLASH_ACCESS_KEY' => Env::get('UNSPLASH_ACCESS_KEY') !== '' ? 'Đã cấu hình' : 'Chưa có trong .env',
    'PEXELS_API_KEY'      => Env::get('PEXELS_API_KEY') !== '' ? 'Đã cấu hình' : 'Chưa có trong .env',
    'PIXABAY_API_KEY'     => Env::get('PIXABAY_API_KEY') !== '' ? 'Đã cấu hình' : 'Chưa có trong .env',
    'Wikimedia Commons'   => 'Hoạt động (chỉ nhận CC0 / Public Domain / CC BY / CC BY-SA, >= 1200px)',
];
foreach ($apiStatus as $k => $st) {
    echo sprintf("  • %-20s : %s\n", $k, $st);
}
echo "-------------------------------------------------------------------------\n";

$report = CafeMenuImageCurator::fetchAllMenuImages(
    $db,
    $force,
    static function (string $line): void {
        echo '  ' . $line . PHP_EOL;
    }
);

$high = $report['readyHigh'];
$low  = $report['readyLow'];
$miss = $report['missing'];
$totalReady = count($high) + count($low);
$totalAll   = $totalReady + count($miss);

echo "\n=========================================================================\n";
echo "  BÁO CÁO KẾT QUẢ KIỂM DUYỆT ẢNH THỰC ĐƠN ({$totalReady}/{$totalAll} MÓN CÓ ẢNH)\n";
echo "=========================================================================\n";

echo "\n1. ĐÃ CÓ ẢNH ĐẠT CHUẨN — ĐỘ TIN CẬY CAO (" . count($high) . " món):\n";
foreach ($high as $i => $e) {
    echo sprintf(
        "   %02d. %-38s -> %s (%s · %s · Tác giả: %s)\n",
        $i + 1,
        $e['title'],
        $e['imagePath'],
        $e['source'],
        $e['license'],
        $e['author']
    );
}

echo "\n2. ĐÃ CÓ ẢNH NHƯNG ĐỘ TIN CẬY THẤP — CẦN CHỦ QUÁN XEM LẠI TẠI /admin/menu-images (" . count($low) . " món):\n";
foreach ($low as $i => $e) {
    echo sprintf(
        "   %02d. %-38s -> %s (%s · %s)\n       Lý do cần xem lại: %s\n",
        $i + 1,
        $e['title'],
        $e['imagePath'],
        $e['source'],
        $e['license'],
        $e['confidenceNote']
    );
}

echo "\n3. CÒN THIẾU ẢNH ĐỦ CHUẨN — ĐANG HIỆN KHUNG CHỜ \"Đang cập nhật ảnh\" (" . count($miss) . " món):\n";
foreach ($miss as $i => $e) {
    echo sprintf(
        "   %02d. %-38s -> %s\n       Ghi chú: %s\n",
        $i + 1,
        $e['title'],
        $e['imagePath'],
        $e['confidenceNote']
    );
}

echo "\n• File ghi công bản quyền: server/public/images/menu/CREDITS.json (đồng bộ public/images/menu/CREDITS.json)\n";
echo "• Trang kiểm duyệt nội bộ: http://127.0.0.1:8787/admin/menu-images\n";
