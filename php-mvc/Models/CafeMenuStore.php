<?php
// php-mvc/Models/CafeMenuStore.php
declare(strict_types=1);

require_once __DIR__ . '/CafeMenuImageCurator.php';

final class CafeMenuStore
{
    public const GROUPS = [
        'banh'         => 'Bánh ngọt',
        'sinh-to'      => 'Sinh tố',
        'tra-sua'      => 'Trà sữa',
        'tra-trai-cay' => 'Trà trái cây',
        'cafe-nuoc'    => 'Cafe & nước giải khát',
    ];

    public const ALLOWED_BADGES = ['', 'Best seller', 'Mới', 'Chay'];
    public const ALLOWED_SUGAR  = ['0%', '30%', '50%', '70%', '100%'];
    public const ALLOWED_ICE    = ['Không đá', 'Ít đá', 'Bình thường', 'Ấm nóng'];
    public const PLACEHOLDER_SVG = '/images/menu/placeholder-cafe.svg';

    public static function isCafeCartKey(string $key): bool
    {
        return str_starts_with($key, 'cf_') && preg_match('/^cf_[a-z0-9_-]{3,76}$/D', $key) === 1;
    }

    public static function publicDir(): string
    {
        return dirname(__DIR__, 2) . '/server/public';
    }

    public static function rootDir(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function ensureDirectories(): void
    {
        $pub = self::publicDir();
        foreach (array_keys(self::GROUPS) as $gKey) {
            $dir = $pub . '/images/menu/' . $gKey;
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
        $audioDir = $pub . '/audio';
        if (!is_dir($audioDir)) {
            @mkdir($audioDir, 0755, true);
        }
    }

    public static function ensureSchemaAndSeed(Database $db, bool $forceReseed = false): int
    {
        self::ensureDirectories();

        $db->exec(
            'CREATE TABLE IF NOT EXISTS cafe_menu_items (
                id TEXT PRIMARY KEY,
                slug TEXT NOT NULL UNIQUE,
                group_key TEXT NOT NULL,
                group_label TEXT NOT NULL,
                title TEXT NOT NULL,
                short_desc TEXT NOT NULL,
                ingredients TEXT NOT NULL DEFAULT "",
                price INTEGER NOT NULL CHECK (price >= 0),
                prep_minutes INTEGER NOT NULL DEFAULT 5,
                badge TEXT NOT NULL DEFAULT "",
                image_path TEXT NOT NULL,
                sizes_json TEXT NOT NULL,
                toppings_json TEXT NOT NULL,
                has_sugar_ice INTEGER NOT NULL DEFAULT 1,
                in_stock INTEGER NOT NULL DEFAULT 1,
                active INTEGER NOT NULL DEFAULT 1,
                sold_count INTEGER NOT NULL DEFAULT 0,
                sort_order INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )'
        );
        $db->exec('CREATE INDEX IF NOT EXISTS idx_cafe_menu_group ON cafe_menu_items(active, group_key, sort_order ASC)');

        $db->exec(
            'CREATE TABLE IF NOT EXISTS cafe_cart_variants (
                cart_key TEXT PRIMARY KEY,
                menu_item_id TEXT NOT NULL,
                display_title TEXT NOT NULL,
                option_summary TEXT NOT NULL,
                unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
                image_path TEXT NOT NULL,
                options_json TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );

        $countRow = $db->one('SELECT COUNT(*) AS c FROM cafe_menu_items');
        $existingCount = (int) ($countRow['c'] ?? 0);
        if ($existingCount > 0 && !$forceReseed) {
            return 0;
        }

        $seedFile = dirname(__DIR__) . '/data/cafe-menu-seed.php';
        if (!is_file($seedFile)) {
            return 0;
        }
        $items = require $seedFile;
        if (!is_array($items)) {
            return 0;
        }

        $now = gmdate(DATE_ATOM);
        $inserted = 0;
        foreach ($items as $it) {
            $db->run(
                'INSERT INTO cafe_menu_items(
                    id, slug, group_key, group_label, title, short_desc, ingredients,
                    price, prep_minutes, badge, image_path, sizes_json, toppings_json,
                    has_sugar_ice, in_stock, active, sold_count, sort_order, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?)
                ON CONFLICT(id) DO UPDATE SET
                    title = excluded.title,
                    short_desc = excluded.short_desc,
                    ingredients = excluded.ingredients,
                    price = excluded.price,
                    prep_minutes = excluded.prep_minutes,
                    badge = excluded.badge,
                    image_path = excluded.image_path,
                    sizes_json = excluded.sizes_json,
                    toppings_json = excluded.toppings_json,
                    has_sugar_ice = excluded.has_sugar_ice,
                    sort_order = excluded.sort_order,
                    updated_at = excluded.updated_at',
                [
                    (string) $it['id'],
                    (string) $it['slug'],
                    (string) $it['group_key'],
                    (string) $it['group_label'],
                    (string) $it['title'],
                    (string) $it['short_desc'],
                    (string) ($it['ingredients'] ?? ''),
                    (int) $it['price'],
                    (int) ($it['prep_minutes'] ?? 4),
                    (string) ($it['badge'] ?? ''),
                    (string) $it['image_path'],
                    json_encode($it['sizes'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    json_encode($it['toppings'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    (int) ($it['has_sugar_ice'] ?? 1),
                    (int) ($it['sold_count'] ?? 100),
                    (int) ($it['sort_order'] ?? 0),
                    $now,
                ]
            );
            $inserted++;
        }
        return $inserted;
    }

    /**
     * Kiểm tra file ảnh thật trong server/public/images/menu/<nhom>/<slug>.webp
     * (hoặc tự đồng bộ nếu người dùng đặt file vào thư mục public/images/menu/...).
     */
    public static function hasRealImage(string $imagePath): bool
    {
        $clean = strtok($imagePath, '?') ?: '';
        if ($clean === '' || !str_starts_with($clean, '/images/menu/') || $clean === self::PLACEHOLDER_SVG) {
            return false;
        }
        $pubTarget = self::publicDir() . $clean;
        if (is_file($pubTarget) && filesize($pubTarget) > 64) {
            return true;
        }
        $altPublic = self::rootDir() . '/public' . $clean;
        if (is_file($altPublic) && filesize($altPublic) > 64) {
            $dir = dirname($pubTarget);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @copy($altPublic, $pubTarget);
            return is_file($pubTarget);
        }
        return false;
    }

    /**
     * @return array<string,mixed>
     */
    public static function hydrateRow(array $row): array
    {
        $sizes = json_decode((string) ($row['sizes_json'] ?? '[]'), true);
        if (!is_array($sizes) || $sizes === []) {
            $sizes = [['code' => 'S', 'label' => 'Tiêu chuẩn', 'delta' => 0]];
        }
        $toppings = json_decode((string) ($row['toppings_json'] ?? '[]'), true);
        if (!is_array($toppings)) {
            $toppings = [];
        }
        $imagePath = (string) ($row['image_path'] ?? '');
        $slug = (string) ($row['slug'] ?? '');
        $hasFileOnDisk = self::hasRealImage($imagePath);
        $isApproved = $hasFileOnDisk && CafeMenuImageCurator::isApprovedOnMenu($slug);
        $hasReal = $hasFileOnDisk && $isApproved;
        $mtimeSuffix = '';
        if ($hasFileOnDisk) {
            $mtime = @filemtime(self::publicDir() . (strtok($imagePath, '?') ?: $imagePath));
            if ($mtime) {
                $mtimeSuffix = '?v=' . $mtime;
            }
        }

        return [
            'id'           => (string) $row['id'],
            'slug'         => (string) $row['slug'],
            'groupKey'     => (string) $row['group_key'],
            'groupLabel'   => (string) $row['group_label'],
            'title'        => (string) $row['title'],
            'shortDesc'    => (string) $row['short_desc'],
            'ingredients'  => (string) ($row['ingredients'] ?? ''),
            'price'        => (int) $row['price'],
            'prepMinutes'  => (int) ($row['prep_minutes'] ?? 4),
            'badge'        => (string) ($row['badge'] ?? ''),
            'imagePath'    => $imagePath,
            'displayImage' => $hasReal ? ($imagePath . $mtimeSuffix) : '',
            'cartThumb'    => $hasReal ? ($imagePath . $mtimeSuffix) : self::PLACEHOLDER_SVG,
            'hasRealImage' => $hasReal,
            'sizes'        => array_values($sizes),
            'toppings'     => array_values($toppings),
            'hasSugarIce'  => ((int) ($row['has_sugar_ice'] ?? 1)) === 1,
            'inStock'      => ((int) ($row['in_stock'] ?? 1)) === 1,
            'active'       => ((int) ($row['active'] ?? 1)) === 1,
            'soldCount'    => (int) ($row['sold_count'] ?? 0),
            'sortOrder'    => (int) ($row['sort_order'] ?? 0),
        ];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function listPublicMenu(Database $db): array
    {
        self::ensureSchemaAndSeed($db);
        $rows = $db->run(
            'SELECT * FROM cafe_menu_items WHERE active = 1 ORDER BY sort_order ASC, sold_count DESC, id ASC'
        )->fetchAll();
        return array_map([self::class, 'hydrateRow'], $rows);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function listForAdmin(Database $db): array
    {
        self::ensureSchemaAndSeed($db);
        $rows = $db->run(
            'SELECT * FROM cafe_menu_items ORDER BY sort_order ASC, group_key ASC, title ASC'
        )->fetchAll();
        return array_map([self::class, 'hydrateRow'], $rows);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function playlistPayload(): array
    {
        $file = dirname(__DIR__) . '/data/cafe-playlist.php';
        $tracks = is_file($file) ? (require $file) : [];
        if (!is_array($tracks)) {
            return [];
        }
        $pub = self::publicDir();
        $root = self::rootDir();
        $out = [];
        foreach ($tracks as $tr) {
            $src = (string) ($tr['src'] ?? '');
            $hasFile = false;
            if ($src !== '' && str_starts_with($src, '/audio/')) {
                if (is_file($pub . $src) && filesize($pub . $src) > 128) {
                    $hasFile = true;
                } elseif (is_file($root . '/public' . $src) && filesize($root . '/public' . $src) > 128) {
                    @copy($root . '/public' . $src, $pub . $src);
                    $hasFile = is_file($pub . $src);
                }
            }
            $tr['hasFile'] = $hasFile;
            $out[] = $tr;
        }
        return $out;
    }

    /**
     * @return list<array{id:string,groupLabel:string,title:string,imagePath:string,diskPath:string,exists:bool}>
     */
    public static function missingImagesChecklist(Database $db): array
    {
        $items = self::listForAdmin($db);
        $list = [];
        foreach ($items as $it) {
            $list[] = [
                'id'         => $it['id'],
                'groupLabel' => $it['groupLabel'],
                'title'      => $it['title'],
                'imagePath'  => $it['imagePath'],
                'diskPath'   => 'server/public' . $it['imagePath'],
                'exists'     => (bool) $it['hasRealImage'],
            ];
        }
        return $list;
    }

    /**
     * Xác thực tùy chọn đặt món (Size, Đường, Đá, Topping, Ghi chú), tính tổng đơn giá chuẩn trên server
     * và lưu dòng biến thể vào bảng cafe_cart_variants để giỏ hàng /cart & /checkout dùng chung mượt mà.
     *
     * @param array<string,mixed> $data
     * @return array{cartKey:string,menuItemId:string,displayTitle:string,optionSummary:string,unitPrice:int,imagePath:string,quantity:int}
     */
    public static function createOrResolveCartVariant(Database $db, array $data): array
    {
        self::ensureSchemaAndSeed($db);

        $itemId = Http::text($data['cafe_item_id'] ?? ($data['itemId'] ?? null), 80);
        $row = $db->one('SELECT * FROM cafe_menu_items WHERE id = ? AND active = 1', [$itemId]);
        if (!$row) {
            throw new ApiError(404, 'CAFE_ITEM_NOT_FOUND', 'Món đã chọn không tồn tại trong thực đơn Tầng 6.');
        }
        if (((int) ($row['in_stock'] ?? 1)) !== 1) {
            throw new ApiError(409, 'CAFE_OUT_OF_STOCK', 'Món “' . $row['title'] . '” hiện đang tạm hết hàng.');
        }

        $item = self::hydrateRow($row);
        $qty = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 1 || $qty > 50) {
            Http::invalid('Số lượng mỗi lần đặt từ 1 đến 50 phần.');
        }

        // 1. Xác thực Size & chênh giá
        $reqSize = trim((string) ($data['size'] ?? ''));
        $pickedSize = $item['sizes'][0] ?? ['code' => 'S', 'label' => 'Tiêu chuẩn', 'delta' => 0];
        foreach ($item['sizes'] as $sz) {
            if ((string) ($sz['code'] ?? '') === $reqSize) {
                $pickedSize = $sz;
                break;
            }
        }
        $sizeCode  = (string) ($pickedSize['code'] ?? 'S');
        $sizeLabel = (string) ($pickedSize['label'] ?? ('Size ' . $sizeCode));
        $sizeDelta = max(0, (int) ($pickedSize['delta'] ?? 0));

        // 2. Đường & Đá (chỉ áp dụng cho đồ uống có hasSugarIce)
        $sugar = '';
        $ice   = '';
        if ($item['hasSugarIce']) {
            $rawSugar = trim((string) ($data['sugar'] ?? '70%'));
            $sugar = in_array($rawSugar, self::ALLOWED_SUGAR, true) ? $rawSugar : '70%';
            $rawIce = trim((string) ($data['ice'] ?? 'Bình thường'));
            $ice = in_array($rawIce, self::ALLOWED_ICE, true) ? $rawIce : 'Bình thường';
        }

        // 3. Topping cộng thêm tiền
        $rawToppings = $data['toppings'] ?? [];
        if (is_string($rawToppings)) {
            $rawToppings = array_filter(array_map('trim', explode(',', $rawToppings)));
        }
        if (!is_array($rawToppings)) {
            $rawToppings = [];
        }
        $availTopMap = [];
        foreach ($item['toppings'] as $tp) {
            $c = (string) ($tp['code'] ?? '');
            if ($c !== '') {
                $availTopMap[$c] = [
                    'code'  => $c,
                    'label' => (string) ($tp['label'] ?? $c),
                    'price' => max(0, (int) ($tp['price'] ?? 0)),
                ];
            }
        }
        $pickedToppings = [];
        $toppingSum = 0;
        foreach (array_unique(array_map('strval', $rawToppings)) as $tCode) {
            if (isset($availTopMap[$tCode])) {
                $pickedToppings[] = $availTopMap[$tCode];
                $toppingSum += $availTopMap[$tCode]['price'];
            }
        }
        usort($pickedToppings, static fn(array $a, array $b): int => strcmp($a['code'], $b['code']));

        // 4. Ghi chú riêng
        $note = trim((string) ($data['note'] ?? ''));
        $note = preg_replace('/\s+/u', ' ', $note) ?? $note;
        $note = mb_substr($note, 0, 120, 'UTF-8');

        $unitPrice = (int) $item['price'] + $sizeDelta + $toppingSum;

        // 5. Chuỗi mô tả tùy chọn rõ ràng hiển thị trong Giỏ hàng, Thanh toán & Đơn hàng
        $parts = [$sizeLabel];
        if ($sugar !== '') {
            $parts[] = $sugar . ' đường';
        }
        if ($ice !== '') {
            $parts[] = $ice;
        }
        foreach ($pickedToppings as $pt) {
            $parts[] = '+' . $pt['label'];
        }
        if ($note !== '') {
            $parts[] = 'Ghi chú: ' . $note;
        }
        $optionSummary = implode(' · ', $parts);
        $displayTitle  = '[Café 6F] ' . $item['title'] . ' — ' . $optionSummary;
        if (mb_strlen($displayTitle, 'UTF-8') > 220) {
            $displayTitle = mb_substr($displayTitle, 0, 217, 'UTF-8') . '...';
        }

        $optionsPayload = [
            'menuItemId' => $item['id'],
            'size'       => $sizeCode,
            'sizeLabel'  => $sizeLabel,
            'sizeDelta'  => $sizeDelta,
            'sugar'      => $sugar,
            'ice'        => $ice,
            'toppings'   => $pickedToppings,
            'note'       => $note,
        ];
        $optionsJson = json_encode($optionsPayload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $slugClean = preg_replace('/[^a-z0-9_-]/', '', strtolower($item['slug'])) ?: 'mon';
        $slugShort = substr($slugClean, 0, 26);
        $hashShort = substr(hash('sha256', $item['id'] . '|' . $optionsJson), 0, 12);
        $cartKey   = 'cf_' . $slugShort . '_' . $hashShort;

        $db->run(
            'INSERT INTO cafe_cart_variants(cart_key, menu_item_id, display_title, option_summary, unit_price, image_path, options_json, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(cart_key) DO UPDATE SET
                 display_title = excluded.display_title,
                 option_summary = excluded.option_summary,
                 unit_price = excluded.unit_price,
                 image_path = excluded.image_path,
                 options_json = excluded.options_json',
            [
                $cartKey,
                $item['id'],
                $displayTitle,
                $optionSummary,
                $unitPrice,
                $item['cartThumb'],
                $optionsJson,
                gmdate(DATE_ATOM),
            ]
        );

        return [
            'cartKey'       => $cartKey,
            'menuItemId'    => $item['id'],
            'baseTitle'     => $item['title'],
            'displayTitle'  => $displayTitle,
            'optionSummary' => $optionSummary,
            'unitPrice'     => $unitPrice,
            'imagePath'     => $item['cartThumb'],
            'quantity'      => $qty,
        ];
    }

    /**
     * Đọc dòng biến thể Café trong giỏ thành cấu trúc tương thích với dòng sách của CheckoutPage & Orders.
     *
     * @return array<string,mixed>|null
     */
    public static function resolveCartVariantAsBookRow(Database $db, string $cartKey): ?array
    {
        if (!self::isCafeCartKey($cartKey)) {
            return null;
        }
        self::ensureSchemaAndSeed($db);
        $row = $db->one(
            'SELECT v.*, m.title AS base_title, m.in_stock, m.active, m.image_path AS raw_image_path, m.group_label
             FROM cafe_cart_variants v
             INNER JOIN cafe_menu_items m ON m.id = v.menu_item_id
             WHERE v.cart_key = ?',
            [$cartKey]
        );
        if (!$row || ((int) $row['active']) !== 1) {
            return null;
        }
        $inStock = ((int) $row['in_stock']) === 1;
        $rawImg  = (string) ($row['raw_image_path'] ?? '');
        $thumb   = self::hasRealImage($rawImg) ? $rawImg : self::PLACEHOLDER_SVG;

        return [
            'id'            => $cartKey,
            'menu_item_id'  => (string) $row['menu_item_id'],
            'is_cafe_item'  => true,
            'base_title'    => (string) $row['base_title'],
            'option_summary'=> (string) $row['option_summary'],
            'title'         => (string) $row['display_title'],
            'price'         => (int) $row['unit_price'],
            'stock'         => $inStock ? 99 : 0,
            'cover_path'    => $thumb,
            'active'        => 1,
            'catalog'       => json_encode([
                'categoryName' => 'Café Tầng 6 · ' . ($row['group_label'] ?? 'Thực đơn'),
                'author'       => 'Barista Phúc Thịnh 6F',
                'publisher'    => 'Vườn Kính & Café Sách',
                'optionSummary'=> (string) $row['option_summary'],
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Lưu món mới hoặc cập nhật món từ khu Quản trị (/admin#cafe), hỗ trợ tải ảnh vuông 1:1 >= 800x800 WebP.
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed>|null $uploadFile
     */
    public static function saveFromAdmin(Database $db, array $data, ?array $uploadFile = null): void
    {
        self::ensureSchemaAndSeed($db);

        $rawId = trim((string) ($data['cafe_id'] ?? ''));
        $title = Http::text($data['title'] ?? null, 140, 2);
        $groupKey = trim((string) ($data['group_key'] ?? 'cafe-nuoc'));
        if (!isset(self::GROUPS[$groupKey])) {
            Http::invalid('Nhóm thực đơn không hợp lệ.');
        }
        $groupLabel = self::GROUPS[$groupKey];

        $rawSlug = trim((string) ($data['slug'] ?? ''));
        if ($rawSlug === '') {
            $rawSlug = self::slugify($title);
        } else {
            $rawSlug = self::slugify($rawSlug);
        }
        if ($rawSlug === '') {
            Http::invalid('Slug món không hợp lệ.');
        }

        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_INT);
        if ($price === false || $price < 1000 || $price > 5000000) {
            Http::invalid('Giá bán món phải từ 1.000 ₫ đến 5.000.000 ₫.');
        }
        $prepMinutes = filter_var($data['prep_minutes'] ?? 4, FILTER_VALIDATE_INT);
        if ($prepMinutes === false || $prepMinutes < 1 || $prepMinutes > 120) {
            $prepMinutes = 4;
        }
        $badge = trim((string) ($data['badge'] ?? ''));
        if (!in_array($badge, self::ALLOWED_BADGES, true)) {
            $badge = '';
        }

        $shortDesc   = Http::text($data['short_desc'] ?? null, 360, 4);
        $ingredients = Http::text($data['ingredients'] ?? 'Nguyên liệu tuyển chọn tại quầy Barista Tầng 6.', 360, 0);
        $hasSugarIce = !empty($data['has_sugar_ice']) ? 1 : 0;
        $inStock     = !empty($data['in_stock']) ? 1 : 0;

        // Xử lý Size S / M / L
        $deltaS = max(0, (int) ($data['size_s_delta'] ?? 0));
        $deltaM = max(0, (int) ($data['size_m_delta'] ?? ($groupKey === 'banh' ? 15000 : 6000)));
        $deltaL = max(0, (int) ($data['size_l_delta'] ?? ($groupKey === 'banh' ? 28000 : 12000)));
        $sizes = $groupKey === 'banh'
            ? [
                ['code' => 'S', 'label' => 'Phần tiêu chuẩn', 'delta' => $deltaS],
                ['code' => 'M', 'label' => 'Phần đôi (+Sốt kem)', 'delta' => $deltaM],
                ['code' => 'L', 'label' => 'Hộp quà 2 phần', 'delta' => $deltaL],
            ]
            : [
                ['code' => 'S', 'label' => 'Size S (350ml)', 'delta' => $deltaS],
                ['code' => 'M', 'label' => 'Size M (500ml)', 'delta' => $deltaM],
                ['code' => 'L', 'label' => 'Size L (650ml)', 'delta' => $deltaL],
            ];

        // Xử lý danh sách Topping (mỗi dòng dạng: Tên topping | Giá)
        $toppings = self::parseToppingsText((string) ($data['toppings_text'] ?? ''));

        $existing = $rawId !== '' ? $db->one('SELECT * FROM cafe_menu_items WHERE id = ?', [$rawId]) : null;
        if ($existing) {
            $id = (string) $existing['id'];
            $slugCollision = $db->one('SELECT id FROM cafe_menu_items WHERE slug = ? AND id != ?', [$rawSlug, $id]);
            if ($slugCollision) {
                $rawSlug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            }
        } else {
            $slugCollision = $db->one('SELECT id FROM cafe_menu_items WHERE slug = ?', [$rawSlug]);
            if ($slugCollision) {
                $rawSlug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            }
            $id = 'cafe-' . $groupKey . '-' . $rawSlug;
        }

        $imagePath = '/images/menu/' . $groupKey . '/' . $rawSlug . '.webp';

        // Nếu đổi nhóm/slug mà món cũ đã có ảnh trên đĩa thì chuyển sang đường dẫn mới
        if ($existing && (string) $existing['image_path'] !== $imagePath) {
            $oldDisk = self::publicDir() . (string) $existing['image_path'];
            $newDisk = self::publicDir() . $imagePath;
            if (is_file($oldDisk) && !is_file($newDisk)) {
                @mkdir(dirname($newDisk), 0755, true);
                @copy($oldDisk, $newDisk);
            }
        }

        // Xử lý tải ảnh lên -> cắt vuông 1:1 chuẩn tối thiểu 800x800 WebP
        if ($uploadFile && ($uploadFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            self::processAndSaveSquareWebp($uploadFile, self::publicDir() . $imagePath);
        }

        $now = gmdate(DATE_ATOM);
        if ($existing) {
            $db->run(
                'UPDATE cafe_menu_items
                 SET slug = ?, group_key = ?, group_label = ?, title = ?, short_desc = ?, ingredients = ?,
                     price = ?, prep_minutes = ?, badge = ?, image_path = ?, sizes_json = ?, toppings_json = ?,
                     has_sugar_ice = ?, in_stock = ?, active = 1, updated_at = ?
                 WHERE id = ?',
                [
                    $rawSlug,
                    $groupKey,
                    $groupLabel,
                    $title,
                    $shortDesc,
                    $ingredients,
                    $price,
                    $prepMinutes,
                    $badge,
                    $imagePath,
                    json_encode($sizes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    json_encode($toppings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $hasSugarIce,
                    $inStock,
                    $now,
                    $id,
                ]
            );
        } else {
            $maxOrder = (int) ($db->one('SELECT COALESCE(MAX(sort_order), 0) AS m FROM cafe_menu_items')['m'] ?? 0);
            $db->run(
                'INSERT INTO cafe_menu_items(
                    id, slug, group_key, group_label, title, short_desc, ingredients,
                    price, prep_minutes, badge, image_path, sizes_json, toppings_json,
                    has_sugar_ice, in_stock, active, sold_count, sort_order, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?)',
                [
                    $id,
                    $rawSlug,
                    $groupKey,
                    $groupLabel,
                    $title,
                    $shortDesc,
                    $ingredients,
                    $price,
                    $prepMinutes,
                    $badge,
                    $imagePath,
                    json_encode($sizes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    json_encode($toppings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $hasSugarIce,
                    $inStock,
                    $maxOrder + 1,
                    $now,
                ]
            );
        }
    }

    public static function toggleStock(Database $db, string $id): bool
    {
        self::ensureSchemaAndSeed($db);
        $row = $db->one('SELECT id, in_stock FROM cafe_menu_items WHERE id = ?', [$id]);
        if (!$row) {
            throw new ApiError(404, 'CAFE_ITEM_NOT_FOUND', 'Không tìm thấy món cần đổi trạng thái.');
        }
        $next = ((int) $row['in_stock']) === 1 ? 0 : 1;
        $db->run('UPDATE cafe_menu_items SET in_stock = ?, updated_at = ? WHERE id = ?', [$next, gmdate(DATE_ATOM), $id]);
        return $next === 1;
    }

    public static function deleteItem(Database $db, string $id): void
    {
        self::ensureSchemaAndSeed($db);
        $row = $db->one('SELECT id FROM cafe_menu_items WHERE id = ?', [$id]);
        if (!$row) {
            throw new ApiError(404, 'CAFE_ITEM_NOT_FOUND', 'Không tìm thấy món cần xóa.');
        }
        $db->write(function () use ($db, $id): void {
            $db->run('DELETE FROM cafe_cart_variants WHERE menu_item_id = ?', [$id]);
            $db->run('DELETE FROM cafe_menu_items WHERE id = ?', [$id]);
        });
    }

    /**
     * @param array<string,mixed> $file
     */
    private static function processAndSaveSquareWebp(array $file, string $destPath): void
    {
        $tmpName = (string) ($file['tmp_name'] ?? '');
        $isCliTest = PHP_SAPI === 'cli' && !empty($file['allow_cli_test']) && is_file($tmpName);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 12 * 1024 * 1024 || (!$isCliTest && !is_uploaded_file($tmpName))) {
            Http::invalid('File ảnh món tải lên không hợp lệ (tối đa 12 MB).');
        }
        $bytes = file_get_contents((string) $file['tmp_name']);
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] > 5000 || $info[1] > 5000) {
            Http::invalid('Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP tối đa 5000x5000 px.');
        }
        $srcImg = @imagecreatefromstring($bytes);
        if (!$srcImg) {
            Http::invalid('Không thể giải mã file ảnh tải lên.');
        }

        $w = imagesx($srcImg);
        $h = imagesy($srcImg);
        $side = min($w, $h);
        $srcX = (int) floor(($w - $side) / 2);
        $srcY = (int) floor(($h - $side) / 2);
        $targetSide = max(800, min(1200, $side));

        $canvas = imagecreatetruecolor($targetSide, $targetSide);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $bg = imagecolorallocatealpha($canvas, 251, 243, 232, 0);
        imagefill($canvas, 0, 0, $bg);
        imagecopyresampled($canvas, $srcImg, 0, 0, $srcX, $srcY, $targetSide, $targetSide, $side, $side);

        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (function_exists('imagewebp')) {
            imagewebp($canvas, $destPath, 86);
        } else {
            imagejpeg($canvas, $destPath, 88);
        }
    }

    /**
     * @return list<array{code:string,label:string,price:int}>
     */
    private static function parseToppingsText(string $raw): array
    {
        $lines = preg_split('/\r?\n/', trim($raw)) ?: [];
        $result = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $label = mb_substr($parts[0] ?? '', 0, 80, 'UTF-8');
            if ($label === '') {
                continue;
            }
            $price = isset($parts[1]) ? max(0, (int) preg_replace('/[^0-9]/', '', $parts[1])) : 8000;
            $code = self::slugify($label) ?: ('top-' . (count($result) + 1));
            $result[] = [
                'code'  => substr($code, 0, 32),
                'label' => $label,
                'price' => $price,
            ];
            if (count($result) >= 10) {
                break;
            }
        }
        return $result;
    }

    public static function slugify(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $ascii = preg_replace(
            ['/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u', '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
            ['a', 'e', 'i', 'o', 'u', 'y', 'd'],
            $lower
        ) ?? $lower;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';
        return trim($slug, '-');
    }
}
