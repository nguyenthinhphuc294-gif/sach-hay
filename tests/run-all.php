<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

$root = dirname(__DIR__);
$phpBin = PHP_BINARY;

echo "=== BỘ KIỂM THỬ TỰ ĐỘNG NHÀ SÁCH SÁCH HAY ===\n";

// 1. Kiểm tra cú pháp (php -l) toàn bộ tệp PHP trong php-mvc/, scripts/, tests/
$lintDirs = [$root . '/php-mvc', $root . '/scripts', $root . '/tests'];
$lintCount = 0;
foreach ($lintDirs as $dir) {
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') continue;
        $lintCount++;
        $cmd = escapeshellarg($phpBin) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1';
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        if ($code !== 0) {
            fwrite(STDERR, "LỖI CÚ PHÁP PHP tại {$file->getPathname()}:\n" . implode("\n", $output) . "\n");
            exit(1);
        }
    }
}
echo "OK — kiểm tra cú pháp PHP ($lintCount tệp không có lỗi).\n";

// 2. Chạy tuần tự từng bài test trong tiến trình độc lập (:memory: / isolated state)
$suites = [
    'admin-inventory.php',
    'storefront-queries.php',
    'checkout-flow.php',
    'admin-orders-filter.php',
    'admin-assist.php',
    'building.php',
    'csp-security-audit.php',
];

foreach ($suites as $suite) {
    $suitePath = __DIR__ . DIRECTORY_SEPARATOR . $suite;
    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($suitePath) . ' 2>&1';
    $output = [];
    $code = 0;
    exec($cmd, $output, $code);
    $joined = trim(implode("\n", $output));
    if ($code !== 0) {
        fwrite(STDERR, "THẤT BẠI [$suite] (exit $code):\n$joined\n");
        exit($code);
    }
    echo $joined . "\n";
}

echo "=== HOÀN TẤT 100% BỘ KIỂM THỬ (" . count($suites) . "/" . count($suites) . " SUITES PASS) ===\n";
