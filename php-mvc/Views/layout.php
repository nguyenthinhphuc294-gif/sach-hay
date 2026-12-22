<?php
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$money = static fn(mixed $value): string => number_format((int) ($value ?? 0), 0, ',', '.') . ' ₫';
$statusNames = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'processing' => 'Đang chuẩn bị',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$holiday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('m') === '12';
$navCategories = ['Văn Học', 'Sách Kinh Tế', 'Tâm Lý - Kỹ Năng', 'Manga - Comic', 'Sách Giáo Khoa', 'Sách Thiếu Nhi', 'Sách Ngoại Văn', 'Văn Phòng Phẩm'];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?php
$standaloneMap = [
    'admin' => 'admin-app-body',
    'admin-menu-images' => 'admin-app-body',
    'flagship-building' => 'pt-bldg-body',
    'manga-world' => 'op-manga-body',
    'anime-lab-hub' => 'alab-hub-body',
    'anime-conan' => 'alab-classic-body',
    'anime-doraemon' => 'alab-classic-body',
    'anime-dragonball' => 'alab-classic-body',
    'anime-naruto' => 'alab-naruto-body',
    'anime-shingeki' => 'alab-shingeki-body',
    'anime-arena' => 'alab-arena-body',
    'anime-gojo' => 'alab-realm-body',
    'anime-blade' => 'alab-realm-body',
];
$isStandaloneView = isset($standaloneMap[$view]);
$isAdminView = in_array($view, ['admin', 'admin-menu-images'], true);
$docTitle = ($isStandaloneView && !$isAdminView) ? $title : ($title . ' | Sách Hay');
?>
    <title><?= $e($docTitle) ?></title>
    <meta name="description" content="<?= $e($metaDescription ?? 'Sách Hay — Nhà sách trực tuyến. Khám phá sách văn học, kỹ năng, kinh tế và thiếu nhi.') ?>">
    <meta name="robots" content="<?= $e($robotsMeta ?? 'index, follow') ?>">
    <link rel="canonical" href="<?= $e($canonicalUrl ?? Http::url('/')) ?>">
    <meta name="csrf-token" content="<?= $e($csrf) ?>">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="/favicon.ico" sizes="32x32">
    <link rel="preload" href="/fonts/be-vietnam-pro-400-vietnamese.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/be-vietnam-pro-700-vietnamese.woff2" as="font" type="font/woff2" crossorigin>
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="<?= $e($ogType ?? 'website') ?>">
    <meta property="og:title" content="<?= $e($docTitle) ?>">
    <meta property="og:description" content="<?= $e($metaDescription ?? 'Nhà sách trực tuyến.') ?>">
    <meta property="og:url" content="<?= $e($canonicalUrl ?? Http::url('/')) ?>">
    <meta property="og:site_name" content="Sách Hay">
    <meta property="og:image" content="<?= $e($ogImage ?? Http::url('/media/hero-books.jpg')) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $e($docTitle) ?>">
    <meta name="twitter:description" content="<?= $e($metaDescription ?? 'Sách Hay — Nhà sách trực tuyến.') ?>">
    <meta name="twitter:image" content="<?= $e($ogImage ?? Http::url('/media/hero-books.jpg')) ?>">
    <?php foreach (($structuredData ?? []) as $ldItem): ?>
    <script type="application/ld+json" nonce="<?= $e($cspNonce ?? '') ?>"><?= json_encode($ldItem, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endforeach; ?>
    <?php if (!empty($allowSpeculationRules)): ?>
    <script type="speculationrules" nonce="<?= $e($cspNonce ?? '') ?>">
    {"prerender":[{"where":{"and":[{"href_matches":["/","/books","/toa-nha","/mo-hinh","/cafe","/manga","/giang-sinh","/books/*","/danh-muc/*","/about"]},{"not":{"href_matches":["/cart","/checkout*","/account*","/orders*","/admin*","/api/*"]}}]},"eagerness":"moderate"}]}
    </script>
    <?php endif; ?>
    <?php foreach (($pageStyles ?? []) as $st): ?>
    <link rel="stylesheet" href="<?= $e($st['href']) ?>"<?= !empty($st['media']) ? ' media="' . $e($st['media']) . '"' : '' ?>>
    <?php endforeach; ?>
    <?php foreach (($pageScripts ?? []) as $sc): ?>
    <script src="<?= $e($sc) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body<?= $isStandaloneView ? ' class="' . $standaloneMap[$view] . '"' : '' ?> data-authenticated="<?= $email ? '1' : '0' ?>">
<?php if ($isStandaloneView): ?>
    <?php require __DIR__ . '/' . $view . '.php'; ?>
    <?php if (!$isAdminView) require __DIR__ . '/chatbox.php'; ?>
<?php else: ?>
<a class="skip-link" href="#main-content">Bỏ qua đến nội dung chính</a>
<header class="site-header">
    <div class="wrap header-row">
        <button class="drawer-open" type="button" aria-label="Mở danh mục" aria-controls="mobile-menu"><?php $icon = 'menu'; require __DIR__ . '/store-icon.php'; ?></button>
        <a class="brand header-brand" href="/"><span class="brand-mark"><?php $icon = 'book'; require __DIR__ . '/store-icon.php'; ?></span><span><b>Sách <em>Hay</em></b><small>NHÀ SÁCH TRỰC TUYẾN</small></span></a>

        <div class="search-combobox">
            <form class="search" action="/books" role="search">
                <input
                    autocomplete="off"
                    name="q"
                    value="<?= $e($q ?? '') ?>"
                    placeholder="Tìm tên sách, tác giả hoặc ISBN..."
                    aria-label="Tìm sách"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="header-suggest-list"
                    data-header-search
                >
                <button type="submit" aria-label="Tìm sách"><?php $icon = 'search'; require __DIR__ . '/store-icon.php'; ?></button>
            </form>
            <div id="header-suggest-dropdown" class="header-suggest-dropdown" hidden>
                <div id="header-suggest-list" class="header-suggest-list" role="listbox" aria-label="Gợi ý sách tức thì"></div>
                <a id="header-suggest-all" href="/books" class="header-suggest-footer">Xem tất cả kết quả →</a>
            </div>
        </div>

        <nav class="quick-links" aria-label="Mua hàng">
            <button type="button" class="theme-toggle" id="themeToggleBtn" data-action="toggle-theme" aria-label="Đổi giao diện Sáng/Tối" aria-pressed="false" title="Giao diện Sáng / Tối">🌙</button>
            <?php require __DIR__ . '/partials/header-notifications.php'; ?>
            <a href="/cart" class="cart-link" aria-label="Giỏ hàng">
                <span class="quick-icon cart-icon-wrap">
                    <?php $icon = 'cart'; require __DIR__ . '/store-icon.php'; ?>
                    <span class="cart-badge" data-cart-badge style="<?= ($cartCount ?? 0) > 0 ? '' : 'display:none;' ?>"><?= (int) ($cartCount ?? 0) ?></span>
                </span>
                <span class="cart-label">Giỏ hàng</span>
            </a>
            <a href="/account" aria-label="Tài khoản">
                <span class="account-icon"><?php $icon = 'user'; require __DIR__ . '/store-icon.php'; ?></span>
                <span class="account-label">Tài khoản<?php if ($email): ?><strong>Của tôi</strong><?php endif; ?></span>
            </a>
        </nav>
    </div>
    <div class="nav-bar">
        <div class="wrap nav-row">
            <details class="category-menu">
                <summary><?php $icon = 'menu'; require __DIR__ . '/store-icon.php'; ?> Danh mục sản phẩm <?php $icon = 'down'; require __DIR__ . '/store-icon.php'; ?></summary>
                <div>
                    <?php foreach ($navCategories as $label):
                        $catUrl = Catalog::categoryUrl($label);
                    ?><a href="<?= $e($catUrl) ?>"><?= $e($label === 'Văn Phòng Phẩm' ? 'Dụng Cụ Học Tập · Văn Phòng Phẩm' : $label) ?></a><?php endforeach; ?>
                    <a href="/mo-hinh" class="cat-menu-model">🤖 Khu Mô Hình Anime &amp; Gundam Chính Hãng</a>
                    <a href="/danh-muc/van-phong-pham" class="cat-menu-model">✏️ Khu Bán Dụng Cụ Học Tập</a>
                    <a href="/cafe" class="cat-menu-model">☕ Thực Đơn Café, Trà Sữa &amp; Bánh Ngọt</a>
                    <a href="/toa-nha" class="cat-menu-model">🏛️ Tòa Nhà Sách 6 Tầng · Thực Tế (GSAP)</a>
                    <a href="/manga" class="cat-menu-model">⚡ Vũ Trụ Anime Lab (9 Thế Giới)</a>
                    <a href="/manga/conan" class="cat-menu-model">🔍 Thám Tử Lừng Danh Conan</a>
                    <a href="/manga/doraemon" class="cat-menu-model">🔔 Doraemon &amp; Cánh Cửa Thần Kỳ</a>
                    <a href="/manga/dragon-ball" class="cat-menu-model">🐉 7 Viên Ngọc Rồng · Shenron</a>
                    <a href="/manga/one-piece#grand%20line" class="cat-menu-model">🏴‍☠️ One Piece · Grand Line</a>
                    <a href="/manga/naruto" class="cat-menu-model">🍥 Naruto · Tiên Nhân Thuật</a>
                    <a href="/manga/shingeki" class="cat-menu-model">⚔️ Đại Chiến Titan · Shingeki</a>
                    <a href="/manga/chon-nhan-vat" class="cat-menu-model">🎮 Đấu Trường Chọn Nhân Vật</a>
                    <a href="/hoi-sach-online?fhs_campaign=homepageicon" class="cat-menu-model">🎪 Hội Sách Online &amp; Vòng Quay</a>
                </div>
            </details>
            <nav class="nav-links" aria-label="Danh mục">
                <a href="/"<?= ($home ?? false) ? ' aria-current="page"' : '' ?>>🏠 Trang Chủ</a>
                <a href="/books"<?= ($view === 'books' && !($home ?? false) && empty($isModelSection) && !($category ?? '') && ($sort ?? '') !== 'sale') ? ' aria-current="page"' : '' ?>>📚 Tất Cả Sách</a>
                <a href="/toa-nha" class="nav-model-link"<?= $view === 'flagship-building' ? ' aria-current="page"' : '' ?>>🏛️ Tòa Nhà 6 Tầng</a>
                <a href="/mo-hinh"<?= !empty($isModelSection) ? ' aria-current="page"' : '' ?>>🤖 Mô Hình</a>
                <a href="/danh-muc/van-phong-pham"<?= ($category ?? '') === 'Văn Phòng Phẩm' ? ' aria-current="page"' : '' ?>>✏️ Học Cụ</a>
                <a href="/cafe"<?= $view === 'cafe-category' ? ' aria-current="page"' : '' ?>>☕ Café</a>
                <a href="/hoi-sach-online?fhs_campaign=homepageicon" class="nav-model-link"<?= $view === 'hoi-sach-online' ? ' aria-current="page"' : '' ?>>🎪 Hội Sách</a>
                <a href="/manga"<?= ($view === 'manga-world' || str_starts_with($view, 'anime-')) ? ' aria-current="page"' : '' ?>>🏴‍☠️ Manga</a>
                <a href="/books?sort=sale"<?= ($view === 'books' && ($sort ?? '') === 'sale') ? ' aria-current="page"' : '' ?>>⚡ Flash Sale</a>
                <?php if ($holiday): ?><a href="/giang-sinh"<?= $view === 'giang-sinh' ? ' aria-current="page"' : '' ?>>🎄 Giáng Sinh</a><?php endif; ?>
                <a href="/about"<?= $view === 'about' ? ' aria-current="page"' : '' ?>>Về chúng tôi &amp; Liên hệ</a>
            </nav>
        </div>
    </div>
</header>

<?php require __DIR__ . '/partials/mobile-drawer.php'; ?>

<main id="main-content" tabindex="-1" class="wrap main-content">
    <?php if ($flash): ?><p class="notice" role="status"><?= $e($flash) ?></p><?php endif; ?>
    <?php require __DIR__ . '/' . $view . '.php'; ?>
</main>

<?php if (in_array($view, ['books', 'about'], true) && empty($home)) require __DIR__ . '/side-promo.php'; ?>
<?php if (!in_array($view, ['admin-login', 'basket', 'checkout-success'], true)) require __DIR__ . '/chatbox.php'; ?>
<button type="button" id="backToTopBtn" class="back-to-top" data-action="scroll-top" aria-label="Cuộn lên đầu trang" title="Lên đầu trang" hidden>↑</button>
<?php require __DIR__ . '/footer.php'; ?>
<?php endif; ?>
</body>
</html>
