<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$path = $argv[1] ?? dirname(__DIR__) . '/.sachhay-admin.hash';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (str_starts_with($password, "\xEF\xBB\xBF")) {
    $password = substr($password, 3);
}
if (strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Mật khẩu quản trị cần dài từ 12 đến 72 ký tự.\n");
    exit(1);
}
if (
    !preg_match('/[A-Z]/', $password)
    || !preg_match('/[a-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)
) {
    fwrite(STDERR, "Mật khẩu cần có ít nhất: chữ HOA, chữ thường, chữ số và ký tự đặc biệt.\n");
    exit(1);
}

$blockedWeak = ['SachHay@2026', 'Admin@123456', 'Admin@12345678', 'SachHay@2026!'];
foreach ($blockedWeak as $weak) {
    if (strcasecmp($password, $weak) === 0) {
        fwrite(STDERR, "Không được dùng mật khẩu mặc định/đã lộ. Hãy chọn mật khẩu mới hoàn toàn.\n");
        exit(1);
    }
}

umask(0077);
$temporary = tempnam(dirname($path), '.sachhay-');
if ($temporary === false) {
    fwrite(STDERR, "Không tạo được tệp mật khẩu.\n");
    exit(1);
}

try {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    if (!chmod($temporary, 0600) || file_put_contents($temporary, $hash . "\n") === false
        || !rename($temporary, $path)) {
        throw new RuntimeException('Không lưu được mật khẩu quản trị.');
    }
    $attemptsFile = $path . '.attempts';
    if (is_file($attemptsFile)) {
        @file_put_contents($attemptsFile, '{}');
    }
} finally {
    if (is_file($temporary)) {
        unlink($temporary);
    }
}

echo "Đã lưu bản băm bcrypt (cost=12) mới cho tài khoản admin và đặt lại bộ đếm khóa.\n";
