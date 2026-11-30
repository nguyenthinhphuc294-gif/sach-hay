<?php
declare(strict_types=1);

// Cấu hình runtime an toàn: tắt hiển thị lỗi ra trình duyệt, ghi lỗi vào thư mục riêng ngoài public/
$privateStorage = __DIR__ . '/storage';
$logDir = $privateStorage . '/logs';
$sessionDir = $privateStorage . '/sessions';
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

$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$rawPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');
$decodedPath = rawurldecode($rawPath);

// Chặn tuyệt đối Path Traversal, ký tự null, dấu gạch chéo ngược, file ẩn (.env, .git, .htaccess, .sachhay-admin.hash) và file nhạy cảm
$isForbiddenPath = str_contains($rawUri, "\0")
    || str_contains($decodedPath, "\0")
    || str_contains($decodedPath, '\\')
    || preg_match('~(?:^|/)\.\.(?:/|$)~', $decodedPath) === 1
    || preg_match('~%(?:2e%2e|5c|00)~i', $rawUri) === 1
    || preg_match('~(?:^|/)\.(?!well-known(?:/|$))~', $decodedPath) === 1
    || preg_match('~\.(?:sqlite|sqlite3|db|db-wal|db-shm|sqlite-wal|sqlite-shm|sql|env|log|bak|old|orig|swp|ini|bat|cmd|ps1|sh|cjs|hash|attempts|yml|yaml|py)$~i', $decodedPath) === 1
    || preg_match('~^/(?:storage|php-mvc|scripts|vendor|node_modules)(?:/|$)~i', $decodedPath) === 1;

if ($isForbiddenPath) {
    header_remove('X-Powered-By');
    http_response_code(403);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    return true;
}

$publicDir = realpath(__DIR__ . '/../server/public');
if ($publicDir === false) {
    http_response_code(503);
    exit('Public directory unavailable.');
}

if ($decodedPath === '/api/admin-session.php') {
    require $publicDir . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'admin-session.php';
    return true;
}

if ($decodedPath !== '/' && $decodedPath !== '/index.php') {
    $candidate = realpath($publicDir . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $decodedPath), DIRECTORY_SEPARATOR));
    if (
        $candidate !== false
        && str_starts_with(strtolower($candidate), strtolower($publicDir . DIRECTORY_SEPARATOR))
        && is_file($candidate)
        && !str_ends_with(strtolower($candidate), '.php')
    ) {
        return false;
    }
}

require __DIR__ . '/index.php';
return true;
