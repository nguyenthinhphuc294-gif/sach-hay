<?php
declare(strict_types=1);

require_once __DIR__ . '/Pages/CatalogPage.php';
require_once __DIR__ . '/Pages/CheckoutPage.php';
require_once __DIR__ . '/Pages/AccountPage.php';
require_once __DIR__ . '/Pages/AdminPage.php';

final class PageController
{
    private Catalog $catalog;
    private Orders $orders;
    private bool $admin = false;
    private ?string $customer = null;

    public function __construct(private Database $db)
    {
        $this->catalog = new Catalog($db);
        $this->orders = new Orders($db);
    }

    public function customerId(): ?string
    {
        return $this->customer;
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function dispatch(string $path, string $method): void
    {
        if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            header('Allow: GET, HEAD, POST');
            http_response_code(405);
            return;
        }
        $path = rtrim($path, '/') ?: '/';
        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            Http::enforceAdminEdgeProtection(false);
        }
        $this->admin = Accounts::adminAuthorized();
        Accounts::checkoutSession();
        if (($_SESSION['expires'] ?? 0) <= time()) {
            unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['expires']);
        }
        $this->customer = $_SESSION['customer_id'] ?? null;
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $_SESSION['owner_key'] ??= bin2hex(random_bytes(32));

        $isPrivatePage = in_array($path, ['/cart', '/gio-hang', '/checkout', '/thanh-toan', '/checkout/success', '/account', '/orders', '/admin'], true)
            || str_starts_with($path, '/admin/');
        header($isPrivatePage ? 'Cache-Control: private, no-store' : 'Cache-Control: private, no-cache');

        try {
            if ($method === 'POST') {
                $token = $_POST['csrf'] ?? null;
                if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
                    throw new ApiError(403, 'INVALID_REQUEST', 'Phiên đã thay đổi. Vui lòng tải lại trang và thử lại.');
                }
                $this->submit($path);
                return;
            }
            $this->show($path);
        } catch (ApiError $error) {
            if ($error->status === 404) {
                $this->abortNotFound();
            }
            http_response_code($error->status);
            $back = in_array($path, ['/cart', '/checkout', '/admin', '/admin/menu-images', '/account'], true)
                ? $path
                : ($path === '/contact' ? '/about' : '/');
            if ($path === '/admin' && $this->admin && in_array($_POST['action'] ?? null, ['remove', 'restore', 'purge', 'delete_product', 'bulk', 'bulk_delete', 'bulk_inventory'], true)) {
                $back = '/admin#books';
            } elseif ($path === '/admin' && $this->admin && in_array($_POST['action'] ?? null, ['save_cafe_item', 'toggle_cafe_stock', 'delete_cafe_item'], true)) {
                $back = '/admin#cafe';
            }
            $this->renderView('message', 'Sách Hay', ['message' => $error->getMessage(), 'back' => $back]);
        }
    }

    private function show(string $path): void
    {
        $catalogPage = new CatalogPage($this->db, $this->catalog, $this);

        $slugMap = Catalog::categorySlugMap();
        $slugCategory = null;
        if ($path === '/dung-cu-hoc-tap') {
            $slugCategory = 'Văn Phòng Phẩm';
        } elseif (preg_match('~^/danh-muc/([a-z0-9-]+)$~D', $path, $slugMatch)) {
            if ($slugMatch[1] === 'mo-hinh' || $slugMatch[1] === 'mo-hinh-do-choi') {
                $qs = $_GET;
                unset($qs['category']);
                header('Location: /mo-hinh' . ($qs ? '?' . http_build_query($qs) : ''), true, 302);
                return;
            }
            if (!isset($slugMap[$slugMatch[1]])) {
                $this->abortNotFound();
            }
            $slugCategory = $slugMap[$slugMatch[1]];
        }

        $isModelSection = ($path === '/mo-hinh');
        if ($path === '/books' && $this->queryParam('category', 160) === Catalog::TOY_CATEGORY) {
            $qs = $_GET;
            unset($qs['category']);
            header('Location: /mo-hinh' . ($qs ? '?' . http_build_query($qs) : ''), true, 302);
            return;
        }

        if ($path === '/' || $path === '/books' || $isModelSection || $slugCategory !== null) {
            $catalogPage->showCatalogOrHome($path, $slugCategory, $isModelSection);
            return;
        }

        if (preg_match('~^/books/([a-zA-Z0-9_-]{1,80})$~D', $path, $match)) {
            $catalogPage->showBookDetail($match[1]);
            return;
        }

        if ($path === '/admin/export') {
            (new AdminPage($this->db, $this->catalog, $this->orders, $this))->exportCsv();
        }
        if ($path === '/admin/menu-images') {
            (new AdminPage($this->db, $this->catalog, $this->orders, $this))->showMenuImagesReview();
            return;
        }
        if (preg_match('~^/admin/orders/([a-zA-Z0-9_-]{4,64})/print$~D', $path, $m)) {
            (new AdminPage($this->db, $this->catalog, $this->orders, $this))->showOrderPrint($m[1]);
            return;
        }

        switch ($path) {
            case '/about':
            case '/contact':
                $this->renderView('about', 'Về chúng tôi & Liên hệ');
                return;
            case '/toa-nha':
            case '/toa-nha-sach':
            case '/toa-nha-phuc-thinh':
                require_once dirname(__DIR__) . '/Models/FlagshipBuildingStore.php';
                $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
                $this->renderView(
                    'flagship-building',
                    'Tòa Nhà Sách Phúc Thịnh 6 Tầng — Sách, Manga, Mô Hình, Dụng Cụ Học Tập & Café Sách 4K',
                    FlagshipBuildingStore::build($this->db, $cartCount, (string) ($_SESSION['csrf'] ?? ''))
                );
                return;
            case '/cafe':
            case '/thuc-don-cafe':
            case '/cafe-sach':
            case '/danh-muc/cafe-banh-ngot':
                require_once dirname(__DIR__) . '/Models/FlagshipBuildingStore.php';
                $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
                $initGroup = $this->queryParam('group', 32) ?: 'all';
                $this->renderView(
                    'cafe-category',
                    'Thực Đơn Café, Trà Sữa & Bánh Ngọt — Nhà Sách Phúc Thịnh',
                    FlagshipBuildingStore::buildCafeCategory($this->db, $cartCount, (string) ($_SESSION['csrf'] ?? ''), $initGroup)
                );
                return;
            case '/manga':
            case '/anime-lab':
            case '/vu-tru-manga':
                require_once dirname(__DIR__) . '/Models/AnimeLabStore.php';
                $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
                $this->renderView(
                    'anime-lab-hub',
                    'Anime Lab — Vũ Trụ Manga Tương Tác | Nhà Sách Phúc Thịnh',
                    AnimeLabStore::build($this->db, $cartCount, (string) ($_SESSION['csrf'] ?? ''), 'hub')
                );
                return;
            case '/manga/conan':
            case '/manga/doraemon':
            case '/manga/dragon-ball':
            case '/manga/one-piece':
            case '/doc-truyen-manga':
            case '/the-gioi-truyen-tranh':
            case '/manga/naruto':
            case '/manga/shingeki':
            case '/manga/vo-luong-khong-xu':
            case '/manga/kiem-khi-cuc-y':
                require_once dirname(__DIR__) . '/Models/AnimeLabStore.php';
                require_once dirname(__DIR__) . '/Models/MangaWorldStore.php';
                $seriesSlugMap = [
                    '/manga/conan' => ['conan', 'Thám Tử Lừng Danh Conan — Thế Giới Hình Ảnh 4K & Tủ Truyện NXB Kim Đồng'],
                    '/manga/doraemon' => ['doraemon', 'Doraemon — Bầu Trời Tuổi Thơ & Tủ Truyện Ngắn - Dài NXB Kim Đồng'],
                    '/manga/dragon-ball' => ['dragon-ball', '7 Viên Ngọc Rồng — Bản Năng Vô Cực & Tủ Truyện Dragon Ball Chính Hãng'],
                    '/manga/naruto' => ['naruto', 'Naruto Shippuden — Tiên Nhân Thuật & Tủ Truyện Naruto 72 Tập'],
                    '/manga/shingeki' => ['shingeki', 'Eren · Đại Chiến Titan — Đôi Cánh Tự Do & Tủ Truyện Attack on Titan'],
                    '/manga/vo-luong-khong-xu' => ['vo-luong-khong-xu', 'Gojo Satoru · Chú Thuật Hồi Chiến — Vô Lượng Không Xứ & Tủ Truyện NXB'],
                    '/manga/kiem-khi-cuc-y' => ['kiem-khi-cuc-y', 'Thanh Gươm Diệt Quỷ & Bleach — Hỏa Thần Lạc Vũ & Tủ Truyện Chính Hãng'],
                ];
                [$seriesSlug, $seriesTitle] = $seriesSlugMap[$path] ?? ['one-piece', 'One Piece Grand Line — Thế Giới Đọc Truyện Manga Tương Tác'];
                $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
                $csrfVal = (string) ($_SESSION['csrf'] ?? '');
                $this->renderView(
                    'manga-world',
                    $seriesTitle,
                    MangaWorldStore::build($this->db, $cartCount, $csrfVal, $seriesSlug)
                        + ['animeHudPayload' => AnimeLabStore::build($this->db, $cartCount, $csrfVal, $seriesSlug)['animeHudPayload']]
                );
                return;
            case '/manga/chon-nhan-vat':
                require_once dirname(__DIR__) . '/Models/AnimeLabStore.php';
                $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
                $this->renderView(
                    'anime-arena',
                    'Đấu Trường Tuyển Chọn Chiến Binh Manga | Anime Lab Phúc Thịnh',
                    AnimeLabStore::build($this->db, $cartCount, (string) ($_SESSION['csrf'] ?? ''), 'chon-nhan-vat')
                );
                return;
            case '/giang-sinh':
                require_once dirname(__DIR__) . '/Models/ChristmasCampaign.php';
                $this->renderView(
                    'giang-sinh',
                    'Giáng Sinh An Lành Cùng Phúc Thịnh — Trang Trí Noel & Quà Tặng Sách',
                    ChristmasCampaign::build($this->catalog, $this->db)
                );
                return;
            case '/hoi-sach-online':
                require_once dirname(__DIR__) . '/Models/HoiSachCampaign.php';
                $this->renderView(
                    'hoi-sach-online',
                    'Hội Sách Online & Lễ Hội Giáng Sinh — Vòng Quay May Mắn 100% Trúng Quà',
                    HoiSachCampaign::build($this->catalog, $this->db)
                );
                return;
            case '/wishlist':
                $catalogPage->showWishlist();
                return;
            case '/gio-hang':
                $qs = $_GET ? ('?' . http_build_query($_GET)) : '';
                header('Location: /cart' . $qs, true, 302);
                return;
            case '/thanh-toan':
                $qs = $_GET ? ('?' . http_build_query($_GET)) : '';
                header('Location: /checkout' . $qs, true, 302);
                return;
            case '/cart':
            case '/checkout':
                (new CheckoutPage($this->db, $this->catalog, $this->orders, $this))->showBasket($path);
                return;
            case '/checkout/success':
                (new CheckoutPage($this->db, $this->catalog, $this->orders, $this))->showSuccess();
                return;
            case '/account':
            case '/orders':
                (new AccountPage($this->db, $this->orders, $this))->show();
                return;
            case '/admin':
                (new AdminPage($this->db, $this->catalog, $this->orders, $this))->showDashboard();
                return;
            default:
                $this->abortNotFound();
        }
    }

    private function submit(string $path): never
    {
        $data = $_POST;
        switch ($path) {
            case '/cart':
                (new CheckoutPage($this->db, $this->catalog, $this->orders, $this))->submitCart($data);
            case '/checkout':
                (new CheckoutPage($this->db, $this->catalog, $this->orders, $this))->submitCheckout($data);
            case '/account':
                (new AccountPage($this->db, $this->orders, $this))->submit($data);
            case '/newsletter':
                (new CatalogPage($this->db, $this->catalog, $this))->submitNewsletter($data);
            case '/contact':
                (new CatalogPage($this->db, $this->catalog, $this))->submitContact($data);
            case '/admin':
                (new AdminPage($this->db, $this->catalog, $this->orders, $this))->submit($data);
            case '/admin/menu-images':
                (new AdminPage($this->db, $this->catalog, $this->orders, $this))->submitMenuImagesReview($data);
            default:
                $this->abortNotFound();
        }
    }

    public function queryParam(string $key, int $max): string
    {
        return is_string($_GET[$key] ?? null) ? mb_substr(trim($_GET[$key]), 0, $max) : '';
    }

    public function pageParam(): int
    {
        return max(1, min(10000, (int) $this->queryParam('page', 6)));
    }

    /**
     * @return array{styles:list<array{href:string,media?:string}>,scripts:list<string>}
     */
    private function resolveAssets(string $view, array $data): array
    {
        if ($view === 'admin') {
            $pubDir = dirname(__DIR__, 2) . '/server/public';
            $ver = static fn(string $rel): string => (string) (@filemtime($pubDir . '/' . $rel) ?: 1);
            return [
                'styles' => [['href' => '/admin.css?v=' . $ver('admin.css')]],
                'scripts' => [
                    '/admin.js?v=' . $ver('admin.js'),
                    '/admin-books.js?v=' . $ver('admin-books.js'),
                ],
            ];
        }

        if ($view === 'admin-menu-images') {
            $pubDir = dirname(__DIR__, 2) . '/server/public';
            $ver = static fn(string $rel): string => (string) (@filemtime($pubDir . '/' . $rel) ?: 1);
            return [
                'styles' => [['href' => '/admin.css?v=' . $ver('admin.css')]],
                'scripts' => ['/js/admin-menu-images.js?v=' . $ver('js/admin-menu-images.js')],
            ];
        }

        if ($view === 'flagship-building') {
            return [
                'styles' => [
                    ['href' => '/building/flagship-building.css?v=10'],
                    ['href' => '/building/cafe-6f.css?v=8'],
                    ['href' => '/support/chatbox.css?v=10'],
                ],
                'scripts' => [
                    '/building/lib/gsap.min.js?v=3.12.5',
                    '/building/lib/ScrollTrigger.min.js?v=3.12.5',
                    '/building/lib/lenis.min.js?v=1.1.20',
                    '/building/cafe-6f.js?v=2',
                    '/building/flagship-building.js?v=11',
                    '/support/chatbox.js?v=6',
                ],
            ];
        }

        if ($view === 'manga-world') {
            return [
                'styles' => [
                    ['href' => '/onepiece/dist/manga-world.css?v=8'],
                    ['href' => '/anime-lab/hud.css?v=6'],
                    ['href' => '/support/chatbox.css?v=10'],
                ],
                'scripts' => [
                    '/onepiece/dist/manga-world.js?v=13',
                    '/anime-lab/hud.js?v=3',
                    '/support/chatbox.js?v=6',
                ],
            ];
        }
        if ($view === 'anime-lab-hub') {
            return [
                'styles' => [
                    ['href' => '/anime-lab/hub/hub.css?v=3'],
                    ['href' => '/support/chatbox.css?v=10'],
                ],
                'scripts' => [
                    '/anime-lab/hub/hub.js?v=2',
                    '/support/chatbox.js?v=6',
                ],
            ];
        }
        if ($view === 'anime-conan' || $view === 'anime-doraemon' || $view === 'anime-dragonball') {
            $scriptMap = [
                'anime-conan' => '/anime-lab/classics/conan.js?v=1',
                'anime-doraemon' => '/anime-lab/classics/doraemon.js?v=1',
                'anime-dragonball' => '/anime-lab/classics/dragonball.js?v=1',
            ];
            return [
                'styles' => [
                    ['href' => '/anime-lab/classics/classics.css?v=1'],
                    ['href' => '/anime-lab/hud.css?v=5'],
                ],
                'scripts' => [
                    '/anime-lab/hud.js?v=2',
                    $scriptMap[$view],
                ],
            ];
        }
        if ($view === 'anime-naruto') {
            return [
                'styles' => [
                    ['href' => '/anime-lab/naruto/naruto.css?v=1'],
                    ['href' => '/anime-lab/hud.css?v=5'],
                ],
                'scripts' => [
                    '/anime-lab/vendor/gsap.min.js?v=3.12.5',
                    '/anime-lab/vendor/ScrollTrigger.min.js?v=3.12.5',
                    '/anime-lab/hud.js?v=2',
                    '/anime-lab/naruto/naruto.js?v=1',
                ],
            ];
        }
        if ($view === 'anime-shingeki') {
            return [
                'styles' => [
                    ['href' => '/anime-lab/shingeki/dist/shingeki.css?v=2'],
                    ['href' => '/anime-lab/hud.css?v=5'],
                ],
                'scripts' => [
                    '/anime-lab/hud.js?v=2',
                    '/anime-lab/shingeki/dist/shingeki.js?v=2',
                ],
            ];
        }
        if ($view === 'anime-arena') {
            return [
                'styles' => [
                    ['href' => '/anime-lab/arena/arena.css?v=2'],
                    ['href' => '/anime-lab/hud.css?v=6'],
                    ['href' => '/support/chatbox.css?v=10'],
                ],
                'scripts' => [
                    '/anime-lab/vendor/gsap.min.js?v=3.12.5',
                    '/anime-lab/hud.js?v=3',
                    '/anime-lab/arena/arena.js?v=1',
                    '/support/chatbox.js?v=6',
                ],
            ];
        }
        if ($view === 'anime-gojo' || $view === 'anime-blade') {
            return [
                'styles' => [
                    ['href' => '/anime-lab/realms/realms.css?v=2'],
                    ['href' => '/anime-lab/hud.css?v=5'],
                ],
                'scripts' => [
                    '/anime-lab/hud.js?v=2',
                    $view === 'anime-gojo' ? '/anime-lab/realms/gojo.js?v=1' : '/anime-lab/realms/blade.js?v=1',
                ],
            ];
        }

        $isHome = ($view === 'books' && !empty($data['home']));
        $showChatbox = !in_array($view, ['admin-login', 'basket', 'checkout-success'], true);
        $showSidePromo = in_array($view, ['books', 'about'], true) && !$isHome;

        $styles = [
            ['href' => '/css/tokens.css?v=6'],
            ['href' => '/css/base.css?v=13'],
            ['href' => '/css/components.css?v=8'],
        ];
        $scripts = ['/js/core.js?v=10'];

        if ($view === '404') {
            $styles[] = ['href' => '/css/404.css?v=1'];
        } elseif ($isHome) {
            $styles[] = ['href' => '/css/home.css?v=19'];
            $styles[] = ['href' => '/css/fahasa-festival.css?v=3'];
            $scripts[] = '/js/home.js?v=7';
            $scripts[] = '/js/fahasa-festival.js?v=1';
            $scripts[] = '/book-pairs.js?v=4';
        } elseif ($view === 'books' || $view === 'wishlist') {
            $styles[] = ['href' => '/css/catalog.css?v=15'];
            if ($view === 'books') {
                $scripts[] = '/js/catalog.js?v=5';
            }
        } elseif ($view === 'book') {
            $styles[] = ['href' => '/css/pdp.css?v=9'];
            $scripts[] = '/js/pdp.js?v=6';
        } elseif ($view === 'basket' || $view === 'checkout-success') {
            $styles[] = ['href' => '/css/checkout.css?v=6'];
            $scripts[] = '/js/checkout.js?v=6';
        } elseif ($view === 'account' || $view === 'admin-login') {
            $styles[] = ['href' => '/css/account.css?v=4'];
            $scripts[] = '/js/account.js?v=4';
        } elseif ($view === 'cafe-category') {
            $styles[] = ['href' => '/building/cafe-6f.css?v=8'];
            $scripts[] = '/building/cafe-6f.js?v=2';
        } elseif ($view === 'about') {
            $styles[] = ['href' => '/about.css?v=8'];
            $styles[] = ['href' => '/about-leadership-3d.css?v=8'];
            $scripts[] = '/about.js?v=3';
            $scripts[] = '/about-leadership-3d.js?v=9';
        } elseif ($view === 'hoi-sach-online') {
            $styles[] = ['href' => '/css/fahasa-festival.css?v=2'];
            $scripts[] = '/js/fahasa-festival.js?v=1';
        } elseif ($view === 'giang-sinh') {
            $styles[] = ['href' => '/giang-sinh.css?v=17'];
            $styles[] = ['href' => '/css/fahasa-festival.css?v=2'];
            $scripts[] = '/giang-sinh.js?v=4';
            $scripts[] = '/js/fahasa-festival.js?v=1';
        }

        if ($showSidePromo) {
            $styles[] = ['href' => '/side-promo.css?v=5', 'media' => '(min-width: 1664px)'];
            $scripts[] = '/side-promo.js?v=3';
        }
        if ($showChatbox) {
            $styles[] = ['href' => '/support/chatbox.css?v=10'];
            $scripts[] = '/support/chatbox.js?v=6';
        }

        return ['styles' => $styles, 'scripts' => $scripts];
    }

    /**
     * Tạo danh sách thông báo trung thực (đơn hàng thật trong phiên + chính sách thật, 0 dữ liệu giả).
     *
     * @return list<array{id:string,category:string,icon:string,iconClass:string,title:string,desc:string,meta:string,href:string,unread:bool}>
     */
    private function buildHeaderNotifications(): array
    {
        $items = [];
        foreach (($_SESSION['recent_orders'] ?? []) as $ro) {
            $code = (string) ($ro['orderCode'] ?? '');
            if ($code === '') continue;
            $tot = number_format((int) ($ro['total'] ?? 0), 0, ',', '.') . ' ₫';
            $items[] = [
                'id' => 'ord-' . $code,
                'category' => 'order',
                'icon' => '📦',
                'iconClass' => 'shipping',
                'title' => 'Đơn hàng #' . $code . ' đã được ghi nhận',
                'desc' => 'Tổng thanh toán ' . $tot . '. Nhấn để xem chi tiết tiến độ xử lý đơn.',
                'meta' => 'Đơn hàng của bạn',
                'href' => '/checkout/success?code=' . rawurlencode($code),
                'unread' => true,
            ];
        }

        $items[] = [
            'id' => 'policy-freeship-250k',
            'category' => 'promo',
            'icon' => '🚚',
            'iconClass' => 'shipping',
            'title' => 'Miễn phí vận chuyển toàn quốc từ 250.000 ₫',
            'desc' => 'Tự động áp dụng tại giỏ hàng cho mọi khách đặt sách mà không cần nhập mã.',
            'meta' => 'Chính sách vận chuyển',
            'href' => '/books',
            'unread' => false,
        ];

        $items[] = [
            'id' => 'promo-flash-sale',
            'category' => 'promo',
            'icon' => '⚡',
            'iconClass' => 'flash',
            'title' => 'Ưu đãi Flash Sale Giờ Vàng mỗi ngày',
            'desc' => 'Tuyển chọn đầu sách kinh tế, văn học, kỹ năng và mô hình đang có giá ưu đãi.',
            'meta' => 'Khuyến mãi cửa hàng',
            'href' => '/books?sort=sale',
            'unread' => false,
        ];

        $items[] = [
            'id' => 'member-vouchers-club',
            'category' => 'system',
            'icon' => '🎟️',
            'iconClass' => 'promo',
            'title' => !empty($_SESSION['customer_email'])
                ? 'Kho mã ưu đãi thành viên của bạn đang sẵn sàng'
                : 'Đăng nhập thành viên để mở kho 43 mã ưu đãi',
            'desc' => 'Tích điểm Sách Xu 2% giá trị đơn và lưu địa chỉ giao sách cho các lần mua sau.',
            'meta' => 'Hội viên Sách Hay',
            'href' => !empty($_SESSION['customer_email']) ? '/account#vouchers' : '/account',
            'unread' => false,
        ];

        return $items;
    }

    private function seoMeta(string $view, string $title, array $data, string $reqPath, string $canonicalUrl): array
    {
        $baseUrl = Http::baseUrl();
        $defaultImage = Http::url('/media/hero-books.jpg');
        $description = 'Sách Hay — Nhà sách trực tuyến. Khám phá sách văn học, kỹ năng, kinh tế, manga và văn phòng phẩm chính hãng.';
        $robotsMeta = 'index, follow, max-image-preview:large, max-snippet:-1';
        $ogType = 'website';
        $ogImage = $defaultImage;
        $structuredData = [];
        $allowSpeculationRules = false;

        if ($view === 'books' && !empty($data['home'])) {
            $description = 'Nhà sách trực tuyến Sách Hay — Sách hay chọn lọc thuộc nhiều thể loại: Văn học, Kinh tế, Tâm lý - Kỹ năng, Manga - Comic, Thiếu nhi và Văn phòng phẩm chính hãng.';
            $allowSpeculationRules = true;
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BookStore',
                'name' => 'Nhà sách Sách Hay',
                'url' => $baseUrl . '/',
                'logo' => Http::url('/favicon.svg'),
                'image' => $defaultImage,
                'email' => 'mailto:nguyenthinhphuc294@gmail.com',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Phước Tân',
                    'addressLocality' => 'Biên Hòa',
                    'addressRegion' => 'Đồng Nai',
                    'addressCountry' => 'VN',
                ],
            ];
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'Sách Hay',
                'url' => $baseUrl . '/',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $baseUrl . '/books?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        } elseif ($view === 'books') {
            $isModelSection = !empty($data['isModelSection']);
            $q = trim((string) ($data['q'] ?? ''));
            $cat = trim((string) ($data['category'] ?? ''));
            $sort = trim((string) ($data['sort'] ?? ''));
            $total = (int) ($data['total'] ?? 0);
            if ($q !== '') {
                $robotsMeta = 'noindex, follow';
                $description = "Kết quả tìm kiếm \"$q\" tại Nhà sách Sách Hay: {$total} sản phẩm phù hợp.";
            } elseif ($sort === 'sale') {
                $description = $isModelSection
                    ? "Flash Sale Khu vực MÔ HÌNH tại Sách Hay — {$total} mô hình Gundam, Figure & đồ chơi lắp ráp ưu đãi chính hãng."
                    : "Flash Sale Giờ Vàng tại Sách Hay — {$total} tựa sách và văn phòng phẩm ưu đãi chính hãng, giao nhanh toàn quốc.";
            } elseif ($isModelSection) {
                $description = "Khu vực MÔ HÌNH chính hãng tại Sách Hay với {$total} mẫu Gundam Bandai, Anime Figure, Nendoroid, Keeppley & xe mô hình sưu tầm.";
            } elseif ($cat !== '') {
                $itemKind = ($cat === 'Văn Phòng Phẩm') ? 'sản phẩm' : 'tựa sách';
                $description = "Khám phá {$total} {$itemKind} thuộc danh mục {$cat} chính hãng tại Nhà sách Sách Hay — giao nhanh toàn quốc.";
            } else {
                $description = "Kho sách trực tuyến Sách Hay với {$total} đầu sách và văn phòng phẩm chính hãng đa dạng thể loại.";
            }
            $allowSpeculationRules = true;
            $crumbs = [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => Http::url('/')],
                $isModelSection
                    ? ['@type' => 'ListItem', 'position' => 2, 'name' => 'MÔ HÌNH', 'item' => Http::url('/mo-hinh')]
                    : ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tất cả sách', 'item' => Http::url('/books')],
            ];
            if ($cat !== '' && !$isModelSection) {
                $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $cat, 'item' => Http::url(Catalog::categoryUrl($cat))];
            }
            $structuredData[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
            $structuredData[] = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $title . ' | Sách Hay', 'description' => $description, 'url' => $canonicalUrl];
        } elseif ($view === 'book' && !empty($data['book'])) {
            $book = $data['book'];
            $details = is_array($data['details'] ?? null) ? $data['details'] : [];
            $author = trim((string) ($details['author'] ?? ''));
            $publisher = trim((string) ($details['publisher'] ?? ''));
            $isbn = trim((string) ($details['isbn'] ?? ''));
            $cat = trim((string) ($details['categoryName'] ?? ''));
            $rawDesc = trim(preg_replace('/\s+/u', ' ', (string) ($details['description'] ?? '')));
            $price = (int) ($book['price'] ?? 0);
            $priceText = number_format($price, 0, ',', '.') . 'đ';
            if ($rawDesc !== '') {
                $excerpt = mb_strlen($rawDesc, 'UTF-8') > 130 ? mb_substr($rawDesc, 0, 127, 'UTF-8') . '...' : $rawDesc;
                $description = $book['title'] . ($author !== '' ? " — $author" : '') . ". Giá $priceText tại Sách Hay. $excerpt";
            } else {
                $description = "Mua {$book['title']}" . ($author !== '' ? " của {$author}" : '') . ($cat !== '' ? " ({$cat})" : '') . " chính hãng giá {$priceText} tại Nhà sách Sách Hay.";
            }
            if (mb_strlen($description, 'UTF-8') > 165) {
                $description = mb_substr($description, 0, 162, 'UTF-8') . '...';
            }
            $ogType = 'book';
            $coverPath = (string) ($book['cover_path'] ?? '');
            $ogImage = $coverPath !== '' ? (preg_match('~^https?://~i', $coverPath) ? $coverPath : Http::url($coverPath)) : $defaultImage;
            $allowSpeculationRules = true;

            $crumbs = [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => Http::url('/')],
                $cat === Catalog::TOY_CATEGORY
                    ? ['@type' => 'ListItem', 'position' => 2, 'name' => 'MÔ HÌNH', 'item' => Http::url('/mo-hinh')]
                    : ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tất cả sách', 'item' => Http::url('/books')],
            ];
            $pos = 3;
            if ($cat !== '' && $cat !== Catalog::TOY_CATEGORY) {
                $crumbs[] = ['@type' => 'ListItem', 'position' => $pos++, 'name' => $cat, 'item' => Http::url(Catalog::categoryUrl($cat))];
            }
            $crumbs[] = ['@type' => 'ListItem', 'position' => $pos, 'name' => (string) $book['title'], 'item' => $canonicalUrl];
            $structuredData[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];

            $isNonBookSchema = ($cat === 'Mô Hình - Đồ Chơi' || $cat === 'Văn Phòng Phẩm');
            $bookSchema = [
                '@context' => 'https://schema.org',
                '@type' => $isNonBookSchema ? 'Product' : ['Book', 'Product'],
                'name' => (string) $book['title'],
                'url' => $canonicalUrl,
                'image' => $ogImage,
                'description' => $rawDesc !== '' ? $rawDesc : $description,
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'VND',
                    'price' => $price,
                    'availability' => ((int) ($book['stock'] ?? 0) > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url' => $canonicalUrl,
                    'seller' => ['@type' => 'Organization', 'name' => 'Sách Hay'],
                ],
            ];
            if (!$isNonBookSchema) $bookSchema['inLanguage'] = 'vi';
            if ($author !== '') $bookSchema[$isNonBookSchema ? 'brand' : 'author'] = ['@type' => $isNonBookSchema ? 'Brand' : 'Person', 'name' => $author];
            if ($publisher !== '' && !$isNonBookSchema) $bookSchema['publisher'] = ['@type' => 'Organization', 'name' => $publisher];
            if ($isbn !== '') $bookSchema[$isNonBookSchema ? 'sku' : 'isbn'] = $isbn;
            if (!empty($data['reviewsData']['count']) && (int) $data['reviewsData']['count'] > 0) {
                $bookSchema['aggregateRating'] = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => (string) $data['reviewsData']['average'],
                    'reviewCount' => (int) $data['reviewsData']['count'],
                    'bestRating' => '5',
                    'worstRating' => '1',
                ];
            }
            $structuredData[] = $bookSchema;
        } elseif ($view === 'manga-world' || str_starts_with($view, 'anime-')) {
            $description = 'Anime Lab — Vũ Trụ Manga Tương Tác Nhà sách Phúc Thịnh: One Piece Grand Line, Naruto Tiên Nhân Thuật, Đại Chiến Titan Shingeki, Đấu Trường Chọn Nhân Vật, Vô Lượng Không Xứ và đặt mua Manga NXB chính hãng.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/onepiece/img/about.jpg');
        } elseif ($view === 'hoi-sach-online') {
            $description = 'Hội Sách Online & Lễ Hội Giáng Sinh Phúc Thịnh: Không gian trang trí Noel ấm áp, Vòng Quay May Mắn 100% trúng voucher đến 100.000đ, Buffet Coupon và Flash Sale 4 khung giờ.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/media/hero-hoisach.webp');
        } elseif ($view === 'giang-sinh') {
            $description = 'Không gian Giáng Sinh An Lành Cùng Phúc Thịnh 2026: Gợi ý trang trí góc nhà Before & After, đồ chơi lắp ráp Giáng sinh JAKI-LK005, văn phòng phẩm gói quà, sách thiếu nhi & ngoại văn ưu đãi thật tới 25%.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/christmas/noel-banner.jpg');
        } elseif ($view === 'cafe-category') {
            $description = 'Thực đơn Café, Trà Sữa, Sinh Tố & Bánh Ngọt Nhà sách Phúc Thịnh: 27 món tươi mới, tùy chỉnh Size S/M/L, độ ngọt, mức đá, topping, phục vụ tận bàn Vườn Kính Tầng 6 hoặc mang đi.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/building/plates/floor-6-pastry.webp');
        } elseif ($view === 'about') {
            $description = 'Giới thiệu Nhà sách Sách Hay tại Phước Tân, Biên Hòa, Đồng Nai — không gian sách thật, hỗ trợ đặt hàng online, đổi trả 7 ngày và liên hệ trực tiếp.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/media/bookshop.webp');
        } else {
            $robotsMeta = 'noindex, nofollow';
        }

        return [
            'metaDescription' => $description,
            'robotsMeta' => $robotsMeta,
            'ogType' => $ogType,
            'ogImage' => $ogImage,
            'structuredData' => $structuredData,
            'allowSpeculationRules' => $allowSpeculationRules,
        ];
    }

    public function renderView(string $view, string $title, array $data = []): void
    {
        $csrf = $_SESSION['csrf'];
        $cspNonce = Http::cspNonce();
        $cartCount = count($_SESSION['cart'] ?? []);
        $email = $_SESSION['customer_email'] ?? '';
        $flash = $_SESSION['flash'] ?? '';
        $isAdmin = $this->admin;
        $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $canonicalUrl = Http::url($reqPath);
        $seo = $this->seoMeta($view, $title, $data, $reqPath, $canonicalUrl);
        $assets = $this->resolveAssets($view, $data);
        $pageStyles = $assets['styles'];
        $pageScripts = $assets['scripts'];
        $headerNotifs = in_array($view, ['admin', 'admin-menu-images'], true) ? [] : $this->buildHeaderNotifications();

        if (str_starts_with($seo['robotsMeta'], 'noindex')) {
            header('X-Robots-Tag: ' . $seo['robotsMeta']);
        }
        unset($_SESSION['flash']);
        extract($seo + $data, EXTR_SKIP);
        require __DIR__ . '/../Views/layout.php';
    }

    public function redirectTo(string $path, string $message = ''): never
    {
        if ($message !== '') $_SESSION['flash'] = $message;
        header('Location: ' . $path, true, 303);
        exit;
    }

    public function abortNotFound(): never
    {
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $quickCategories = [];
        $popularBooks = [];
        try {
            foreach (array_slice($this->catalog->categories(false), 0, 8) as $catName) {
                $quickCategories[] = [
                    'label' => (string) $catName,
                    'url' => Catalog::categoryUrl((string) $catName),
                ];
            }
            $popularBooks = array_slice(
                $this->catalog->browse('', '', 'popular', 1, ['perPage' => 4], false)['books'] ?? [],
                0,
                4
            );
        } catch (\Throwable) {
        }
        http_response_code(404);
        $this->renderView('404', 'Không tìm thấy trang', [
            'requestPath' => $requestPath,
            'quickCategories' => $quickCategories,
            'popularBooks' => $popularBooks,
        ]);
        exit;
    }
}
