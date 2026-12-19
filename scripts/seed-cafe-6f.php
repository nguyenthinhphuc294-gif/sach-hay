<?php
// scripts/seed-cafe-6f.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/php-mvc/Models/Env.php';
require_once $root . '/php-mvc/Http.php';
require_once $root . '/php-mvc/Models/Database.php';
require_once $root . '/php-mvc/Models/CafeMenuStore.php';

$force = in_array('--force', $argv ?? [], true);
$db = new Database();
$seeded = CafeMenuStore::ensureSchemaAndSeed($db, $force);
$checklist = CafeMenuStore::missingImagesChecklist($db);

$total = count($checklist);
$ready = count(array_filter($checklist, static fn(array $r): bool => $r['exists']));
$missing = $total - $ready;

echo "=== MIGRATION & SEED THỰC ĐƠN VƯỜN KÍNH & CAFÉ SÁCH 6F ===\n";
echo "Đã đồng bộ bảng cafe_menu_items & cafe_cart_variants ({$total} món đang có, {$seeded} món vừa ghi).\n";
echo "Ảnh sản phẩm thật (1:1 >= 800x800 WebP): {$ready}/{$total} đã có · {$missing} file chờ bổ sung.\n\n";
echo "CHECKLIST ĐƯỜNG DẪN ẢNH CẦN BỔ SUNG (đặt vào server/public/images/menu/<nhom>/<slug>.webp):\n";
foreach ($checklist as $idx => $item) {
    $status = $item['exists'] ? '[ĐÃ CÓ]' : '[CHỜ ẢNH]';
    printf("%02d. %-10s %-38s -> %s\n", $idx + 1, $status, $item['title'], $item['diskPath']);
}
