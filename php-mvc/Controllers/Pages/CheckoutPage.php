<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/Models/CafeMenuStore.php';

final class CheckoutPage
{
    public function __construct(
        private Database $db,
        private Catalog $catalog,
        private Orders $orders,
        private PageController $controller
    ) {}

    public function items(bool $all = false): array
    {
        $items = [];
        $selected = ($all || !isset($_SESSION['selected_items'])) ? null : $_SESSION['selected_items'];
        foreach ($_SESSION['cart'] ?? [] as $id => $quantity) {
            if ($selected !== null && !in_array((string) $id, $selected, true)) {
                continue;
            }
            $items[] = ['bookId' => (string) $id, 'quantity' => (int) $quantity];
        }
        return $items;
    }

    public function showBasket(string $path): void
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

        $isCheckout = ($path === '/checkout');
        $items = $this->items(!$isCheckout);
        if ($isCheckout && empty($items)) {
            $this->controller->redirectTo('/cart', 'Vui lòng chọn ít nhất 1 sản phẩm để thanh toán.');
        }

        $bookIds = array_column($items, 'bookId');
        $booksById = [];
        $pureBookIds = [];
        $hasCafeItems = false;
        $onlyCafeItems = ($bookIds !== []);
        foreach ($bookIds as $bid) {
            if (CafeMenuStore::isCafeCartKey((string) $bid)) {
                $cafeRow = CafeMenuStore::resolveCartVariantAsBookRow($this->db, (string) $bid);
                if ($cafeRow !== null) {
                    $booksById[(string) $bid] = $cafeRow;
                    $hasCafeItems = true;
                }
            } else {
                $pureBookIds[] = (string) $bid;
                $onlyCafeItems = false;
            }
        }
        if ($pureBookIds !== []) {
            $placeholders = implode(',', array_fill(0, count($pureBookIds), '?'));
            foreach ($this->db->run("SELECT * FROM books WHERE active=1 AND id IN ($placeholders)", $pureBookIds)->fetchAll() as $bRow) {
                $booksById[(string) $bRow['id']] = $bRow;
            }
        }

        $lines = [];
        $selectedIds = $_SESSION['selected_items'] ?? array_map('strval', array_keys($_SESSION['cart'] ?? []));
        foreach ($items as $item) {
            $lines[] = $item + [
                'book' => $booksById[$item['bookId']] ?? null,
                'selected' => in_array((string) $item['bookId'], $selectedIds, true),
            ];
        }

        $vouchers = $this->db->run(
            "SELECT code, kind, value, minimum, cap, valid_until FROM vouchers WHERE active = 1 ORDER BY CASE WHEN kind = 'shipping' THEN 1 WHEN kind = 'percentage' THEN 2 ELSE 3 END, value DESC"
        )->fetchAll();

        $activeSubtotal = 0;
        foreach ($lines as $l) {
            if (!empty($l['book']) && ($isCheckout || !isset($l['selected']) || $l['selected'])) {
                $activeSubtotal += (int) $l['book']['price'] * (int) $l['quantity'];
            }
        }
        $freeshipSuggestions = (!$isCheckout && $activeSubtotal > 0 && $activeSubtotal < 250000)
            ? $this->catalog->freeshipSuggestions(250000 - $activeSubtotal, array_keys($_SESSION['cart'] ?? []), 4)
            : [];

        $customerId = $this->controller->customerId();
        $profile = $customerId !== null
            ? (new Accounts($this->db))->getProfile($customerId)
            : [
                'name' => $_SESSION['customer_name'] ?? '',
                'phone' => $_SESSION['customer_phone'] ?? '',
                'province' => $_SESSION['customer_province'] ?? '',
                'district' => $_SESSION['customer_district'] ?? '',
                'ward' => $_SESSION['customer_ward'] ?? '',
                'address' => $_SESSION['customer_address'] ?? '',
            ];

        $this->controller->renderView('basket', $isCheckout ? 'Thanh toán' : 'Giỏ hàng', [
            'lines' => $lines,
            'checkout' => $isCheckout,
            'checkoutItems' => $items,
            'purchase' => $_SESSION['purchase'] ?? null,
            'bankAvailable' => Orders::bank() !== null,
            'vouchers' => $vouchers,
            'freeshipSuggestions' => $freeshipSuggestions,
            'hasCafeItems' => $hasCafeItems,
            'onlyCafeItems' => $onlyCafeItems,
            'customerName' => $profile['name'] ?: ($_SESSION['customer_name'] ?? null),
            'customerPhone' => $profile['phone'] ?: ($_SESSION['customer_phone'] ?? null),
            'customerProvince' => $profile['province'] ?: ($_SESSION['customer_province'] ?? null),
            'customerDistrict' => $profile['district'] ?: ($_SESSION['customer_district'] ?? null),
            'customerWard' => $profile['ward'] ?: ($_SESSION['customer_ward'] ?? null),
            'customerAddress' => $profile['address'] ?: ($_SESSION['customer_address'] ?? null),
        ]);
    }

    public function showSuccess(): void
    {
        $code = trim((string) ($_GET['code'] ?? ''));
        $record = $this->orders->findByCodeForViewer($code, $this->controller->customerId(), (string) ($_SESSION['owner_key'] ?? ''));
        if (!$record) {
            $this->controller->redirectTo('/account', 'Bạn có thể tra cứu đơn hàng vừa đặt tại đây.');
        }
        $this->controller->renderView('checkout-success', 'Đặt hàng thành công #' . ($record['order']['orderCode'] ?? ''), [
            'orderRecord' => $record,
        ]);
    }

    public function submitCart(array $data): never
    {
        $action = (string) ($data['action'] ?? '');
        if ($action === 'add_cafe') {
            $variant = CafeMenuStore::createOrResolveCartVariant($this->db, $data);
            $cKey = $variant['cartKey'];
            $addQty = $variant['quantity'];
            if (!isset($_SESSION['cart'][$cKey]) && count($_SESSION['cart'] ?? []) >= 30) {
                Http::invalid('Giỏ hàng tối đa 30 dòng sản phẩm.');
            }
            $nextQty = min(99, (int) ($_SESSION['cart'][$cKey] ?? 0) + $addQty);
            $_SESSION['cart'][$cKey] = $nextQty;
            if (isset($_SESSION['selected_items']) && !in_array($cKey, $_SESSION['selected_items'], true)) {
                $_SESSION['selected_items'][] = $cKey;
            }
            unset($_SESSION['purchase']);
            $totalUnits = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            if ($isAjax) {
                Http::json([
                    'success' => true,
                    'cartKey' => $cKey,
                    'unitPrice' => $variant['unitPrice'],
                    'cartCount' => $totalUnits,
                    'message' => 'Đã thêm "' . $variant['baseTitle'] . '" (' . $variant['optionSummary'] . ') vào giỏ!',
                ]);
            }
            $this->controller->redirectTo('/cart', 'Đã thêm món Café Tầng 6 vào giỏ hàng.');
        }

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
            $this->controller->redirectTo('/cart', $added > 0 ? "Đã thêm {$added} cuốn trong bộ vào giỏ hàng." : '');
        }

        if (isset($data['selected']) && is_string($data['selected'])) {
            $_SESSION['selected_items'] = array_filter(array_map('trim', explode(',', $data['selected'])));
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
            $this->controller->redirectTo('/cart');
        }

        if ($action === 'add' && isset($_SESSION['selected_items']) && !in_array($id, $_SESSION['selected_items'], true)) {
            $_SESSION['selected_items'][] = $id;
        }

        $book = CafeMenuStore::isCafeCartKey($id)
            ? CafeMenuStore::resolveCartVariantAsBookRow($this->db, $id)
            : $this->catalog->book($id);
        if (!$book || $quantity > min(99, (int) $book['stock'])) Http::invalid('Số lượng vượt tồn kho hoặc món tạm hết.');
        if (!isset($_SESSION['cart'][$id]) && count($_SESSION['cart'] ?? []) >= 30) Http::invalid('Giỏ hàng tối đa 30 tựa sách.');
        $_SESSION['cart'][$id] = $quantity;
        unset($_SESSION['purchase']);

        if ($buyNow) {
            $this->controller->redirectTo('/checkout?selected=' . rawurlencode($id));
        }

        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($isAjax) {
            Http::json([
                'success' => true,
                'message' => 'Đã thêm "' . $book['title'] . '" vào giỏ hàng!',
                'cartCount' => count($_SESSION['cart'] ?? []),
                'bookId' => $id,
                'title' => $book['title'],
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
            $this->controller->redirectTo($target, 'Đã thêm vào giỏ hàng.');
        }

        $this->controller->redirectTo('/cart');
    }

    public function submitCheckout(array $data): never
    {
        $customerId = $this->controller->customerId();
        $ownerKey = (string) $_SESSION['owner_key'];

        // Backward-compatible support if a legacy two-step session purchase key is submitted
        if (($data['action'] ?? '') === 'place' && !empty($_SESSION['purchase']['key']) && !empty($_SESSION['purchase']['input'])) {
            $purchase = $_SESSION['purchase'];
            $key = (string) ($data['key'] ?? '');
            if (!hash_equals((string) $purchase['key'], $key)) {
                Http::invalid('Vui lòng kiểm tra lại đơn hàng trước khi đặt.');
            }
            [$placedRecord] = $this->orders->place($purchase['input'], $customerId, $key, $ownerKey);
            $this->finalizePlacedOrder($placedRecord, $purchase['input'], $customerId);
        }

        // Modern 1-Step Order Placement
        $items = $this->items();
        if (empty($items)) {
            $this->controller->redirectTo('/cart', 'Vui lòng chọn ít nhất 1 sản phẩm để đặt hàng.');
        }
        if (trim((string) ($data['voucherCode'] ?? '')) === '') {
            unset($data['voucherCode']);
        }
        $data['items'] = $items;
        $quote = $this->orders->quote(Orders::input($data, false), $customerId);
        $data['quoteVersion'] = $quote['quoteVersion'];
        $orderInput = Orders::input($data, true);

        $idempotencyKey = (isset($data['idempotency_key']) && is_string($data['idempotency_key']) && preg_match('/^[a-f0-9]{32,64}$/D', $data['idempotency_key']))
            ? $data['idempotency_key']
            : bin2hex(random_bytes(16));

        [$placedRecord] = $this->orders->place($orderInput, $customerId, $idempotencyKey, $ownerKey);
        $this->finalizePlacedOrder($placedRecord, $orderInput, $customerId);
    }

    private function finalizePlacedOrder(array $placedRecord, array $orderInput, ?string $customerId): never
    {
        foreach ($orderInput['items'] as $placedId => $_qty) {
            unset($_SESSION['cart'][$placedId]);
        }
        unset($_SESSION['purchase'], $_SESSION['selected_items']);

        // Persist delivery profile across sessions
        if ($customerId !== null) {
            (new Accounts($this->db))->updateProfile($customerId, [
                'name' => $orderInput['customerName'] ?? '',
                'phone' => $orderInput['phone'] ?? '',
                'province' => $orderInput['province'] ?? '',
                'district' => $orderInput['district'] ?? '',
                'ward' => $orderInput['ward'] ?? '',
                'address' => $orderInput['address'] ?? '',
            ]);
        } else {
            Accounts::hydrateProfileToSession([
                'full_name' => $orderInput['customerName'] ?? '',
                'phone' => $orderInput['phone'] ?? '',
                'province' => $orderInput['province'] ?? '',
                'district' => $orderInput['district'] ?? '',
                'ward' => $orderInput['ward'] ?? '',
                'address' => $orderInput['address'] ?? '',
            ]);
        }

        $orderCode = (string) ($placedRecord['order']['orderCode'] ?? '');
        $_SESSION['recent_orders'] ??= [];
        array_unshift($_SESSION['recent_orders'], [
            'orderCode' => $orderCode,
            'total' => (int) ($placedRecord['order']['total'] ?? 0),
            'status' => (string) ($placedRecord['order']['status'] ?? 'pending'),
            'createdAt' => gmdate(DATE_ATOM),
        ]);
        $_SESSION['recent_orders'] = array_slice($_SESSION['recent_orders'], 0, 5);

        $this->controller->redirectTo('/checkout/success?code=' . rawurlencode($orderCode), 'Đặt hàng thành công!');
    }
}
