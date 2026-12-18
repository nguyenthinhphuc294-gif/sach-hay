<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';

function assertAudit(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$rootDir = dirname(__DIR__);
$viewsDir = $rootDir . '/php-mvc/Views';
$publicDir = $rootDir . '/server/public';

// 1. Quét toàn bộ Views/**/*.php: 0 inline event handlers, 0 inline executable scripts, 0 stylesheet ngoài <head>, 0 query DB
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
$scannedViews = 0;

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile() || strtolower($fileInfo->getExtension()) !== 'php') {
        continue;
    }
    $scannedViews++;
    $fullPath = $fileInfo->getPathname();
    $relPath = str_replace('\\', '/', substr($fullPath, strlen($viewsDir) + 1));
    $content = (string) file_get_contents($fullPath);

    // Không cho phép on(click|change|submit|input|keydown|keyup|error|load...)= trong HTML
    $noPhp = preg_replace('/<\?(?:php|=).*?\?>/s', '""', $content) ?? $content;
    if (preg_match('/\bon(?:click|dblclick|change|submit|input|keydown|keyup|keypress|error|load|focus|blur|mouseover|mouseout|mouseenter|mouseleave)\s*=/i', $noPhp, $m)) {
        throw new RuntimeException("Phát hiện inline JS handler [{$m[0]}] tại Views/$relPath.");
    }

    // Kiểm tra mọi thẻ <script ...>: chỉ chấp nhận external src=..., type="application/json", hoặc thẻ có nonce= (ld+json / speculationrules)
    if (preg_match_all('/<script\b([^>]*)>/i', $content, $scriptMatches)) {
        foreach ($scriptMatches[1] as $attrs) {
            $hasSrc = preg_match('/\bsrc\s*=/i', $attrs) === 1;
            $isJsonData = preg_match('/\btype\s*=\s*["\']application\/json["\']/i', $attrs) === 1;
            $isNonExecWithNonce = preg_match('/\btype\s*=\s*["\'](?:application\/ld\+json|speculationrules)["\']/i', $attrs) === 1
                && preg_match('/\bnonce\s*=/i', $attrs) === 1;

            assertAudit(
                $hasSrc || $isJsonData || $isNonExecWithNonce,
                "Phát hiện thẻ <script$attrs> thực thi nội tuyến không hợp lệ tại Views/$relPath."
            );
        }
    }

    // Kiểm tra <link rel="stylesheet">: chỉ được xuất hiện bên trong <head>...</head> của layout.php hoặc admin/order-print.php
    if (in_array($relPath, ['layout.php', 'admin/order-print.php'], true)) {
        $parts = preg_split('/<\/head>/i', $content, 2);
        $afterHead = $parts[1] ?? '';
        assertAudit(
            preg_match('/<link\b[^>]*rel\s*=\s*["\']stylesheet["\']/i', $afterHead) !== 1,
            "Phát hiện <link rel=\"stylesheet\"> nằm ngoài <head> tại Views/$relPath."
        );
    } else {
        assertAudit(
            preg_match('/<link\b[^>]*rel\s*=\s*["\']stylesheet["\']/i', $content) !== 1,
            "Phát hiện <link rel=\"stylesheet\"> đặt giữa partial/view tại Views/$relPath."
        );
    }

    // Không cho phép truy vấn DB trực tiếp trong tầng View
    assertAudit(
        preg_match('/\$this->db\b|\$db->(?:run|one|exec|query)\b|\bnew\s+Database\b|->browse\s*\(/', $content) !== 1,
        "Phát hiện truy vấn DB trực tiếp trong tầng View tại Views/$relPath."
    );
}
assertAudit($scannedViews >= 20, 'Số lượng tệp View được quét không đầy đủ.');

// 2. Kiểm tra Http.php: CSP script-src không chứa 'unsafe-inline' và có sử dụng nonce
$httpSource = (string) file_get_contents($rootDir . '/php-mvc/Http.php');
$nonce = Http::cspNonce();
assertAudit(strlen($nonce) >= 20, 'Http::cspNonce() phải sinh chuỗi mã hóa đủ độ dài.');
assertAudit(
    preg_match("/script-src[^;]*'unsafe-inline'/i", $httpSource) !== 1,
    "Http.php không được chứa 'unsafe-inline' trong chỉ thị script-src của CSP."
);
assertAudit(
    str_contains($httpSource, "script-src 'self' 'nonce-"),
    "Http.php phải cấu hình script-src 'self' kèm cryptographic nonce."
);

// 3. Kiểm tra ngân sách dung lượng CSS Trang chủ <= 75.000 B & Font WOFF2 tiếng Việt nội bộ
$homeCssFiles = [
    $publicDir . '/css/tokens.css',
    $publicDir . '/css/base.css',
    $publicDir . '/css/components.css',
    $publicDir . '/css/home.css',
    $publicDir . '/support/chatbox.css',
];
$homeCssBytes = 0;
foreach ($homeCssFiles as $cssPath) {
    assertAudit(is_file($cssPath), 'Thiếu tệp CSS mô-đun: ' . basename($cssPath));
    $homeCssBytes += (int) filesize($cssPath);
}
assertAudit($homeCssBytes <= 75000, "Tổng dung lượng CSS trang chủ ($homeCssBytes B) vượt ngưỡng 75.000 B.");

$woff400 = $publicDir . '/fonts/be-vietnam-pro-400-vietnamese.woff2';
$woff700 = $publicDir . '/fonts/be-vietnam-pro-700-vietnamese.woff2';
assertAudit(is_file($woff400) && is_file($woff700), 'Thiếu tệp font Be Vietnam Pro WOFF2 tiếng Việt.');
$preloadFontBytes = (int) filesize($woff400) + (int) filesize($woff700);
assertAudit($preloadFontBytes <= 50000, "Dung lượng font preload ($preloadFontBytes B) vượt ngân sách 50.000 B.");

echo "OK — kiểm toán CSP ($scannedViews Views: 0 inline JS, 0 body CSS, 0 View SQL), CSS trang chủ {$homeCssBytes} B <= 75.000 B, Font WOFF2 {$preloadFontBytes} B.\n";
