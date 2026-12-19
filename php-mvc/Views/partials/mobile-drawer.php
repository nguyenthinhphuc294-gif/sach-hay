<?php
$curPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isHomeCur = ($curPath === '/');
$isBooksCur = ($curPath === '/books' || str_starts_with($curPath, '/danh-muc/') || $curPath === '/mo-hinh');
$isCartCur = ($curPath === '/cart' || str_starts_with($curPath, '/checkout'));
$isAccountCur = ($curPath === '/account' || $curPath === '/orders');
?>
<dialog id="mobile-menu" class="mobile-drawer-dialog" aria-label="Menu điều hướng cửa hàng">
    <header class="mdrawer-head">
        <a href="/" class="mdrawer-brand">Sách <em>Hay</em></a>
        <button type="button" class="mdrawer-close" data-action="close-mobile-drawer" aria-label="Đóng danh mục">×</button>
    </header>
    <div class="mdrawer-body">
        <section class="mdrawer-section" aria-label="Khám phá nhanh">
            <p class="mdrawer-group-title">Khám phá nhanh</p>
            <a class="mdrawer-link" href="/"<?= $isHomeCur ? ' aria-current="page"' : '' ?>><span>🏠 Trang chủ</span></a>
            <a class="mdrawer-link" href="/toa-nha"<?= $curPath === '/toa-nha' ? ' aria-current="page"' : '' ?>><span>🏛️ Tòa Nhà Sách 6 Tầng (Thực Tế GSAP)</span></a>
            <a class="mdrawer-link" href="/mo-hinh"<?= $curPath === '/mo-hinh' ? ' aria-current="page"' : '' ?>><span>🤖 Khu Mô Hình Anime &amp; Gundam (45 Mẫu)</span></a>
            <a class="mdrawer-link" href="/danh-muc/van-phong-pham"<?= $curPath === '/danh-muc/van-phong-pham' ? ' aria-current="page"' : '' ?>><span>✏️ Khu Bán Dụng Cụ Học Tập</span></a>
            <a class="mdrawer-link" href="/cafe"<?= $curPath === '/cafe' ? ' aria-current="page"' : '' ?>><span>☕ Thực Đơn Café, Trà Sữa &amp; Bánh Ngọt (27 Món)</span></a>
            <a class="mdrawer-link" href="/hoi-sach-online?fhs_campaign=homepageicon"<?= $curPath === '/hoi-sach-online' ? ' aria-current="page"' : '' ?>><span>🎪 Hội Sách Online &amp; Vòng Quay</span></a>
            <a class="mdrawer-link" href="/manga"<?= str_starts_with($curPath, '/manga') || $curPath === '/anime-lab' ? ' aria-current="page"' : '' ?>><span>⚡ Vũ Trụ Manga · Anime Lab (9 Thế Giới)</span></a>
            <a class="mdrawer-link" href="/manga/conan"><span>🔍 Thám Tử Lừng Danh Conan</span></a>
            <a class="mdrawer-link" href="/manga/doraemon"><span>🔔 Doraemon &amp; Cánh Cửa Thần Kỳ</span></a>
            <a class="mdrawer-link" href="/manga/dragon-ball"><span>🐉 7 Viên Ngọc Rồng · Shenron</span></a>
            <a class="mdrawer-link" href="/manga/one-piece#grand%20line"><span>🏴‍☠️ One Piece · Grand Line</span></a>
            <a class="mdrawer-link" href="/manga/naruto"><span>🍥 Naruto · Tiên Nhân Thuật</span></a>
            <a class="mdrawer-link" href="/manga/shingeki"><span>⚔️ Đại Chiến Titan · Shingeki</span></a>
            <a class="mdrawer-link" href="/manga/chon-nhan-vat"><span>🎮 Đấu Trường Chọn Nhân Vật</span></a>
            <a class="mdrawer-link" href="/books"<?= $curPath === '/books' && empty($sort) ? ' aria-current="page"' : '' ?>><span>📚 Tất cả sách</span></a>
            <a class="mdrawer-link" href="/books?sort=sale"<?= ($sort ?? '') === 'sale' ? ' aria-current="page"' : '' ?>><span>⚡ Flash Sale Giờ Vàng</span></a>
            <?php if (!empty($holiday)): ?>
                <a class="mdrawer-link" href="/giang-sinh"<?= $curPath === '/giang-sinh' ? ' aria-current="page"' : '' ?>><span>🎄 Giáng Sinh Phúc Thịnh</span></a>
            <?php endif; ?>
        </section>

        <section class="mdrawer-section" aria-label="Danh mục sách">
            <p class="mdrawer-group-title">Thể loại sách</p>
            <?php foreach (($navCategories ?? []) as $catLabel):
                $cHref = Catalog::categoryUrl($catLabel);
            ?>
                <a class="mdrawer-link" href="<?= $e($cHref) ?>"<?= $curPath === $cHref ? ' aria-current="page"' : '' ?>>
                    <span><?= $e($catLabel) ?></span>
                    <span aria-hidden="true">›</span>
                </a>
            <?php endforeach; ?>
        </section>

        <section class="mdrawer-section" aria-label="Cá nhân và hỗ trợ">
            <p class="mdrawer-group-title">Tài khoản &amp; Hỗ trợ</p>
            <a class="mdrawer-link" href="/account"<?= $isAccountCur ? ' aria-current="page"' : '' ?>>
                <span>👤 <?= !empty($email) ? 'Tài khoản &amp; Đơn hàng' : 'Đăng nhập / Tra cứu đơn' ?></span>
            </a>
            <a class="mdrawer-link" href="/wishlist"<?= $curPath === '/wishlist' ? ' aria-current="page"' : '' ?>>
                <span>♡ Sách yêu thích</span>
                <span class="mdrawer-count" data-wishlist-badge hidden>0</span>
            </a>
            <a class="mdrawer-link" href="/about"<?= $curPath === '/about' ? ' aria-current="page"' : '' ?>>
                <span>📍 Giới thiệu &amp; Liên hệ</span>
            </a>
        </section>
    </div>
</dialog>

<nav class="mobile-bottom-nav" aria-label="Thanh điều hướng nhanh">
    <a href="/" class="mbnav-item<?= $isHomeCur ? ' is-active' : '' ?>"<?= $isHomeCur ? ' aria-current="page"' : '' ?>>
        <?php $icon = 'book'; require __DIR__ . '/../store-icon.php'; ?>
        <span>Trang chủ</span>
    </a>
    <button type="button" class="mbnav-item" data-action="open-mobile-drawer" aria-controls="mobile-menu">
        <?php $icon = 'menu'; require __DIR__ . '/../store-icon.php'; ?>
        <span>Danh mục</span>
    </button>
    <a href="/books" class="mbnav-item<?= $isBooksCur ? ' is-active' : '' ?>"<?= $isBooksCur ? ' aria-current="page"' : '' ?>>
        <?php $icon = 'search'; require __DIR__ . '/../store-icon.php'; ?>
        <span>Kho sách</span>
    </a>
    <a href="/cart" class="mbnav-item<?= $isCartCur ? ' is-active' : '' ?>"<?= $isCartCur ? ' aria-current="page"' : '' ?>>
        <?php $icon = 'cart'; require __DIR__ . '/../store-icon.php'; ?>
        <span class="mbnav-badge" data-cart-badge style="<?= ($cartCount ?? 0) > 0 ? '' : 'display:none;' ?>"><?= (int) ($cartCount ?? 0) ?></span>
        <span>Giỏ hàng</span>
    </a>
    <a href="/account" class="mbnav-item<?= $isAccountCur ? ' is-active' : '' ?>"<?= $isAccountCur ? ' aria-current="page"' : '' ?>>
        <?php $icon = 'user'; require __DIR__ . '/../store-icon.php'; ?>
        <span><?= !empty($email) ? 'Của tôi' : 'Tài khoản' ?></span>
    </a>
</nav>
