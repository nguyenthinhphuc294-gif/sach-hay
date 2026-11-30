<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__, 3);
$privateRoot = is_dir($projectRoot . '/php-mvc') ? $projectRoot : dirname(__DIR__, 2);
$mvcDir = is_dir($privateRoot . '/php-mvc') ? ($privateRoot . '/php-mvc') : (dirname(__DIR__, 2) . '/sachhay-php-mvc');

$logDir = $mvcDir . '/storage/logs';
$sessionDir = $mvcDir . '/storage/sessions';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0700, true);
}
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0700, true);
}
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('error_log', $logDir . '/php-error.log');
if (session_status() === PHP_SESSION_NONE && is_dir($sessionDir) && is_writable($sessionDir)) {
    @session_save_path($sessionDir);
}

require_once $mvcDir . '/Models/Env.php';
require_once $mvcDir . '/Http.php';

Http::sendSecurityHeaders();
Http::enforceAdminEdgeProtection(true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function openAdminSession(bool $secure): void
{
    session_name('SachHayAdmin');
    if (!session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_httponly' => true,
        'cookie_secure' => $secure,
        'cookie_samesite' => 'Lax',
        'cookie_path' => '/',
        'gc_maxlifetime' => 28800,
    ])) {
        respond(503, ['error' => 'Không mở được phiên quản trị.']);
    }
}

// Keep the hash and throttle state outside the website's document root.
$hashFile = Env::get('SACHHAY_ADMIN_HASH_FILE') ?: ($privateRoot . '/.sachhay-admin.hash');
$hash = is_readable($hashFile) ? trim((string) file_get_contents($hashFile)) : '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$secure = Http::secure();

$reqHost = strtolower(explode(':', Http::requestHost())[0]);
$isLocalLoopbackHost = in_array($reqHost, ['127.0.0.1', 'localhost', '::1'], true);
if (!$secure && !$isLocalLoopbackHost) {
    respond(403, ['error' => 'Đăng nhập quản trị yêu cầu kết nối HTTPS an toàn.']);
}

if ($method === 'GET') {
    if (!isset($_COOKIE['SachHayAdmin']) || $hash === '') {
        respond(200, ['authenticated' => false]);
    }
    openAdminSession($secure);
    $authenticated = ($_SESSION['admin_until'] ?? 0) > time()
        && hash_equals(hash('sha256', $hash), (string) ($_SESSION['admin_config'] ?? ''));
    respond(200, ['authenticated' => $authenticated, 'expiresAt' => $authenticated ? $_SESSION['admin_until'] : null]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
}
if (($_SERVER['HTTP_X_SACHHAY_REQUEST'] ?? '') !== '1'
    || !str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    respond(403, ['error' => 'Yêu cầu không hợp lệ.']);
}
try {
    Http::verifySameOriginIfPresent();
} catch (ApiError $e) {
    respond($e->status, ['error' => $e->getMessage()]);
}

$input = json_decode((string) file_get_contents('php://input', false, null, 0, 4096), true);
if (!is_array($input)) {
    respond(400, ['error' => 'Dữ liệu đăng nhập không hợp lệ.']);
}

if (($input['action'] ?? '') === 'logout') {
    if (isset($_COOKIE['SachHayAdmin'])) {
        openAdminSession($secure);
        $_SESSION = [];
        session_destroy();
        setcookie('SachHayAdmin', '', [
            'expires' => 1, 'path' => '/', 'secure' => $secure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        setcookie('SachHayAdmin', '', [
            'expires' => 1, 'path' => '/api/admin-session.php', 'secure' => $secure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    respond(200, ['authenticated' => false]);
}
if (($input['action'] ?? '') !== 'login') {
    respond(400, ['error' => 'Thao tác không hợp lệ.']);
}
if ($hash === '') {
    respond(503, ['error' => 'Máy chủ chưa cấu hình mật khẩu quản trị.']);
}

$username = $input['username'] ?? null;
$password = $input['password'] ?? null;
if (!is_string($username) || strlen($username) > 64 || !is_string($password) || strlen($password) > 72) {
    respond(400, ['error' => 'Thông tin đăng nhập không hợp lệ.']);
}

// Giới hạn số lần đăng nhập sai theo IP thực của khách (qua CF-Connecting-IP khi đứng sau Cloudflare Tunnel): tối đa 5 lần / 15 phút
umask(0077);
$attemptFile = @fopen($hashFile . '.attempts', 'c+');
if ($attemptFile === false || !flock($attemptFile, LOCK_EX)) {
    respond(503, ['error' => 'Máy chủ xác thực tạm thời không khả dụng.']);
}
$now = time();
$ip = hash('sha256', 'admin-login:' . Http::clientIp());
$attempts = json_decode((string) stream_get_contents($attemptFile), true);
$attempts = is_array($attempts) ? $attempts : [];
$attempts = array_filter($attempts, static fn(mixed $record): bool => is_array($record) && ($record['expires'] ?? 0) > $now);
if (count($attempts) > 2000) {
    $attempts = array_slice($attempts, -1000, null, true);
}
$attempt = $attempts[$ip] ?? ['count' => 0, 'expires' => $now + 900];
if ($attempt['count'] >= 5) {
    $retryAfter = max(1, (int) $attempt['expires'] - $now);
    fclose($attemptFile);
    header('Retry-After: ' . $retryAfter);
    respond(429, ['error' => 'Bạn đã nhập sai quá 5 lần. Tài khoản quản trị tạm khóa cho IP này trong ' . ceil($retryAfter / 60) . ' phút.']);
}

$validPassword = password_verify($password, $hash);
$valid = $validPassword && hash_equals('admin', trim($username));
if ($valid) {
    unset($attempts[$ip]);
} else {
    $attempt['count']++;
    $attempt['expires'] = $now + 900;
    $attempts[$ip] = $attempt;
}
$attemptJson = json_encode($attempts, JSON_THROW_ON_ERROR);
if (!rewind($attemptFile) || !ftruncate($attemptFile, 0)
    || fwrite($attemptFile, $attemptJson) !== strlen($attemptJson) || !fflush($attemptFile)) {
    fclose($attemptFile);
    respond(503, ['error' => 'Máy chủ xác thực tạm thời không khả dụng.']);
}
fclose($attemptFile);
if (!$valid) {
    $remaining = max(0, 5 - (int) $attempt['count']);
    error_log('Sách Hay Security: Failed /admin login from IP hash ' . substr($ip, 0, 12) . ' (remaining: ' . $remaining . ')');
    $msg = $remaining > 0
        ? 'Sai tài khoản hoặc mật khẩu. Còn ' . $remaining . ' lần thử trước khi tạm khóa 15 phút.'
        : 'Bạn đã nhập sai quá 5 lần. Tạm khóa đăng nhập quản trị trong 15 phút.';
    if ($remaining === 0) {
        header('Retry-After: 900');
        respond(429, ['error' => $msg]);
    }
    respond(401, ['error' => $msg]);
}

openAdminSession($secure);
if (!session_regenerate_id(true)) {
    respond(503, ['error' => 'Không khởi tạo được phiên quản trị.']);
}
$_SESSION = ['admin_until' => $now + 28800, 'admin_config' => hash('sha256', $hash)];
setcookie('SachHayAdmin', '', [
    'expires' => 1, 'path' => '/api/admin-session.php', 'secure' => $secure,
    'httponly' => true, 'samesite' => 'Lax',
]);
respond(200, ['authenticated' => true, 'expiresAt' => $_SESSION['admin_until']]);
