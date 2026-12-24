<?php
declare(strict_types=1);

final class AccountPage
{
    public function __construct(
        private Database $db,
        private Orders $orders,
        private PageController $controller
    ) {}

    public function show(): void
    {
        $customerId = $this->controller->customerId();
        $isLoggedIn = !empty($_SESSION['customer_email']);
        $redirectTarget = $this->safeRedirectParam($_GET['redirect'] ?? '');

        if (!$isLoggedIn) {
            // ARCH-02 Fix: Skip heavy orders & vouchers queries when rendering guest login/register screen
            $this->controller->renderView('account', 'Tài Khoản & Tra Cứu Đơn Hàng', [
                'orders' => [],
                'isAdmin' => $this->controller->isAdmin(),
                'vouchers' => [],
                'totalSpent' => 0,
                'completedCount' => 0,
                'points' => 150,
                'redirectTarget' => $redirectTarget,
                'customerName' => null,
                'customerPhone' => null,
                'customerProvince' => null,
                'customerDistrict' => null,
                'customerWard' => null,
                'customerAddress' => null,
            ]);
            return;
        }

        $orders = $this->orders->customerOrders($customerId, (string) $_SESSION['owner_key']);
        $now = time();
        $vouchers = $this->db->run(
            "SELECT v.code, v.kind, v.value, v.minimum, v.cap, v.valid_until
             FROM vouchers v LEFT JOIN voucher_uses u ON u.code=v.code AND u.customer_id=?
             WHERE v.active=1 AND v.valid_from<=? AND v.valid_until>?
               AND (v.max_uses IS NULL OR v.used<v.max_uses)
               AND COALESCE(u.used,0)<v.max_per_user
             ORDER BY ROW_NUMBER() OVER (PARTITION BY v.kind ORDER BY v.minimum, v.value DESC, v.code), v.minimum, v.code",
            [$customerId, $now, $now]
        )->fetchAll();

        $totalSpent = 0;
        $completedCount = 0;
        foreach ($orders as $rec) {
            $st = $rec['order']['status'] ?? '';
            if ($st === 'completed' || ($rec['payment']['status'] ?? '') === 'paid') {
                $totalSpent += (int) ($rec['order']['total'] ?? 0);
                $completedCount++;
            }
        }
        $points = 150 + (int) floor($totalSpent / 5000);

        $profile = $customerId !== null
            ? (new Accounts($this->db))->getProfile($customerId)
            : ['name' => '', 'phone' => '', 'province' => '', 'district' => '', 'ward' => '', 'address' => ''];

        $this->controller->renderView('account', 'Tài Khoản & Đơn Hàng', [
            'orders' => $orders,
            'isAdmin' => $this->controller->isAdmin(),
            'vouchers' => $vouchers,
            'totalSpent' => $totalSpent,
            'completedCount' => $completedCount,
            'points' => $points,
            'redirectTarget' => $redirectTarget,
            'customerName' => $profile['name'] ?: ($_SESSION['customer_name'] ?? null),
            'customerPhone' => $profile['phone'] ?: ($_SESSION['customer_phone'] ?? null),
            'customerProvince' => $profile['province'] ?: ($_SESSION['customer_province'] ?? null),
            'customerDistrict' => $profile['district'] ?: ($_SESSION['customer_district'] ?? null),
            'customerWard' => $profile['ward'] ?: ($_SESSION['customer_ward'] ?? null),
            'customerAddress' => $profile['address'] ?: ($_SESSION['customer_address'] ?? null),
        ]);
    }

    public function submit(array $data): never
    {
        $action = (string) ($data['action'] ?? '');
        $accounts = new Accounts($this->db);
        $customerId = $this->controller->customerId();
        $redirectAfterAuth = $this->safeRedirectParam($data['redirect'] ?? '');

        if ($action === 'login' || $action === 'register') {
            $accounts->authenticate($action, $data);
            unset($_SESSION['purchase']);
            $this->controller->redirectTo(
                $redirectAfterAuth !== '' ? $redirectAfterAuth : '/account',
                $action === 'register' ? 'Tạo tài khoản thành công!' : 'Đăng nhập thành công!'
            );
        }

        if ($action === 'logout') {
            unset(
                $_SESSION['customer_id'],
                $_SESSION['customer_email'],
                $_SESSION['customer_name'],
                $_SESSION['customer_phone'],
                $_SESSION['customer_province'],
                $_SESSION['customer_district'],
                $_SESSION['customer_ward'],
                $_SESSION['customer_address'],
                $_SESSION['expires'],
                $_SESSION['purchase']
            );
            if (!headers_sent() && !session_regenerate_id(true)) {
                throw new RuntimeException('Cannot regenerate session');
            }
            $this->controller->redirectTo('/account', 'Đã đăng xuất khỏi tài khoản.');
        }

        if ($action === 'cancel') {
            $this->orders->updateStatus(
                Http::text($data['id'] ?? null, 32),
                'cancelled',
                true,
                $customerId,
                (string) $_SESSION['owner_key']
            );
            unset($_SESSION['purchase']);
            $this->controller->redirectTo('/account#orders', 'Đã hủy đơn hàng.');
        }

        if ($action === 'update_profile') {
            if (!$customerId) Http::invalid('Vui lòng đăng nhập.');
            $accounts->updateProfile($customerId, $data);
            $tabHash = !empty($data['from_address_tab']) ? '#address' : '#profile';
            $this->controller->redirectTo('/account' . $tabHash, 'Đã lưu thông tin nhận hàng vào hồ sơ!');
        }

        if ($action === 'change_password') {
            if (!$customerId) Http::invalid('Vui lòng đăng nhập.');
            $oldPass = (string) ($data['old_password'] ?? '');
            $newPass = $data['new_password'] ?? '';
            $confirmPass = $data['confirm_password'] ?? '';
            if (!is_string($newPass) || mb_strlen($newPass) < 6 || mb_strlen($newPass) > 128) {
                Http::invalid('Mật khẩu mới phải từ 6 đến 128 ký tự.');
            }
            if ($newPass !== $confirmPass) {
                Http::invalid('Xác nhận mật khẩu mới không khớp.');
            }
            $user = $this->db->one('SELECT * FROM customers WHERE id=?', [$customerId]);
            if (!$user || !password_verify(hash('sha256', $oldPass), $user['password_hash'])) {
                Http::invalid('Mật khẩu hiện tại không chính xác.');
            }
            $newHash = password_hash(hash('sha256', $newPass), PASSWORD_DEFAULT);
            $this->db->run('UPDATE customers SET password_hash=? WHERE id=?', [$newHash, $customerId]);
            $this->controller->redirectTo('/account#security', 'Đổi mật khẩu bảo mật thành công!');
        }

        Http::invalid();
    }

    private function safeRedirectParam(mixed $raw): string
    {
        if (!is_string($raw)) return '';
        $clean = trim($raw);
        if ($clean === '' || !str_starts_with($clean, '/') || str_starts_with($clean, '//') || str_contains($clean, '\\')) {
            return '';
        }
        return $clean;
    }
}
