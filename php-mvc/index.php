<?php
declare(strict_types=1);

$privateStorage = __DIR__ . '/storage';
if (!is_dir($privateStorage . '/logs')) {
    @mkdir($privateStorage . '/logs', 0700, true);
}
if (!is_dir($privateStorage . '/sessions')) {
    @mkdir($privateStorage . '/sessions', 0700, true);
}
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('error_log', $privateStorage . '/logs/php-error.log');
if (session_status() === PHP_SESSION_NONE && is_dir($privateStorage . '/sessions') && is_writable($privateStorage . '/sessions')) {
    @session_save_path($privateStorage . '/sessions');
}

$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($rawUri, PHP_URL_PATH) ?: '/';
$decodedPath = rawurldecode($path);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (
    str_contains($rawUri, "\0")
    || str_contains($decodedPath, "\0")
    || str_contains($decodedPath, '\\')
    || preg_match('~(?:^|/)\.\.(?:/|$)~', $decodedPath) === 1
    || preg_match('~%(?:2e%2e|5c|00)~i', $rawUri) === 1
    || preg_match('~(?:^|/)\.(?!well-known(?:/|$))~', $decodedPath) === 1
    || preg_match('~\.(?:sqlite|sqlite3|db|db-wal|db-shm|sqlite-wal|sqlite-shm|sql|env|log|bak|old|orig|swp|ini|bat|cmd|ps1|sh|cjs|hash|attempts|yml|yaml|py)$~i', $decodedPath) === 1
    || preg_match('~^/(?:storage|php-mvc|scripts|vendor|node_modules)(?:/|$)~i', $decodedPath) === 1
) {
    header_remove('X-Powered-By');
    http_response_code(403);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    return;
}

require __DIR__ . '/Models/Env.php';
require __DIR__ . '/Http.php';
Http::sendSecurityHeaders();

if (str_starts_with($path, '/media/')) {
    require __DIR__ . '/media.php';
    return;
}

$isApi = str_starts_with($path, '/api/');
if ($isApi) {
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}
foreach (['Models/Database','Models/Accounts','Models/Catalog','Models/Orders','Models/BookSearchIndex','Models/BookChatbot','Controllers/StoreController','Controllers/PageController'] as $file) {
    require __DIR__ . '/' . $file . '.php';
}

try {
    if (!$isApi) {
        if (str_starts_with($decodedPath, '/css/') || str_starts_with($decodedPath, '/js/')) {
            $isCssDir = str_starts_with($decodedPath, '/css/');
            $subDir = $isCssDir ? 'css' : 'js';
            $assetRoot = realpath(__DIR__ . '/../server/public/' . $subDir);
            $assetCandidate = $assetRoot !== false
                ? realpath($assetRoot . DIRECTORY_SEPARATOR . ltrim(substr($decodedPath, strlen('/' . $subDir . '/')), '/\\'))
                : false;
            if (
                $assetRoot !== false
                && $assetCandidate !== false
                && str_starts_with(strtolower($assetCandidate), strtolower($assetRoot . DIRECTORY_SEPARATOR))
                && is_file($assetCandidate)
                && strtolower(pathinfo($assetCandidate, PATHINFO_EXTENSION)) === $subDir
            ) {
                header('Content-Type: ' . ($isCssDir ? 'text/css; charset=UTF-8' : 'application/javascript; charset=UTF-8'));
                header('Cache-Control: public, max-age=604800');
                readfile($assetCandidate);
                return;
            }
            http_response_code(404);
            return;
        }
        if ($path === '/sachhay.css') {
            $cssFile = __DIR__ . '/../server/public/sachhay.css';
            if (is_file($cssFile)) {
                header('Content-Type: text/css; charset=UTF-8');
                header('Cache-Control: public, max-age=86400');
                readfile($cssFile);
                return;
            }
        }
        if ($path === '/sachhay.js') {
            $jsFile = __DIR__ . '/../server/public/sachhay.js';
            if (is_file($jsFile)) {
                header('Content-Type: application/javascript; charset=UTF-8');
                header('Cache-Control: public, max-age=86400');
                readfile($jsFile);
                return;
            }
        }
        if (str_starts_with($decodedPath, '/fonts/')) {
            $fontsRoot = realpath(__DIR__ . '/../server/public/fonts');
            $fontCandidate = $fontsRoot !== false
                ? realpath($fontsRoot . DIRECTORY_SEPARATOR . ltrim(substr($decodedPath, strlen('/fonts/')), '/\\'))
                : false;
            if (
                $fontsRoot !== false
                && $fontCandidate !== false
                && str_starts_with(strtolower($fontCandidate), strtolower($fontsRoot . DIRECTORY_SEPARATOR))
                && is_file($fontCandidate)
            ) {
                $ext = strtolower(pathinfo($fontCandidate, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'woff2' => 'font/woff2',
                    'woff' => 'font/woff',
                    'ttf' => 'font/ttf',
                    'otf' => 'font/otf',
                    default => 'text/plain; charset=UTF-8',
                };
                header('Content-Type: ' . $mime);
                header('Cache-Control: public, max-age=604800');
                readfile($fontCandidate);
                return;
            }
            http_response_code(404);
            return;
        }
        if (str_starts_with($path, '/media/')) {
            require __DIR__ . '/media.php';
            return;
        }
        if (in_array($method, ['GET', 'HEAD'], true) && $path === '/robots.txt') {
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=3600');
            $robotsBody = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/\nDisallow: /api/\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /orders\n\nSitemap: " . Http::url('/sitemap.xml') . "\n";
            if ($method === 'HEAD') {
                header('Content-Length: ' . strlen($robotsBody));
                return;
            }
            echo $robotsBody;
            return;
        }
        if (in_array($method, ['GET', 'HEAD'], true) && $path === '/sitemap.xml') {
            $db = new Database();
            $rows = $db->run("SELECT id, created_at FROM books WHERE active=1 ORDER BY created_at DESC, id DESC LIMIT 5000")->fetchAll();
            $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
            foreach ([['/', '1.0', 'daily'], ['/hoi-sach-online', '0.98', 'daily'], ['/toa-nha', '0.96', 'weekly'], ['/cafe', '0.95', 'daily'], ['/mo-hinh', '0.94', 'weekly'], ['/giang-sinh', '0.95', 'daily'], ['/manga', '0.95', 'weekly'], ['/books', '0.9', 'daily'], ['/about', '0.7', 'monthly']] as [$locPath, $prio, $freq]) {
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . htmlspecialchars(Http::url($locPath), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
                $xml .= "    <changefreq>$freq</changefreq>\n";
                $xml .= "    <priority>$prio</priority>\n";
                $xml .= "  </url>\n";
            }
            foreach (Catalog::categorySlugMap() as $catSlug => $catLabel) {
                if ($catLabel === Catalog::TOY_CATEGORY) {
                    continue;
                }
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . htmlspecialchars(Http::url('/danh-muc/' . $catSlug), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
                $xml .= "    <changefreq>weekly</changefreq>\n";
                $xml .= "    <priority>0.85</priority>\n";
                $xml .= "  </url>\n";
            }
            foreach ($rows as $row) {
                $lastmod = substr((string) ($row['created_at'] ?? ''), 0, 10);
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . htmlspecialchars(Http::url('/books/' . $row['id']), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $lastmod)) {
                    $xml .= "    <lastmod>$lastmod</lastmod>\n";
                }
                $xml .= "    <changefreq>weekly</changefreq>\n";
                $xml .= "    <priority>0.8</priority>\n";
                $xml .= "  </url>\n";
            }
            $xml .= "</urlset>\n";
            header('Content-Type: application/xml; charset=UTF-8');
            header('Cache-Control: public, max-age=3600');
            if ($method === 'HEAD') {
                header('Content-Length: ' . strlen($xml));
                return;
            }
            echo $xml;
            return;
        }
        (new PageController(new Database()))->dispatch($path, $method);
        return;
    }
    $controller = new StoreController(new Database());
    if ($method === 'GET' && $path === '/api/books/suggest') $controller->booksSuggest();
    if ($path === '/api/catalog/books') $controller->catalog($method, null, false);
    if (preg_match('~^/api/catalog/books/(book-[a-f0-9-]{1,36})/cover$~D', $path, $match))
        $controller->catalog($method, $match[1], false);
    if (preg_match('~^/api/books/([a-zA-Z0-9_-]{1,80})/reviews$~D', $path, $match))
        $controller->bookReviews($method, $match[1]);
    if ($method === 'POST' && preg_match('~^/api/books/([a-zA-Z0-9_-]{1,80})/ai-insight$~D', $path, $match))
        $controller->bookAiInsight($match[1]);
    if ($path === '/api/wishlist' || $path === '/api/wishlist/toggle' || $path === '/api/wishlist/hydrate')
        $controller->wishlist($method, substr($path, strlen('/api/wishlist')));
    if ($method === 'POST' && $path === '/api/orders/lookup')
        $controller->orderLookup();
    if (preg_match('~^/api/admin-session\.php/books(?:/(book-[a-f0-9-]{32,36}))?$~D', $path, $match))
        $controller->catalog($method, $match[1] ?? null, true);
    if (str_starts_with($path, '/api/checkout/')) $controller->checkout($method, substr($path, strlen('/api/checkout')));
    if ($method === 'POST') {
        match ($path) {
            '/api/chat' => $controller->aiChat(),
            '/api/books/ai-finder' => $controller->booksAiFinder(),
            '/api/admin/ai-assist' => $controller->adminAiAssist(),
            '/api/contact' => $controller->contact(),
            '/api/bookbot' => $controller->bookbot(),
            '/api/payment/sepay-webhook' => $controller->webhook(),
            default => throw new ApiError(404, 'NOT_FOUND', 'API không tồn tại.'),
        };
    }
    throw new ApiError(404, 'NOT_FOUND', 'API không tồn tại.');
} catch (ApiError $error) {
    Http::json([
        'code' => $error->errorCode,
        'message' => $error->getMessage(),
        'error' => $error->getMessage(),
    ], $error->status);
} catch (Throwable $error) {
    error_log('Sách Hay API: ' . get_class($error) . ' (' . $error->getCode() . ') at ' . basename($error->getFile()) . ':' . $error->getLine());
    if (!$isApi) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Hệ thống chưa xử lý được yêu cầu. Vui lòng thử lại.';
        return;
    }
    Http::json(['code'=>'SERVER_ERROR','message'=>'Hệ thống chưa xử lý được yêu cầu. Vui lòng thử lại.'], 500);
}
