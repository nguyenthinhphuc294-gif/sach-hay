<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/Models/CafeMenuStore.php';
require_once dirname(__DIR__, 2) . '/Models/CafeMenuImageCurator.php';

final class AdminPage
{
    public function __construct(
        private Database $db,
        private Catalog $catalog,
        private Orders $orders,
        private PageController $controller
    ) {}

    public function showDashboard(): void
    {
        if (!$this->controller->isAdmin()) {
            $this->controller->renderView('admin-login', 'Đăng nhập quản trị');
            return;
        }

        $page = $this->controller->pageParam();
        $orderFilters = [
            'q' => $this->controller->queryParam('order_q', 120),
            'status' => $this->controller->queryParam('order_status', 20),
            'paymentMethod' => $this->controller->queryParam('order_pm', 20),
            'dateFrom' => $this->controller->queryParam('date_from', 10),
            'dateTo' => $this->controller->queryParam('date_to', 10),
        ];
        if ($orderFilters['status'] === 'all') {
            $orderFilters['status'] = '';
        }

        $mode = $this->controller->queryParam('demo', 16);
        $demo = $mode === 'revenue'
            || ($mode === '' && !$this->db->one('SELECT 1 FROM orders LIMIT 1'));
        $report = $demo ? require dirname(__DIR__, 2) . '/Models/demo-revenue.php' : [];
        $ordersResult = $demo
            ? $this->demoPage($report['demoOrders'], $orderFilters, $page)
            : $this->orders->adminOrdersFiltered($orderFilters, $page, 20);
        $revenueWindow = self::aggregateRevenueWindow($this->db);

        $this->controller->renderView('admin', 'Quản trị Sách Hay', $report + $ordersResult + [
            'demoRevenue' => $demo,
            'inventory' => $this->catalog->listForAdmin(),
            'page' => $ordersResult['orderPage'],
            'orderFilters' => $orderFilters,
            'stats' => $this->db->one("SELECT COUNT(*) AS total,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' THEN total ELSE 0 END) AS revenue,
                SUM(CASE WHEN json_extract(payload,'$.order.status') IN ('pending','confirmed','processing','shipping') THEN total ELSE 0 END) AS pendingRevenue,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='COD' THEN total ELSE 0 END) AS codRevenue,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='BANK_TRANSFER' THEN total ELSE 0 END) AS bankRevenue,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' AND payment_method='STORE_PICKUP' THEN total ELSE 0 END) AS storeRevenue,
                SUM(CASE WHEN json_extract(payload,'$.order.status')='completed' THEN 1 ELSE 0 END) AS completedCount FROM orders"),
            'revenueDaily' => $revenueWindow['revenueDaily'],
            'revenueOrders' => $this->db->run("SELECT id, order_code, payment_method, total, payload, payment_status, paid_at, created_at
                FROM orders ORDER BY created_at DESC LIMIT 100")->fetchAll(),
            'contacts' => $this->db->run('SELECT name,email,message,created_at FROM contacts ORDER BY created_at DESC LIMIT 20')->fetchAll(),
            'vouchers' => $this->db->run("SELECT code, value, kind, used, max_uses, valid_until, minimum, cap, active FROM vouchers ORDER BY CASE WHEN kind='shipping' THEN 1 WHEN kind='percentage' THEN 2 ELSE 3 END, value DESC")->fetchAll(),
        ]);
    }

    private function demoPage(array $rows, array $filters, int $page): array
    {
        $query = trim($filters['q'], " #");
        $matches = array_filter($rows, static function (array $row) use ($filters, $query): bool {
            $day = substr($row['created_at'], 0, 10);
            $text = implode(' ', [$row['orderCode'], $row['customerName'], $row['phone']]);
            return (!$filters['status'] || $row['status'] === $filters['status'])
                && (!$filters['paymentMethod'] || $row['paymentMethod'] === $filters['paymentMethod'])
                && (!$filters['dateFrom'] || $day >= $filters['dateFrom'])
                && (!$filters['dateTo'] || $day <= $filters['dateTo'])
                && ($query === '' || mb_stripos($text, $query) !== false);
        });
        $total = count($matches);
        $pages = max(1, (int)ceil($total / 20));
        $page = min($pages, max(1, $page));
        return [
            'orders'=>array_slice($matches, ($page - 1) * 20, 20),
            'totalOrdersFiltered'=>$total, 'orderPage'=>$page, 'orderPages'=>$pages,
            'hasNext'=>$page < $pages, 'hasPrev'=>$page > 1,
        ];
    }

    /**
     * Tổng hợp doanh thu & số đơn theo đúng ngày giờ Việt Nam (+07:00) cho 30 ngày gần nhất,
     * không bị cắt bởi LIMIT 100 hay lấy nhầm 30 ngày cũ nhất.
     */
    public static function aggregateRevenueWindow(Database $db, ?DateTimeImmutable $nowVn = null): array
    {
        $tzVn = new DateTimeZone('Asia/Ho_Chi_Minh');
        $tzUtc = new DateTimeZone('UTC');
        $refVn = ($nowVn ?? new DateTimeImmutable('now', $tzVn))->setTimezone($tzVn);
        $startVn = $refVn->modify('-29 days')->setTime(0, 0, 0);
        $startYmd = $startVn->format('Y-m-d');
        $endYmd = $refVn->format('Y-m-d');
        // Trừ thêm 1 ngày khi lọc SQL thô để không bỏ sót chuỗi thời gian lệch định dạng trước khi chuẩn hóa về +07:00
        $sqlCutoff = $startVn->modify('-1 day')->setTimezone($tzUtc)->format('Y-m-d');

        $rows = $db->run(
            "SELECT total, json_extract(payload, '$.order.status') AS status, created_at
             FROM orders
             WHERE created_at >= ?
             ORDER BY created_at DESC",
            [$sqlCutoff]
        )->fetchAll();

        $daily = [];
        foreach ($rows as $row) {
            $rawTs = trim((string) ($row['created_at'] ?? ''));
            if ($rawTs === '') {
                continue;
            }
            try {
                $dt = new DateTimeImmutable($rawTs, $tzUtc);
                $vnYmd = $dt->setTimezone($tzVn)->format('Y-m-d');
            } catch (Throwable) {
                $vnYmd = substr($rawTs, 0, 10);
            }
            if ($vnYmd < $startYmd || $vnYmd > $endYmd) {
                continue;
            }
            if (!isset($daily[$vnYmd])) {
                $daily[$vnYmd] = ['day' => $vnYmd, 'revenue' => 0, 'orderCount' => 0];
            }
            $daily[$vnYmd]['orderCount']++;
            if (($row['status'] ?? 'pending') === 'completed') {
                $daily[$vnYmd]['revenue'] += (int) ($row['total'] ?? 0);
            }
        }
        ksort($daily);

        return ['revenueDaily' => array_values($daily)];
    }

    public function exportCsv(): never
    {
        Http::enforceAdminEdgeProtection(false);
        if (!$this->controller->isAdmin()) {
            throw new ApiError(403, 'ADMIN_REQUIRED', 'Vui lòng đăng nhập quản trị.');
        }

        $type = $this->controller->queryParam('type', 20) ?: 'inventory';
        $dateStamp = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Ymd-His');

        if ($type === 'orders') {
            $filters = [
                'q' => $this->controller->queryParam('order_q', 120),
                'status' => $this->controller->queryParam('order_status', 20),
                'paymentMethod' => $this->controller->queryParam('order_pm', 20),
                'dateFrom' => $this->controller->queryParam('date_from', 10),
                'dateTo' => $this->controller->queryParam('date_to', 10),
            ];
            if ($filters['status'] === 'all') $filters['status'] = '';
            $rows = $this->orders->exportOrdersRows($filters);

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="sachhay-don-hang-' . $dateStamp . '.csv"');
            header('Cache-Control: no-store');

            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Mã đơn', 'Ngày tạo', 'Trạng thái', 'Thanh toán', 'Khách hàng', 'Điện thoại', 'Email', 'Địa chỉ', 'Voucher', 'Tạm tính (VND)', 'Giảm giá (VND)', 'Phí ship (VND)', 'Tổng tiền (VND)', 'Sản phẩm']);
            foreach ($rows as $ord) {
                $addr = implode(', ', array_filter([$ord['address'] ?? '', $ord['ward'] ?? '', $ord['district'] ?? '', $ord['province'] ?? '']));
                $itemsText = implode('; ', array_map(
                    static fn(array $it): string => ($it['title'] ?? '') . ' x' . (int) ($it['quantity'] ?? 1),
                    $ord['items'] ?? []
                ));
                fputcsv($out, [
                    Orders::sanitizeCsvCell($ord['orderCode'] ?? ''),
                    Orders::sanitizeCsvCell($ord['createdAt'] ?? ($ord['created_at'] ?? '')),
                    Orders::sanitizeCsvCell($ord['status'] ?? ''),
                    Orders::sanitizeCsvCell($ord['paymentMethod'] ?? ''),
                    Orders::sanitizeCsvCell($ord['customerName'] ?? ''),
                    Orders::sanitizeCsvCell($ord['phone'] ?? ''),
                    Orders::sanitizeCsvCell($ord['email'] ?? ''),
                    Orders::sanitizeCsvCell($addr),
                    Orders::sanitizeCsvCell($ord['voucherCode'] ?? ''),
                    (int) ($ord['subtotal'] ?? 0),
                    (int) ($ord['discount'] ?? 0),
                    (int) ($ord['shippingFee'] ?? 0),
                    (int) ($ord['total'] ?? 0),
                    Orders::sanitizeCsvCell($itemsText),
                ]);
            }
            fclose($out);
            exit;
        }

        // Default: inventory export
        $inventory = $this->catalog->listForAdmin();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sachhay-ton-kho-' . $dateStamp . '.csv"');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã SP', 'Tên sản phẩm', 'Danh mục', 'Tác giả / Thương hiệu', 'Nhà xuất bản', 'ISBN / SKU', 'Giá bán (VND)', 'Giá bìa (VND)', 'Tồn kho', 'Trạng thái']);
        foreach ($inventory as $item) {
            fputcsv($out, [
                Orders::sanitizeCsvCell($item['id'] ?? ''),
                Orders::sanitizeCsvCell($item['title'] ?? ''),
                Orders::sanitizeCsvCell($item['categoryName'] ?? ''),
                Orders::sanitizeCsvCell($item['author'] ?? ''),
                Orders::sanitizeCsvCell($item['publisher'] ?? ''),
                Orders::sanitizeCsvCell($item['isbn'] ?? ''),
                (int) ($item['price'] ?? 0),
                (int) ($item['originalPrice'] ?? 0),
                (int) ($item['stock'] ?? 0),
                !empty($item['active']) ? 'Đang bán' : 'Đã ẩn',
            ]);
        }
        fclose($out);
        exit;
    }

    public function showOrderPrint(string $orderId): void
    {
        Http::enforceAdminEdgeProtection(false);
        if (!$this->controller->isAdmin()) {
            throw new ApiError(403, 'ADMIN_REQUIRED', 'Vui lòng đăng nhập quản trị.');
        }
        $record = $this->orders->findForAdmin($orderId);
        if (!$record) {
            $this->controller->abortNotFound();
        }
        $order = $record['order'];
        $payment = $record['payment'] ?? null;
        $cspNonce = Http::cspNonce();
        require dirname(__DIR__, 2) . '/Views/admin/order-print.php';
    }

    public function showMenuImagesReview(): void
    {
        if (!$this->controller->isAdmin()) {
            $this->controller->renderView('admin-login', 'Đăng nhập quản trị');
            return;
        }
        $this->controller->renderView('admin-menu-images', 'Kiểm duyệt ảnh Thực đơn Café 6F', [
            'reviewItems' => CafeMenuImageCurator::listForReviewPage($this->db),
            'cafeGroups'  => CafeMenuStore::GROUPS,
        ]);
    }

    public function submitMenuImagesReview(array $data): never
    {
        if (!$this->controller->isAdmin()) {
            throw new ApiError(403, 'ADMIN_REQUIRED', 'Vui lòng đăng nhập quản trị.');
        }
        $action = Http::text($data['action'] ?? null, 32);
        $slug = Http::text($data['slug'] ?? null, 80);

        if ($action === 'cycle_candidate') {
            $customQuery = trim((string) ($data['custom_query'] ?? ''));
            if ($customQuery !== '') {
                $customQuery = mb_substr($customQuery, 0, 100, 'UTF-8');
            }
            $updated = CafeMenuImageCurator::cycleNextCandidate($this->db, $slug, $customQuery);
            $idxNum = ((int) ($updated['candidateIndex'] ?? 0)) + 1;
            $totNum = count($updated['candidates'] ?? []);
            $this->controller->redirectTo(
                '/admin/menu-images#card-' . rawurlencode($slug),
                "Đã đổi sang ứng viên #{$idxNum}/{$totNum} ({$updated['source']} · {$updated['license']}) cho món “{$updated['title']}”!"
            );
        }

        if ($action === 'upload_owner_image') {
            CafeMenuImageCurator::uploadOwnerImage($this->db, $slug, $_FILES['owner_image'] ?? []);
            $this->controller->redirectTo(
                '/admin/menu-images#card-' . rawurlencode($slug),
                'Đã tải ảnh chính chủ lên, cắt vuông 1:1 chuẩn 800×800 WebP và công khai!'
            );
        }

        if ($action === 'toggle_approve') {
            $approved = (($data['approved'] ?? '1') === '1');
            CafeMenuImageCurator::setApprovalStatus($this->db, $slug, $approved);
            $this->controller->redirectTo(
                '/admin/menu-images#card-' . rawurlencode($slug),
                $approved ? 'Đã duyệt hiển thị ảnh món ngoài thực đơn công khai.' : 'Đã tạm ẩn ảnh món (ngoài thực đơn hiển thị khung chờ Đang cập nhật ảnh).'
            );
        }

        if ($action === 'clear_image') {
            CafeMenuImageCurator::removeImageToPlaceholder($this->db, $slug);
            $this->controller->redirectTo(
                '/admin/menu-images#card-' . rawurlencode($slug),
                'Đã gỡ ảnh và trả món về khung chờ “Đang cập nhật ảnh”.'
            );
        }

        Http::invalid('Thao tác kiểm duyệt ảnh không hợp lệ.');
    }

    public function submit(array $data): never
    {
        if (!$this->controller->isAdmin()) {
            throw new ApiError(403, 'ADMIN_REQUIRED', 'Vui lòng đăng nhập quản trị.');
        }
        $action = (string) ($data['action'] ?? '');
        $this->manage($action, $data);
        $frag = in_array($action, ['save_voucher', 'delete_voucher'], true)
            ? '#vouchers'
            : ($action === 'order' ? '#orders' : '#books');
        $this->controller->redirectTo('/admin' . $frag, 'Đã cập nhật dữ liệu thành công!');
    }

    private function manage(string $action, array $data): void
    {
        if ($action === 'order') {
            $this->orders->updateStatus(Http::text($data['id'] ?? null, 32), Http::text($data['status'] ?? null, 16));
            return;
        }
        if (in_array($action, ['remove', 'restore', 'purge', 'delete_product'], true)) {
            $id = Http::text($data['id'] ?? null, 80);
            if ($action === 'delete_product') {
                if (($data['confirm'] ?? null) !== 'delete') Http::invalid('Vui lòng xác nhận xóa sản phẩm.');
                $this->catalog->deleteProduct($id);
                $this->controller->redirectTo('/admin#books', 'Đã xóa vĩnh viễn sản phẩm khỏi kho.');
            }
            if ($action === 'purge') {
                if (($data['confirm'] ?? null) !== 'purge') Http::invalid('Vui lòng xác nhận xóa vĩnh viễn.');
                $this->catalog->purge($id);
                $this->controller->redirectTo('/admin#books', 'Đã xóa vĩnh viễn sản phẩm.');
            }
            if ($action === 'restore') {
                $this->catalog->restore($id);
                $this->controller->redirectTo('/admin#books', 'Đã khôi phục sản phẩm.');
            }
            $this->catalog->remove($id);
            $this->controller->redirectTo('/admin#books', 'Đã ẩn sản phẩm.');
        }
        if ($action === 'bulk_delete') {
            if (($data['confirm'] ?? null) !== 'delete') Http::invalid('Vui lòng xác nhận xóa sản phẩm.');
            $ids = $data['ids'] ?? null;
            if (!is_array($ids)) Http::invalid();
            $deleted = $this->catalog->bulkDeleteProducts($ids);
            $this->controller->redirectTo('/admin#books', "Đã xóa vĩnh viễn {$deleted} sản phẩm đã chọn.");
        }
        if ($action === 'bulk') {
            $operation = Http::text($data['operation'] ?? null, 16);
            $ids = $data['ids'] ?? null;
            if (!is_array($ids)) Http::invalid();
            $this->catalog->changeVisibility($operation, $ids);
            $count = count($ids);
            $verb = $operation === 'remove' ? 'ẩn' : 'khôi phục';
            $this->controller->redirectTo('/admin#books', "Đã $verb $count/$count sản phẩm.");
        }
        if ($action === 'bulk_inventory') {
            $operation = Http::text($data['operation'] ?? null, 24);
            $ids = $data['ids'] ?? null;
            if (!is_array($ids)) Http::invalid();
            $updated = $this->catalog->bulkUpdateInventory($operation, $ids, $data['bulk_value'] ?? null);
            $this->controller->redirectTo('/admin#books', "Đã cập nhật $updated sản phẩm theo nhóm.");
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

            $this->db->run(
                "INSERT INTO vouchers(code, kind, value, minimum, cap, valid_from, valid_until, max_uses, max_per_user)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, 1)
                 ON CONFLICT(code) DO UPDATE SET kind=excluded.kind, value=excluded.value, minimum=excluded.minimum,
                     cap=excluded.cap, valid_until=excluded.valid_until, max_uses=excluded.max_uses",
                [$code, $kind, $value, $minimum, $cap, $now, $validUntil, $maxUses]
            );
            return;
        }
        if ($action === 'delete_voucher') {
            $code = strtoupper(trim(Http::text($data['code'] ?? null, 40)));
            $this->db->run('DELETE FROM vouchers WHERE code=?', [$code]);
            return;
        }
        if ($action !== 'save') Http::invalid();

        $id = ($data['id'] ?? '') === '' ? null : Http::text($data['id'], 80);
        foreach (['price', 'originalPrice', 'stock', 'expectedStock'] as $key) {
            if (isset($data[$key])) $data[$key] = filter_var($data[$key], FILTER_VALIDATE_INT);
        }
        $data['categoryName'] = Http::text($data['categoryName'] ?? null, 160);
        $data['categoryId'] = 'cat-' . substr(hash('sha256', mb_strtolower($data['categoryName'], 'UTF-8')), 0, 16);
        $file = $_FILES['cover'] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 12 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
                Http::invalid('Ảnh bìa tải lên không hợp lệ.');
            }
            $bytes = file_get_contents($file['tmp_name']);
            $size = $bytes === false ? false : @getimagesizefromstring($bytes);
            if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
                || $size[0] > 4096 || $size[1] > 4096) {
                Http::invalid('Hãy chọn ảnh JPG, PNG hoặc WebP tối đa 4096 px mỗi chiều.');
            }
            $image = @imagecreatefromstring($bytes);
            if (!$image) Http::invalid('Không đọc được ảnh bìa.');
            $scaled = $size[0] >= $size[1]
                ? imagescale($image, min(900, $size[0]))
                : imagescale($image, max(1, (int) round($size[0] * min(1, 900 / $size[1]))));
            if (!$scaled) Http::invalid('Không xử lý được ảnh bìa.');
            ob_start();
            imagejpeg($scaled, null, 82);
            $data['cover'] = base64_encode((string) ob_get_clean());
        }
        $this->catalog->save($id, $data);
    }
}
