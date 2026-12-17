<?php
declare(strict_types=1);

// Chạy bằng PHP CLI với SQLite trong bộ nhớ, không đọc hay ghi kho của cửa hàng.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';

function checkInventory(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function expectInventoryError(int $status, callable $operation): void
{
    try {
        $operation();
    } catch (ApiError $e) {
        checkInventory($e->status === $status, "Mong đợi HTTP $status, nhận HTTP $e->status.");
        return;
    }
    throw new RuntimeException("Thao tác phải bị từ chối với HTTP $status.");
}

checkInventory(putenv('SACHHAY_DB_FILE=:memory:') && Env::get('SACHHAY_DB_FILE') === ':memory:', 'Cần SQLite trong bộ nhớ.');
$db = new Database();
$catalog = new Catalog($db);
$ids = ['test-one', 'test-two'];
foreach ($ids as $id) {
    $db->run('INSERT INTO books(id,title,price,stock,cover_path) VALUES(?,?,?,?,?)', [$id, $id, 100, 5, '/cover-placeholder.svg']);
}

expectInventoryError(409, fn() => $catalog->purge($ids[0]));
expectInventoryError(404, fn() => $catalog->restore('unknown'));
expectInventoryError(400, fn() => $catalog->changeVisibility('purge', $ids));
expectInventoryError(400, fn() => $catalog->changeVisibility('remove', []));
expectInventoryError(400, fn() => $catalog->changeVisibility('remove', [$ids[0], $ids[0]]));
expectInventoryError(404, fn() => $catalog->changeVisibility('remove', [$ids[0], 'unknown']));
checkInventory($catalog->book($ids[0]) !== null, 'Lô thất bại phải được hoàn tác.');

$catalog->changeVisibility('remove', $ids);
$all = array_column($catalog->listForAdmin(), 'active', 'id');
foreach ($ids as $id) {
    checkInventory($all[$id] === false && $catalog->book($id) === null, 'Sách ẩn chỉ được thấy trong kho.');
}
$catalog->changeVisibility('restore', $ids);
foreach ($ids as $id) {
    checkInventory($catalog->book($id)['stock'] === 5, 'Khôi phục phải giữ nguyên tồn kho.');
}

$id = $ids[0];
$catalog->remove($id);
$db->run('INSERT INTO customers VALUES(?,?,?)', ['tester', 'qa@example.invalid', 'unused']);
$db->run('INSERT INTO wishlists VALUES(?,?,?)', ['tester', $id, '2026-01-01']);
$db->run('INSERT INTO book_reviews VALUES(?,?,?,?,?,?,?,?)', ['review', $id, 'tester', 'Tester', 5, 'OK', 0, '2026-01-01']);
$order = ['order'=>['status'=>'pending', 'items'=>[['bookId'=>$id, 'title'=>'Test', 'quantity'=>1]]]];
$db->run('INSERT INTO orders(id,request_key,request_hash,owner_key,order_code,payment_method,total,payload,created_at)
    VALUES(?,?,?,?,?,?,?,?,?)', ['order', 'key', 'hash', 'owner', 'code', 'COD', 100, json_encode($order, JSON_THROW_ON_ERROR), '2026-01-01']);
expectInventoryError(409, fn() => $catalog->purge($id));
$order['order']['status'] = 'completed';
$snapshot = json_encode($order, JSON_THROW_ON_ERROR);
$db->run('UPDATE orders SET payload=? WHERE id=?', [$snapshot, 'order']);
$catalog->purge($id);
checkInventory(!$db->one('SELECT 1 FROM books WHERE id=?', [$id]), 'Sản phẩm chưa được xóa.');
checkInventory(!$db->one('SELECT 1 FROM book_reviews WHERE book_id=?', [$id]), 'Còn đánh giá của sản phẩm.');
checkInventory(!$db->one('SELECT 1 FROM wishlists WHERE book_id=?', [$id]), 'Còn sản phẩm trong danh sách yêu thích.');
checkInventory($db->one('SELECT payload FROM orders WHERE id=?', ['order'])['payload'] === $snapshot, 'Lịch sử đơn hàng bị thay đổi.');
echo "OK — kiểm tra kho sản phẩm.\n";
