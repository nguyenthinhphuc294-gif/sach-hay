<?php
declare(strict_types=1);

final class Accounts
{
    public function __construct(private Database $db) {}

    public static function adminAuthorized(): bool
    {
        $reqHost = strtolower(explode(':', Http::requestHost())[0]);
        $isLocalLoopbackHost = in_array($reqHost, ['127.0.0.1', 'localhost', '::1'], true);
        if ((!Http::secure() && !$isLocalLoopbackHost) || !isset($_COOKIE['SachHayAdmin'])) return false;
        $file = Env::get('SACHHAY_ADMIN_HASH_FILE') ?: dirname(__DIR__, 2) . '/.sachhay-admin.hash';
        if (!is_readable($file)) return false;
        $hash = trim((string) file_get_contents($file));
        if ($hash === '') return false;

        $previousActive = session_status() === PHP_SESSION_ACTIVE;
        $previousName = session_name();
        $previousId = session_id();
        if ($previousActive) {
            session_write_close();
        }

        // PHP keeps the last session ID even after read_and_close and session_name().
        // Never reuse the admin ID for a customer session (or the reverse).
        try {
            self::selectSessionCookie('SachHayAdmin');
            session_name('SachHayAdmin');
            if (!session_start(['read_and_close'=>true, 'use_strict_mode'=>true, 'use_only_cookies'=>true,
                'cookie_httponly'=>true, 'cookie_secure'=>Http::secure(), 'cookie_samesite'=>'Lax', 'cookie_path'=>'/'])) {
                return false;
            }
            return ($_SESSION['admin_until'] ?? 0) > time()
                && hash_equals(hash('sha256', $hash), (string) ($_SESSION['admin_config'] ?? ''));
        } finally {
            $_SESSION = [];
            session_name($previousName);
            session_id($previousId);
            if ($previousActive) {
                if (!session_start(['use_strict_mode'=>true, 'use_only_cookies'=>true, 'cookie_httponly'=>true, 'cookie_secure'=>Http::secure(), 'cookie_samesite'=>'Lax'])) {
                    throw new RuntimeException('Cannot resume customer session');
                }
            }
        }
    }

    private static function selectSessionCookie(string $name): void
    {
        $id = $_COOKIE[$name] ?? '';
        session_id(is_string($id) && preg_match('/^[a-zA-Z0-9,-]{16,128}$/D', $id) ? $id : '');
    }

    public static function checkoutSession(): void
    {
        self::selectSessionCookie('SachHayCheckoutPhp');
        session_name('SachHayCheckoutPhp');
        if (!session_start(['use_strict_mode'=>true, 'use_only_cookies'=>true, 'cookie_httponly'=>true,
            'cookie_secure'=>Http::secure(), 'cookie_samesite'=>'Lax', 'cookie_path'=>'/', 'gc_maxlifetime'=>7200])) {
            throw new RuntimeException('Checkout session unavailable');
        }
    }

    public function limit(string $action, int $seconds, int $maximum): void
    {
        $key = hash('sha256', $action . ':' . Http::clientIp());
        $now = time();
        $allowed = $this->db->write(function () use ($key, $now, $seconds, $maximum): bool {
            $this->db->run('DELETE FROM request_limits WHERE expires_at<=?', [$now]);
            $row = $this->db->one('SELECT attempts FROM request_limits WHERE bucket=?', [$key]);
            if (($row['attempts'] ?? 0) >= $maximum) return false;
            $this->db->run('INSERT INTO request_limits VALUES(?,1,?) ON CONFLICT(bucket) DO UPDATE SET attempts=attempts+1',
                [$key, $now + $seconds]);
            return true;
        });
        if (!$allowed) throw new ApiError(429, 'RATE_LIMITED', 'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.');
    }

    public function authenticate(string $action, array $data): array
    {
        $this->limit('checkout-auth', 900, 20);
        $email = Http::email($data['email'] ?? null);
        $password = $data['password'] ?? null;
        if (!is_string($password) || mb_strlen($password) < 6 || mb_strlen($password) > 128
            || str_contains($password, "\0")) Http::invalid('Mật khẩu phải dài từ 6 đến 128 ký tự.');
        // Hash the full password before bcrypt so passwords longer than 72 bytes are not truncated.
        $material = hash('sha256', $password);
        $user = $this->db->one('SELECT * FROM customers WHERE email=?', [$email]);
        if ($action === 'register') {
            $id = bin2hex(random_bytes(16));
            $saved = $this->db->run('INSERT INTO customers(id,email,password_hash) VALUES(?,?,?) ON CONFLICT(email) DO NOTHING',
                [$id, $email, password_hash($material, PASSWORD_DEFAULT)]);
            if (!$saved->rowCount()) throw new ApiError(409, 'EMAIL_EXISTS', 'Email đã được đăng ký.');
            $user = ['id' => $id, 'email' => $email];
        } else {
            $fallback = '$2y$10$7EqJtq98hPqEX7fNZaFWoO5u5jrsVdUq14ZdtyZB.w8pAR/OoKNtC';
            if (!password_verify($material, $user['password_hash'] ?? $fallback) || !$user) {
                throw new ApiError(401, 'BAD_LOGIN', 'Email hoặc mật khẩu không đúng.');
            }
            $id = $user['id'];
        }
        if (!headers_sent()) { @session_regenerate_id(true); }
        $_SESSION['customer_id'] = $id;
        $_SESSION['customer_email'] = $email;
        $_SESSION['expires'] = time() + 7200;
        $profile = $this->getProfile($id);
        self::hydrateProfileToSession([
            'full_name' => $profile['name'],
            'phone' => $profile['phone'],
            'province' => $profile['province'],
            'district' => $profile['district'],
            'ward' => $profile['ward'],
            'address' => $profile['address'],
        ]);
        return ['email'=>$email];
    }

    public function getProfile(string $customerId): array
    {
        $row = $this->db->one(
            'SELECT c.email, p.full_name, p.phone, p.province, p.district, p.ward, p.address
             FROM customers c LEFT JOIN customer_profiles p ON p.customer_id = c.id
             WHERE c.id = ?',
            [$customerId]
        );
        if (!$row) {
            return ['email' => '', 'name' => '', 'phone' => '', 'province' => '', 'district' => '', 'ward' => '', 'address' => ''];
        }
        return [
            'email' => (string) ($row['email'] ?? ''),
            'name' => (string) ($row['full_name'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'province' => (string) ($row['province'] ?? ''),
            'district' => (string) ($row['district'] ?? ''),
            'ward' => (string) ($row['ward'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
        ];
    }

    public function updateProfile(string $customerId, array $data): array
    {
        $name = Http::text($data['name'] ?? ($data['customerName'] ?? ''), 100, 0);
        $rawPhone = trim((string) ($data['phone'] ?? ''));
        if ($rawPhone !== '' && !preg_match('/^0\d{9}$/D', $rawPhone)) {
            Http::invalid('Số điện thoại gồm 10 chữ số, bắt đầu bằng số 0.');
        }
        $province = Http::text($data['province'] ?? '', 150, 0);
        $district = Http::text($data['district'] ?? '', 150, 0);
        $ward = Http::text($data['ward'] ?? '', 150, 0);
        $address = Http::text($data['address'] ?? '', 255, 0);
        $now = gmdate(DATE_ATOM);

        $this->db->run(
            'INSERT INTO customer_profiles(customer_id, full_name, phone, province, district, ward, address, updated_at)
             VALUES(?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(customer_id) DO UPDATE SET
                 full_name = COALESCE(excluded.full_name, customer_profiles.full_name),
                 phone = COALESCE(excluded.phone, customer_profiles.phone),
                 province = COALESCE(excluded.province, customer_profiles.province),
                 district = COALESCE(excluded.district, customer_profiles.district),
                 ward = COALESCE(excluded.ward, customer_profiles.ward),
                 address = COALESCE(excluded.address, customer_profiles.address),
                 updated_at = excluded.updated_at',
            [
                $customerId,
                $name !== '' ? $name : null,
                $rawPhone !== '' ? $rawPhone : null,
                $province !== '' ? $province : null,
                $district !== '' ? $district : null,
                $ward !== '' ? $ward : null,
                $address !== '' ? $address : null,
                $now,
            ]
        );
        $profile = $this->getProfile($customerId);
        self::hydrateProfileToSession([
            'full_name' => $profile['name'],
            'phone' => $profile['phone'],
            'province' => $profile['province'],
            'district' => $profile['district'],
            'ward' => $profile['ward'],
            'address' => $profile['address'],
        ]);
        return $profile;
    }

    public static function hydrateProfileToSession(array $row): void
    {
        foreach ([
            'customer_name' => 'full_name',
            'customer_phone' => 'phone',
            'customer_province' => 'province',
            'customer_district' => 'district',
            'customer_ward' => 'ward',
            'customer_address' => 'address',
        ] as $sessKey => $dbCol) {
            $val = trim((string) ($row[$dbCol] ?? ''));
            if ($val !== '') {
                $_SESSION[$sessKey] = $val;
            }
        }
    }
}
