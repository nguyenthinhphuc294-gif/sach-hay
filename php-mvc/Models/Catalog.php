<?php
declare(strict_types=1);

final class Catalog
{
    public function __construct(private Database $db) {}

    public function list(bool $includeSeeded = false): array
    {
        $filter = $includeSeeded ? 'catalog IS NOT NULL' : 'created_at IS NOT NULL';
        return array_map($this->product(...), $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND $filter ORDER BY created_at DESC, id DESC"
        )->fetchAll());
    }

    public function listForAdmin(): array
    {
        $rows = $this->db->run('SELECT id,title,price,stock,cover_path,active,catalog
            FROM books ORDER BY created_at DESC, id DESC');
        $books = [];
        foreach ($rows as $row) {
            $books[] = [
                'id'=>$row['id'], 'title'=>$row['title'], 'price'=>$row['price'], 'stock'=>$row['stock'],
                'coverImage'=>$row['cover_path'], 'active'=>(bool) $row['active'],
            ] + self::details($row);
        }
        return $books;
    }

    public function book(string $id): ?array
    {
        return $this->db->one('SELECT * FROM books WHERE id=? AND active=1', [$id]);
    }

    public function related(string $category, string $excludeId, int $limit = 5): array
    {
        if ($category === '') {
            return $this->db->run(
                'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? ORDER BY sold_count DESC, id DESC LIMIT ?',
                [$excludeId, $limit]
            )->fetchAll();
        }
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND json_extract(catalog,'$.categoryName')=? ORDER BY sold_count DESC, id DESC LIMIT ?",
            [$excludeId, $category, $limit]
        )->fetchAll();
        if (count($rows) < $limit) {
            $seen = array_merge([$excludeId], array_column($rows, 'id'));
            $placeholders = implode(',', array_fill(0, count($seen), '?'));
            $extra = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id NOT IN ($placeholders) ORDER BY sold_count DESC, id DESC LIMIT ?",
                array_merge($seen, [$limit - count($rows)])
            )->fetchAll();
            $rows = array_merge($rows, $extra);
        }
        return $rows;
    }

    public const TOY_CATEGORY = 'Mô Hình - Đồ Chơi';

    public static function categorySlugMap(): array
    {
        return [
            'van-hoc' => 'Văn Học',
            'sach-kinh-te' => 'Sách Kinh Tế',
            'tam-ly-ky-nang' => 'Tâm Lý - Kỹ Năng',
            'manga-comic' => 'Manga - Comic',
            'sach-giao-khoa' => 'Sách Giáo Khoa',
            'sach-thieu-nhi' => 'Sách Thiếu Nhi',
            'sach-ngoai-van' => 'Sách Ngoại Văn',
            'van-phong-pham' => 'Văn Phòng Phẩm',
            'mo-hinh-do-choi' => self::TOY_CATEGORY,
        ];
    }

    public static function categoryToSlug(string $categoryName): ?string
    {
        $flipped = array_flip(self::categorySlugMap());
        return $flipped[$categoryName] ?? null;
    }

    public static function categoryUrl(string $categoryName): string
    {
        if ($categoryName === self::TOY_CATEGORY) {
            return '/mo-hinh';
        }
        $slug = self::categoryToSlug($categoryName);
        return $slug !== null ? ('/danh-muc/' . $slug) : ('/books?' . http_build_query(['category' => $categoryName]));
    }

    public static function pricePresets(bool $models): array
    {
        // Label, minimum and maximum in VND (inclusive).
        return $models ? [
            'under-500k' => ['Dưới 500.000 ₫', 0, 499999],
            '500k-1m' => ['500.000 ₫ – 1 triệu ₫', 500000, 1000000],
            'over-1m' => ['Trên 1 triệu ₫', 1000001, null],
        ] : [
            'under-50k' => ['Đến 50.000 ₫', 0, 50000],
            '50k-100k' => ['50.000 ₫ – 100.000 ₫', 50000, 100000],
            '100k-200k' => ['100.000 ₫ – 200.000 ₫', 100000, 200000],
            'over-200k' => ['Từ 200.000 ₫', 200000, null],
        ];
    }

    public static function collectionPresets(bool $models = false): array
    {
        if ($models) {
            return [
                'best-seller' => 'Bán chạy nổi bật',
                'top-rated' => 'Được quan tâm',
                'new' => 'Mới lên kệ',
            ];
        }
        return [
            'best-seller' => '🔥 Bán chạy nổi bật',
            'under-50k' => '💸 Sách dưới 50.000₫',
            'gift' => '🎁 Gợi ý quà tặng',
            'top-rated' => '⭐ Bạn đọc đánh giá cao',
            'new' => '✨ Mới lên kệ',
        ];
    }

    public static function categorySubtags(string $category = ''): array
    {
        $map = [
            'Văn Học' => ['Tiểu thuyết', 'Tản văn', 'Kinh điển', 'Nguyễn Nhật Ánh'],
            'Sách Kinh Tế' => ['Khởi nghiệp', 'Quản trị', 'Tài chính', 'Đầu tư'],
            'Tâm Lý - Kỹ Năng' => ['Thói quen', 'Giao tiếp', 'Tư duy', 'Tối giản'],
            'Manga - Comic' => ['One Piece', 'Conan', 'Dragon Ball', 'Naruto', 'Doraemon', 'Spy x Family', 'Chú Thuật'],
            'Sách Giáo Khoa' => ['Toán', 'Ngữ văn', 'Tiếng Anh', 'Lớp 12'],
            'Sách Thiếu Nhi' => ['Cổ tích', 'Kỹ năng', 'Bách khoa', 'Truyện tranh'],
            'Sách Ngoại Văn' => ['English', 'Classic', 'Fiction', 'Business'],
            'Văn Phòng Phẩm' => ['Bút', 'Sổ', 'Máy tính', 'Casio'],
            'Mô Hình - Đồ Chơi' => ['Gundam', 'Nendoroid', 'Keeppley', 'Xe mô hình', 'Blind Box'],
        ];
        if ($category !== '' && isset($map[$category])) {
            return $map[$category];
        }
        return ['Tiểu thuyết', 'Khởi nghiệp', 'Tài chính', 'Tư duy', 'Manga', 'Gundam', 'Bút'];
    }

    private function applyCatalogFilters(array &$filters, array &$args, string $query, string $category, string $sort, array $extra): void
    {
        if ($query !== '') {
            $filters[] = "instr(sachhay_search(title || ' ' || coalesce(catalog,'')), sachhay_search(?))>0";
            $args[] = $query;
        }
        if ($category !== '') {
            $filters[] = "json_extract(catalog,'$.categoryName')=?";
            $args[] = $category;
        }
        if (!empty($extra['excludeCategory'])) {
            $filters[] = "coalesce(json_extract(catalog,'$.categoryName'), '')!=?";
            $args[] = (string) $extra['excludeCategory'];
        }
        if ($sort === 'sale' || !empty($extra['discount'])) {
            $filters[] = "json_extract(catalog,'$.originalPrice')>price";
        }
        if (!empty($extra['inStock'])) {
            $filters[] = "stock>0";
        }
        if (isset($extra['minPrice']) && $extra['minPrice'] !== null) {
            $filters[] = "price>=?";
            $args[] = (int) $extra['minPrice'];
        }
        if (isset($extra['maxPrice']) && $extra['maxPrice'] !== null) {
            $filters[] = "price<=?";
            $args[] = (int) $extra['maxPrice'];
        }
        if (!empty($extra['publisher'])) {
            $filters[] = "json_extract(catalog,'$.publisher')=?";
            $args[] = (string) $extra['publisher'];
        }
        if (!empty($extra['author'])) {
            $filters[] = "instr(sachhay_lower(coalesce(json_extract(catalog,'$.author'),'')), sachhay_lower(?))>0";
            $args[] = (string) $extra['author'];
        }
        if (!empty($extra['subtag'])) {
            $filters[] = "instr(sachhay_lower(title || ' ' || coalesce(catalog,'')), sachhay_lower(?))>0";
            $args[] = (string) $extra['subtag'];
        }
        $collection = (string) ($extra['collection'] ?? '');
        if ($collection === 'under-50k') {
            $filters[] = 'price<=50000';
        } elseif ($collection === 'best-seller') {
            $filters[] = 'sold_count>=1500';
        } elseif ($collection === 'gift') {
            $filters[] = "json_extract(catalog,'$.categoryName') IN ('Văn Học','Tâm Lý - Kỹ Năng','Sách Thiếu Nhi')";
        } elseif ($collection === 'top-rated') {
            $filters[] = "(id IN (SELECT book_id FROM book_reviews GROUP BY book_id HAVING AVG(rating)>=4) OR sold_count>=2000)";
        }
    }

    public function browse(string $query = '', string $category = '', string $sort = '', int $page = 1, array $extra = []): array
    {
        $filters = ['active=1'];
        $args = [];
        $this->applyCatalogFilters($filters, $args, $query, $category, $sort, $extra);
        $where = implode(' AND ', $filters);
        $order = match ($sort) {
            'price' => 'price ASC', 'price-desc' => 'price DESC', 'title' => 'title ASC',
            'popular' => 'sold_count DESC', default => ($extra['collection'] ?? '') === 'best-seller' ? 'sold_count DESC' : 'created_at DESC',
        };
        if (($extra['collection'] ?? '') === 'top-rated' && $sort === '') {
            $order = 'COALESCE((SELECT AVG(r.rating) FROM book_reviews r WHERE r.book_id=books.id), 0) DESC, sold_count DESC';
        }
        $perPage = in_array((int) ($extra['perPage'] ?? 12), [12, 16, 24, 36], true) ? (int) ($extra['perPage'] ?? 12) : 12;
        $total = (int) $this->db->one("SELECT COUNT(*) AS total FROM books WHERE $where", $args)['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $books = $this->db->run("SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
            WHERE $where ORDER BY $order,id LIMIT $perPage OFFSET ?", [...$args, $offset])->fetchAll();
        $from = $total > 0 ? $offset + 1 : 0;
        $to = min($total, $offset + count($books));
        return compact('books', 'pages', 'page', 'total', 'perPage', 'from', 'to');
    }

    public function categories(bool $excludeToys = false): array
    {
        $extraWhere = $excludeToys ? " AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?" : '';
        $args = $excludeToys ? [self::TOY_CATEGORY] : [];
        return $this->db->run("SELECT DISTINCT json_extract(catalog,'$.categoryName') AS name FROM books
            WHERE active=1 AND catalog IS NOT NULL$extraWhere ORDER BY name", $args)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function categoryCounts(bool $excludeToys = false): array
    {
        $extraWhere = $excludeToys ? " AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?" : '';
        $args = $excludeToys ? [self::TOY_CATEGORY] : [];
        return $this->db->run("SELECT json_extract(catalog,'$.categoryName') AS name, COUNT(*) AS count
            FROM books WHERE active=1 AND catalog IS NOT NULL$extraWhere
            GROUP BY name ORDER BY name", $args)->fetchAll();
    }

    public function toyCount(): int
    {
        return (int) $this->db->one(
            "SELECT COUNT(*) AS c FROM books WHERE active=1 AND catalog IS NOT NULL AND json_extract(catalog,'$.categoryName')=?",
            [self::TOY_CATEGORY]
        )['c'];
    }

    /** One in-stock example per series and department, best sellers first. */
    public function seriesSpotlights(): array
    {
        $series = ['Conan', 'One Piece', 'Dragon Ball', 'Naruto', 'Doraemon', 'Spy x Family'];
        $rows = $this->db->run("SELECT id, title, price, json_extract(catalog,'$.categoryName') AS category
            FROM books WHERE active=1 AND stock>0 AND json_extract(catalog,'$.categoryName') IN (?,?)
            ORDER BY sold_count DESC, id", ['Manga - Comic', self::TOY_CATEGORY]);
        $picks = [];
        foreach ($rows as $row) {
            foreach ($series as $name) {
                if (mb_stripos($row['title'], $name) === false) continue;
                $type = $row['category'] === self::TOY_CATEGORY ? 'model' : 'manga';
                $picks[$name][$type] ??= $row;
            }
        }
        return $picks;
    }

    public function catalogSummary(string $category = '', string $query = '', array $extra = [], string $sort = ''): array
    {
        $filters = ['active=1'];
        $args = [];
        $this->applyCatalogFilters($filters, $args, $query, $category, $sort, $extra);
        $where = implode(' AND ', $filters);
        $stats = $this->db->one("SELECT COUNT(*) AS totalScope,
            SUM(CASE WHEN json_extract(catalog,'$.originalPrice')>price THEN 1 ELSE 0 END) AS saleCount,
            MAX(CASE WHEN json_extract(catalog,'$.originalPrice')>price
                THEN round(100.0 * (1.0 - price * 1.0 / json_extract(catalog,'$.originalPrice'))) ELSE 0 END) AS maxDiscount,
            SUM(CASE WHEN stock>0 THEN 1 ELSE 0 END) AS inStockCount
            FROM books WHERE $where", $args);
        $totalAll = (int) $this->db->one(
            "SELECT COUNT(*) AS c FROM books WHERE active=1 AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?",
            [self::TOY_CATEGORY]
        )['c'];
        $toyCount = $this->toyCount();
        $publishers = $this->db->run("SELECT json_extract(catalog,'$.publisher') AS name, COUNT(*) AS count
            FROM books WHERE $where AND coalesce(json_extract(catalog,'$.publisher'), '') != ''
            GROUP BY name ORDER BY count DESC, name ASC LIMIT 8", $args)->fetchAll();
        return [
            'totalAll' => $totalAll,
            'toyCount' => $toyCount,
            'totalScope' => (int) ($stats['totalScope'] ?? 0),
            'saleCount' => (int) ($stats['saleCount'] ?? 0),
            'maxDiscount' => (int) ($stats['maxDiscount'] ?? 0),
            'inStockCount' => (int) ($stats['inStockCount'] ?? 0),
            'publishers' => $publishers,
        ];
    }

    public static function details(array $book): array
    {
        return $book['catalog'] ? json_decode($book['catalog'], true, 32, JSON_THROW_ON_ERROR) : [];
    }

    /** @return array{0:int,1:int} */
    public static function imageDimensions(string $urlPath): array
    {
        static $cache = [];
        $clean = strtok($urlPath, '?') ?: '';
        if (isset($cache[$clean])) {
            return $cache[$clean];
        }
        static $known = [
            '/media/hero-books.jpg' => [1376, 768],
            '/media/hero-books.webp' => [1376, 768],
            '/media/flash-sale.jpg' => [1376, 768],
            '/media/flash-sale.webp' => [1376, 768],
            '/media/hero-manga.jpg' => [1200, 896],
            '/media/hero-manga.webp' => [1200, 896],
            '/media/hero-stationery.jpg' => [1200, 896],
            '/media/hero-stationery.webp' => [1200, 896],
            '/media/bookshop.webp' => [1774, 887],
            '/media/cafe.webp' => [1774, 887],
            '/media/staff.webp' => [1774, 887],
            '/media/reading-room.webp' => [1816, 866],
            '/media/about-hero-bg.jpg' => [960, 644],
            '/media/about-hero-bg.webp' => [960, 644],
        ];
        if (isset($known[$clean])) {
            return $cache[$clean] = $known[$clean];
        }
        if (str_starts_with($clean, '/covers/') && !str_contains($clean, '..')) {
            $fs = dirname(__DIR__, 2) . '/server/public' . $clean;
            if (is_file($fs)) {
                $info = @getimagesize($fs);
                if (is_array($info) && $info[0] > 0 && $info[1] > 0) {
                    return $cache[$clean] = [(int) $info[0], (int) $info[1]];
                }
            }
        }
        return $cache[$clean] = [240, 336];
    }

    public static function webpAlternate(string $urlPath): ?string
    {
        static $cache = [];
        $clean = strtok($urlPath, '?') ?: '';
        if (array_key_exists($clean, $cache)) {
            return $cache[$clean];
        }
        if (str_starts_with($clean, '/covers/') && !str_contains($clean, '..') && preg_match('/\.(?:jpe?g|png)$/i', $clean)) {
            $webpPath = preg_replace('/\.(?:jpe?g|png)$/i', '.webp', $clean);
            $fs = dirname(__DIR__, 2) . '/server/public' . $webpPath;
            return $cache[$clean] = is_file($fs) ? $webpPath : null;
        }
        return $cache[$clean] = null;
    }

    private function product(array $row): array
    {
        $data = json_decode($row['catalog'], true, 32, JSON_THROW_ON_ERROR);
        $id = $row['id'];
        $image = $row['cover_path'];
        $original = $data['originalPrice'];
        return [...$data, 'id'=>$id, 'slug'=>$id, 'authorId'=>$id, 'supplier'=>$data['publisher'],
            'title'=>$row['title'], 'price'=>$row['price'], 'stock'=>$row['stock'], 'soldCount'=>$row['sold_count'],
            'coverImage'=>$image, 'thumbnails'=>[$image], 'discountPercent'=>$original > $row['price'] ?
                (int) round(100 * (1 - $row['price'] / $original)) : 0,
            'publicationYear'=>(int) substr($row['created_at'] ?? '', 0, 4),
            'format'=> match ($data['categoryName'] ?? '') {
                'Mô Hình - Đồ Chơi' => 'Mô hình sưu tầm / Lắp ráp',
                'Văn Phòng Phẩm' => 'Dụng cụ học tập chính hãng',
                default => 'Bìa mềm',
            },
            'language'=> ($data['categoryName'] ?? '') === 'Mô Hình - Đồ Chơi' ? 'Đa ngôn ngữ / Chính hãng' : 'Tiếng Việt',
            'rating'=>0, 'reviewCount'=>0, 'pages'=>0, 'dimensions'=>'', 'weight'=>0, 'isNewRelease'=>true,
            'shortDescription'=>mb_substr($data['description'], 0, 100), 'source'=>'catalog-api'];
    }

    public function save(?string $id, array $data): array
    {
        $details = [];
        foreach (['author'=>160, 'publisher'=>160, 'isbn'=>40, 'categoryId'=>80, 'categoryName'=>160, 'description'=>6000] as $key=>$limit) {
            $details[$key] = Http::text($data[$key] ?? null, $limit, $key === 'description' ? 0 : 1);
        }
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $details['categoryId'])) Http::invalid();
        foreach (['price'=>100000000, 'originalPrice'=>100000000, 'stock'=>1000000] as $key=>$limit) {
            if (!is_int($data[$key] ?? null) || $data[$key] < 0 || $data[$key] > $limit) Http::invalid();
        }
        $details['originalPrice'] = $data['originalPrice'];
        $title = Http::text($data['title'] ?? null, 160);
        $cover = $data['cover'] ?? null;
        if ($cover !== null) {
            $binary = is_string($cover) && strlen($cover) <= 600000 ? base64_decode($cover, true) : false;
            $image = $binary === false ? false : @getimagesizefromstring($binary);
            if (!$image || $image[2] !== IMAGETYPE_JPEG || base64_encode($binary) !== $cover
                || !str_ends_with($binary, "\xff\xd9") || $image[0] > 4096 || $image[1] > 4096) {
                throw new ApiError(400, 'INVALID_COVER', 'Ảnh bìa không hợp lệ. Vui lòng chọn lại ảnh.');
            }
        }
        if ($id === null && $cover === null) throw new ApiError(400, 'COVER_REQUIRED', 'Vui lòng chọn ảnh bìa.');
        $json = json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $this->db->write(function () use ($id, $data, $title, $json, $cover): array {
            if ($id === null) {
                $id = 'book-' . bin2hex(random_bytes(16));
                $path = '/api/catalog/books/' . $id . '/cover';
                $this->db->run('INSERT INTO books(id,title,price,stock,cover_path,cover_base64,catalog,created_at) VALUES(?,?,?,?,?,?,?,?)',
                    [$id, $title, $data['price'], $data['stock'], $path, $cover, $json, gmdate(DATE_ATOM)]);
            } else {
                $previous = $this->book($id);
                if (!$previous) $this->missing();
                $expected = $data['expectedStock'] ?? null;
                if (!is_int($expected) || $expected < 0 || $expected > 1000000) Http::invalid('Vui lòng mở lại sản phẩm để chỉnh sửa.');
                $changesStock = $data['stock'] !== $expected;
                if ($changesStock && $previous['stock'] !== $expected) {
                    throw new ApiError(409, 'STOCK_CHANGED', 'Tồn kho đã thay đổi. Hãy tải lại trang trước khi sửa.');
                }
                $path = $cover === null ? $previous['cover_path'] :
                    '/api/catalog/books/' . $id . '/cover?v=' . bin2hex(random_bytes(8));
                $this->db->run('UPDATE books SET title=?,price=?,stock=?,catalog=?,cover_path=?,cover_base64=? WHERE id=?',
                    [$title, $data['price'], $changesStock ? $data['stock'] : $previous['stock'], $json, $path,
                        $cover ?? $previous['cover_base64'], $id]);
            }
            return $this->product($this->book($id));
        });
    }

    public function remove(string $id): void
    {
        if (!$this->db->run('UPDATE books SET active=0 WHERE id=? AND active=1', [$id])->rowCount()) {
            $this->missing();
        }
    }

    public function restore(string $id): void
    {
        if (!$this->db->run('UPDATE books SET active=1 WHERE id=? AND active=0', [$id])->rowCount()) {
            $this->missing();
        }
    }

    public function changeVisibility(string $operation, array $ids): void
    {
        if (!in_array($operation, ['remove', 'restore'], true) || !array_is_list($ids) || !$ids || count($ids) > 50) {
            Http::invalid('Hãy chọn từ 1 đến 50 sản phẩm để ẩn hoặc khôi phục.');
        }
        $ids = array_map(static fn(mixed $id): string => Http::text($id, 80), $ids);
        if (count(array_unique($ids)) !== count($ids)) {
            Http::invalid('Danh sách sản phẩm bị trùng.');
        }
        $this->db->write(function () use ($operation, $ids): void {
            foreach ($ids as $id) {
                if ($operation === 'remove') {
                    $this->remove($id);
                } else {
                    $this->restore($id);
                }
            }
        });
    }

    public function purge(string $id): void
    {
        $this->db->write(function () use ($id): void {
            $book = $this->db->one('SELECT active FROM books WHERE id=?', [$id]);
            if (!$book) $this->missing();
            if ($book['active']) {
                throw new ApiError(409, 'PRODUCT_ACTIVE', 'Hãy ẩn sản phẩm trước khi xóa vĩnh viễn.');
            }
            // Hủy đơn chưa hoàn tất có thể cần hoàn lại tồn kho.
            if ($this->db->one("SELECT 1 FROM orders o, json_each(o.payload, '$.order.items') item
                WHERE json_extract(o.payload, '$.order.status') NOT IN ('completed', 'cancelled')
                AND json_extract(item.value, '$.bookId')=? LIMIT 1", [$id])) {
                throw new ApiError(409, 'PRODUCT_IN_ORDER', 'Sản phẩm còn trong đơn hàng đang xử lý. Hãy giữ sản phẩm ở trạng thái ẩn.');
            }
            $this->db->run('DELETE FROM books WHERE id=? AND active=0', [$id]);
        });
    }

    public function ratingMap(array $bookIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('strval', $bookIds))));
        if ($cleanIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = $this->db->run(
            "SELECT book_id, COUNT(*) AS count, ROUND(AVG(rating), 1) AS avg FROM book_reviews WHERE book_id IN ($placeholders) GROUP BY book_id",
            $cleanIds
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['book_id']] = [
                'average' => (float) $row['avg'],
                'count' => (int) $row['count'],
            ];
        }
        return $map;
    }

    public function bookReviews(string $bookId, int $limit = 30): array
    {
        $rows = $this->db->run(
            'SELECT id, reviewer_name, rating, comment, verified_purchase, created_at FROM book_reviews WHERE book_id=? ORDER BY created_at DESC LIMIT ?',
            [$bookId, $limit]
        )->fetchAll();
        $agg = $this->db->one(
            'SELECT COUNT(*) AS count, ROUND(AVG(rating), 1) AS avg FROM book_reviews WHERE book_id=?',
            [$bookId]
        );
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $distRows = $this->db->run('SELECT rating, COUNT(*) AS c FROM book_reviews WHERE book_id=? GROUP BY rating', [$bookId])->fetchAll();
        foreach ($distRows as $dr) {
            $star = (int) ($dr['rating'] ?? 0);
            if (isset($dist[$star])) {
                $dist[$star] = (int) $dr['c'];
            }
        }
        return [
            'average' => (float) ($agg['avg'] ?? 0),
            'count' => (int) ($agg['count'] ?? 0),
            'distribution' => $dist,
            'items' => array_map(static fn(array $r): array => [
                'id' => $r['id'],
                'name' => $r['reviewer_name'],
                'rating' => (int) $r['rating'],
                'comment' => $r['comment'],
                'verifiedPurchase' => ((int) $r['verified_purchase']) === 1,
                'createdAt' => $r['created_at'],
            ], $rows),
        ];
    }

    public function addReview(string $bookId, ?string $customerId, string $reviewerName, int $rating, string $comment): array
    {
        if (!$this->book($bookId)) {
            $this->missing();
        }
        if ($rating < 1 || $rating > 5) {
            Http::invalid('Số sao đánh giá phải từ 1 đến 5.');
        }
        $name = Http::text($reviewerName, 60, 2);
        $body = Http::text($comment, 1000, 10);
        $verified = 0;
        if ($customerId !== null) {
            $bought = $this->db->one(
                "SELECT id FROM orders WHERE customer_id=? AND instr(payload, ?)>0 AND json_extract(payload, '$.order.status') != 'cancelled' LIMIT 1",
                [$customerId, '"' . $bookId . '"']
            );
            if ($bought) {
                $verified = 1;
            }
        }
        $id = bin2hex(random_bytes(16));
        $now = gmdate(DATE_ATOM);
        $this->db->run(
            'INSERT INTO book_reviews(id, book_id, customer_id, reviewer_name, rating, comment, verified_purchase, created_at) VALUES(?,?,?,?,?,?,?,?)',
            [$id, $bookId, $customerId, $name, $rating, $body, $verified, $now]
        );
        return [
            'review' => [
                'id' => $id,
                'name' => $name,
                'rating' => $rating,
                'comment' => $body,
                'verifiedPurchase' => $verified === 1,
                'createdAt' => $now,
            ],
            'summary' => $this->bookReviews($bookId),
        ];
    }

    public function sameSeries(string $title, string $category, string $excludeId, int $limit = 6): array
    {
        $base = trim($title);
        $base = preg_replace('/\s*(?:[-–—|:]\s*|\()?(?:Tập|Vol\.?|Quyển|Phần)\s*\d+.*$/iu', '', $base) ?? $base;
        $base = preg_replace('/\s*[-–—:]\s*[^-–—:]{4,}$/u', '', $base) ?? $base;
        $base = trim($base, " \t\n\r\0\x0B-:()");
        if (mb_strlen($base, 'UTF-8') < 4 || mb_strtolower($base, 'UTF-8') === mb_strtolower(trim($title), 'UTF-8')) {
            return ['seriesTitle' => '', 'books' => []];
        }
        $rows = $this->db->run(
            'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND instr(sachhay_lower(title), sachhay_lower(?))>0 ORDER BY title ASC LIMIT ?',
            [$excludeId, $base, $limit]
        )->fetchAll();
        if (count($rows) === 0 && str_contains($title, ':')) {
            $colonBase = trim(explode(':', $title, 2)[0]);
            if (mb_strlen($colonBase, 'UTF-8') >= 5) {
                $rows = $this->db->run(
                    'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND instr(sachhay_lower(title), sachhay_lower(?))>0 ORDER BY title ASC LIMIT ?',
                    [$excludeId, $colonBase, $limit]
                )->fetchAll();
                if ($rows !== []) {
                    $base = $colonBase;
                }
            }
        }
        return ['seriesTitle' => $rows !== [] ? $base : '', 'books' => $rows];
    }

    public function freeshipSuggestions(int $remaining, array $excludeIds = [], int $limit = 4): array
    {
        if ($remaining <= 0) {
            return [];
        }
        $cleanEx = array_values(array_filter(array_map('strval', $excludeIds)));
        $notIn = $cleanEx !== [] ? (' AND id NOT IN (' . implode(',', array_fill(0, count($cleanEx), '?')) . ')') : '';
        $minP = max(1000, $remaining - 12000);
        $maxP = $remaining + 65000;
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog FROM books
             WHERE active=1 AND stock>0$notIn AND price BETWEEN ? AND ?
             ORDER BY CASE WHEN price>=? THEN 0 ELSE 1 END, abs(price-?) ASC, sold_count DESC LIMIT ?",
            [...$cleanEx, $minP, $maxP, $remaining, $remaining, $limit]
        )->fetchAll();
        if (count($rows) < $limit) {
            $seen = array_merge($cleanEx, array_column($rows, 'id'));
            $seenSql = $seen !== [] ? (' AND id NOT IN (' . implode(',', array_fill(0, count($seen), '?')) . ')') : '';
            $extra = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog FROM books
                 WHERE active=1 AND stock>0$seenSql ORDER BY abs(price-?) ASC, price ASC, sold_count DESC LIMIT ?",
                [...$seen, $remaining, $limit - count($rows)]
            )->fetchAll();
            $rows = array_merge($rows, $extra);
        }
        return $rows;
    }

    public function byIds(array $ids): array
    {
        $clean = [];
        foreach ($ids as $raw) {
            if (is_string($raw) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $raw) && !in_array($raw, $clean, true)) {
                $clean[] = $raw;
                if (count($clean) >= 40) break;
            }
        }
        if ($clean === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id IN ($placeholders)",
            $clean
        )->fetchAll();
        $ratings = $this->ratingMap(array_column($rows, 'id'));
        $byId = [];
        foreach ($rows as $row) {
            $item = $this->product($row);
            $r = $ratings[$row['id']] ?? ['average' => 0, 'count' => 0];
            $item['rating'] = $r['average'];
            $item['reviewCount'] = $r['count'];
            $byId[$row['id']] = $item;
        }
        $ordered = [];
        foreach ($clean as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }
        return $ordered;
    }

    public function getWishlistIds(string $customerId): array
    {
        return $this->db->run(
            'SELECT w.book_id FROM wishlists w INNER JOIN books b ON b.id=w.book_id WHERE w.customer_id=? AND b.active=1 ORDER BY w.created_at DESC',
            [$customerId]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function toggleWishlist(string $customerId, string $bookId): bool
    {
        if (!$this->book($bookId)) {
            $this->missing();
        }
        return $this->db->write(function () use ($customerId, $bookId): bool {
            $exists = $this->db->one('SELECT 1 AS ok FROM wishlists WHERE customer_id=? AND book_id=?', [$customerId, $bookId]);
            if ($exists) {
                $this->db->run('DELETE FROM wishlists WHERE customer_id=? AND book_id=?', [$customerId, $bookId]);
                return false;
            }
            $this->db->run('INSERT INTO wishlists VALUES(?,?,?)', [$customerId, $bookId, gmdate(DATE_ATOM)]);
            return true;
        });
    }

    public function syncWishlist(string $customerId, array $guestIds): array
    {
        $now = gmdate(DATE_ATOM);
        foreach (array_slice($guestIds, 0, 40) as $bid) {
            if (is_string($bid) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $bid) && $this->book($bid)) {
                $this->db->run('INSERT OR IGNORE INTO wishlists VALUES(?,?,?)', [$customerId, $bid, $now]);
            }
        }
        return $this->getWishlistIds($customerId);
    }

    private function missing(): never
    {
        throw new ApiError(404, 'PRODUCT_NOT_FOUND', 'Không tìm thấy sản phẩm.');
    }
}
