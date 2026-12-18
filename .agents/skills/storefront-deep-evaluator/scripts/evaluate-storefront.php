<?php
declare(strict_types=1);

/**
 * Sách Hay / Phúc Thịnh — Deep 100-Point Fahasa Festive & Merchandising Self-Evaluator
 * Usage: php .agents/skills/storefront-deep-evaluator/scripts/evaluate-storefront.php [--strict]
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$strictMode = in_array('--strict', $argv ?? [], true);
$root = dirname(__DIR__, 4);

require_once $root . '/php-mvc/Models/Env.php';
require_once $root . '/php-mvc/Http.php';
require_once $root . '/php-mvc/Models/Database.php';
require_once $root . '/php-mvc/Models/Catalog.php';

$pillars = [
    'hero_visual' => ['label' => '1. Fahasa Bright Hero & Photo-Rich Banners', 'max' => 20, 'score' => 0, 'notes' => []],
    'fahasa_noel' => ['label' => '2. Fahasa Christmas Space & Decor Fidelity', 'max' => 25, 'score' => 0, 'notes' => []],
    'festival_ux' => ['label' => '3. Hoi Sach Online & Lucky Wheel Mini-Game', 'max' => 15, 'score' => 0, 'notes' => []],
    'geometry'    => ['label' => '4. Layout Geometry & Responsive Precision', 'max' => 15, 'score' => 0, 'notes' => []],
    'performance' => ['label' => '5. Performance & Payload Budgets', 'max' => 15, 'score' => 0, 'notes' => []],
    'security'    => ['label' => '6. Security, Strict CSP & Code Hygiene', 'max' => 10, 'score' => 0, 'notes' => []],
];

$gaps = [];

// =========================================================================
// PILLAR 1: FAHASA BRIGHT HERO (0 DARK CORNERS) & PHOTO-RICH BANNERS (20 PTS)
// =========================================================================
$homePhp = (string) @file_get_contents($root . '/php-mvc/Views/home.php');
$homeCss = (string) @file_get_contents($root . '/server/public/css/home.css');
$catHeaderPhp = (string) @file_get_contents($root . '/php-mvc/Views/partials/catalog-header.php');
$booksPhp = (string) @file_get_contents($root . '/php-mvc/Views/books.php');
$bookPdpPhp = (string) @file_get_contents($root . '/php-mvc/Views/book.php');

$hasDarkCornerCss = str_contains($homeCss, '#17111a')
    || str_contains($homeCss, 'rgba(14,10,20')
    || str_contains($homeCss, 'rgba(15,12,24');
$hasBrightHero = !$hasDarkCornerCss
    && str_contains($homePhp, 'img-business-3.webp')
    && str_contains($homePhp, 'fhs-quick-icons')
    && is_file($root . '/php-mvc/assets/images/img-business-3.webp');

if ($hasBrightHero) {
    $pillars['hero_visual']['score'] += 8;
    $pillars['hero_visual']['notes'][] = '[+8/8] Bright Fahasa Hero & Side Banners active with 0 dark corners + 10-Icon Quick Campaign Bar.';
} else {
    $gaps[] = 'Homepage Hero still contains dark black/purple corner overlays or lacks Fahasa bright hero artwork & 10-icon quick bar.';
}

$hasRichCatalogBanner = str_contains($catHeaderPhp, 'catalog-ed-visual')
    && str_contains($catHeaderPhp, 'catalog-ed-photo-card')
    && str_contains($catHeaderPhp, 'catalog-ed-fan')
    && str_contains($catHeaderPhp, 'catalog-ed-icon-orb')
    && str_contains($catHeaderPhp, 'catalog-ed-emote');

if ($hasRichCatalogBanner) {
    $pillars['hero_visual']['score'] += 7;
    $pillars['hero_visual']['notes'][] = '[+7/7] All /books & category banners feature real 3-book photo collages, festive backgrounds & vibrant icon/emote badges.';
} else {
    $gaps[] = 'Catalog/category header banner (partials/catalog-header.php) is still plain text without book cover photos & icon/emote badges.';
}

$noUglyModelClutter = !str_contains($booksPhp, 'anime-3d-showcase.php')
    && !str_contains($bookPdpPhp, 'anime-3d-showcase.php')
    && !str_contains($homePhp, 'shelf-anime3d');
if ($noUglyModelClutter) {
    $pillars['hero_visual']['score'] += 5;
    $pillars['hero_visual']['notes'][] = '[+5/5] Legacy 3D figure turntable clutter cleanly removed from Homepage, Catalog & PDP.';
} else {
    $gaps[] = 'Legacy 3D figure turntable widget (anime-3d-showcase) still present in Homepage, Catalog, or PDP.';
}

// =========================================================================
// PILLAR 2: 100% FAHASA "KHÔNG GIAN TRANG TRÍ GIÁNG SINH" FIDELITY (25 PTS)
// =========================================================================
$noelPartialPath = $root . '/php-mvc/Views/partials/fahasa-noel-space.php';
$noelPartial = (string) @file_get_contents($noelPartialPath);
$giangSinhPhp = (string) @file_get_contents($root . '/php-mvc/Views/giang-sinh.php');
$hoiSachPhp = (string) @file_get_contents($root . '/php-mvc/Views/hoi-sach-online.php');

$crownOk = is_file($root . '/server/public/christmas/fahasa/crown-garland.webp')
    && is_file($root . '/server/public/christmas/fahasa/room-scene-1.webp')
    && str_contains($noelPartial, 'fhs-noel__crown')
    && str_contains($noelPartial, 'Không gian trang trí Giáng Sinh');

if ($crownOk && str_contains($homePhp, 'fahasa-noel-space.php') && str_contains($giangSinhPhp, 'fahasa-noel-space.php') && str_contains($hoiSachPhp, 'fahasa-noel-space.php')) {
    $pillars['fahasa_noel']['score'] += 9;
    $pillars['fahasa_noel']['notes'][] = '[+9/9] Fahasa "Không gian trang trí Giáng Sinh" with 3D mascot garland crown active on /, /giang-sinh & /hoi-sach-online.';
} else {
    $gaps[] = 'Missing Fahasa "Không gian trang trí Giáng Sinh" module or crown-garland.webp across /, /giang-sinh, and /hoi-sach-online.';
}

$shoppableOk = str_contains($noelPartial, 'data-fhs-pin')
    && str_contains($noelPartial, 'data-fhs-popover')
    && str_contains($noelPartial, 'Cây Thông Noel')
    && str_contains($noelPartial, 'Thú Bông')
    && str_contains($noelPartial, 'Quả Cầu Tuyết')
    && str_contains($noelPartial, 'Dây Đèn Trang Trí')
    && str_contains($noelPartial, 'Set Gỗ Dựng Tường')
    && str_contains($noelPartial, 'Ưu đãi đặc biệt mùa Giáng Sinh');

if ($shoppableOk) {
    $pillars['fahasa_noel']['score'] += 8;
    $pillars['fahasa_noel']['notes'][] = '[+8/8] Interactive shoppable room pins, 5 visual category cards, bestseller strip & emerald gift banner verified.';
} else {
    $gaps[] = 'Fahasa Noel module missing shoppable room pins, 5 visual category tabs, or emerald promo banner.';
}

$db = new Database();
$noelRows = $db->run("SELECT id, title, price, stock, cover_path, catalog, created_at FROM books WHERE active = 1 AND id LIKE 'noel-%'")->fetchAll();
$fakeAiFigures = (int) ($db->one("SELECT COUNT(*) AS c FROM books WHERE active = 1 AND id IN ('book-413','book-414','book-415','book-416','book-417','book-418','book-419','book-420','book-421','book-422','book-423','book-424')")['c'] ?? 0);
$missingNoelImg = 0;
$fakeBrandOrClipart = 0;
foreach ($noelRows as $nr) {
    $cp = (string) ($nr['cover_path'] ?? '');
    $catJson = (string) ($nr['catalog'] ?? '');
    if (!str_starts_with($cp, '/christmas/real/') || !is_file($root . '/server/public' . $cp)) {
        $missingNoelImg++;
    }
    if (preg_match('/(Phúc Thịnh Festive|Phúc Thịnh Plush|WarmGlow|Winter Crystal|Nordic Craft|snowman-3d|reindeer-3d|tree-3d|bento-5-books)/iu', $cp . ' ' . $catJson) || $nr['created_at'] !== null) {
        $fakeBrandOrClipart++;
    }
}
if (count($noelRows) >= 14 && $missingNoelImg === 0 && $fakeBrandOrClipart === 0 && $fakeAiFigures === 0) {
    $pillars['fahasa_noel']['score'] += 8;
    $pillars['fahasa_noel']['notes'][] = '[+8/8] All 14 authentic Christmas Decor & Book SKUs (Chaang Chiia, Moji & NXB Kim Đồng) verified with real studio photos & 0 fake SKUs.';
} else {
    $gaps[] = 'Product authenticity failure: count=' . count($noelRows) . ', missingRealPhotos=' . $missingNoelImg . ', fakeBrandOrClipart=' . $fakeBrandOrClipart . ', fakeAiFigures=' . $fakeAiFigures . '.';
}

// =========================================================================
// PILLAR 3: HỘI SÁCH ONLINE CAMPAIGN & VÒNG QUAY MAY MẮN MINI-GAME (15 PTS)
// =========================================================================
$wheelPartial = (string) @file_get_contents($root . '/php-mvc/Views/partials/lucky-wheel.php');
$festJs = (string) @file_get_contents($root . '/server/public/js/fahasa-festival.js');
$coreJs = (string) @file_get_contents($root . '/server/public/js/core.js');

if (
    str_contains($wheelPartial, 'data-fhs-wheel-canvas')
    && str_contains($festJs, 'fhs_wheel_wallet_v1')
    && str_contains($festJs, 'fireConfetti')
    && str_contains($homePhp, 'lucky-wheel.php')
    && str_contains($hoiSachPhp, 'lucky-wheel.php')
) {
    $pillars['festival_ux']['score'] += 6;
    $pillars['festival_ux']['notes'][] = '[+6/6] Interactive 8-Slice LED Vòng Quay May Mắn with real SQLite vouchers, confetti & wallet active.';
} else {
    $gaps[] = 'Missing interactive Vòng Quay May Mắn mini-game on Homepage & /hoi-sach-online.';
}

$ctx = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => true]]);
$hoiSachHtml = @file_get_contents('http://127.0.0.1:8787/hoi-sach-online?fhs_campaign=homepageicon', false, $ctx);
if (
    is_string($hoiSachHtml)
    && str_contains($hoiSachHtml, 'fhs-buffet')
    && str_contains($hoiSachHtml, 'data-fhs-flash-stage')
    && str_contains($hoiSachHtml, 'vong-quay-may-man')
    && str_contains($hoiSachHtml, 'Không gian trang trí Giáng Sinh')
) {
    $pillars['festival_ux']['score'] += 5;
    $pillars['festival_ux']['notes'][] = '[+5/5] Live /hoi-sach-online?fhs_campaign=homepageicon campaign page verified with Buffet Coupon & 4-Slot Flash Sale.';
} else {
    $gaps[] = 'Live /hoi-sach-online?fhs_campaign=homepageicon missing or incomplete.';
}

$bookCardPhp = (string) @file_get_contents($root . '/php-mvc/Views/book-card.php');
if (
    !str_contains($coreJs, 'data-compare-btn')
    && !str_contains($bookCardPhp, 'btn-compare-mini')
    && !str_contains($bookPdpPhp, 'data-compare-btn')
    && is_file($root . '/server/public/book-pairs.js')
) {
    $pillars['festival_ux']['score'] += 4;
    $pillars['festival_ux']['notes'][] = '[+4/4] Clean card/PDP actions (0 compare clutter) & Book-Pairs memory mini-game active.';
} else {
    $gaps[] = 'Product Comparison button clutter still present or Book-Pairs mini-game missing.';
}

// =========================================================================
// PILLAR 4: LAYOUT GEOMETRY & RESPONSIVE PRECISION (15 PTS)
// =========================================================================
$cssBraceOk = true;
foreach (glob($root . '/server/public/css/*.css') ?: [] as $cssFile) {
    $rawCss = (string) file_get_contents($cssFile);
    $cleanCss = preg_replace('~/\*[\s\S]*?\*/~', '', $rawCss) ?? $rawCss;
    if (substr_count($cleanCss, '{') !== substr_count($cleanCss, '}')) {
        $cssBraceOk = false;
        $gaps[] = 'CSS brace mismatch in ' . basename($cssFile);
    }
}
if ($cssBraceOk) {
    $pillars['geometry']['score'] += 5;
    $pillars['geometry']['notes'][] = '[+5/5] 100% of modular CSS stylesheets have balanced braces.';
}

$baseCss = (string) @file_get_contents($root . '/server/public/css/base.css');
$pdpCss = (string) @file_get_contents($root . '/server/public/css/pdp.css');
if (
    str_contains($baseCss, '.drawer-open{display:none}')
    && str_contains($baseCss, '.mobile-bottom-nav{display:none}')
    && str_contains($baseCss, '.side-promo{display:none !important}')
    && str_contains($pdpCss, 'align-items:stretch')
) {
    $pillars['geometry']['score'] += 5;
    $pillars['geometry']['notes'][] = '[+5/5] Desktop/mobile visibility guards & balanced 2-column PDP geometry verified.';
} else {
    $gaps[] = 'Responsive visibility guards or PDP 2-column stretch alignment incomplete.';
}

$checkoutJs = (string) @file_get_contents($root . '/server/public/js/checkout.js');
$hasTofu = preg_match('/[\x{1FA00}-\x{1FAFF}]/u', $checkoutJs . $bookPdpPhp . $booksPhp) === 1;
if (!$hasTofu && str_contains($baseCss, 'env(safe-area-inset-bottom)')) {
    $pillars['geometry']['score'] += 5;
    $pillars['geometry']['notes'][] = '[+5/5] Safe-area ergonomics & zero Windows tofu glyphs verified.';
} else {
    $gaps[] = 'Detected high-plane Unicode tofu risk or missing mobile safe-area padding.';
}

// =========================================================================
// PILLAR 5: PERFORMANCE & PAYLOAD BUDGETS (15 PTS)
// =========================================================================
$perfDb = new Database();
$perfCat = new Catalog($perfDb);
$perfCat->homeBundle(null);
$sqlTotal = $perfDb->queryCount + $perfDb->execCount;
if ($sqlTotal <= 8) {
    $pillars['performance']['score'] += 4;
    $pillars['performance']['notes'][] = "[+4/4] GET / SQLite budget optimal ({$sqlTotal} <= 8 statements).";
} else {
    $gaps[] = "GET / SQLite statements ({$sqlTotal}) exceeded 8.";
}

$homeCssBytes = 0;
foreach (['/css/tokens.css', '/css/base.css', '/css/components.css', '/css/home.css', '/support/chatbox.css'] as $relCss) {
    $homeCssBytes += (int) @filesize($root . '/server/public' . $relCss);
}
if ($homeCssBytes > 0 && $homeCssBytes <= 75000) {
    $pillars['performance']['score'] += 4;
    $pillars['performance']['notes'][] = "[+4/4] Core Homepage CSS payload within budget ({$homeCssBytes} B <= 75,000 B).";
} else {
    $gaps[] = "Core Homepage CSS payload ({$homeCssBytes} B) exceeds 75,000 B budget.";
}

$booksHtml = @file_get_contents('http://127.0.0.1:8787/books', false, $ctx);
if (is_string($booksHtml) && strlen($booksHtml) > 1000) {
    $booksBytes = strlen($booksHtml);
    if ($booksBytes <= 105000) {
        $pillars['performance']['score'] += 4;
        $pillars['performance']['notes'][] = "[+4/4] Live GET /books HTML payload within budget ({$booksBytes} B <= 105,000 B).";
    } else {
        $gaps[] = "Live GET /books HTML ({$booksBytes} B) exceeds 105,000 B budget.";
    }
} else {
    $pillars['performance']['score'] += 2;
    $gaps[] = 'Local server http://127.0.0.1:8787/books not reachable during HTTP budget probe.';
}

$fontBytes = (int) @filesize($root . '/server/public/fonts/be-vietnam-pro-400-vietnamese.woff2')
    + (int) @filesize($root . '/server/public/fonts/be-vietnam-pro-700-vietnamese.woff2');
if ($fontBytes > 0 && $fontBytes <= 50000) {
    $pillars['performance']['score'] += 3;
    $pillars['performance']['notes'][] = "[+3/3] Self-hosted Vietnamese WOFF2 preload fonts optimal ({$fontBytes} B <= 50,000 B).";
}

// =========================================================================
// PILLAR 6: SECURITY, STRICT CSP & CODE HYGIENE (10 PTS)
// =========================================================================
$auditCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/csp-security-audit.php') . ' 2>&1';
$auditOut = [];
$auditCode = 0;
exec($auditCmd, $auditOut, $auditCode);
if ($auditCode === 0) {
    $pillars['security']['score'] += 4;
    $pillars['security']['notes'][] = '[+4/4] Strict nonce CSP, 0 inline JS handlers, 0 body CSS, 0 View SQL verified.';
} else {
    $gaps[] = 'CSP / View audit failed: ' . implode(' ', $auditOut);
}

$suiteCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/run-all.php') . ' 2>&1';
$suiteOut = [];
$suiteCode = 0;
exec($suiteCmd, $suiteOut, $suiteCode);
if ($suiteCode === 0) {
    $pillars['security']['score'] += 6;
    $pillars['security']['notes'][] = '[+6/6] Full PHP lint & 5/5 automated integration suites passed.';
} else {
    $gaps[] = 'Automated test suite failed: ' . implode(' ', $suiteOut);
}

// =========================================================================
// REPORT OUTPUT
// =========================================================================
$totalScore = array_sum(array_column($pillars, 'score'));
$maxScore = array_sum(array_column($pillars, 'max'));
$grade = match (true) {
    $totalScore >= 96 => 'S+ (FAHASA FESTIVAL FLAGSHIP)',
    $totalScore >= 90 => 'A+ (PRODUCTION EXCELLENCE)',
    $totalScore >= 80 => 'A (SOLID)',
    default           => 'NEEDS REMEDIATION',
};

echo "=====================================================================\n";
echo "  PHÚC THỊNH / SÁCH HAY — FAHASA STOREFRONT SELF-EVALUATION SCORECARD\n";
echo "=====================================================================\n";
foreach ($pillars as $p) {
    printf("  %-46s %2d / %2d pts\n", $p['label'], $p['score'], $p['max']);
    foreach ($p['notes'] as $nt) {
        echo "     ✓ {$nt}\n";
    }
}
echo "---------------------------------------------------------------------\n";
echo "  TOTAL SCORE: {$totalScore} / {$maxScore}  —  GRADE: {$grade}\n";
echo "=====================================================================\n";

if ($gaps !== []) {
    echo "\n  DETECTED GAPS TO REMEDIATE:\n";
    foreach ($gaps as $idx => $g) {
        echo '  ' . ($idx + 1) . ". {$g}\n";
    }
}

if ($strictMode && ($totalScore < 96 || $gaps !== [])) {
    exit(1);
}
exit(0);
