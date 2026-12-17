<?php
declare(strict_types=1);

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

    public function dispatch(string $path, string $method): void
    {
        if (!in_array($method, ['GET','HEAD','POST'], true)) {
            header('Allow: GET, HEAD, POST');
            http_response_code(405);
            return;
        }
        $path = rtrim($path, '/') ?: '/';
        if ($path === '/admin') {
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
        header('Cache-Control: private, no-store');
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
            http_response_code($error->status);
            $back = in_array($path, ['/cart','/checkout','/admin','/account'], true) ? $path : ($path === '/contact' ? '/about' : '/');
            if ($path === '/admin' && $this->admin && in_array($_POST['action'] ?? null, ['remove', 'restore', 'purge', 'bulk'], true)) {
                $back = '/admin#books';
            }
            $this->render('message', 'Sách Hay', ['message'=>$error->getMessage(), 'back'=>$back]);
        }
    }

    private function show(string $path): void
    {
        $slugMap = Catalog::categorySlugMap();
        $slugCategory = null;
        if (preg_match('~^/danh-muc/([a-z0-9-]+)$~D', $path, $slugMatch)) {
            if ($slugMatch[1] === 'mo-hinh' || $slugMatch[1] === 'mo-hinh-do-choi') {
                $qs = $_GET;
                unset($qs['category']);
                header('Location: /mo-hinh' . ($qs ? '?' . http_build_query($qs) : ''), true, 302);
                return;
            }
            if (!isset($slugMap[$slugMatch[1]])) {
                $this->notFound();
            }
            $slugCategory = $slugMap[$slugMatch[1]];
        }
        $isModelSection = ($path === '/mo-hinh');
        if ($path === '/books' && $this->query('category', 160) === Catalog::TOY_CATEGORY) {
            $qs = $_GET;
            unset($qs['category']);
            header('Location: /mo-hinh' . ($qs ? '?' . http_build_query($qs) : ''), true, 302);
            return;
        }
        if ($path === '/' || $path === '/books' || $isModelSection || $slugCategory !== null) {
            $query = $this->query('q', 120);
            $category = $isModelSection ? Catalog::TOY_CATEGORY : ($slugCategory ?? $this->query('category', 160));
            $sort = $this->query('sort', 20);
            $home = $path === '/';
            $priceRange = $this->query('price', 20);
            $minRaw = $this->query('min_price', 12);
            $maxRaw = $this->query('max_price', 12);
            $minPrice = $minRaw !== '' && ctype_digit($minRaw) ? (int) $minRaw : null;
            $maxPrice = $maxRaw !== '' && ctype_digit($maxRaw) ? (int) $maxRaw : null;
            $presets = Catalog::pricePresets($isModelSection);
            if ($minPrice === null && $maxPrice === null && $priceRange !== '') {
                // Preserve links to the previous book ranges on the model page.
                $preset = $presets[$priceRange] ?? Catalog::pricePresets(false)[$priceRange] ?? null;
                if ($preset) {
                    [, $minPrice, $maxPrice] = $preset;
                    $presets[$priceRange] = $preset;
                } else {
                    $priceRange = '';
                }
            } else {
                $priceRange = '';
            }
            $discountOnly = $this->query('discount', 4) === '1';
            $inStockOnly = $this->query('in_stock', 4) === '1';
            $publisher = $this->query('publisher', 160);
            $authorFilter = $this->query('author', 120);
            $subtag = $this->query('subtag', 60);
            $collectionRaw = $this->query('collection', 30);
            $collectionPresets = Catalog::collectionPresets($isModelSection);
            $collection = isset($collectionPresets[$collectionRaw]) ? $collectionRaw : '';
            $perPageRaw = (int) $this->query('per_page', 4);
            $perPage = !$home ? (in_array($perPageRaw, [12, 16, 24, 36], true) ? $perPageRaw : 16) : 12;
            $excludeToysFromBooks = (!$home && !$isModelSection && $category === '' && $query === '');

            $extra = $home ? [] : [
                'minPrice' => $minPrice,
                'maxPrice' => $maxPrice,
                'discount' => $discountOnly,
                'inStock' => $inStockOnly,
                'publisher' => $publisher,
                'author' => $authorFilter,
                'subtag' => $subtag,
                'collection' => $collection,
                'perPage' => $perPage,
                'excludeCategory' => $excludeToysFromBooks ? Catalog::TOY_CATEGORY : '',
            ];
            $result = $this->catalog->browse($query, $category, $sort, $this->page(), $extra);
            $categories = $this->catalog->categories(true);
            $categoryCounts = $home ? [] : $this->catalog->categoryCounts(true);
            $catalogSummary = $home ? [] : $this->catalog->catalogSummary($category, $query, $extra, $sort);
            $showcase = !$home && $result['page'] === 1 && $result['total'] > 0
                && $query === '' && $sort === '' && $collection === '' && $subtag === ''
                && $minPrice === null && $maxPrice === null && !$discountOnly && !$inStockOnly
                && $publisher === '' && $authorFilter === '';
            $seriesPicks = ($isModelSection || ($showcase && $category === 'Manga - Comic'))
                ? $this->catalog->seriesSpotlights() : [];
            $homeShelves = [];
            $ranking = [];
            $ratingIds = array_column($result['books'], 'id');
            if ($home) {
                $ranking = array_slice($this->catalog->browse('', '', 'popular', 1, ['excludeCategory' => Catalog::TOY_CATEGORY])['books'], 0, 6);
                $homeShelves[] = ['title'=>'Flash Sale','style'=>'sale','params'=>['sort'=>'sale'],
                    'books'=>array_slice($this->catalog->browse('', '', 'sale', 1, ['excludeCategory' => Catalog::TOY_CATEGORY])['books'], 0, 5)];
                $homeShelves[] = ['title'=>'Sách bán chạy','style'=>'trending','params'=>['sort'=>'popular'],
                    'books'=>array_slice($ranking, 0, 5)];
                foreach (array_intersect(['Văn Học', 'Manga - Comic'], $categories) as $label) {
                    $homeShelves[] = ['title'=>$label,'style'=>'category','params'=>['category'=>$label],
                        'books'=>array_slice($this->catalog->browse('', $label)['books'], 0, 5)];
                }
                $modelShelfBooks = array_slice($this->catalog->browse('', Catalog::TOY_CATEGORY)['books'], 0, 5);
                if ($modelShelfBooks) {
                    $homeShelves[] = ['title'=>'Khu Vực MÔ HÌNH','style'=>'category','params'=>['category'=>Catalog::TOY_CATEGORY],
                        'books'=>$modelShelfBooks];
                }
                foreach ($homeShelves as $sh) {
                    $ratingIds = array_merge($ratingIds, array_column($sh['books'], 'id'));
                }
                $ratingIds = array_merge($ratingIds, array_column($ranking, 'id'));
            }
            $ratingMap = $this->catalog->ratingMap($ratingIds);
            $sectionSuffix = $isModelSection ? 'MÔ HÌNH' : 'Tất cả sách';
            $pageTitle = $home
                ? 'Nhà sách trực tuyến'
                : ($query !== ''
                    ? ('Tìm kiếm "' . $query . '" | ' . $sectionSuffix)
                    : ($authorFilter !== ''
                        ? ('Tác giả ' . $authorFilter . ' | ' . $sectionSuffix)
                        : ($collection !== ''
                            ? (trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $collectionPresets[$collection])) . ' | ' . $sectionSuffix)
                            : ($sort === 'sale'
                                ? ($isModelSection ? 'Mô hình đang giảm giá' : 'Đang giảm giá')
                                : ($isModelSection ? 'MÔ HÌNH' : ($category ? $category . ' | Tất cả sách' : 'Tất cả sách'))))));
            $this->render('books', $pageTitle,
                $result + compact('home','isModelSection','category','sort','categories','homeShelves','ranking','categoryCounts','catalogSummary','showcase','seriesPicks','collectionPresets','presets','priceRange','minPrice','maxPrice','discountOnly','inStockOnly','publisher','authorFilter','subtag','collection','perPage','ratingMap') + ['q'=>$query]);
            return;
        }
        if (preg_match('~^/books/([a-zA-Z0-9_-]{1,80})$~D', $path, $match)) {
            $book = $this->catalog->book($match[1]);
            if (!$book) $this->notFound();
            $details = Catalog::details($book);
            $relatedBooks = $this->catalog->related((string)($details['categoryName'] ?? ''), $book['id'], 5);
            $seriesData = $this->catalog->sameSeries((string)$book['title'], (string)($details['categoryName'] ?? ''), $book['id'], 6);
            $reviewsData = $this->catalog->bookReviews($book['id']);
            $allCardIds = array_merge([$book['id']], array_column($relatedBooks, 'id'), array_column($seriesData['books'], 'id'));
            $ratingMap = $this->catalog->ratingMap($allCardIds);
            $promoVouchers = $this->db->run(
                "SELECT code, kind, value, minimum, cap FROM vouchers WHERE active=1 ORDER BY CASE WHEN kind='shipping' THEN 1 WHEN kind='percentage' THEN 2 ELSE 3 END, value DESC LIMIT 4"
            )->fetchAll();
            $this->render('book', $book['title'], [
                'book' => $book,
                'details' => $details,
                'relatedBooks' => $relatedBooks,
                'seriesBooks' => $seriesData['books'],
                'seriesTitle' => $seriesData['seriesTitle'],
                'reviewsData' => $reviewsData,
                'ratingMap' => $ratingMap,
                'promoVouchers' => $promoVouchers,
                'customerEmail' => $_SESSION['customer_email'] ?? '',
            ]);
            return;
        }
        switch ($path) {
            case '/about':
            case '/contact':
                $this->render('about', 'Về chúng tôi & Liên hệ');
                break;
            case '/giang-sinh':
                require_once dirname(__DIR__) . '/Models/ChristmasCampaign.php';
                $this->render(
                    'giang-sinh',
                    'Giáng Sinh An Lành Cùng Phúc Thịnh — Trang Trí Noel & Quà Tặng Sách',
                    ChristmasCampaign::build($this->catalog, $this->db)
                );
                break;
            case '/wishlist':
                $savedIds = $this->customer !== null ? $this->catalog->getWishlistIds($this->customer) : [];
                $wishlistBooks = $savedIds !== [] ? $this->catalog->byIds($savedIds) : [];
                $this->render('wishlist', 'Sách yêu thích', [
                    'wishlistBooks' => $wishlistBooks,
                ]);
                break;
            case '/cart':
            case '/checkout':
                $this->basket($path);
                break;
            case '/account':
            case '/orders':
                $orders = $this->orders->customerOrders($this->customer, $_SESSION['owner_key']);
                $vouchers = $this->db->run("SELECT code, kind, value, minimum, cap, valid_until FROM vouchers WHERE active = 1 ORDER BY CASE WHEN kind = 'shipping' THEN 1 WHEN kind = 'percentage' THEN 2 ELSE 3 END, value DESC")->fetchAll();
                $totalSpent = 0;
                $completedCount = 0;
                foreach ($orders as $rec) {
                    $st = $rec['order']['status'] ?? '';
                    if ($st === 'completed' || ($rec['payment']['status'] ?? '') === 'paid') {
                        $totalSpent += (int) ($rec['order']['total'] ?? 0);
                        $completedCount++;
                    }
                }
                $points = 150 + (int) floor($totalSpent / 5000);
                $this->render('account', 'Tài Khoản & Đơn Hàng', [
                    'orders' => $orders,
                    'isAdmin' => $this->admin,
                    'vouchers' => $vouchers,
                    'totalSpent' => $totalSpent,
                    'completedCount' => $completedCount,
                    'points' => $points,
                    'customerName' => $_SESSION['customer_name'] ?? null,
                    'customerPhone' => $_SESSION['customer_phone'] ?? null,
                    'customerAddress' => $_SESSION['customer_address'] ?? null,
                ]);
                break;
            case '/admin':
                if (!$this->admin) {
                    $this->render('admin-login', 'Đăng nhập quản trị');
                    return;
                }
                $page = $this->page();
                $this->render('admin', 'Quản trị Sách Hay', $this->orders->adminOrders($page) + [
                    'inventory'=>$this->catalog->listForAdmin(), 'page'=>$page,
                    'stats'=>$this->db->one("SELECT COUNT(*) AS total,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='pending' THEN 1 ELSE 0 END) AS pending,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' THEN total ELSE 0 END) AS revenue,
                        SUM(CASE WHEN json_extract(payload,'$.order.status') IN ('pending','confirmed','processing','shipping') THEN total ELSE 0 END) AS pendingRevenue,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='COD' THEN total ELSE 0 END) AS codRevenue,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='BANK_TRANSFER' THEN total ELSE 0 END) AS bankRevenue,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='STORE_PICKUP' THEN total ELSE 0 END) AS storeRevenue,
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' THEN 1 ELSE 0 END) AS completedCount FROM orders"),
                    'revenueDaily'=>$this->db->run("SELECT substr(created_at, 1, 10) as day, 
                        SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' THEN total ELSE 0 END) as revenue,
                        COUNT(*) as orderCount
                        FROM orders GROUP BY substr(created_at, 1, 10) ORDER BY day ASC LIMIT 14")->fetchAll(),
                    'revenueOrders'=>$this->db->run("SELECT id, order_code, payment_method, total, payload, payment_status, paid_at, created_at 
                        FROM orders ORDER BY created_at DESC LIMIT 100")->fetchAll(),
                    'contacts'=>$this->db->run('SELECT name,email,message,created_at FROM contacts ORDER BY created_at DESC LIMIT 20')->fetchAll(),
                    'vouchers'=>$this->db->run("SELECT code, value, kind, used, max_uses, valid_until, minimum, cap, active FROM vouchers ORDER BY CASE WHEN kind='shipping' THEN 1 WHEN kind='percentage' THEN 2 ELSE 3 END, value DESC")->fetchAll(),
                ]);
                break;
            default:
                $this->notFound();
        }
    }

    private function submit(string $path): never
    {
        $data = $_POST;
        $action = $data['action'] ?? '';
        $accounts = new Accounts($this->db);
        switch ($path) {
            case '/cart':
                if ($action === 'add_batch') {
                    $bookIds = is_array($data['books'] ?? null) ? array_slice($data['books'], 0, 12) : [];
                    $added = 0;
                    foreach ($bookIds as $rawBid) {
                        if (!is_string($rawBid) || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $rawBid)) continue;
                        $bRow = $this->catalog->book($rawBid);
                        if (!$bRow || (int) $bRow['stock'] < 1) continue;
                        $nextQty = min(min(99, (int) $bRow['stock']), ($_SESSION['cart'][$rawBid] ?? 0) + 1);
                        if (!isset($_SESSION['cart'][$rawBid]) && count($_SESSION['cart'] ?? []) >= 30) break;
                        $_SESSION['cart'][$rawBid] = $nextQty;
                        if (isset($_SESSION['selected_items']) && !in_array($rawBid, $_SESSION['selected_items'], true)) {
                            $_SESSION['selected_items'][] = $rawBid;
                        }
                        $added++;
                    }
                    unset($_SESSION['purchase']);
                    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                        || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
                    if ($isAjax) {
                        Http::json([
                            'success' => $added > 0,
                            'addedCount' => $added,
                            'cartCount' => count($_SESSION['cart'] ?? []),
                            'message' => $added > 0 ? "Đã thêm {$added} cuốn trong bộ vào giỏ hàng!" : 'Không thể thêm sản phẩm vào giỏ hàng.',
                        ]);
                    }
                    $this->redirect('/cart', $added > 0 ? "Đã thêm {$added} cuốn trong bộ vào giỏ hàng." : '');
                }
                if (isset($data['selected']) && is_string($data['selected'])) {
                    $selArr = array_filter(array_map('trim', explode(',', $data['selected'])));
                    $_SESSION['selected_items'] = $selArr;
                }
                $id = Http::text($data['book'] ?? null, 80);
                $quantity = $action === 'remove' ? 0 : filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 0 || $quantity > 99) Http::invalid('Số lượng phải từ 0 đến 99.');
                $buyNow = $action === 'add' && ($data['buy_now'] ?? '') === '1';
                if ($buyNow && $quantity < 1) Http::invalid('Vui lòng chọn số lượng.');
                if ($action === 'add' && !$buyNow) $quantity += $_SESSION['cart'][$id] ?? 0;
                if ($quantity === 0) {
                    unset($_SESSION['cart'][$id], $_SESSION['purchase']);
                    if (isset($_SESSION['selected_items'])) {
                        $_SESSION['selected_items'] = array_values(array_diff($_SESSION['selected_items'], [$id]));
                    }
                    $this->redirect('/cart');
                }
                if ($action === 'add' && isset($_SESSION['selected_items'])) {
                    if (!in_array($id, $_SESSION['selected_items'], true)) {
                        $_SESSION['selected_items'][] = $id;
                    }
                }
                $book = $this->catalog->book($id);
                if (!$book || $quantity > min(99, $book['stock'])) Http::invalid('Số lượng vượt tồn kho.');
                if (!isset($_SESSION['cart'][$id]) && count($_SESSION['cart'] ?? []) >= 30) Http::invalid('Giỏ hàng tối đa 30 tựa sách.');
                                $_SESSION['cart'][$id] = $quantity;
                unset($_SESSION['purchase']);
                if ($buyNow) $this->redirect('/checkout?selected=' . rawurlencode($id));
                $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                    || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
                if ($isAjax) {
                    Http::json([
                        'success' => true,
                        'message' => 'Đã thêm "' . $book['title'] . '" vào giỏ hàng!',
                        'cartCount' => count($_SESSION['cart'] ?? []),
                        'bookId' => $id,
                        'title' => $book['title']
                    ]);
                }
                if ($action === 'add') {
                    $referer = $_SERVER['HTTP_REFERER'] ?? '';
                    $target = '/books';
                    if ($referer !== '') {
                        $refHost = (string) (parse_url($referer, PHP_URL_HOST) ?? '');
                        $refPort = parse_url($referer, PHP_URL_PORT);
                        $refAuthority = $refPort ? ($refHost . ':' . $refPort) : $refHost;
                        $reqHost = Http::requestHost();
                        if ($refHost === '' || ($reqHost !== '' && strcasecmp($refAuthority, $reqHost) === 0)) {
                            $refPath = (string) (parse_url($referer, PHP_URL_PATH) ?: '/');
                            $refQuery = (string) (parse_url($referer, PHP_URL_QUERY) ?? '');
                            if (str_starts_with($refPath, '/') && !str_starts_with($refPath, '//') && !str_contains($refPath, '/cart')) {
                                $target = $refPath . ($refQuery !== '' ? ('?' . $refQuery) : '');
                            }
                        }
                    }
                    $this->redirect($target, 'Đã thêm vào giỏ hàng.');
                }
                $this->redirect('/cart');
            case '/checkout':
                $this->checkout($data);
            case '/account':
                if ($action === 'login' || $action === 'register') {
                    $accounts->authenticate($action, $data);
                } elseif ($action === 'logout') {
                    unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name'], $_SESSION['customer_phone'], $_SESSION['customer_address'], $_SESSION['expires'], $_SESSION['purchase']);
                    if (!session_regenerate_id(true)) throw new RuntimeException('Cannot regenerate session');
                } elseif ($action === 'cancel') {
                    $this->orders->updateStatus(Http::text($data['id'] ?? null, 32), 'cancelled', true, $this->customer, $_SESSION['owner_key']);
                } elseif ($action === 'update_profile') {
                    if (!$this->customer) Http::invalid('Vui lòng đăng nhập.');
                    $_SESSION['customer_name'] = Http::text($data['name'] ?? null, 100);
                    $_SESSION['customer_phone'] = Http::text($data['phone'] ?? null, 15);
                    $_SESSION['customer_address'] = Http::text($data['address'] ?? null, 255);
                    $this->redirect('/account#profile', 'Cập nhật thông tin thành công!');
                } elseif ($action === 'change_password') {
                    if (!$this->customer) Http::invalid('Vui lòng đăng nhập.');
                    $oldPass = $data['old_password'] ?? '';
                    $newPass = $data['new_password'] ?? '';
                    $confirmPass = $data['confirm_password'] ?? '';
                    if (!is_string($newPass) || mb_strlen($newPass) < 6 || mb_strlen($newPass) > 128) {
                        Http::invalid('Mật khẩu mới phải từ 6 đến 128 ký tự.');
                    }
                    if ($newPass !== $confirmPass) {
                        Http::invalid('Xác nhận mật khẩu mới không khớp.');
                    }
                    $user = $this->db->one('SELECT * FROM customers WHERE id=?', [$this->customer]);
                    if (!$user || !password_verify(hash('sha256', (string)$oldPass), $user['password_hash'])) {
                        Http::invalid('Mật khẩu hiện tại không chính xác.');
                    }
                    $newHash = password_hash(hash('sha256', $newPass), PASSWORD_DEFAULT);
                    $this->db->run('UPDATE customers SET password_hash=? WHERE id=?', [$newHash, $this->customer]);
                    $this->redirect('/account#security', 'Đổi mật khẩu bảo mật thành công!');
                } else {
                    Http::invalid();
                }
                unset($_SESSION['purchase']);
                $this->redirect('/account');
            case '/newsletter':
                $email = Http::email($data['email'] ?? null);
                $accounts->limit('newsletter', 600, 5);
                $this->db->run('INSERT INTO newsletter_subscribers VALUES(?,?) ON CONFLICT(email) DO NOTHING', [$email, gmdate(DATE_ATOM)]);
                $this->redirect('/', 'Đã đăng ký nhận bản tin. Cảm ơn bạn.');
            case '/contact':
                $accounts->limit('contact', 600, 5);
                $this->db->run('INSERT INTO contacts VALUES(?,?,?,?,?)', [bin2hex(random_bytes(16)),
                    Http::text($data['name'] ?? null, 100, 2), Http::email($data['email'] ?? null),
                    Http::text($data['message'] ?? null, 2000, 10), gmdate(DATE_ATOM)]);
                $this->redirect('/about', 'Đã gửi tin nhắn. Cảm ơn bạn.');
            case '/admin':
                if (!$this->admin) throw new ApiError(403, 'ADMIN_REQUIRED', 'Vui lòng đăng nhập quản trị.');
                $this->manage($action, $data);
                $frag = in_array($action, ['save_voucher', 'delete_voucher'], true) ? '#vouchers' : ($action === 'order' ? '#orders' : '#books');
                $this->redirect('/admin' . $frag, 'Đã cập nhật dữ liệu thành công!');
            default:
                $this->notFound();
        }
    }

    private function items(bool $all = false): array
    {
        $items = [];
        $selected = ($all || !isset($_SESSION['selected_items'])) ? null : $_SESSION['selected_items'];
        foreach ($_SESSION['cart'] ?? [] as $id => $quantity) {
            if ($selected !== null && !in_array((string)$id, $selected, true)) {
                continue;
            }
            $items[] = ['bookId'=>(string) $id,'quantity'=>$quantity];
        }
        return $items;
    }

    private function basket(string $path): void
    {
        if (isset($_GET['voucher']) && is_string($_GET['voucher'])) {
            $vCode = strtoupper(trim($_GET['voucher']));
            if (!isset($_SESSION['purchase'])) {
                $_SESSION['purchase'] = ['input' => []];
            }
            $_SESSION['purchase']['input']['voucherCode'] = $vCode;
        }
        if (isset($_GET['selected']) && is_string($_GET['selected'])) {
            $rawSel = trim($_GET['selected']);
            $_SESSION['selected_items'] = ($rawSel === '') ? [] : array_values(array_filter(array_map('trim', explode(',', $rawSel))));
        }
        if (isset($_SESSION['selected_items']) && is_array($_SESSION['selected_items'])) {
            $cartKeys = array_map('strval', array_keys($_SESSION['cart'] ?? []));
            $_SESSION['selected_items'] = array_values(array_intersect($_SESSION['selected_items'], $cartKeys));
        }
        $isCheckout = $path === '/checkout';
        $items = $this->items(!$isCheckout); // /cart shows all items, /checkout shows selected
        if ($isCheckout && empty($items)) {
            $this->redirect('/cart', 'Vui lòng chọn ít nhất 1 sản phẩm để thanh toán.');
        }
        $lines = [];
        $selectedIds = $_SESSION['selected_items'] ?? array_map('strval', array_keys($_SESSION['cart'] ?? []));
        foreach ($items as $item) {
            $lines[] = $item + [
                'book' => $this->catalog->book($item['bookId']),
                'selected' => in_array((string)$item['bookId'], $selectedIds, true),
            ];
        }
        $vouchers = $this->db->run("SELECT code, kind, value, minimum, cap, valid_until FROM vouchers WHERE active = 1 ORDER BY CASE WHEN kind = 'shipping' THEN 1 WHEN kind = 'percentage' THEN 2 ELSE 3 END, value DESC")->fetchAll();
        $activeSubtotal = 0;
        foreach ($lines as $l) {
            if (!empty($l['book']) && ($isCheckout || !isset($l['selected']) || $l['selected'])) {
                $activeSubtotal += (int) $l['book']['price'] * (int) $l['quantity'];
            }
        }
        $freeshipSuggestions = (!$isCheckout && $activeSubtotal > 0 && $activeSubtotal < 250000)
            ? $this->catalog->freeshipSuggestions(250000 - $activeSubtotal, array_keys($_SESSION['cart'] ?? []), 4)
            : [];
        $this->render('basket', $isCheckout ? 'Thanh toán' : 'Giỏ hàng', [
            'lines'=>$lines, 'checkout'=>$isCheckout, 'purchase'=>$_SESSION['purchase'] ?? null,
            'bankAvailable'=>Orders::bank() !== null,
            'vouchers'=>$vouchers,
            'freeshipSuggestions'=>$freeshipSuggestions,
            'customerName'=>$_SESSION['customer_name'] ?? null,
            'customerPhone'=>$_SESSION['customer_phone'] ?? null,
            'customerAddress'=>$_SESSION['customer_address'] ?? null,
        ]);
    }

    private function checkout(array $data): never
    {
        $items = $this->items();
        if (($data['action'] ?? '') === 'place') {
            $purchase = $_SESSION['purchase'] ?? null;
            $key = $data['key'] ?? null;
            if (!$purchase || !is_string($key) || !hash_equals($purchase['key'], $key)) {
                Http::invalid('Vui lòng kiểm tra lại đơn hàng trước khi đặt.');
            }
            $this->orders->place($purchase['input'], $this->customer, $key, $_SESSION['owner_key']);
            foreach ($purchase['input']['items'] as $placedId => $placedQty) {
                unset($_SESSION['cart'][$placedId]);
            }
            unset($_SESSION['purchase'], $_SESSION['selected_items']);
            $this->redirect('/orders', 'Đã tạo đơn hàng.');
        }
        unset($_SESSION['purchase']);
        if (($data['voucherCode'] ?? '') === '') unset($data['voucherCode']);
        $data['items'] = $items;
        $quote = $this->orders->quote(Orders::input($data, false), $this->customer);
        $data['quoteVersion'] = $quote['quoteVersion'];
        $_SESSION['purchase'] = [
            'input'=>Orders::input($data, true),'quote'=>$quote,'key'=>bin2hex(random_bytes(16)),
        ];
        $this->redirect('/checkout');
    }

    private function manage(mixed $action, array $data): void
    {
        if ($action === 'order') {
            $this->orders->updateStatus(Http::text($data['id'] ?? null, 32), Http::text($data['status'] ?? null, 16));
            return;
        }
        if (in_array($action, ['remove', 'restore', 'purge'], true)) {
            $id = Http::text($data['id'] ?? null, 80);
            if ($action === 'purge') {
                if (($data['confirm'] ?? null) !== 'purge') Http::invalid('Vui lòng xác nhận xóa vĩnh viễn.');
                $this->catalog->purge($id);
                $this->redirect('/admin#books', 'Đã xóa vĩnh viễn sản phẩm.');
            }
            if ($action === 'restore') {
                $this->catalog->restore($id);
                $this->redirect('/admin#books', 'Đã khôi phục sản phẩm.');
            }
            $this->catalog->remove($id);
            $this->redirect('/admin#books', 'Đã ẩn sản phẩm.');
        }
        if ($action === 'bulk') {
            $operation = Http::text($data['operation'] ?? null, 16);
            $ids = $data['ids'] ?? null;
            if (!is_array($ids)) Http::invalid();
            $this->catalog->changeVisibility($operation, $ids);
            $count = count($ids);
            $verb = $operation === 'remove' ? 'ẩn' : 'khôi phục';
            $this->redirect('/admin#books', "Đã $verb $count/$count sản phẩm.");
        }
        if ($action === 'save_voucher') {
            $code = strtoupper(trim(Http::text($data['code'] ?? null, 40)));
            $kind = Http::text($data['kind'] ?? null, 20);
            $value = (int) ($data['value'] ?? 0);
            $minimum = (int) ($data['minimum'] ?? 0);
            $cap = !empty($data['cap']) ? (int) $data['cap'] : null;
            $maxUses = (int) ($data['max_uses'] ?? 1000);
            $validUntil = !empty($data['valid_until']) ? strtotime($data['valid_until']) : (time() + 365 * 86400);
            $now = time();

            $this->db->run("INSERT INTO vouchers(code, kind, value, minimum, cap, valid_from, valid_until, max_uses, max_per_user) 
                VALUES(?, ?, ?, ?, ?, ?, ?, ?, 1)
                ON CONFLICT(code) DO UPDATE SET kind=excluded.kind, value=excluded.value, minimum=excluded.minimum, 
                    cap=excluded.cap, valid_until=excluded.valid_until, max_uses=excluded.max_uses",
                [$code, $kind, $value, $minimum, $cap, $now, $validUntil, $maxUses]);
            return;
        }
        if ($action === 'delete_voucher') {
            $code = strtoupper(trim(Http::text($data['code'] ?? null, 40)));
            $this->db->run("DELETE FROM vouchers WHERE code=?", [$code]);
            return;
        }
        if ($action !== 'save') Http::invalid();
        $id = ($data['id'] ?? '') === '' ? null : Http::text($data['id'], 80);
        foreach (['price','originalPrice','stock','expectedStock'] as $key) {
            if (isset($data[$key])) $data[$key] = filter_var($data[$key], FILTER_VALIDATE_INT);
        }
        $data['categoryName'] = Http::text($data['categoryName'] ?? null, 160);
        $data['categoryId'] = 'cat-' . substr(hash('sha256', mb_strtolower($data['categoryName'])), 0, 16);
        $file = $_FILES['cover'] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 12 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
                Http::invalid('Ảnh bìa tải lên không hợp lệ.');
            }
            $bytes = file_get_contents($file['tmp_name']);
            $size = $bytes === false ? false : @getimagesizefromstring($bytes);
            if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
                || $size[0] > 4096 || $size[1] > 4096) Http::invalid('Hãy chọn ảnh JPG, PNG hoặc WebP tối đa 4096 px mỗi chiều.');
            $image = @imagecreatefromstring($bytes);
            if (!$image) Http::invalid('Không đọc được ảnh bìa.');
            $scaled = $size[0] >= $size[1] ? imagescale($image, min(900, $size[0]))
                : imagescale($image, max(1, (int) round($size[0] * min(1, 900 / $size[1]))));
            if (!$scaled) Http::invalid('Không xử lý được ảnh bìa.');
            ob_start();
            imagejpeg($scaled, null, 82);
            $data['cover'] = base64_encode(ob_get_clean());
        }
        $this->catalog->save($id, $data);
    }

    private function query(string $key, int $max): string
    {
        return is_string($_GET[$key] ?? null) ? mb_substr(trim($_GET[$key]), 0, $max) : '';
    }

    private function page(): int
    {
        return max(1, min(10000, (int) $this->query('page', 6)));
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
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbs,
            ];
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $title . ' | Sách Hay',
                'description' => $description,
                'url' => $canonicalUrl,
            ];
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
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbs,
            ];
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
                    'seller' => [
                        '@type' => 'Organization',
                        'name' => 'Sách Hay',
                    ],
                ],
            ];
            if (!$isNonBookSchema) {
                $bookSchema['inLanguage'] = 'vi';
            }
            if ($author !== '') {
                $bookSchema[$isNonBookSchema ? 'brand' : 'author'] = ['@type' => $isNonBookSchema ? 'Brand' : 'Person', 'name' => $author];
            }
            if ($publisher !== '' && !$isNonBookSchema) {
                $bookSchema['publisher'] = ['@type' => 'Organization', 'name' => $publisher];
            }
            if ($isbn !== '') {
                $bookSchema[$isNonBookSchema ? 'sku' : 'isbn'] = $isbn;
            }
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
        } elseif ($view === 'giang-sinh') {
            $description = 'Không gian Giáng Sinh An Lành Cùng Phúc Thịnh 2026: Gợi ý trang trí góc nhà Before & After, đồ chơi lắp ráp Giáng sinh JAKI-LK005, văn phòng phẩm gói quà, sách thiếu nhi & ngoại văn ưu đãi thật tới 25%.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/christmas/noel-banner.jpg');
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => 'Giáng Sinh An Lành Cùng Phúc Thịnh',
                'description' => $description,
                'url' => $canonicalUrl,
                'image' => $ogImage,
                'isPartOf' => ['@id' => Http::url('/') . '#website'],
            ];
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => Http::url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Giáng Sinh Phúc Thịnh', 'item' => $canonicalUrl],
                ],
            ];
        } elseif ($view === 'about') {
            $description = 'Giới thiệu Nhà sách Sách Hay tại Phước Tân, Biên Hòa, Đồng Nai — không gian sách thật, hỗ trợ đặt hàng online, đổi trả 7 ngày và liên hệ trực tiếp.';
            $allowSpeculationRules = true;
            $ogImage = Http::url('/media/bookshop.webp');
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => Http::url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Về chúng tôi & Liên hệ', 'item' => $canonicalUrl],
                ],
            ];
            $structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BookStore',
                'name' => 'Nhà sách Sách Hay',
                'url' => $baseUrl . '/',
                'image' => $ogImage,
                'email' => 'mailto:nguyenthinhphuc294@gmail.com',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Phước Tân',
                    'addressLocality' => 'Biên Hòa',
                    'addressRegion' => 'Đồng Nai',
                    'addressCountry' => 'VN',
                ],
            ];
        } else {
            $robotsMeta = 'noindex, nofollow';
            if ($view === 'basket') {
                $description = 'Giỏ hàng và bước xác nhận đặt hàng tại Nhà sách Sách Hay.';
            } elseif ($view === 'account') {
                $description = 'Quản lý tài khoản, đơn hàng và mã ưu đãi cá nhân tại Sách Hay.';
            } elseif ($view === 'admin' || $view === 'admin-login') {
                $description = 'Cổng quản trị cửa hàng Sách Hay.';
            }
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

    private function render(string $view, string $title, array $data = []): void
    {
        $csrf = $_SESSION['csrf'];
        $cartCount = count($_SESSION['cart'] ?? []);
        $email = $_SESSION['customer_email'] ?? '';
        $flash = $_SESSION['flash'] ?? '';
        $isAdmin = $this->admin;
        $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $canonicalUrl = Http::url($reqPath);
        $seo = $this->seoMeta($view, $title, $data, $reqPath, $canonicalUrl);
        if (str_starts_with($seo['robotsMeta'], 'noindex')) {
            header('X-Robots-Tag: ' . $seo['robotsMeta']);
        }
        unset($_SESSION['flash']);
        extract($seo + $data, EXTR_SKIP);
        require __DIR__ . '/../Views/layout.php';
    }

    private function redirect(string $path, string $message = ''): never
    {
        if ($message !== '') $_SESSION['flash'] = $message;
        header('Location: ' . $path, true, 303);
        exit;
    }

    private function notFound(): never
    {
        throw new ApiError(404, 'NOT_FOUND', 'Không tìm thấy trang.');
    }
}
