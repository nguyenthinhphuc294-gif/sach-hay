<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Accounts.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';
require_once __DIR__ . '/../php-mvc/Models/Orders.php';

function assertCheckout(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectCheckoutError(int $expectedStatus, callable $fn, string $context): void
{
    try {
        $fn();
    } catch (ApiError $e) {
        assertCheckout($e->status === $expectedStatus, "$context: mong đợi HTTP $expectedStatus, nhận HTTP {$e->status} ({$e->getMessage()}).");
        return;
    }
    throw new RuntimeException("$context: phải ném lỗi HTTP $expectedStatus.");
}

assertCheckout(putenv('SACHHAY_DB_FILE=:memory:') && Env::get('SACHHAY_DB_FILE') === ':memory:', 'Cần SQLite :memory:.');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
if (session_status() !== PHP_SESSION_ACTIVE) {
    $_SESSION = [];
}

$db = new Database();
$accounts = new Accounts($db);
$orders = new Orders($db);

// 1. Đăng ký tài khoản + lưu hồ sơ giao hàng bền vững vào bảng customer_profiles
$authRes = $accounts->authenticate('register', [
    'email' => 'reader@example.com',
    'password' => 'MatKhauAnToan123!',
]);
assertCheckout($authRes['email'] === 'reader@example.com' && !empty($_SESSION['customer_id']), 'Đăng ký tài khoản thất bại.');
$customerId = (string) $_SESSION['customer_id'];

$accounts->updateProfile($customerId, [
    'name' => 'Nguyễn Minh Phúc',
    'phone' => '0912345678',
    'province' => 'Đồng Nai',
    'district' => 'Biên Hòa',
    'ward' => 'Phước Tân',
    'address' => 'Số 12 Đường Sách',
]);

// Xóa trắng session rồi đăng nhập lại để chứng minh hồ sơ được khôi phục từ SQLite
$_SESSION = [];
$accounts->authenticate('login', [
    'email' => 'reader@example.com',
    'password' => 'MatKhauAnToan123!',
]);
assertCheckout(($_SESSION['customer_name'] ?? '') === 'Nguyễn Minh Phúc', 'Hồ sơ tên người nhận phải được đồng bộ lại vào session sau đăng nhập.');
assertCheckout(($_SESSION['customer_phone'] ?? '') === '0912345678', 'Hồ sơ SĐT phải được lưu bền vững trong customer_profiles.');
assertCheckout(($_SESSION['customer_ward'] ?? '') === 'Phước Tân', 'Hồ sơ Phường/Xã phải được lưu bền vững.');

// 2. Tạo sách & voucher kiểm thử
$db->run('INSERT INTO books(id,title,price,stock,sold_count,cover_path) VALUES(?,?,?,?,?,?)', [
    'test-checkout-book', 'Sách Kiểm Thử Luồng Đặt Hàng', 140000, 10, 0, '/cover-placeholder.svg',
]);
$now = time();
$db->run('INSERT INTO vouchers(code,kind,value,minimum,cap,valid_from,valid_until,max_uses,max_per_user,used,active) VALUES(?,?,?,?,?,?,?,?,?,?,?)', [
    'TEST30K', 'fixed', 30000, 200000, null, $now - 3600, $now + 86400, 2, 1, 0, 1,
]);
$db->run('INSERT INTO vouchers(code,kind,value,minimum,cap,valid_from,valid_until,max_uses,max_per_user,used,active) VALUES(?,?,?,?,?,?,?,?,?,?,?)', [
    'EXPIRED10', 'fixed', 10000, 0, null, $now - 86400, $now - 60, 10, 1, 0, 1,
]);

// 3. Kiểm tra báo giá quote(): phí ship dưới 250k vs tự động freeship từ 250k + điều kiện voucher
$qSingle = $orders->quote(Orders::input([
    'paymentMethod' => 'COD',
    'items' => [['bookId' => 'test-checkout-book', 'quantity' => 1]],
], false), null);
assertCheckout($qSingle['subtotal'] === 140000 && $qSingle['shippingFee'] === 25000 && $qSingle['total'] === 165000, 'Đơn 140k COD phải tính 25k phí vận chuyển.');

// Khách vãng lai không được áp voucher thành viên
expectCheckoutError(401, fn() => $orders->quote(Orders::input([
    'paymentMethod' => 'COD',
    'voucherCode' => 'TEST30K',
    'items' => [['bookId' => 'test-checkout-book', 'quantity' => 2]],
], false), null), 'Khách vãng lai dùng voucher');

// Voucher hết hạn phải trả 404
expectCheckoutError(404, fn() => $orders->quote(Orders::input([
    'paymentMethod' => 'COD',
    'voucherCode' => 'EXPIRED10',
    'items' => [['bookId' => 'test-checkout-book', 'quantity' => 2]],
], false), $customerId), 'Voucher hết hạn');

// Thành viên mua 2 cuốn (280k >= 250k -> freeship 0đ) + giảm 30k = 250k
$quoteValid = $orders->quote(Orders::input([
    'paymentMethod' => 'COD',
    'voucherCode' => 'TEST30K',
    'items' => [['bookId' => 'test-checkout-book', 'quantity' => 2]],
], false), $customerId);
assertCheckout(
    $quoteValid['subtotal'] === 280000 && $quoteValid['shippingFee'] === 0 && $quoteValid['discount'] === 30000 && $quoteValid['total'] === 250000,
    'Báo giá đơn thành viên 280k + TEST30K không khớp.'
);

// 4. Đặt đơn 1 bước Orders::place() + chống trùng Idempotency request_key + trừ kho
$ownerKey = bin2hex(random_bytes(32));
$reqKey = '123e4567-e89b-42d3-a456-426614174000';
$orderInput = Orders::input([
    'paymentMethod' => 'COD',
    'voucherCode' => 'TEST30K',
    'quoteVersion' => $quoteValid['quoteVersion'],
    'customerName' => 'Nguyễn Minh Phúc',
    'phone' => '0912345678',
    'email' => 'reader@example.com',
    'province' => 'Đồng Nai',
    'district' => 'Biên Hòa',
    'ward' => 'Phước Tân',
    'address' => 'Số 12 Đường Sách',
    'notes' => 'Giao giờ hành chính',
    'items' => [['bookId' => 'test-checkout-book', 'quantity' => 2]],
], true);

[$placed, $createdFirst] = $orders->place($orderInput, $customerId, $reqKey, $ownerKey);
assertCheckout($createdFirst === true && !empty($placed['order']['orderCode']), 'Đặt đơn lần đầu phải tạo mới.');
$orderCode = (string) $placed['order']['orderCode'];
$orderId = (string) $placed['order']['id'];

// Gửi lại đúng request_key không được trừ kho lần 2
[$placedRetry, $createdRetry] = $orders->place($orderInput, $customerId, $reqKey, $ownerKey);
assertCheckout($createdRetry === false && $placedRetry['order']['orderCode'] === $orderCode, 'Idempotency retry phải trả về đúng đơn cũ.');

$bookAfter = $db->one('SELECT stock, sold_count FROM books WHERE id=?', ['test-checkout-book']);
assertCheckout((int) $bookAfter['stock'] === 8 && (int) $bookAfter['sold_count'] === 2, 'Tồn kho và lượt bán sau khi đặt đơn không chính xác.');

// 5. Kiểm tra xem trang hoàn tất findByCodeForViewer() & tra cứu công khai lookupPublic()
$viewerRecord = $orders->findByCodeForViewer($orderCode, $customerId, 'wrong-owner');
assertCheckout($viewerRecord !== null && $viewerRecord['order']['orderCode'] === $orderCode, 'Chủ tài khoản phải xem được đơn trên /checkout/success.');
assertCheckout($orders->findByCodeForViewer($orderCode, 'other-user', $ownerKey) === null, 'Không dùng owner_key để xem đơn tài khoản khác.');
$strangerRecord = $orders->findByCodeForViewer($orderCode, 'other-user', 'wrong-owner');
assertCheckout($strangerRecord === null, 'Người lạ không được xem chi tiết đơn trên /checkout/success.');

$publicLookup = $orders->lookupPublic($orderCode, '0912345678');
assertCheckout($publicLookup['orderCode'] === $orderCode && $publicLookup['total'] === 250000, 'Tra cứu đơn hàng bằng mã đơn + SĐT thất bại.');
expectCheckoutError(404, fn() => $orders->lookupPublic($orderCode, '0999999999'), 'Tra cứu đơn với SĐT sai phải bị từ chối');

// 6. Khách hủy đơn chờ xác nhận -> hoàn trả đúng kho (10) & hoàn lượt voucher (used = 0)
$orders->updateStatus($orderId, 'cancelled', true, $customerId, $ownerKey);
$bookRestored = $db->one('SELECT stock, sold_count FROM books WHERE id=?', ['test-checkout-book']);
$voucherRestored = $db->one('SELECT used FROM vouchers WHERE code=?', ['TEST30K']);
assertCheckout((int) $bookRestored['stock'] === 10 && (int) $bookRestored['sold_count'] === 0, 'Hủy đơn phải hoàn lại tồn kho.');
assertCheckout((int) $voucherRestored['used'] === 0, 'Hủy đơn phải hoàn lại lượt dùng voucher.');

// 7. Kiểm tra VietQR đa ngân hàng Napas (Vietcombank 970436, MB Bank 970422, Woori Bank 970457)
putenv('SEPAY_WEBHOOK_SECRET=DayLaChuoiBiMatWebhookSepayDaiHon24KyTu!');
putenv('VIETQR_ACCOUNT_NUMBER=0123456789');
putenv('VIETQR_ACCOUNT_NAME=NHA SACH SACH HAY');
putenv('VIETQR_BANK_NAME=');

foreach (['970436' => 'Vietcombank', '970422' => 'MB Bank', '970407' => 'Techcombank', '970457' => 'Woori Bank'] as $bin => $expectedBank) {
    putenv('VIETQR_BANK_BIN=' . $bin);
    $bankCfg = Orders::bank();
    assertCheckout($bankCfg !== null && $bankCfg['bankName'] === $expectedBank, "Orders::bank() phải hỗ trợ BIN $bin ($expectedBank).");
}

echo "OK — kiểm tra hồ sơ khách hàng bền vững, báo giá, đặt đơn 1 bước, hoàn kho, tra cứu đơn & VietQR đa ngân hàng.\n";
